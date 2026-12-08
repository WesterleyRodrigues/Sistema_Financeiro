<?php
// app/models/CreditCard.php
// Model responsável pelo CRUD de cartões de crédito com isolamento estrito por usuário.

require_once __DIR__ . '/Database.php';

class CreditCard
{
    public static function findAllByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, user_id, name, limit_amount, closing_day, due_day, created_at, updated_at
             FROM credit_cards
             WHERE user_id = :user_id
             ORDER BY name ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, user_id, name, limit_amount, closing_day, due_day, created_at, updated_at
             FROM credit_cards
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function existsNameForUser(int $userId, string $name, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT COUNT(*) FROM credit_cards WHERE user_id = :user_id AND LOWER(name) = LOWER(:name)';
        $params = [
            'user_id' => $userId,
            'name' => trim($name),
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(int $userId, array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO credit_cards (user_id, name, limit_amount, closing_day, due_day, created_at, created_by)
             VALUES (:user_id, :name, :limit_amount, :closing_day, :due_day, NOW(), :created_by)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => trim((string) $data['name']),
            'limit_amount' => number_format((float) $data['limit_amount'], 2, '.', ''),
            'closing_day' => (int) $data['closing_day'],
            'due_day' => (int) $data['due_day'],
            'created_by' => $userId,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $userId, array $data): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE credit_cards
             SET name = :name,
                 limit_amount = :limit_amount,
                 closing_day = :closing_day,
                 due_day = :due_day,
                 updated_at = NOW(),
                 updated_by = :updated_by
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => trim((string) $data['name']),
            'limit_amount' => number_format((float) $data['limit_amount'], 2, '.', ''),
            'closing_day' => (int) $data['closing_day'],
            'due_day' => (int) $data['due_day'],
            'updated_by' => $userId,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function hasLinkedRecords(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();

        $stmtTx = $pdo->prepare(
            'SELECT COUNT(*) FROM transactions WHERE credit_card_id = :card_id AND user_id = :user_id'
        );
        $stmtTx->execute(['card_id' => $id, 'user_id' => $userId]);
        if ((int) $stmtTx->fetchColumn() > 0) {
            return true;
        }

        $stmtInv = $pdo->prepare(
            'SELECT COUNT(*) FROM credit_card_invoices WHERE credit_card_id = :card_id AND user_id = :user_id'
        );
        $stmtInv->execute(['card_id' => $id, 'user_id' => $userId]);
        return (int) $stmtInv->fetchColumn() > 0;
    }

    public static function deleteForUser(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'DELETE FROM credit_cards WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }
}
