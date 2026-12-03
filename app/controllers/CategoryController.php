<?php
// app/controllers/CategoryController.php
// Controlador do módulo de Categorias (CRUD com isolamento por usuário e trava de integridade).

require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../models/Category.php';

class CategoryController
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

    /**
     * Valida os campos do formulário de categoria.
     *
     * @return array{name: string, type: string, errors: array<string, string>}
     */
    private function validateInput(array $source): array
    {
        $name = trim((string) ($source['name'] ?? ''));
        $type = trim((string) ($source['type'] ?? ''));
        $errors = [];

        $nameLen = mb_strlen($name, 'UTF-8');
        if ($name === '' || $nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'Informe o nome da categoria (entre 2 e 100 caracteres).';
        }

        if ($type !== Category::TYPE_INCOME && $type !== Category::TYPE_EXPENSE) {
            $errors['type'] = 'Selecione um tipo válido (Receita ou Despesa).';
        }

        return [
            'name' => $name,
            'type' => $type,
            'errors' => $errors,
        ];
    }

    /**
     * Lista as categorias do usuário autenticado com filtro opcional por tipo.
     */
    public function index(): void
    {
        Security::requireAuth($this->url('login'));

        $user = Security::currentUser();
        $userId = (int) ($user['id'] ?? 0);
        $baseUrl = $this->baseUrl;

        $rawType = trim((string) ($_GET['type'] ?? 'all'));
        $activeFilter = in_array($rawType, [Category::TYPE_INCOME, Category::TYPE_EXPENSE], true)
            ? $rawType
            : 'all';

        $categories = [];
        $counts = ['total' => 0, 'income' => 0, 'expense' => 0];
        $loadError = null;

        try {
            $filterParam = $activeFilter === 'all' ? null : $activeFilter;
            $categories = Category::findAllByUser($userId, $filterParam);
            $counts = Category::countByTypeForUser($userId);
        } catch (Throwable $e) {
            Security::logError('Falha ao listar categorias', $e);
            $loadError = 'Não foi possível carregar as categorias no momento. Tente novamente em instantes.';
        }

        $flashSuccess = Security::getFlash('success');
        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/categories/index.php';
    }

    /**
     * Exibe o formulário de criação de nova categoria.
     */
    public function create(array $errors = [], array $old = []): void
    {
        Security::requireAuth($this->url('login'));

        $user = Security::currentUser();
        $baseUrl = $this->baseUrl;
        $isEdit = false;
        $category = [
            'id' => null,
            'name' => (string) ($old['name'] ?? ''),
            'type' => (string) ($old['type'] ?? Category::TYPE_EXPENSE),
        ];

        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/categories/form.php';
    }

    /**
     * Processa a criação de uma nova categoria (POST).
     */
    public function store(): void
    {
        Security::requireAuth($this->url('login'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'categories_store']);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('categories/create'));
            exit;
        }

        $userId = (int) Security::currentUserId();
        $validated = $this->validateInput($_POST);
        $errors = $validated['errors'];
        $name = $validated['name'];
        $type = $validated['type'];

        if (empty($errors)) {
            try {
                if (Category::existsNameForUser($userId, $name, $type)) {
                    $errors['name'] = 'Já existe uma categoria com este nome para o tipo selecionado.';
                } else {
                    Category::create($userId, $name, $type);
                    Security::setFlash('success', 'Categoria criada com sucesso.');
                    header('Location: ' . $this->url('categories'));
                    exit;
                }
            } catch (Throwable $e) {
                Security::logError('Erro ao criar categoria', $e);
                $errors['general'] = 'Não foi possível salvar a categoria no momento. Tente novamente.';
            }
        }

        $this->create($errors, ['name' => $name, 'type' => $type]);
    }

    /**
     * Exibe o formulário de edição de uma categoria existente do usuário.
     */
    public function edit(array $errors = [], array $old = []): void
    {
        Security::requireAuth($this->url('login'));

        $user = Security::currentUser();
        $userId = (int) ($user['id'] ?? 0);
        $baseUrl = $this->baseUrl;

        $id = filter_var($_GET['id'] ?? ($_POST['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            Security::setFlash('error', 'Categoria inválida.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        try {
            $existing = Category::findByIdForUser($id, $userId);
        } catch (Throwable $e) {
            Security::logError('Erro ao carregar categoria para edição', $e);
            Security::setFlash('error', 'Não foi possível carregar a categoria selecionada.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if ($existing === null) {
            Security::logSecurity('unauthorized_category_access', [
                'user_id' => $userId,
                'category_id' => $id,
                'action' => 'edit',
            ]);
            Security::setFlash('error', 'Categoria não encontrada.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $isEdit = true;
        $category = [
            'id' => (int) $existing['id'],
            'name' => array_key_exists('name', $old) ? (string) $old['name'] : (string) $existing['name'],
            'type' => array_key_exists('type', $old) ? (string) $old['type'] : (string) $existing['type'],
            'transactions_count' => (int) ($existing['transactions_count'] ?? 0),
        ];

        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/categories/form.php';
    }

    /**
     * Processa a atualização de uma categoria existente (POST).
     */
    public function update(): void
    {
        Security::requireAuth($this->url('login'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $id = filter_var($_POST['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            Security::setFlash('error', 'Categoria inválida.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'categories_update', 'category_id' => $id]);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('categories/edit?id=' . $id));
            exit;
        }

        $userId = (int) Security::currentUserId();

        try {
            $existing = Category::findByIdForUser($id, $userId);
        } catch (Throwable $e) {
            Security::logError('Erro ao verificar categoria na atualização', $e);
            Security::setFlash('error', 'Não foi possível atualizar a categoria no momento.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if ($existing === null) {
            Security::logSecurity('unauthorized_category_access', [
                'user_id' => $userId,
                'category_id' => $id,
                'action' => 'update',
            ]);
            Security::setFlash('error', 'Categoria não encontrada.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $validated = $this->validateInput($_POST);
        $errors = $validated['errors'];
        $name = $validated['name'];
        $type = $validated['type'];

        if (empty($errors)) {
            try {
                if (Category::existsNameForUser($userId, $name, $type, $id)) {
                    $errors['name'] = 'Já existe outra categoria com este nome para o tipo selecionado.';
                } else {
                    Category::update($id, $userId, $name, $type);
                    Security::setFlash('success', 'Categoria atualizada com sucesso.');
                    header('Location: ' . $this->url('categories'));
                    exit;
                }
            } catch (Throwable $e) {
                Security::logError('Erro ao atualizar categoria', $e);
                $errors['general'] = 'Não foi possível atualizar a categoria no momento. Tente novamente.';
            }
        }

        $_GET['id'] = (string) $id;
        $this->edit($errors, ['name' => $name, 'type' => $type]);
    }

    /**
     * Exclui uma categoria do usuário autenticado, bloqueando se houver transações vinculadas (POST).
     */
    public function delete(): void
    {
        Security::requireAuth($this->url('login'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'categories_delete']);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            Security::setFlash('error', 'Categoria inválida para exclusão.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $userId = (int) Security::currentUserId();

        try {
            $existing = Category::findByIdForUser($id, $userId);
            if ($existing === null) {
                Security::logSecurity('unauthorized_category_access', [
                    'user_id' => $userId,
                    'category_id' => $id,
                    'action' => 'delete',
                ]);
                Security::setFlash('error', 'Categoria não encontrada.');
                header('Location: ' . $this->url('categories'));
                exit;
            }

            if (Category::hasLinkedTransactions($id, $userId)) {
                Security::setFlash(
                    'error',
                    'Não é possível excluir a categoria "' . $existing['name'] . '" porque existem transações vinculadas a ela.'
                );
                header('Location: ' . $this->url('categories'));
                exit;
            }

            Category::deleteForUser($id, $userId);
            Security::setFlash('success', 'Categoria excluída com sucesso.');
        } catch (Throwable $e) {
            Security::logError('Erro ao excluir categoria', $e);
            Security::setFlash('error', 'Não foi possível excluir a categoria no momento. Tente novamente.');
        }

        header('Location: ' . $this->url('categories'));
        exit;
    }

    /**
     * Gera as categorias padrão iniciais para o usuário autenticado (POST).
     */
    public function seedDefaults(): void
    {
        Security::requireAuth($this->url('login'));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $this->url('categories'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::logSecurity('csrf_validation_failed', ['action' => 'categories_seed']);
            Security::setFlash('error', 'Sua sessão expirou ou a requisição é inválida. Tente novamente.');
            header('Location: ' . $this->url('categories'));
            exit;
        }

        $userId = (int) Security::currentUserId();

        try {
            $createdCount = Category::seedDefaultCategories($userId);
            if ($createdCount > 0) {
                Security::setFlash('success', $createdCount . ' categorias padrão foram criadas com sucesso.');
            } else {
                Security::setFlash('success', 'Suas categorias padrão já estão configuradas.');
            }
        } catch (Throwable $e) {
            Security::logError('Erro ao criar categorias padrão', $e);
            Security::setFlash('error', 'Não foi possível criar as categorias padrão no momento.');
        }

        header('Location: ' . $this->url('categories'));
        exit;
    }
}
