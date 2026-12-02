<?php
// app/models/Database.php
// Gerenciador centralizado de conexão PDO com o banco de dados MySQL.

class Database
{
    private static ?PDO $connection = null;

    /**
     * Retorna a instância compartilhada de conexão PDO.
     *
     * @param array|null $config Configuração opcional (carrega config/config.php se omitida).
     * @return PDO
     * @throws RuntimeException Quando a configuração está incompleta ou a conexão falha.
     */
    public static function getConnection(?array $config = null): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        if ($config === null) {
            $configPath = __DIR__ . '/../../config/config.php';
            if (!is_file($configPath)) {
                throw new RuntimeException('Arquivo de configuração do banco de dados não encontrado.');
            }
            $config = require $configPath;
        }

        $dbConfig = $config['db'] ?? null;
        if (!is_array($dbConfig) || empty($dbConfig['dsn'])) {
            throw new RuntimeException('Configuração de banco de dados inválida.');
        }

        $dsn = (string) $dbConfig['dsn'];
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');
        $options = is_array($dbConfig['options'] ?? null) ? $dbConfig['options'] : [];

        // Garante opções seguras padrão caso não tenham sido definidas
        $defaultOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdoOptions = $options + $defaultOptions;

        try {
            self::$connection = new PDO($dsn, $username, $password, $pdoOptions);
            return self::$connection;
        } catch (PDOException $e) {
            // Não expõe credenciais ou detalhes sensíveis do banco na mensagem pública
            throw new RuntimeException('Não foi possível estabelecer conexão com o banco de dados.', 0, $e);
        }
    }

    /**
     * Reinicia a conexão em memória (útil para testes ou troca de configuração).
     */
    public static function resetConnection(): void
    {
        self::$connection = null;
    }
}
