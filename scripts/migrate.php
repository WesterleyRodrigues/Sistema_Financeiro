<?php
// scripts/migrate.php
// Executor CLI de migrations versionadas para o banco de dados MySQL.
// Uso: php scripts/migrate.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acesso negado.');
}

require_once __DIR__ . '/../app/models/Database.php';

$migrationsDir = __DIR__ . '/../database/migrations';

if (!is_dir($migrationsDir)) {
    fwrite(STDERR, "Diretório de migrations não encontrado: {$migrationsDir}\n");
    exit(1);
}

try {
    $pdo = Database::getConnection();

    // Cria a tabela de controle de migrations, se ainda não existir
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT uq_migrations_name UNIQUE (migration)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Busca migrations já aplicadas
    $stmt = $pdo->query('SELECT migration FROM migrations');
    $applied = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $appliedMap = array_flip($applied);

    // Lista arquivos .sql em ordem alfabética/numérica
    $files = glob($migrationsDir . '/*.sql');
    if ($files === false || count($files) === 0) {
        echo "Nenhum arquivo de migration encontrado.\n";
        exit(0);
    }

    sort($files, SORT_STRING);

    $executedCount = 0;
    $insertStmt = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');

    foreach ($files as $filePath) {
        $fileName = basename($filePath);

        if (isset($appliedMap[$fileName])) {
            echo "[IGNORADA] {$fileName} (já aplicada)\n";
            continue;
        }

        $sql = file_get_contents($filePath);
        if ($sql === false || trim($sql) === '') {
            fwrite(STDERR, "[ERRO] Arquivo de migration vazio ou ilegível: {$fileName}\n");
            exit(1);
        }

        $pdo->exec($sql);
        $insertStmt->execute([':migration' => $fileName]);

        echo "[APLICADA] {$fileName}\n";
        $executedCount++;
    }

    echo "Concluído. Total de migrations aplicadas nesta execução: {$executedCount}\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Falha ao executar migrations: " . $e->getMessage() . "\n");
    exit(1);
}
