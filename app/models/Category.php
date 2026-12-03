<?php
// app/models/Category.php
// Modelo responsável pela gestão de categorias financeiras com isolamento por usuário.

require_once __DIR__ . '/Database.php';

class Category
{
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    /**
     * Lista as categorias do usuário com a quantidade de transações vinculadas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findAllByUser(int $userId, ?string $type = null): array
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT
                    c.id,
                    c.user_id,
                    c.name,
                    c.type,
                    c.created_at,
                    c.updated_at,
                    COUNT(t.id) AS transactions_count
                FROM categories c
                LEFT JOIN transactions t
                    ON t.category_id = c.id
                   AND t.user_id = c.user_id
                WHERE c.user_id = :user_id';

        $params = [':user_id' => $userId];

        if ($type === self::TYPE_INCOME || $type === self::TYPE_EXPENSE) {
            $sql .= ' AND c.type = :type';
            $params[':type'] = $type;
        }

        $sql .= ' GROUP BY c.id, c.user_id, c.name, c.type, c.created_at, c.updated_at
                  ORDER BY c.type ASC, c.name ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Retorna os totais de categorias do usuário por tipo.
     *
     * @return array{total: int, income: int, expense: int}
     */
    public static function countByTypeForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN type = :income THEN 1 ELSE 0 END), 0) AS income_count,
                COALESCE(SUM(CASE WHEN type = :expense THEN 1 ELSE 0 END), 0) AS expense_count
             FROM categories
             WHERE user_id = :user_id'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':income' => self::TYPE_INCOME,
            ':expense' => self::TYPE_EXPENSE,
        ]);

        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'income' => (int) ($row['income_count'] ?? 0),
            'expense' => (int) ($row['expense_count'] ?? 0),
        ];
    }

    /**
     * Busca uma categoria específica pertencente ao usuário.
     *
     * @return array<string, mixed>|null
     */
    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT
                c.id,
                c.user_id,
                c.name,
                c.type,
                c.created_at,
                c.updated_at,
                COUNT(t.id) AS transactions_count
             FROM categories c
             LEFT JOIN transactions t
                 ON t.category_id = c.id
                AND t.user_id = c.user_id
             WHERE c.id = :id
               AND c.user_id = :user_id
             GROUP BY c.id, c.user_id, c.name, c.type, c.created_at, c.updated_at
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
     * Verifica se já existe categoria com o mesmo nome e tipo para o usuário.
     */
    public static function existsNameForUser(int $userId, string $name, string $type, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT 1 FROM categories
                WHERE user_id = :user_id
                  AND LOWER(name) = LOWER(:name)
                  AND type = :type';
        $params = [
            ':user_id' => $userId,
            ':name' => $name,
            ':type' => $type,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Cria uma nova categoria para o usuário autenticado.
     */
    public static function create(int $userId, string $name, string $type): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO categories (user_id, name, type, created_at, created_by)
             VALUES (:user_id, :name, :type, NOW(), :created_by)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':name' => $name,
            ':type' => $type,
            ':created_by' => $userId,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Atualiza uma categoria pertencente ao usuário autenticado.
     */
    public static function update(int $id, int $userId, string $name, string $type): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE categories
             SET name = :name,
                 type = :type,
                 updated_at = NOW(),
                 updated_by = :updated_by
             WHERE id = :id
               AND user_id = :user_id'
        );
        $stmt->execute([
            ':name' => $name,
            ':type' => $type,
            ':updated_by' => $userId,
            ':id' => $id,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Verifica se a categoria possui transações vinculadas (regra de integridade).
     */
    public static function hasLinkedTransactions(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM transactions
             WHERE category_id = :category_id
               AND user_id = :user_id'
        );
        $stmt->execute([
            ':category_id' => $id,
            ':user_id' => $userId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Exclui fisicamente (hard delete) uma categoria sem transações vinculadas.
     */
    public static function deleteForUser(int $id, int $userId): bool
    {
        if (self::hasLinkedTransactions($id, $userId)) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'DELETE FROM categories
             WHERE id = :id
               AND user_id = :user_id'
        );
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Cria a lista padrão inicial de categorias para o usuário, evitando duplicidades.
     */
    public static function seedDefaultCategories(int $userId): int
    {
        $defaults = [
            ['name' => 'Salário', 'type' => self::TYPE_INCOME],
            ['name' => 'Freelance', 'type' => self::TYPE_INCOME],
            ['name' => 'Investimentos', 'type' => self::TYPE_INCOME],
            ['name' => 'Outros Ganhos', 'type' => self::TYPE_INCOME],
            ['name' => 'Alimentação', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Moradia', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Transporte', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Saúde', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Educação', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Lazer', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Contas e Serviços', 'type' => self::TYPE_EXPENSE],
            ['name' => 'Outros Gastos', 'type' => self::TYPE_EXPENSE],
        ];

        $inserted = 0;
        foreach ($defaults as $item) {
            if (!self::existsNameForUser($userId, $item['name'], $item['type'])) {
                self::create($userId, $item['name'], $item['type']);
                $inserted++;
            }
        }

        return $inserted;
    }
}
