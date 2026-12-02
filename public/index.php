<?php
// public/index.php
// Ponto de entrada único da aplicação MVC.
// Carrega config, inicia sessão e delega a rota ao front controller.

$config = require __DIR__ . '/../config/config.php';

// Iniciar sessão segura conforme config
$sessionConfig = $config['session'] ?? [];
ini_set('session.gc_maxlifetime', (string) ($sessionConfig['gc_maxlifetime'] ?? 1800));
session_set_cookie_params([
    'httponly' => (bool) ($sessionConfig['cookie_httponly'] ?? true),
    'samesite' => 'Lax',
]);
session_name($sessionConfig['name'] ?? 'sfp_session');
session_start();

// Front controller simples – redireciona para controlador apropriado
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($requestPath, $scriptDir)) {
    $requestPath = substr($requestPath, strlen($scriptDir));
}
$uri = trim($requestPath, '/');

// Roteamento básico (exemplo)
switch ($uri) {
    case '':
    case 'index.php':
    case 'dashboard':
        require_once __DIR__ . '/../app/controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;
    default:
        http_response_code(404);
        echo "Página não encontrada";
        break;
}
?>