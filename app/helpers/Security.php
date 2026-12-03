<?php
// app/helpers/Security.php
// Utilitários centralizados de segurança: XSS, CSRF, sessão, autenticação e logs.

class Security
{
    /**
     * Escapa saída HTML para prevenir XSS.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Retorna ou gera o token CSRF da sessão atual.
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Retorna o campo input hidden com o token CSRF.
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    /**
     * Valida o token CSRF recebido em requisições POST.
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Regenera o token CSRF após eventos críticos como login.
     */
    public static function regenerateCsrfToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /**
     * Verifica se há usuário autenticado na sessão.
     */
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']) && is_int($_SESSION['user_id']);
    }

    /**
     * Retorna o ID do usuário autenticado ou null.
     */
    public static function currentUserId(): ?int
    {
        return self::isAuthenticated() ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Retorna os dados básicos do usuário armazenados na sessão.
     */
    public static function currentUser(): ?array
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        return [
            'id' => (int) $_SESSION['user_id'],
            'name' => (string) ($_SESSION['user_name'] ?? ''),
            'email' => (string) ($_SESSION['user_email'] ?? ''),
        ];
    }

    /**
     * Valida tempo de inatividade da sessão e renova timestamp se ativa.
     */
    public static function checkSessionTimeout(int $maxLifetime): void
    {
        if (!self::isAuthenticated()) {
            return;
        }

        $now = time();
        $lastActivity = (int) ($_SESSION['last_activity'] ?? $now);

        if (($now - $lastActivity) > $maxLifetime) {
            self::logSecurity('session_expired', ['user_id' => $_SESSION['user_id'] ?? null]);
            self::destroySession();
            session_start();
            self::setFlash('error', 'Sua sessão expirou por inatividade. Faça login novamente.');
            return;
        }

        $_SESSION['last_activity'] = $now;
    }

    /**
     * Exige usuário autenticado; caso contrário registra e redireciona para o login.
     */
    public static function requireAuth(string $loginUrl): void
    {
        if (!self::isAuthenticated()) {
            self::logSecurity('unauthorized_access', [
                'uri' => $_SERVER['REQUEST_URI'] ?? '',
            ]);
            self::setFlash('error', 'Faça login para acessar esta página.');
            header('Location: ' . $loginUrl);
            exit;
        }
    }

    /**
     * Redireciona usuários já autenticados para o painel principal.
     */
    public static function requireGuest(string $dashboardUrl): void
    {
        if (self::isAuthenticated()) {
            header('Location: ' . $dashboardUrl);
            exit;
        }
    }

    /**
     * Encerra completamente a sessão atual e invalida o cookie de sessão.
     */
    public static function destroySession(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Define uma mensagem flash na sessão.
     */
    public static function setFlash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    /**
     * Obtém e remove uma mensagem flash da sessão.
     */
    public static function getFlash(string $key): ?string
    {
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }

        $message = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $message;
    }

    /**
     * Registra evento de segurança em logs/security.log (fora da pasta pública).
     */
    public static function logSecurity(string $event, array $context = []): void
    {
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'context' => $context,
        ];

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($logDir . '/security.log', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registra erro interno em logs/error.log (fora da pasta pública).
     */
    public static function logError(string $message, ?Throwable $exception = null): void
    {
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $details = $exception ? ' | ' . $exception->getMessage() . ' em ' . $exception->getFile() . ':' . $exception->getLine() : '';
        $line = sprintf("[%s] %s%s%s", date('Y-m-d H:i:s'), $message, $details, PHP_EOL);
        @file_put_contents($logDir . '/error.log', $line, FILE_APPEND | LOCK_EX);
    }
}
