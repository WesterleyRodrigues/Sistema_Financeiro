<?php
// config/config.example.php
// Modelo de configuração técnica do projeto (sem credenciais reais).
// Copie para config/config.php e preencha com as credenciais do ambiente.

return [
    // Conexão ao banco de dados MySQL (usar PDO)
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=financeiro;charset=utf8mb4',
        'username' => 'seu_usuario',
        'password' => 'sua_senha',
        // Opções PDO recomendadas
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],
    // Sessão
    'session' => [
        'name' => 'sfp_session',
        'cookie_httponly' => true,
        'gc_maxlifetime' => 1800,
    ],
    // Outras configurações globais podem ser adicionadas aqui
];
