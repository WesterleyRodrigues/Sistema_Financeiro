<?php
// app/models/CreditCard.php
// Modelo responsável pela gestão de cartões de crédito com isolamento por usuário.

require_once __DIR__ . '/Database.php';

class CreditCard
{
    /**
     * Lista todos os cartões do usuário com contagem de transações vinculadas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findAllByUser(int $userId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT
                cc.id,
                cc.user_id,
                cc.name,
                cc.limit_amount,
                cc.closing_day,
                cc.due_day,
                cc.created_at,
                cc.updated_at,
                COUNT(DISTINCT t.id) AS transactions_count,
                COALESCE(SUM(CASE WHEN t.status = "pending" THEN t.amount ELSE 0 END), 0) AS pending_amount
             FROM credit_cards cc
             LEFT JOIN transactions t
                 ON t.credit_card_id = cc.id
                AND t.user_id = cc.user_id
             WHERE cc.user_id = :user_id
             GROUP BY cc.id, cc.user_id, cc.name, cc.limit_amount, cc.closing_day, cc.due_day, cc.created_at, cc.updated_at
             ORDER BY cc.name ASC'
        );
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Busca um cartão específico pertencente ao usuário.
     *
     * @return array<string, mixed>|null
     */
    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT
                cc.id,
                cc.user_id,
                cc.name,
                cc.limit_amount,
                cc.closing_day,
                cc.due_day,
                cc.created_at,
                cc.updated_at,
                COUNT(t.id) AS transactions_count
             FROM credit_cards cc
             LEFT JOIN transactions t
                 ON t.credit_card_id = cc.id
                AND t.user_id = cc.user_id
             WHERE cc.id = :id
               AND cc.user_id = :user_id
             GROUP BY cc.id, cc.user_id, cc.name, cc.limit_amount, cc.closing_day, cc.due_day, cc.created_at, cc.updated_at
             LIMIT 1'
        );
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId,
        ]);

        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Verifica se já existe cartão com o mesmo nome para o usuário.
     */
    public static function existsNameForUser(int $userId, string $name, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT id
                FROM credit_cards
                WHERE user_id = :user_id
                  AND LOWER(name) = LOWER(:name)';

        $params = [
            ':user_id' => $userId,
            ':name' => trim($name),
        ];

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch() !== false;
    }

    /**
     * Cria um novo cartão de crédito para o usuário.
     */
    public static function create(
        int $userId,
        string $name,
        float $limitAmount,
        int $closingDay,
        int $dueDay
    ): int {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'INSERT INTO credit_cards (user_id, name, limit_amount, closing_day, due_day, created_by)
             VALUES (:user_id, :name, :limit_amount, :closing_day, :due_day, :created_by)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':name' => trim($name),
            ':limit_amount' => number_format($limitAmount, 2, '.', ''),
            ':closing_day' => $closingDay,
            ':due_day' => $dueDay,
            ':created_by' => $userId,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Atualiza um cartão de crédito pertencente ao usuário.
     */
    public static function update(
        int $id,
        int $userId,
        string $name,
        float $limitAmount,
        int $closingDay,
        int $dueDay
    ): bool {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'UPDATE credit_cards
             SET name = :name,
                 limit_amount = :limit_amount,
                 closing_day = :closing_day,
                 due_day = :due_day,
                 updated_by = :updated_by
             WHERE id = :id
               AND user_id = :user_id'
        );

        $stmt->execute([
            ':name' => trim($name),
            ':limit_amount' => number_format($limitAmount, 2, '.', ''),
            ':closing_day' => $closingDay,
            ':due_day' => $dueDay,
            ':updated_by' => $userId,
            ':id' => $id,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Verifica se o cartão possui transações vinculadas.
     */
    public static function hasLinkedTransactions(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT 1
             FROM transactions
             WHERE credit_card_id = :credit_card_id
               AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            ':credit_card_id' => $id,
            ':user_id' => $userId,
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * Exclui fisicamente (hard delete) um cartão sem transações vinculadas.
     * Remove eventuais registros de faturas vazias antes da exclusão do cartão.
     */
    public static function deleteForUser(int $id, int $userId): bool
    {
        if (self::hasLinkedTransactions($id, $userId)) {
            return false;
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $stmtInvoices = $pdo->prepare(
                'DELETE FROM credit_card_invoices
                 WHERE credit_card_id = :credit_card_id
                   AND user_id = :user_id'
            );
            $stmtInvoices->execute([
                ':credit_card_id' => $id,
                ':user_id' => $userId,
            ]);

            $stmtCard = $pdo->prepare(
                'DELETE FROM credit_cards
                 WHERE id = :id
                   AND user_id = :user_id'
            );
            $stmtCard->execute([
                ':id' => $id,
                ':user_id' => $userId,
            ]);

            $deleted = $stmtCard->rowCount() > 0;
            $pdo->commit();

            return $deleted;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
