<?php
// app/models/CreditCardInvoice.php
// Model responsável pela geração automática, cálculo de ciclo e gestão de faturas de cartão de crédito.

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CreditCard.php';

class CreditCardInvoice
{
    /**
     * Calcula o mês de referência (YYYY-MM) e a data de vencimento (YYYY-MM-DD)
     * de uma compra no cartão de crédito com base em closing_day e due_day.
     */
    public static function calculateInvoiceMonthAndDueDate(string $purchaseDate, int $closingDay, int $dueDay): array
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $purchaseDate);
        if (!$dt) {
            throw new InvalidArgumentException('Data da compra inválida.');
        }

        $purchaseDay = (int) $dt->format('d');
        $closingMonth = $dt->modify('first day of this month');

        // Compras no dia do fechamento ou após entram na fatura do mês seguinte
        if ($purchaseDay >= $closingDay) {
            $closingMonth = $closingMonth->modify('+1 month');
        }

        // Se o vencimento é menor que o fechamento, o vencimento ocorre no mês seguinte ao fechamento
        $dueMonth = $dueDay < $closingDay
            ? $closingMonth->modify('+1 month')
            : $closingMonth;

        $daysInDueMonth = (int) $dueMonth->format('t');
        $effectiveDueDay = min($dueDay, $daysInDueMonth);
        $dueDate = $dueMonth->format('Y-m') . '-' . str_pad((string) $effectiveDueDay, 2, '0', STR_PAD_LEFT);

        return [
            'month_reference' => $dueMonth->format('Y-m'),
            'due_date' => $dueDate,
        ];
    }

    /**
     * Calcula o intervalo de datas de compra [startDate, endDate] pertencente a uma fatura.
     */
    public static function getCycleDateRange(string $monthReference, int $closingDay, int $dueDay): array
    {
        $dueMonth = DateTimeImmutable::createFromFormat('Y-m-d', $monthReference . '-01');
        if (!$dueMonth) {
            throw new InvalidArgumentException('Mês de referência inválido.');
        }

        $closingMonth = $dueDay < $closingDay
            ? $dueMonth->modify('-1 month')
            : $dueMonth;

        $prevClosingMonth = $closingMonth->modify('-1 month');

        $daysInPrev = (int) $prevClosingMonth->format('t');
        $effectivePrevClosingDay = min($closingDay, $daysInPrev);
        $startDate = $prevClosingMonth->format('Y-m') . '-' . str_pad((string) $effectivePrevClosingDay, 2, '0', STR_PAD_LEFT);

        $daysInCurr = (int) $closingMonth->format('t');
        $effectiveCurrClosingDay = min($closingDay, $daysInCurr);
        $endDateDt = DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $closingMonth->format('Y-m') . '-' . str_pad((string) $effectiveCurrClosingDay, 2, '0', STR_PAD_LEFT)
        )->modify('-1 day');

        return [
            'start_date' => $startDate,
            'end_date' => $endDateDt->format('Y-m-d'),
        ];
    }

    /**
     * Localiza ou cria automaticamente a fatura correspondente à data da compra.
     */
    public static function findOrCreateForPurchase(int $userId, int $creditCardId, string $purchaseDate): array
    {
        $card = CreditCard::findByIdForUser($creditCardId, $userId);
        if (!$card) {
            throw new RuntimeException('Cartão de crédito não encontrado para o usuário.');
        }

        $calc = self::calculateInvoiceMonthAndDueDate(
            $purchaseDate,
            (int) $card['closing_day'],
            (int) $card['due_day']
        );

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, credit_card_id, user_id, month_reference, due_date, status, created_at, updated_at
             FROM credit_card_invoices
             WHERE credit_card_id = :card_id AND month_reference = :month_ref AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'card_id' => $creditCardId,
            'month_ref' => $calc['month_reference'],
            'user_id' => $userId,
        ]);
        $existing = $stmt->fetch();
        if ($existing) {
            return $existing;
        }

        $insert = $pdo->prepare(
            'INSERT INTO credit_card_invoices (credit_card_id, user_id, month_reference, due_date, status, created_at, created_by)
             VALUES (:card_id, :user_id, :month_ref, :due_date, :status, NOW(), :created_by)'
        );
        $insert->execute([
            'card_id' => $creditCardId,
            'user_id' => $userId,
            'month_ref' => $calc['month_reference'],
            'due_date' => $calc['due_date'],
            'status' => 'open',
            'created_by' => $userId,
        ]);

        $newId = (int) $pdo->lastInsertId();
        return self::findByIdForUser($newId, $userId);
    }

    public static function findByIdForUser(int $invoiceId, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT i.*, c.name AS card_name, c.limit_amount, c.closing_day, c.due_day
             FROM credit_card_invoices i
             INNER JOIN credit_cards c ON c.id = i.credit_card_id
             WHERE i.id = :id AND i.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $invoiceId,
            'user_id' => $userId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findAllByUser(int $userId, ?int $creditCardId = null, ?string $monthReference = null): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT i.*, c.name AS card_name, c.limit_amount, c.closing_day, c.due_day
                FROM credit_card_invoices i
                INNER JOIN credit_cards c ON c.id = i.credit_card_id
                WHERE i.user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($creditCardId !== null && $creditCardId > 0) {
            $sql .= ' AND i.credit_card_id = :card_id';
            $params['card_id'] = $creditCardId;
        }

        if ($monthReference !== null && preg_match('/^\d{4}-\d{2}$/', $monthReference)) {
            $sql .= ' AND i.month_reference = :month_ref';
            $params['month_ref'] = $monthReference;
        }

        $sql .= ' ORDER BY i.due_date DESC, c.name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();

        foreach ($invoices as &$invoice) {
            $transactions = self::getTransactionsForInvoice($invoice);
            $total = 0.0;
            foreach ($transactions as $tx) {
                $total += (float) $tx['amount'];
            }
            $invoice['total_amount'] = $total;
            $invoice['transactions_count'] = count($transactions);
        }
        unset($invoice);

        return $invoices;
    }

    public static function getTransactionsForInvoice(array $invoice): array
    {
        $range = self::getCycleDateRange(
            (string) $invoice['month_reference'],
            (int) $invoice['closing_day'],
            (int) $invoice['due_day']
        );

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT t.id, t.description, t.amount, t.date, t.status, cat.name AS category_name
             FROM transactions t
             LEFT JOIN categories cat ON cat.id = t.category_id
             WHERE t.user_id = :user_id
               AND t.credit_card_id = :card_id
               AND t.date BETWEEN :start_date AND :end_date
             ORDER BY t.date DESC, t.id DESC'
        );
        $stmt->execute([
            'user_id' => (int) $invoice['user_id'],
            'card_id' => (int) $invoice['credit_card_id'],
            'start_date' => $range['start_date'],
            'end_date' => $range['end_date'],
        ]);
        return $stmt->fetchAll();
    }

    public static function updateStatusForUser(int $invoiceId, int $userId, string $status): bool
    {
        if (!in_array($status, ['open', 'closed', 'paid'], true)) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE credit_card_invoices
             SET status = :status,
                 updated_at = NOW(),
                 updated_by = :updated_by
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'status' => $status,
            'updated_by' => $userId,
            'id' => $invoiceId,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }
}
