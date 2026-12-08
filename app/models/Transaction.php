<?php
// app/models/Transaction.php
// Modelo responsável pelo CRUD, filtros, paginação e recorrência mensal de transações.

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CreditCardInvoice.php';

class Transaction
{
    public const PER_PAGE = 20;

    /**
     * Lista transações paginadas do usuário para o mês/ano e filtros informados.
     */
    public static function findPaginatedByUser(
        int $userId,
        string $yearMonth,
        string $status = 'all',
        int $categoryId = 0,
        int $page = 1,
        int $perPage = self::PER_PAGE
    ): array {
        $pdo = Database::getConnection();
        $firstDay = $yearMonth . '-01';
        $lastDay = date('Y-m-t', strtotime($firstDay));

        $where = ['t.user_id = :user_id', 't.date BETWEEN :start_date AND :end_date'];
        $params = [
            'user_id' => $userId,
            'start_date' => $firstDay,
            'end_date' => $lastDay,
        ];

        if (in_array($status, ['pending', 'paid'], true)) {
            $where[] = 't.status = :status';
            $params['status'] = $status;
        }

        if ($categoryId > 0) {
            $where[] = 't.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $whereSql = implode(' AND ', $where);

        // Total de registros para paginação
        $countSql = "SELECT COUNT(*) FROM transactions t WHERE {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT
                    t.id,
                    t.user_id,
                    t.category_id,
                    t.credit_card_id,
                    t.amount,
                    t.description,
                    t.date,
                    t.status,
                    t.is_recurring,
                    t.created_at,
                    t.updated_at,
                    c.name AS category_name,
                    c.type AS category_type,
                    cc.name AS credit_card_name
                FROM transactions t
                INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
                LEFT JOIN credit_cards cc ON cc.id = t.credit_card_id AND cc.user_id = t.user_id
                WHERE {$whereSql}
                ORDER BY t.date DESC, t.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Calcula totais do mês para exibição resumida na tela de transações.
     */
    public static function getMonthlyTotalsForUser(int $userId, string $yearMonth): array
    {
        $pdo = Database::getConnection();
        $firstDay = $yearMonth . '-01';
        $lastDay = date('Y-m-t', strtotime($firstDay));

        $stmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN c.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN c.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
                COALESCE(SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count
             FROM transactions t
             INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id AND t.date BETWEEN :start_date AND :end_date"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $firstDay,
            'end_date' => $lastDay,
        ]);

        $row = $stmt->fetch() ?: [];
        $income = (float) ($row['total_income'] ?? 0);
        $expense = (float) ($row['total_expense'] ?? 0);

        return [
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'pending_count' => (int) ($row['pending_count'] ?? 0),
        ];
    }

    /**
     * Busca uma transação específica garantindo isolamento por usuário.
     */
    public static function findByIdForUser(int $transactionId, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT t.*, c.type AS category_type, c.name AS category_name
             FROM transactions t
             INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.id = :id AND t.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $transactionId,
            'user_id' => $userId,
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cria uma nova transação e, se vinculada a cartão, garante a fatura correspondente.
     */
    public static function create(int $userId, array $data): int
    {
        $pdo = Database::getConnection();
        $creditCardId = !empty($data['credit_card_id']) ? (int) $data['credit_card_id'] : null;

        $stmt = $pdo->prepare(
            'INSERT INTO transactions (
                user_id, category_id, credit_card_id, amount, description, date, status, is_recurring, created_at, created_by
             ) VALUES (
                :user_id, :category_id, :credit_card_id, :amount, :description, :date, :status, :is_recurring, NOW(), :created_by
             )'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => (int) $data['category_id'],
            'credit_card_id' => $creditCardId,
            'amount' => number_format((float) $data['amount'], 2, '.', ''),
            'description' => $data['description'],
            'date' => $data['date'],
            'status' => $data['status'],
            'is_recurring' => !empty($data['is_recurring']) ? 1 : 0,
            'created_by' => $userId,
        ]);

        $newId = (int) $pdo->lastInsertId();

        if ($creditCardId !== null) {
            CreditCardInvoice::findOrCreateForPurchase($userId, $creditCardId, $data['date']);
        }

        return $newId;
    }

    /**
     * Atualiza uma transação existente do usuário.
     */
    public static function updateForUser(int $transactionId, int $userId, array $data): bool
    {
        $pdo = Database::getConnection();
        $creditCardId = !empty($data['credit_card_id']) ? (int) $data['credit_card_id'] : null;

        $stmt = $pdo->prepare(
            'UPDATE transactions
             SET category_id = :category_id,
                 credit_card_id = :credit_card_id,
                 amount = :amount,
                 description = :description,
                 date = :date,
                 status = :status,
                 is_recurring = :is_recurring,
                 updated_at = NOW(),
                 updated_by = :updated_by
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'category_id' => (int) $data['category_id'],
            'credit_card_id' => $creditCardId,
            'amount' => number_format((float) $data['amount'], 2, '.', ''),
            'description' => $data['description'],
            'date' => $data['date'],
            'status' => $data['status'],
            'is_recurring' => !empty($data['is_recurring']) ? 1 : 0,
            'updated_by' => $userId,
            'id' => $transactionId,
            'user_id' => $userId,
        ]);

        if ($creditCardId !== null) {
            CreditCardInvoice::findOrCreateForPurchase($userId, $creditCardId, $data['date']);
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Remove ocorrências recorrentes equivalentes em outros meses quando a recorrência é desmarcada.
     */
    public static function removeOtherRecurringOccurrences(
        int $userId,
        int $excludeId,
        int $categoryId,
        string $description,
        float $amount
    ): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'DELETE FROM transactions
             WHERE user_id = :user_id
               AND id != :exclude_id
               AND category_id = :category_id
               AND description = :description
               AND amount = :amount
               AND is_recurring = 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'exclude_id' => $excludeId,
            'category_id' => $categoryId,
            'description' => $description,
            'amount' => number_format($amount, 2, '.', ''),
        ]);

        return $stmt->rowCount();
    }

    /**
     * Alterna o status entre 'pending' e 'paid'.
     */
    public static function toggleStatusForUser(int $transactionId, int $userId): ?string
    {
        $existing = self::findByIdForUser($transactionId, $userId);
        if (!$existing) {
            return null;
        }

        $newStatus = $existing['status'] === 'paid' ? 'pending' : 'paid';
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transactions
             SET status = :status, updated_at = NOW(), updated_by = :updated_by
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'status' => $newStatus,
            'updated_by' => $userId,
            'id' => $transactionId,
            'user_id' => $userId,
        ]);

        return $newStatus;
    }

    /**
     * Exclui fisicamente (hard delete) uma transação do usuário.
     */
    public static function deleteForUser(int $transactionId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'DELETE FROM transactions WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $transactionId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Gera automaticamente lançamentos recorrentes no mês alvo com base em ocorrências anteriores.
     * Evita duplicatas verificando se já existe lançamento recorrente equivalente no mês alvo.
     */
    public static function generateRecurringForMonth(int $userId, string $targetYearMonth): int
    {
        $pdo = Database::getConnection();
        $targetStart = $targetYearMonth . '-01';
        $targetEnd = date('Y-m-t', strtotime($targetStart));

        // Busca os lançamentos recorrentes mais recentes anteriores ao mês alvo
        $stmt = $pdo->prepare(
            'SELECT t.category_id, t.credit_card_id, t.amount, t.description, DAY(t.date) AS day_of_month
             FROM transactions t
             WHERE t.user_id = :user_id
               AND t.is_recurring = 1
               AND t.date < :target_start
             ORDER BY t.date DESC, t.id DESC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'target_start' => $targetStart,
        ]);
        $candidates = $stmt->fetchAll();

        if (empty($candidates)) {
            return 0;
        }

        $checkStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM transactions
             WHERE user_id = :user_id
               AND category_id = :category_id
               AND description = :description
               AND amount = :amount
               AND is_recurring = 1
               AND date BETWEEN :target_start AND :target_end'
        );

        $seenKeys = [];
        $createdCount = 0;

        foreach ($candidates as $item) {
            $dedupeKey = $item['category_id'] . '|' . $item['description'] . '|' . $item['amount'];
            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }
            $seenKeys[$dedupeKey] = true;

            $checkStmt->execute([
                'user_id' => $userId,
                'category_id' => (int) $item['category_id'],
                'description' => $item['description'],
                'amount' => $item['amount'],
                'target_start' => $targetStart,
                'target_end' => $targetEnd,
            ]);

            if ((int) $checkStmt->fetchColumn() > 0) {
                continue;
            }

            $targetDate = self::buildRecurringDate($targetYearMonth, (int) $item['day_of_month']);
            self::create($userId, [
                'category_id' => (int) $item['category_id'],
                'credit_card_id' => $item['credit_card_id'] !== null ? (int) $item['credit_card_id'] : null,
                'amount' => (float) $item['amount'],
                'description' => $item['description'],
                'date' => $targetDate,
                'status' => 'pending',
                'is_recurring' => 1,
            ]);
            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Calcula a data válida no mês alvo respeitando meses com menos dias (ex: 31 -> 28/29 em fev).
     */
    public static function buildRecurringDate(string $targetYearMonth, int $dayOfMonth): string
    {
        $daysInMonth = (int) date('t', strtotime($targetYearMonth . '-01'));
        $safeDay = max(1, min($dayOfMonth, $daysInMonth));
        return sprintf('%s-%02d', $targetYearMonth, $safeDay);
    }
}
