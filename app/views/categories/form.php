<?php
// app/views/categories/form.php
$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$categoriesUrl = $basePrefix . '/categories';
$actionUrl = $isEdit
    ? $basePrefix . '/categories/edit?id=' . (int) ($category['id'] ?? 0)
    : $basePrefix . '/categories/create';

$pageTitle = $isEdit ? 'Editar Categoria' : 'Nova Categoria';
$linkedCount = (int) ($category['transactions_count'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($pageTitle) ?> — Gestão Financeira Pessoal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Security::e($cssUrl) ?>">
</head>
<body class="ep-body">
    <div class="ep-app-shell">
        <?php
        $activeNav = 'categories';
        require __DIR__ . '/../partials/sidebar.php';
        ?>

        <div class="ep-main-wrapper">
            <header class="ep-topbar">
                <div class="ep-topbar-left">
                    <button id="ep-mobile-menu-btn" type="button" class="ep-mobile-menu-btn" aria-label="Abrir menu" aria-expanded="false" aria-controls="ep-sidebar">
                        &#9776;
                    </button>
                    <div>
                        <div class="ep-headline-sm"><?= Security::e($pageTitle) ?></div>
                    </div>
                </div>

                <div class="ep-topbar-actions">
                    <a href="<?= Security::e($categoriesUrl) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Voltar para Categorias</a>
                </div>
            </header>

            <main class="ep-content">
                <div class="ep-page-header">
                    <div>
                        <h1 class="ep-headline-lg"><?= Security::e($pageTitle) ?></h1>
                        <p class="ep-text-muted">
                            <?= $isEdit
                                ? 'Atualize o nome ou o tipo desta categoria.'
                                : 'Crie uma categoria personalizada para classificar suas receitas ou despesas.' ?>
                        </p>
                    </div>
                </div>

                <?php if (!empty($flashError)): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($flashError) ?></div>
                <?php endif; ?>

                <?php if (!empty($errors['general'])): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($errors['general']) ?></div>
                <?php endif; ?>

                <?php if ($isEdit && $linkedCount > 0): ?>
                    <div class="ep-alert-banner ep-alert-banner-warning" role="status">
                        <div>
                            <strong>Categoria em uso:</strong> esta categoria possui <span class="ep-tnum"><?= Security::e((string) $linkedCount) ?></span>
                            <?= $linkedCount === 1 ? 'lançamento vinculado' : 'lançamentos vinculados' ?> e não pode ser excluída enquanto houver vínculos.
                        </div>
                    </div>
                <?php endif; ?>

                <section class="ep-card ep-form-card" aria-label="Formulário de categoria">
                    <form method="POST" action="<?= Security::e($actionUrl) ?>" novalidate>
                        <?= Security::csrfField() ?>
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="id" value="<?= Security::e((string) ($category['id'] ?? '')) ?>">
                        <?php endif; ?>

                        <div class="ep-form-group">
                            <label for="name" class="ep-label">Nome da categoria</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="ep-input <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                                value="<?= Security::e((string) ($category['name'] ?? '')) ?>"
                                placeholder="Ex.: Supermercado, Salário, Transporte"
                                maxlength="100"
                                required
                                autofocus
                            >
                            <?php if (!empty($errors['name'])): ?>
                                <div class="ep-field-error"><?= Security::e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="ep-form-group">
                            <label for="type" class="ep-label">Tipo</label>
                            <select
                                id="type"
                                name="type"
                                class="ep-input <?= !empty($errors['type']) ? 'is-invalid' : '' ?>"
                                required
                            >
                                <option value="expense" <?= ($category['type'] ?? '') === Category::TYPE_EXPENSE ? 'selected' : '' ?>>
                                    Despesa (Saída)
                                </option>
                                <option value="income" <?= ($category['type'] ?? '') === Category::TYPE_INCOME ? 'selected' : '' ?>>
                                    Receita (Entrada)
                                </option>
                            </select>
                            <?php if (!empty($errors['type'])): ?>
                                <div class="ep-field-error"><?= Security::e($errors['type']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="ep-form-actions">
                            <a href="<?= Security::e($categoriesUrl) ?>" class="ep-btn ep-btn-secondary">Cancelar</a>
                            <button type="submit" class="ep-btn ep-btn-primary">
                                <?= $isEdit ? 'Salvar alterações' : 'Criar categoria' ?>
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>" defer></script>
</body>
</html>
