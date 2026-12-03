<?php
// app/controllers/DashboardController.php
// Controlador do Painel Principal (protegido por autenticação).

require_once __DIR__ . '/../helpers/Security.php';

class DashboardController
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    private function url(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        return ($this->baseUrl === '' ? '' : $this->baseUrl) . '/' . $cleanPath;
    }

    public function index(): void
    {
        Security::requireAuth($this->url('login'));

        $user = Security::currentUser();
        $baseUrl = $this->baseUrl;
        $viewPath = __DIR__ . '/../views/dashboard.php';

        if (file_exists($viewPath)) {
            require_once $viewPath;
            return;
        }

        // Fallback provisório enquanto a view do Dashboard (Fase 4) ainda não foi criada
        $userName = Security::e($user['name'] ?? 'Usuário');
        $userEmail = Security::e($user['email'] ?? '');
        $logoutUrl = Security::e($this->url('logout'));
        $cssUrl = Security::e($this->url('assets/css/app.css'));
        $csrfField = Security::csrfField();

        echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Principal — Gestão Financeira Pessoal</title>
    <link rel="stylesheet" href="{$cssUrl}">
</head>
<body class="ep-body">
    <main class="ep-auth-shell">
        <section class="ep-card ep-auth-card">
            <div class="ep-badge ep-badge-success" style="margin-bottom: 1rem;">Sessão Ativa</div>
            <h1 class="ep-headline-lg" style="margin-bottom: 0.5rem;">Olá, {$userName}</h1>
            <p class="ep-text-muted" style="margin-bottom: 1.5rem;">
                Autenticação concluída para <strong>{$userEmail}</strong>. O Painel Principal completo será construído na Fase 4.
            </p>
            <form method="POST" action="{$logoutUrl}">
                {$csrfField}
                <button type="submit" class="ep-btn ep-btn-secondary ep-btn-block">Sair da conta</button>
            </form>
        </section>
    </main>
</body>
</html>
HTML;
    }
}
