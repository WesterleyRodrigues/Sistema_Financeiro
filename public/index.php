<?php
// public/index.php
// Ponto de entrada único da aplicação MVC.
// Carrega config, inicia sessão segura e delega a rota ao controlador apropriado.

$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers/Security.php';

// Handlers globais de erro/exceção e cabeçalhos HTTP de segurança
Security::registerErrorHandlers((bool) ($config['app']['debug'] ?? false));
Security::sendSecurityHeaders();

// Iniciar sessão segura conforme config
$sessionConfig = $config['session'] ?? [];
$maxLifetime = (int) ($sessionConfig['gc_maxlifetime'] ?? 1800);
ini_set('session.gc_maxlifetime', (string) $maxLifetime);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => (bool) ($sessionConfig['cookie_httponly'] ?? true),
    'samesite' => 'Lax',
]);
session_name((string) ($sessionConfig['name'] ?? 'sfp_session'));
session_start();

// Verifica expiração por inatividade
Security::checkSessionTimeout($maxLifetime);

// Normalização da rota e baseUrl (suporta PHP built-in server, /public e rewrite na raiz)
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = '';

if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
    if (str_starts_with($requestPath, $scriptDir)) {
        $requestPath = substr($requestPath, strlen($scriptDir));
        $baseUrl = $scriptDir;
    } elseif (str_ends_with($scriptDir, '/public')) {
        $rootDir = substr($scriptDir, 0, -strlen('/public'));
        if ($rootDir !== '' && str_starts_with($requestPath, $rootDir)) {
            $requestPath = substr($requestPath, strlen($rootDir));
            $baseUrl = $rootDir;
        }
    }
}

$uri = trim((string) $requestPath, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Middleware centralizado de autenticação para rotas privadas
$publicRoutes = ['login', 'register'];
if (!in_array($uri, $publicRoutes, true)) {
    Security::requireAuth($baseUrl . '/login');
}

// Roteamento principal
switch ($uri) {
    case '':
    case 'index.php':
    case 'dashboard':
        require_once __DIR__ . '/../app/controllers/DashboardController.php';
        $controller = new DashboardController($baseUrl);
        $controller->index();
        break;

    case 'login':
        require_once __DIR__ . '/../app/controllers/AuthController.php';
        $controller = new AuthController($baseUrl);
        if ($method === 'POST') {
            $controller->login();
        } else {
            $controller->showLogin();
        }
        break;

    case 'register':
        require_once __DIR__ . '/../app/controllers/AuthController.php';
        $controller = new AuthController($baseUrl);
        if ($method === 'POST') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
        break;

    case 'logout':
        require_once __DIR__ . '/../app/controllers/AuthController.php';
        $controller = new AuthController($baseUrl);
        $controller->logout();
        break;

    case 'categories':
        require_once __DIR__ . '/../app/controllers/CategoryController.php';
        $controller = new CategoryController($baseUrl);
        $controller->index();
        break;

    case 'categories/create':
        require_once __DIR__ . '/../app/controllers/CategoryController.php';
        $controller = new CategoryController($baseUrl);
        if ($method === 'POST') {
            $controller->store();
        } else {
            $controller->create();
        }
        break;

    case 'categories/edit':
        require_once __DIR__ . '/../app/controllers/CategoryController.php';
        $controller = new CategoryController($baseUrl);
        if ($method === 'POST') {
            $controller->update();
        } else {
            $controller->edit();
        }
        break;

    case 'categories/delete':
        require_once __DIR__ . '/../app/controllers/CategoryController.php';
        $controller = new CategoryController($baseUrl);
        $controller->delete();
        break;

    case 'categories/seed':
        require_once __DIR__ . '/../app/controllers/CategoryController.php';
        $controller = new CategoryController($baseUrl);
        $controller->seedDefaults();
        break;

    case 'cards':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        $controller->index();
        break;

    case 'cards/create':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        if ($method === 'POST') {
            $controller->store();
        } else {
            $controller->create();
        }
        break;

    case 'cards/edit':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        if ($method === 'POST') {
            $controller->update();
        } else {
            $controller->edit();
        }
        break;

    case 'cards/delete':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        $controller->delete();
        break;

    case 'cards/invoices':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        $controller->invoices();
        break;

    case 'cards/invoices/status':
        require_once __DIR__ . '/../app/controllers/CreditCardController.php';
        $controller = new CreditCardController($baseUrl);
        $controller->updateInvoiceStatus();
        break;

    case 'transactions':
        require_once __DIR__ . '/../app/controllers/TransactionController.php';
        $controller = new TransactionController($baseUrl);
        $controller->index();
        break;

    case 'transactions/create':
        require_once __DIR__ . '/../app/controllers/TransactionController.php';
        $controller = new TransactionController($baseUrl);
        if ($method === 'POST') {
            $controller->store();
        } else {
            $controller->create();
        }
        break;

    case 'transactions/edit':
        require_once __DIR__ . '/../app/controllers/TransactionController.php';
        $controller = new TransactionController($baseUrl);
        if ($method === 'POST') {
            $controller->update();
        } else {
            $controller->edit();
        }
        break;

    case 'transactions/toggle-status':
        require_once __DIR__ . '/../app/controllers/TransactionController.php';
        $controller = new TransactionController($baseUrl);
        $controller->toggleStatus();
        break;

    case 'transactions/delete':
        require_once __DIR__ . '/../app/controllers/TransactionController.php';
        $controller = new TransactionController($baseUrl);
        $controller->delete();
        break;

    default:
        http_response_code(404);
        echo 'Página não encontrada';
        break;
}
