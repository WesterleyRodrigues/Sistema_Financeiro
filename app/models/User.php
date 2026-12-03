<?php
// app/models/User.php
// Model responsável pelo acesso e persistência de dados da entidade users.

require_once __DIR__ . '/Database.php';

class User
{
    /**
     * Busca um usuário pelo e-mail (inclui password_hash para verificação no login).
     */
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, created_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Busca um usuário pelo ID (sem expor password_hash).
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, name, email, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Verifica se já existe usuário cadastrado com o e-mail informado.
     */
    public static function emailExists(string $email): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Cria um novo usuário no banco de dados e retorna o ID inserido.
     */
    public static function create(string $name, string $email, string $passwordHash, ?int $createdBy = null): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, created_at, created_by)
             VALUES (:name, :email, :password_hash, NOW(), :created_by)'
        );
        $stmt->execute([
            'name' => trim($name),
            'email' => mb_strtolower(trim($email)),
            'password_hash' => $passwordHash,
            'created_by' => $createdBy,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
