<?php
// public/index.php
// Ponto de entrada único da aplicação MVC.
// Carrega config, inicia sessão e delega a rota ao front controller.

require_once __DIR__ . '/../config/config.php';

// Iniciar sessão segura conforme config
session_name(require __DIR__ . '/../config/config.php')['session']['name'] ?? 'sfp_session';
session_start();

// Front controller simples – redireciona para controlador apropriado
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// Roteamento básico (exemplo)
switch ($uri) {
    case '';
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