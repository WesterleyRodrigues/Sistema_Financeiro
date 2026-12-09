<?php
// app/controllers/AuthController.php
// Controlador responsável por login, registro de conta e logout com sessão segura.

require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Category.php';

class AuthController
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Monta URL relativa à raiz pública da aplicação.
     */
    private function url(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        return ($this->baseUrl === '' ? '' : $this->baseUrl) . '/' . $cleanPath;
    }

    /**
     * Exibe a tela de login.
     */
    public function showLogin(array $errors = [], array $old = []): void
    {
        Security::requireGuest($this->url('dashboard'));

        $baseUrl = $this->baseUrl;
        $flashSuccess = Security::getFlash('success');
        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Processa o formulário de login (POST).
     */
    public function login(): void
    {
        Security::requireGuest($this->url('dashboard'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('login'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'login']);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('login'));
            exit;
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Informe um e-mail válido.';
        }

        if ($password === '') {
            $errors['password'] = 'Informe sua senha.';
        }

        if (!empty($errors)) {
            $this->showLogin($errors, ['email' => $email]);
            return;
        }

        try {
            $user = User::findByEmail($email);

            // Executa password_verify mesmo quando o usuário não existe para mitigar timing attack
            $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
            $hashToVerify = $user !== null ? (string) $user['password_hash'] : $dummyHash;
            $passwordValid = password_verify($password, $hashToVerify);

            if ($user === null || !$passwordValid) {
                Security::logSecurity('login_failed', ['email' => $email]);
                $errors['general'] = 'E-mail ou senha inválidos.';
                $this->showLogin($errors, ['email' => $email]);
                return;
            }

            // Regenera o ID da sessão após login para prevenir session fixation
            session_regenerate_id(true);
            Security::regenerateCsrfToken();

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = (string) $user['name'];
            $_SESSION['user_email'] = (string) $user['email'];
            $_SESSION['last_activity'] = time();

            Security::logSecurity('login_success', ['user_id' => (int) $user['id']]);

            header('Location: ' . $this->url('dashboard'));
            exit;
        } catch (Throwable $e) {
            Security::logError('Erro ao processar login', $e);
            $errors['general'] = 'Não foi possível processar seu login no momento. Tente novamente.';
            $this->showLogin($errors, ['email' => $email]);
        }
    }

    /**
     * Exibe a tela de cadastro de nova conta.
     */
    public function showRegister(array $errors = [], array $old = []): void
    {
        Security::requireGuest($this->url('dashboard'));

        $baseUrl = $this->baseUrl;
        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Processa o formulário de cadastro de nova conta (POST).
     */
    public function register(): void
    {
        Security::requireGuest($this->url('dashboard'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('register'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'register']);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('register'));
            exit;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];

        $nameLength = mb_strlen($name);
        if ($name === '' || $nameLength < 2 || $nameLength > 100) {
            $errors['name'] = 'Informe seu nome completo (entre 2 e 100 caracteres).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Informe um e-mail válido (máximo de 150 caracteres).';
        }

        $passwordLength = mb_strlen($password);
        if ($passwordLength < 8 || $passwordLength > 72) {
            $errors['password'] = 'A senha deve ter entre 8 e 72 caracteres.';
        }

        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'A confirmação de senha não confere.';
        }

        if (!empty($errors)) {
            $this->showRegister($errors, ['name' => $name, 'email' => $email]);
            return;
        }

        try {
            if (User::emailExists($email)) {
                $errors['email'] = 'Já existe uma conta cadastrada com este e-mail.';
                $this->showRegister($errors, ['name' => $name, 'email' => $email]);
                return;
            }

            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $userId = User::create($name, $email, $passwordHash);

            // Cria categorias padrão iniciais para a nova conta
            try {
                Category::seedDefaultCategories($userId);
            } catch (Throwable $seedError) {
                Security::logError('Erro ao criar categorias padrão no registro do usuário', $seedError);
            }

            Security::logSecurity('user_registered', ['user_id' => $userId]);
            Security::setFlash('success', 'Conta criada com sucesso! Faça login para acessar.');

            header('Location: ' . $this->url('login'));
            exit;
        } catch (Throwable $e) {
            Security::logError('Erro ao registrar usuário', $e);
            $errors['general'] = 'Não foi possível criar sua conta no momento. Tente novamente.';
            $this->showRegister($errors, ['name' => $name, 'email' => $email]);
        }
    }

    /**
     * Encerra a sessão do usuário autenticado (POST com CSRF).
     */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url(Security::isAuthenticated() ? 'dashboard' : 'login'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'logout']);
            Security::setFlash('error', 'Requisição inválida para encerrar a sessão.');
            header('Location: ' . $this->url('dashboard'));
            exit;
        }

        $userId = Security::currentUserId();
        Security::destroySession();
        Security::logSecurity('logout', ['user_id' => $userId]);

        session_start();
        Security::setFlash('success', 'Você saiu da sua conta com segurança.');
        header('Location: ' . $this->url('login'));
        exit;
    }
}
