<?php
// app/controllers/CreditCardController.php
// Controlador responsável pelo CRUD de cartões de crédito e visualização de faturas.

require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../models/CreditCard.php';
require_once __DIR__ . '/../models/CreditCardInvoice.php';

class CreditCardController
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = $baseUrl;
    }

    public function index(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();
        $userId = (int) $user['id'];

        $cards = [];
        $error = null;
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        try {
            $cards = CreditCard::findAllByUser($userId);
            foreach ($cards as &$card) {
                $card['has_links'] = CreditCard::hasLinkedRecords((int) $card['id'], $userId);
            }
            unset($card);
        } catch (Throwable $e) {
            Security::logError('Erro ao listar cartões de crédito', $e);
            $error = 'Não foi possível carregar os cartões de crédito no momento.';
        }

        $baseUrl = $this->baseUrl;
        $activeNav = 'cards';
        require __DIR__ . '/../views/cards/index.php';
    }

    public function create(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();

        $card = [
            'id' => null,
            'name' => '',
            'limit_amount' => '',
            'closing_day' => '10',
            'due_day' => '17',
        ];
        $errors = [];
        $isEdit = false;
        $baseUrl = $this->baseUrl;
        $activeNav = 'cards';

        require __DIR__ . '/../views/cards/form.php';
    }

    public function store(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/cards');
        }

        $user = Security::currentUser();
        $userId = (int) $user['id'];

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha CSRF ao criar cartão de crédito.', ['user_id' => $userId]);
            $_SESSION['flash_error'] = 'Sessão expirada ou requisição inválida. Tente novamente.';
            $this->redirect('/cards');
        }

        $input = $this->sanitizeCardInput($_POST);
        $errors = $this->validateCardInput($input, $userId);

        if (!empty($errors)) {
            $card = array_merge(['id' => null], $input);
            $isEdit = false;
            $baseUrl = $this->baseUrl;
            $activeNav = 'cards';
            require __DIR__ . '/../views/cards/form.php';
            return;
        }

        try {
            CreditCard::create($userId, $input);
            $_SESSION['flash_success'] = 'Cartão de crédito cadastrado com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao criar cartão de crédito', $e);
            $_SESSION['flash_error'] = 'Não foi possível cadastrar o cartão. Tente novamente.';
        }

        $this->redirect('/cards');
    }

    public function edit(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();
        $userId = (int) $user['id'];
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

        $card = $id > 0 ? CreditCard::findByIdForUser($id, $userId) : null;
        if (!$card) {
            $_SESSION['flash_error'] = 'Cartão de crédito não encontrado.';
            $this->redirect('/cards');
        }

        $errors = [];
        $isEdit = true;
        $baseUrl = $this->baseUrl;
        $activeNav = 'cards';

        require __DIR__ . '/../views/cards/form.php';
    }

    public function update(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/cards');
        }

        $user = Security::currentUser();
        $userId = (int) $user['id'];

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha CSRF ao atualizar cartão de crédito.', ['user_id' => $userId]);
            $_SESSION['flash_error'] = 'Sessão expirada ou requisição inválida. Tente novamente.';
            $this->redirect('/cards');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $existing = ($id !== false && $id > 0) ? CreditCard::findByIdForUser($id, $userId) : null;
        if (!$existing) {
            Security::logSecurity('Tentativa de atualizar cartão inexistente ou de terceiros.', ['user_id' => $userId, 'card_id' => $id ?: 0]);
            $_SESSION['flash_error'] = 'Cartão de crédito não encontrado.';
            $this->redirect('/cards');
        }

        $input = $this->sanitizeCardInput($_POST);
        $errors = $this->validateCardInput($input, $userId, $id);

        if (!empty($errors)) {
            $card = array_merge(['id' => $id], $input);
            $isEdit = true;
            $baseUrl = $this->baseUrl;
            $activeNav = 'cards';
            require __DIR__ . '/../views/cards/form.php';
            return;
        }

        try {
            CreditCard::update($id, $userId, $input);
            $_SESSION['flash_success'] = 'Cartão de crédito atualizado com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao atualizar cartão de crédito', $e);
            $_SESSION['flash_error'] = 'Não foi possível atualizar o cartão. Tente novamente.';
        }

        $this->redirect('/cards');
    }

    public function delete(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();
        $userId = (int) $user['id'];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha CSRF ou método inválido ao excluir cartão.', ['user_id' => $userId]);
            $_SESSION['flash_error'] = 'Requisição inválida.';
            $this->redirect('/cards');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $existing = ($id !== false && $id > 0) ? CreditCard::findByIdForUser($id, $userId) : null;
        if (!$existing) {
            Security::logSecurity('Tentativa de excluir cartão inexistente ou de terceiros.', ['user_id' => $userId, 'card_id' => $id ?: 0]);
            $_SESSION['flash_error'] = 'Cartão de crédito não encontrado.';
            $this->redirect('/cards');
        }

        try {
            if (CreditCard::hasLinkedRecords($id, $userId)) {
                $_SESSION['flash_error'] = 'Este cartão possui faturas ou transações vinculadas e não pode ser excluído.';
                $this->redirect('/cards');
            }

            CreditCard::deleteForUser($id, $userId);
            $_SESSION['flash_success'] = 'Cartão de crédito excluído com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao excluir cartão de crédito', $e);
            $_SESSION['flash_error'] = 'Não foi possível excluir o cartão.';
        }

        $this->redirect('/cards');
    }

    public function invoices(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();
        $userId = (int) $user['id'];

        $cardId = filter_input(INPUT_GET, 'card_id', FILTER_VALIDATE_INT) ?: null;
        $monthParam = trim((string) ($_GET['month'] ?? ''));
        $monthFilter = preg_match('/^\d{4}-\d{2}$/', $monthParam) ? $monthParam : null;
        $selectedInvoiceId = filter_input(INPUT_GET, 'invoice_id', FILTER_VALIDATE_INT) ?: null;

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $cards = [];
        $invoices = [];
        $selectedInvoice = null;
        $invoiceTransactions = [];
        $error = null;

        try {
            $cards = CreditCard::findAllByUser($userId);
            $invoices = CreditCardInvoice::findAllByUser($userId, $cardId, $monthFilter);

            if ($selectedInvoiceId !== null) {
                $selectedInvoice = CreditCardInvoice::findByIdForUser($selectedInvoiceId, $userId);
            } elseif (!empty($invoices)) {
                $selectedInvoice = $invoices[0];
            }

            if ($selectedInvoice !== null) {
                $invoiceTransactions = CreditCardInvoice::getTransactionsForInvoice($selectedInvoice);
                $totalSelected = 0.0;
                foreach ($invoiceTransactions as $tx) {
                    $totalSelected += (float) $tx['amount'];
                }
                $selectedInvoice['total_amount'] = $totalSelected;
            }
        } catch (Throwable $e) {
            Security::logError('Erro ao carregar faturas', $e);
            $error = 'Não foi possível carregar as faturas no momento.';
        }

        $baseUrl = $this->baseUrl;
        $activeNav = 'cards';
        require __DIR__ . '/../views/cards/invoices.php';
    }

    public function updateInvoiceStatus(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $user = Security::currentUser();
        $userId = (int) $user['id'];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha CSRF ao atualizar status da fatura.', ['user_id' => $userId]);
            $_SESSION['flash_error'] = 'Requisição inválida.';
            $this->redirect('/cards/invoices');
        }

        $invoiceId = filter_var($_POST['invoice_id'] ?? null, FILTER_VALIDATE_INT);
        $status = trim((string) ($_POST['status'] ?? ''));

        $invoice = ($invoiceId !== false && $invoiceId > 0) ? CreditCardInvoice::findByIdForUser($invoiceId, $userId) : null;
        if (!$invoice) {
            Security::logSecurity('Tentativa de atualizar fatura inexistente ou de terceiros.', ['user_id' => $userId, 'invoice_id' => $invoiceId ?: 0]);
            $_SESSION['flash_error'] = 'Fatura não encontrada.';
            $this->redirect('/cards/invoices');
        }

        if (!in_array($status, ['open', 'closed', 'paid'], true)) {
            $_SESSION['flash_error'] = 'Status de fatura inválido.';
            $this->redirect('/cards/invoices?invoice_id=' . $invoiceId);
        }

        try {
            CreditCardInvoice::updateStatusForUser($invoiceId, $userId, $status);
            $_SESSION['flash_success'] = 'Status da fatura atualizado com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao atualizar status da fatura', $e);
            $_SESSION['flash_error'] = 'Não foi possível atualizar o status da fatura.';
        }

        $this->redirect('/cards/invoices?invoice_id=' . $invoiceId);
    }

    public static function formatCurrency(float $value): string
    {
        return 'R$ ' . number_format($value, 2, ',', '.');
    }

    private function sanitizeCardInput(array $post): array
    {
        $rawLimit = trim((string) ($post['limit_amount'] ?? ''));
        $parsedLimit = Security::parseMoneyAmount($rawLimit);

        return [
            'name' => trim((string) ($post['name'] ?? '')),
            'limit_amount' => $parsedLimit !== null ? number_format($parsedLimit, 2, '.', '') : $rawLimit,
            'closing_day' => trim((string) ($post['closing_day'] ?? '')),
            'due_day' => trim((string) ($post['due_day'] ?? '')),
        ];
    }

    private function validateCardInput(array $input, int $userId, ?int $excludeId = null): array
    {
        $errors = [];

        if ($input['name'] === '' || mb_strlen($input['name'], 'UTF-8') > 100) {
            $errors[] = 'Informe o nome do cartão (máximo de 100 caracteres).';
        } elseif (CreditCard::existsNameForUser($userId, $input['name'], $excludeId)) {
            $errors[] = 'Já existe um cartão cadastrado com este nome.';
        }

        if (Security::parseMoneyAmount((string) $input['limit_amount']) === null) {
            $errors[] = 'Informe um limite válido entre R$ 0,01 e R$ 99.999.999,99.';
        }

        $closingDay = filter_var($input['closing_day'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 31],
        ]);
        if ($closingDay === false) {
            $errors[] = 'O dia de fechamento deve ser um número entre 1 e 31.';
        }

        $dueDay = filter_var($input['due_day'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 31],
        ]);
        if ($dueDay === false) {
            $errors[] = 'O dia de vencimento deve ser um número entre 1 e 31.';
        }

        return $errors;
    }

    private function redirect(string $path): void
    {
        $prefix = $this->baseUrl === '' ? '' : rtrim($this->baseUrl, '/');
        header('Location: ' . $prefix . $path);
        exit;
    }
}
