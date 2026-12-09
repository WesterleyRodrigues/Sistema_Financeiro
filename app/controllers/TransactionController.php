<?php
// app/controllers/TransactionController.php
// Controlador do módulo de Transações (CRUD, filtros, paginação e recorrência).

require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/CreditCard.php';
require_once __DIR__ . '/../models/Transaction.php';

class TransactionController
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = $baseUrl;
    }

    /**
     * Lista transações do mês com filtros e paginação (20 linhas por página).
     */
    public function index(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $userId = (int) $_SESSION['user_id'];
        $user = User::findById($userId) ?? [
            'id' => $userId,
            'name' => $_SESSION['user_name'] ?? 'Usuário',
            'email' => $_SESSION['user_email'] ?? '',
        ];

        $yearMonth = $this->resolveYearMonth($_GET['month'] ?? null);
        $status = (string) ($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'pending', 'paid'], true)) {
            $status = 'all';
        }
        $categoryId = max(0, (int) ($_GET['category_id'] ?? 0));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $generatedCount = 0;
        $totals = ['income' => 0.0, 'expense' => 0.0, 'balance' => 0.0, 'pending_count' => 0];
        $pagination = ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => Transaction::PER_PAGE, 'total_pages' => 1];
        $categories = [];

        try {
            $generatedCount = Transaction::generateRecurringForMonth($userId, $yearMonth);
            $totals = Transaction::getMonthlyTotalsForUser($userId, $yearMonth);
            $pagination = Transaction::findPaginatedByUser($userId, $yearMonth, $status, $categoryId, $page);
            $categories = Category::findAllByUser($userId);
        } catch (Throwable $e) {
            Security::logError('Erro ao listar transações', $e);
            $flashError = 'Não foi possível carregar as transações no momento.';
        }

        $prevMonth = date('Y-m', strtotime($yearMonth . '-01 -1 month'));
        $nextMonth = date('Y-m', strtotime($yearMonth . '-01 +1 month'));
        $monthLabel = $this->formatMonthLabel($yearMonth);

        $activeNav = 'transactions';
        $baseUrl = $this->baseUrl;
        require __DIR__ . '/../views/transactions/index.php';
    }

    /**
     * Exibe o formulário de criação de transação.
     */
    public function create(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $userId = (int) $_SESSION['user_id'];
        $user = User::findById($userId) ?? [
            'id' => $userId,
            'name' => $_SESSION['user_name'] ?? 'Usuário',
            'email' => $_SESSION['user_email'] ?? '',
        ];

        $categories = Category::findAllByUser($userId);
        $cards = CreditCard::findAllByUser($userId);

        $defaultDate = date('Y-m-d');
        $monthParam = $_GET['month'] ?? null;
        if (is_string($monthParam) && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $defaultDate = $monthParam . '-' . date('d');
            $daysInMonth = (int) date('t', strtotime($monthParam . '-01'));
            if ((int) date('d') > $daysInMonth) {
                $defaultDate = $monthParam . '-' . sprintf('%02d', $daysInMonth);
            }
        }

        $transaction = [
            'id' => 0,
            'category_id' => 0,
            'credit_card_id' => '',
            'amount' => '',
            'description' => '',
            'date' => $defaultDate,
            'status' => 'pending',
            'is_recurring' => 0,
        ];
        $errors = [];
        $isEdit = false;
        $activeNav = 'transactions';
        $baseUrl = $this->baseUrl;

        require __DIR__ . '/../views/transactions/form.php';
    }

    /**
     * Processa o cadastro de nova transação.
     */
    public function store(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/transactions');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha de CSRF ao criar transação', ['user_id' => $_SESSION['user_id'] ?? null]);
            $_SESSION['flash_error'] = 'Sessão do formulário expirada. Tente novamente.';
            $this->redirect('/transactions');
        }

        $userId = (int) $_SESSION['user_id'];
        $input = $this->extractInput($_POST);
        $errors = $this->validateInput($userId, $input);

        if (!empty($errors)) {
            $user = User::findById($userId) ?? ['id' => $userId, 'name' => $_SESSION['user_name'] ?? 'Usuário', 'email' => $_SESSION['user_email'] ?? ''];
            $categories = Category::findAllByUser($userId);
            $cards = CreditCard::findAllByUser($userId);
            $transaction = $input;
            $transaction['id'] = 0;
            $isEdit = false;
            $activeNav = 'transactions';
            $baseUrl = $this->baseUrl;
            require __DIR__ . '/../views/transactions/form.php';
            return;
        }

        try {
            Transaction::create($userId, $input);
            $_SESSION['flash_success'] = 'Transação registrada com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao criar transação', $e);
            $_SESSION['flash_error'] = 'Não foi possível salvar a transação.';
        }

        $month = substr($input['date'], 0, 7);
        $this->redirect('/transactions?month=' . urlencode($month));
    }

    /**
     * Exibe o formulário de edição de transação.
     */
    public function edit(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        $userId = (int) $_SESSION['user_id'];
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        $transaction = ($id !== false && $id > 0) ? Transaction::findByIdForUser($id, $userId) : null;
        if (!$transaction) {
            Security::logSecurity('unauthorized_transaction_access', [
                'user_id' => $userId,
                'transaction_id' => $id ?: 0,
                'action' => 'edit',
            ]);
            $_SESSION['flash_error'] = 'Transação não encontrada.';
            $this->redirect('/transactions');
        }

        $user = User::findById($userId) ?? [
            'id' => $userId,
            'name' => $_SESSION['user_name'] ?? 'Usuário',
            'email' => $_SESSION['user_email'] ?? '',
        ];
        $categories = Category::findAllByUser($userId);
        $cards = CreditCard::findAllByUser($userId);
        $errors = [];
        $isEdit = true;
        $activeNav = 'transactions';
        $baseUrl = $this->baseUrl;

        require __DIR__ . '/../views/transactions/form.php';
    }

    /**
     * Processa a atualização de uma transação existente.
     */
    public function update(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/transactions');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha de CSRF ao atualizar transação', ['user_id' => $_SESSION['user_id'] ?? null]);
            $_SESSION['flash_error'] = 'Sessão do formulário expirada. Tente novamente.';
            $this->redirect('/transactions');
        }

        $userId = (int) $_SESSION['user_id'];
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $existing = ($id !== false && $id > 0) ? Transaction::findByIdForUser($id, $userId) : null;

        if (!$existing) {
            Security::logSecurity('unauthorized_transaction_access', [
                'user_id' => $userId,
                'transaction_id' => $id ?: 0,
                'action' => 'update',
            ]);
            $_SESSION['flash_error'] = 'Transação não encontrada.';
            $this->redirect('/transactions');
        }

        $input = $this->extractInput($_POST);
        $errors = $this->validateInput($userId, $input);

        if (!empty($errors)) {
            $user = User::findById($userId) ?? ['id' => $userId, 'name' => $_SESSION['user_name'] ?? 'Usuário', 'email' => $_SESSION['user_email'] ?? ''];
            $categories = Category::findAllByUser($userId);
            $cards = CreditCard::findAllByUser($userId);
            $transaction = $input;
            $transaction['id'] = $id;
            $isEdit = true;
            $activeNav = 'transactions';
            $baseUrl = $this->baseUrl;
            require __DIR__ . '/../views/transactions/form.php';
            return;
        }

        try {
            Transaction::updateForUser($id, $userId, $input);
            if ((int) $existing['is_recurring'] === 1 && (int) $input['is_recurring'] === 0) {
                Transaction::removeOtherRecurringOccurrences(
                    $userId,
                    $id,
                    (int) $existing['category_id'],
                    (string) $existing['description'],
                    (float) $existing['amount']
                );
            }
            $_SESSION['flash_success'] = 'Transação atualizada com sucesso.';
        } catch (Throwable $e) {
            Security::logError('Erro ao atualizar transação', $e);
            $_SESSION['flash_error'] = 'Não foi possível atualizar a transação.';
        }

        $month = substr($input['date'], 0, 7);
        $this->redirect('/transactions?month=' . urlencode($month));
    }

    /**
     * Alterna rapidamente o status entre Pendente e Pago/Recebido.
     */
    public function toggleStatus(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/transactions');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha de CSRF ao alternar status de transação', ['user_id' => $_SESSION['user_id'] ?? null]);
            $_SESSION['flash_error'] = 'Sessão do formulário expirada. Tente novamente.';
            $this->redirect('/transactions');
        }

        $userId = (int) $_SESSION['user_id'];
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $month = $this->resolveYearMonth($_POST['month'] ?? null);

        try {
            $newStatus = ($id !== false && $id > 0) ? Transaction::toggleStatusForUser($id, $userId) : null;
            if ($newStatus !== null) {
                $_SESSION['flash_success'] = $newStatus === 'paid'
                    ? 'Transação marcada como paga/recebida.'
                    : 'Transação marcada como pendente.';
            } else {
                Security::logSecurity('unauthorized_transaction_access', [
                    'user_id' => $userId,
                    'transaction_id' => $id ?: 0,
                    'action' => 'toggle_status',
                ]);
                $_SESSION['flash_error'] = 'Transação não encontrada.';
            }
        } catch (Throwable $e) {
            Security::logError('Erro ao alternar status da transação', $e);
            $_SESSION['flash_error'] = 'Não foi possível atualizar o status.';
        }

        $this->redirect('/transactions?month=' . urlencode($month));
    }

    /**
     * Exclui fisicamente (hard delete) uma transação do usuário.
     */
    public function delete(): void
    {
        Security::requireAuth($this->baseUrl . '/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/transactions');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('Falha de CSRF ao excluir transação', ['user_id' => $_SESSION['user_id'] ?? null]);
            $_SESSION['flash_error'] = 'Sessão do formulário expirada. Tente novamente.';
            $this->redirect('/transactions');
        }

        $userId = (int) $_SESSION['user_id'];
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $month = $this->resolveYearMonth($_POST['month'] ?? null);

        try {
            if ($id !== false && $id > 0 && Transaction::deleteForUser($id, $userId)) {
                $_SESSION['flash_success'] = 'Transação excluída com sucesso.';
            } else {
                Security::logSecurity('unauthorized_transaction_access', [
                    'user_id' => $userId,
                    'transaction_id' => $id ?: 0,
                    'action' => 'delete',
                ]);
                $_SESSION['flash_error'] = 'Transação não encontrada.';
            }
        } catch (Throwable $e) {
            Security::logError('Erro ao excluir transação', $e);
            $_SESSION['flash_error'] = 'Não foi possível excluir a transação.';
        }

        $this->redirect('/transactions?month=' . urlencode($month));
    }

    public static function formatCurrency(float $value): string
    {
        $prefix = $value < 0 ? '-R$ ' : 'R$ ';
        return $prefix . number_format(abs($value), 2, ',', '.');
    }

    private function extractInput(array $post): array
    {
        $rawAmount = trim((string) ($post['amount'] ?? ''));
        $parsedAmount = Security::parseMoneyAmount($rawAmount);

        return [
            'category_id' => (int) ($post['category_id'] ?? 0),
            'credit_card_id' => ($post['credit_card_id'] ?? '') !== '' ? (int) $post['credit_card_id'] : null,
            'amount' => $parsedAmount !== null ? number_format($parsedAmount, 2, '.', '') : $rawAmount,
            'description' => trim((string) ($post['description'] ?? '')),
            'date' => trim((string) ($post['date'] ?? '')),
            'status' => trim((string) ($post['status'] ?? 'pending')),
            'is_recurring' => isset($post['is_recurring']) && $post['is_recurring'] === '1' ? 1 : 0,
        ];
    }

    private function validateInput(int $userId, array $input): array
    {
        $errors = [];

        if ($input['description'] === '') {
            $errors[] = 'Informe a descrição da transação.';
        } elseif (mb_strlen($input['description'], 'UTF-8') > 200) {
            $errors[] = 'A descrição deve ter no máximo 200 caracteres.';
        }

        if (Security::parseMoneyAmount((string) $input['amount']) === null) {
            $errors[] = 'Informe um valor válido entre R$ 0,01 e R$ 99.999.999,99.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['date'])) {
            $errors[] = 'Informe uma data válida.';
        } else {
            [$y, $m, $d] = array_map('intval', explode('-', $input['date']));
            if (!checkdate($m, $d, $y)) {
                $errors[] = 'A data informada não existe no calendário.';
            }
        }

        if ($input['category_id'] <= 0 || !Category::findByIdForUser($input['category_id'], $userId)) {
            $errors[] = 'Selecione uma categoria válida.';
        }

        if ($input['credit_card_id'] !== null && !CreditCard::findByIdForUser((int) $input['credit_card_id'], $userId)) {
            $errors[] = 'O cartão de crédito selecionado não é válido.';
        }

        if (!in_array($input['status'], ['pending', 'paid'], true)) {
            $errors[] = 'Selecione um status válido.';
        }

        return $errors;
    }

    private function resolveYearMonth(?string $monthParam): string
    {
        if (is_string($monthParam) && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            [$year, $month] = array_map('intval', explode('-', $monthParam));
            if ($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12) {
                return sprintf('%04d-%02d', $year, $month);
            }
        }

        return date('Y-m');
    }

    private function formatMonthLabel(string $yearMonth): string
    {
        $months = [
            '01' => 'Janeiro',
            '02' => 'Fevereiro',
            '03' => 'Março',
            '04' => 'Abril',
            '05' => 'Maio',
            '06' => 'Junho',
            '07' => 'Julho',
            '08' => 'Agosto',
            '09' => 'Setembro',
            '10' => 'Outubro',
            '11' => 'Novembro',
            '12' => 'Dezembro',
        ];
        [$year, $month] = explode('-', $yearMonth);
        return ($months[$month] ?? $month) . ' de ' . $year;
    }

    private function redirect(string $path): void
    {
        $target = ($this->baseUrl === '' ? '' : rtrim($this->baseUrl, '/')) . $path;
        header('Location: ' . $target);
        exit;
    }
}
