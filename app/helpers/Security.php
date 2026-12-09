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
            session_regenerate_id(true);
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

    /**
     * Normaliza e valida um valor monetário positivo compatível com DECIMAL(10,2).
     */
    public static function parseMoneyAmount(string $raw): ?float
    {
        $clean = trim(str_replace(['R$', 'r$', ' ', "\xc2\xa0"], '', $raw));
        if ($clean === '' || str_starts_with($clean, '-')) {
            return null;
        }

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            if (substr_count($clean, ',') !== 1) {
                return null;
            }
            $clean = str_replace(',', '.', $clean);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
            $clean = str_replace('.', '', $clean);
        }

        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $clean)) {
            return null;
        }

        $value = (float) $clean;
        if ($value <= 0 || $value > 99999999.99) {
            return null;
        }

        return $value;
    }

    /**
     * Envia cabeçalhos HTTP de segurança e controle de cache para páginas dinâmicas.
     */
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; "
            . "form-action 'self'; "
            . "frame-ancestors 'none'; "
            . "base-uri 'self'"
        );
    }

    /**
     * Registra handlers globais de erros, exceções e desligamento fatal.
     */
    public static function registerErrorHandlers(bool $displayErrors = false): void
    {
        ini_set('display_errors', $displayErrors ? '1' : '0');
        error_reporting(E_ALL);

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $exception) use ($displayErrors): void {
            self::logError('Exceção não tratada', $exception);
            self::renderGenericErrorPage(500, $displayErrors ? $exception->getMessage() : null);
        });

        register_shutdown_function(static function () use ($displayErrors): void {
            $error = error_get_last();
            if ($error === null) {
                return;
            }

            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
            if (!in_array($error['type'], $fatalTypes, true)) {
                return;
            }

            $exception = new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
            self::logError('Erro fatal', $exception);
            self::renderGenericErrorPage(500, $displayErrors ? $error['message'] : null);
        });
    }

    /**
     * Renderiza uma página de erro genérica e segura sem expor detalhes internos.
     */
    public static function renderGenericErrorPage(int $statusCode = 500, ?string $debugMessage = null): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $safeDetail = $debugMessage !== null
            ? '<p style="margin-top:12px;font-size:13px;color:#64748B;">Detalhe (debug): ' . self::e($debugMessage) . '</p>'
            : '';

        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Erro interno - Gestão Financeira Pessoal</title></head>'
            . '<body style="margin:0;background:#F8FAFC;font-family:Inter,system-ui,sans-serif;color:#0F172A;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">'
            . '<div style="max-width:460px;width:100%;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;padding:32px;text-align:center;box-shadow:0 1px 3px rgba(15,23,42,0.04);">'
            . '<h1 style="margin:0 0 8px;font-size:20px;font-weight:600;">Ocorreu um erro inesperado</h1>'
            . '<p style="margin:0;font-size:14px;color:#475569;line-height:1.5;">Não foi possível processar sua solicitação no momento. Tente novamente em instantes.</p>'
            . $safeDetail
            . '</div></body></html>';
    }
}
