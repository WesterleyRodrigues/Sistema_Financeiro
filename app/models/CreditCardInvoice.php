<?php
// app/models/CreditCardInvoice.php
// Modelo responsável pelo cálculo, geração automática e gestão de faturas de cartão de crédito.

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CreditCard.php';

class CreditCardInvoice
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_PAID = 'paid';

    /**
     * Calcula o mês de referência (YYYY-MM), a data de vencimento e o intervalo do ciclo
     * para uma compra realizada em $purchaseDate (YYYY-MM-DD).
     *
     * Regra:
     * - Compras feitas no dia de fechamento ou após entram no próximo fechamento.
     * - Compras feitas antes do dia de fechamento entram no fechamento do mês da compra.
     * - Se due_day >= closing_day, a fatura vence no mesmo mês do fechamento;
     *   se due_day < closing_day, vence no mês seguinte ao fechamento.
     *
     * @return array{month_reference: string, due_date: string, cycle_start: string, cycle_end: string}
     */
    public static function calculateInvoicePeriod(string $purchaseDate, int $closingDay, int $dueDay): array
    {
        $dt = new DateTimeImmutable($purchaseDate);
        $year = (int) $dt->format('Y');
        $month = (int) $dt->format('n');
        $day = (int) $dt->format('j');

        $daysInPurchaseMonth = (int) $dt->format('t');
        $effectiveClosingDay = min(max(1, $closingDay), $daysInPurchaseMonth);

        $closingBase = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        if ($day >= $effectiveClosingDay) {
            $closingBase = $closingBase->modify('+1 month');
        }

        $dueBase = ($dueDay < $closingDay)
            ? $closingBase->modify('+1 month')
            : $closingBase;

        $monthReference = $dueBase->format('Y-m');
        $range = self::getCycleDateRangeForMonth($monthReference, $closingDay, $dueDay);

        return [
            'month_reference' => $monthReference,
            'due_date' => $range['due_date'],
            'cycle_start' => $range['cycle_start'],
            'cycle_end' => $range['cycle_end'],
        ];
    }

    /**
     * Retorna o intervalo de datas de compras [cycle_start, cycle_end] e a due_date
     * correspondentes a um month_reference (YYYY-MM).
     *
     * @return array{cycle_start: string, cycle_end: string, due_date: string}
     */
    public static function getCycleDateRangeForMonth(string $monthReference, int $closingDay, int $dueDay): array
    {
        $dueBase = new DateTimeImmutable($monthReference . '-01');
        $daysInDueMonth = (int) $dueBase->format('t');
        $effectiveDueDay = min(max(1, $dueDay), $daysInDueMonth);
        $dueDate = $dueBase->format('Y-m-') . sprintf('%02d', $effectiveDueDay);

        $closingBase = ($dueDay < $closingDay)
            ? $dueBase->modify('-1 month')
            : $dueBase;

        $daysInClosingMonth = (int) $closingBase->format('t');
        $effectiveClosingDay = min(max(1, $closingDay), $daysInClosingMonth);
        $closingDate = new DateTimeImmutable($closingBase->format('Y-m-') . sprintf('%02d', $effectiveClosingDay));

        // O último dia de compras da fatura é a véspera do fechamento.
        $cycleEnd = $closingDate->modify('-1 day')->format('Y-m-d');

        $prevClosingBase = $closingBase->modify('-1 month');
        $daysInPrevClosingMonth = (int) $prevClosingBase->format('t');
        $effectivePrevClosingDay = min(max(1, $closingDay), $daysInPrevClosingMonth);
        $cycleStart = $prevClosingBase->format('Y-m-') . sprintf('%02d', $effectivePrevClosingDay);

        return [
            'cycle_start' => $cycleStart,
            'cycle_end' => $cycleEnd,
            'due_date' => $dueDate,
        ];
    }

    /**
     * Garante que exista um registro em credit_card_invoices para a compra informada.
     *
     * @return array<string, mixed>|null
     */
    public static function ensureInvoiceForTransaction(int $userId, int $creditCardId, string $purchaseDate): ?array
    {
        $card = CreditCard::findByIdForUser($creditCardId, $userId);
        if ($card === null) {
            return null;
        }

        $period = self::calculateInvoicePeriod(
            $purchaseDate,
            (int) $card['closing_day'],
            (int) $card['due_day']
        );

        $pdo = Database::getConnection();

        $stmtFind = $pdo->prepare(
            'SELECT id, credit_card_id, user_id, month_reference, due_date, status
             FROM credit_card_invoices
             WHERE credit_card_id = :credit_card_id
               AND user_id = :user_id
               AND month_reference = :month_reference
             LIMIT 1'
        );
        $stmtFind->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
            ':month_reference' => $period['month_reference'],
        ]);

        $existing = $stmtFind->fetch();
        if ($existing !== false) {
            return $existing;
        }

        $stmtInsert = $pdo->prepare(
            'INSERT INTO credit_card_invoices (credit_card_id, user_id, month_reference, due_date, status, created_by)
             VALUES (:credit_card_id, :user_id, :month_reference, :due_date, :status, :created_by)'
        );
        $stmtInsert->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
            ':month_reference' => $period['month_reference'],
            ':due_date' => $period['due_date'],
            ':status' => self::STATUS_OPEN,
            ':created_by' => $userId,
        ]);

        return [
            'id' => (int) $pdo->lastInsertId(),
            'credit_card_id' => $creditCardId,
            'user_id' => $userId,
            'month_reference' => $period['month_reference'],
            'due_date' => $period['due_date'],
            'status' => self::STATUS_OPEN,
        ];
    }

    /**
     * Sincroniza faturas para todas as transações já existentes de um cartão do usuário.
     */
    public static function syncInvoicesForCard(int $userId, int $creditCardId): void
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT DISTINCT date
             FROM transactions
             WHERE user_id = :user_id
               AND credit_card_id = :credit_card_id'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':credit_card_id' => $creditCardId,
        ]);

        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($dates as $date) {
            if (is_string($date) && $date !== '') {
                self::ensureInvoiceForTransaction($userId, $creditCardId, $date);
            }
        }
    }

    /**
     * Lista todas as faturas registradas para um cartão do usuário, com totais calculados.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findInvoicesByCardForUser(int $userId, int $creditCardId): array
    {
        $card = CreditCard::findByIdForUser($creditCardId, $userId);
        if ($card === null) {
            return [];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, credit_card_id, user_id, month_reference, due_date, status, created_at, updated_at
             FROM credit_card_invoices
             WHERE credit_card_id = :credit_card_id
               AND user_id = :user_id
             ORDER BY month_reference DESC'
        );
        $stmt->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
        ]);

        $invoices = $stmt->fetchAll();
        $stmtSum = $pdo->prepare(
            'SELECT COUNT(*) AS items_count, COALESCE(SUM(amount), 0) AS total_amount
             FROM transactions
             WHERE user_id = :user_id
               AND credit_card_id = :credit_card_id
               AND date BETWEEN :cycle_start AND :cycle_end'
        );

        foreach ($invoices as &$invoice) {
            $range = self::getCycleDateRangeForMonth(
                (string) $invoice['month_reference'],
                (int) $card['closing_day'],
                (int) $card['due_day']
            );

            $stmtSum->execute([
                ':user_id' => $userId,
                ':credit_card_id' => $creditCardId,
                ':cycle_start' => $range['cycle_start'],
                ':cycle_end' => $range['cycle_end'],
            ]);
            $summary = $stmtSum->fetch() ?: [];

            $invoice['cycle_start'] = $range['cycle_start'];
            $invoice['cycle_end'] = $range['cycle_end'];
            $invoice['items_count'] = (int) ($summary['items_count'] ?? 0);
            $invoice['total_amount'] = (float) ($summary['total_amount'] ?? 0);
        }
        unset($invoice);

        return $invoices;
    }

    /**
     * Retorna os detalhes completos de uma fatura (cartão, período, status e transações alocadas).
     *
     * @return array<string, mixed>|null
     */
    public static function findOrBuildInvoiceDetail(int $userId, int $creditCardId, string $monthReference): ?array
    {
        $card = CreditCard::findByIdForUser($creditCardId, $userId);
        if ($card === null) {
            return null;
        }

        $range = self::getCycleDateRangeForMonth(
            $monthReference,
            (int) $card['closing_day'],
            (int) $card['due_day']
        );

        $pdo = Database::getConnection();

        $stmtInvoice = $pdo->prepare(
            'SELECT id, credit_card_id, user_id, month_reference, due_date, status
             FROM credit_card_invoices
             WHERE credit_card_id = :credit_card_id
               AND user_id = :user_id
               AND month_reference = :month_reference
             LIMIT 1'
        );
        $stmtInvoice->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
            ':month_reference' => $monthReference,
        ]);
        $invoiceRow = $stmtInvoice->fetch();

        $stmtTx = $pdo->prepare(
            'SELECT
                t.id,
                t.description,
                t.amount,
                t.date,
                t.status,
                t.is_recurring,
                c.name AS category_name,
                c.type AS category_type
             FROM transactions t
             INNER JOIN categories c
                 ON c.id = t.category_id
                AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
               AND t.credit_card_id = :credit_card_id
               AND t.date BETWEEN :cycle_start AND :cycle_end
             ORDER BY t.date DESC, t.id DESC'
        );
        $stmtTx->execute([
            ':user_id' => $userId,
            ':credit_card_id' => $creditCardId,
            ':cycle_start' => $range['cycle_start'],
            ':cycle_end' => $range['cycle_end'],
        ]);
        $transactions = $stmtTx->fetchAll();

        $totalAmount = 0.0;
        foreach ($transactions as $tx) {
            $totalAmount += (float) $tx['amount'];
        }

        return [
            'card' => $card,
            'month_reference' => $monthReference,
            'due_date' => $invoiceRow !== false ? (string) $invoiceRow['due_date'] : $range['due_date'],
            'status' => $invoiceRow !== false ? (string) $invoiceRow['status'] : self::STATUS_OPEN,
            'exists_in_db' => $invoiceRow !== false,
            'cycle_start' => $range['cycle_start'],
            'cycle_end' => $range['cycle_end'],
            'total_amount' => $totalAmount,
            'transactions' => $transactions,
        ];
    }

    /**
     * Atualiza o status de uma fatura (criando o registro caso ainda não exista).
     */
    public static function updateStatusForUser(
        int $userId,
        int $creditCardId,
        string $monthReference,
        string $status
    ): bool {
        $validStatuses = [self::STATUS_OPEN, self::STATUS_CLOSED, self::STATUS_PAID];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        $card = CreditCard::findByIdForUser($creditCardId, $userId);
        if ($card === null) {
            return false;
        }

        $range = self::getCycleDateRangeForMonth(
            $monthReference,
            (int) $card['closing_day'],
            (int) $card['due_day']
        );

        $pdo = Database::getConnection();

        $stmtCheck = $pdo->prepare(
            'SELECT id
             FROM credit_card_invoices
             WHERE credit_card_id = :credit_card_id
               AND user_id = :user_id
               AND month_reference = :month_reference
             LIMIT 1'
        );
        $stmtCheck->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
            ':month_reference' => $monthReference,
        ]);
        $existing = $stmtCheck->fetch();

        if ($existing !== false) {
            $stmtUpdate = $pdo->prepare(
                'UPDATE credit_card_invoices
                 SET status = :status,
                     updated_by = :updated_by
                 WHERE id = :id
                   AND user_id = :user_id'
            );
            $stmtUpdate->execute([
                ':status' => $status,
                ':updated_by' => $userId,
                ':id' => (int) $existing['id'],
                ':user_id' => $userId,
            ]);

            return true;
        }

        $stmtInsert = $pdo->prepare(
            'INSERT INTO credit_card_invoices (credit_card_id, user_id, month_reference, due_date, status, created_by)
             VALUES (:credit_card_id, :user_id, :month_reference, :due_date, :status, :created_by)'
        );
        $stmtInsert->execute([
            ':credit_card_id' => $creditCardId,
            ':user_id' => $userId,
            ':month_reference' => $monthReference,
            ':due_date' => $range['due_date'],
            ':status' => $status,
            ':created_by' => $userId,
        ]);

        return true;
    }
}
