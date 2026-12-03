<?php
// app/views/categories/index.php
$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$categoriesUrl = $basePrefix . '/categories';
$createUrl = $basePrefix . '/categories/create';
$editBaseUrl = $basePrefix . '/categories/edit?id=';
$deleteUrl = $basePrefix . '/categories/delete';
$seedUrl = $basePrefix . '/categories/seed';

$totalCount = (int) ($counts['total'] ?? 0);
$incomeCount = (int) ($counts['income'] ?? 0);
$expenseCount = (int) ($counts['expense'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorias — Gestão Financeira Pessoal</title>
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
                        <div class="ep-headline-sm">Categorias</div>
                    </div>
                </div>

                <div class="ep-topbar-actions">
                    <?php if ($totalCount === 0): ?>
                        <form method="POST" action="<?= Security::e($seedUrl) ?>">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="ep-btn ep-btn-secondary ep-btn-sm">Gerar categorias padrão</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary ep-btn-sm">+ Nova Categoria</a>
                </div>
            </header>

            <main class="ep-content">
                <div class="ep-page-header">
                    <div>
                        <h1 class="ep-headline-lg">Categorias Financeiras</h1>
                        <p class="ep-text-muted">Organize suas receitas e despesas. Categorias com transações vinculadas não podem ser excluídas.</p>
                    </div>
                    <div class="ep-filter-pills" role="navigation" aria-label="Filtrar categorias por tipo">
                        <a href="<?= Security::e($categoriesUrl) ?>" class="ep-filter-pill <?= $activeFilter === 'all' ? 'is-active' : '' ?>">
                            Todas <span class="ep-tnum">(<?= Security::e((string) $totalCount) ?>)</span>
                        </a>
                        <a href="<?= Security::e($categoriesUrl . '?type=income') ?>" class="ep-filter-pill <?= $activeFilter === 'income' ? 'is-active' : '' ?>">
                            Receitas <span class="ep-tnum">(<?= Security::e((string) $incomeCount) ?>)</span>
                        </a>
                        <a href="<?= Security::e($categoriesUrl . '?type=expense') ?>" class="ep-filter-pill <?= $activeFilter === 'expense' ? 'is-active' : '' ?>">
                            Despesas <span class="ep-tnum">(<?= Security::e((string) $expenseCount) ?>)</span>
                        </a>
                    </div>
                </div>

                <?php if (!empty($flashSuccess)): ?>
                    <div class="ep-alert ep-alert-success" role="status"><?= Security::e($flashSuccess) ?></div>
                <?php endif; ?>

                <?php if (!empty($flashError)): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($flashError) ?></div>
                <?php endif; ?>

                <?php if (!empty($loadError)): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($loadError) ?></div>
                <?php endif; ?>

                <section class="ep-card ep-section-card" aria-label="Listagem de categorias">
                    <div class="ep-section-header">
                        <h2 class="ep-headline-sm">Categorias Cadastradas</h2>
                        <span class="ep-badge ep-badge-neutral ep-tnum">
                            <?= Security::e((string) count($categories)) ?> <?= count($categories) === 1 ? 'registro' : 'registros' ?>
                        </span>
                    </div>

                    <?php if (empty($categories)): ?>
                        <div class="ep-empty-state">
                            <p style="margin: 0 0 1rem;">Nenhuma categoria encontrada para este filtro.</p>
                            <div class="ep-empty-actions">
                                <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary ep-btn-sm">Criar primeira categoria</a>
                                <?php if ($totalCount === 0): ?>
                                    <form method="POST" action="<?= Security::e($seedUrl) ?>">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="ep-btn ep-btn-secondary ep-btn-sm">Gerar categorias padrão</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="ep-table-wrap">
                            <table class="ep-table">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Tipo</th>
                                        <th class="ep-text-right">Lançamentos</th>
                                        <th class="ep-text-right">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php
                                        $catId = (int) $cat['id'];
                                        $isIncome = ($cat['type'] ?? '') === Category::TYPE_INCOME;
                                        $linkedCount = (int) ($cat['transactions_count'] ?? 0);
                                        $hasLinks = $linkedCount > 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= Security::e((string) $cat['name']) ?></strong>
                                            </td>
                                            <td>
                                                <span class="ep-badge <?= $isIncome ? 'ep-badge-success' : 'ep-badge-critical' ?>">
                                                    <?= $isIncome ? 'Receita' : 'Despesa' ?>
                                                </span>
                                            </td>
                                            <td class="ep-text-right ep-tnum">
                                                <?= Security::e((string) $linkedCount) ?>
                                            </td>
                                            <td class="ep-text-right">
                                                <div class="ep-table-actions">
                                                    <a href="<?= Security::e($editBaseUrl . $catId) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">
                                                        Editar
                                                    </a>

                                                    <?php if ($hasLinks): ?>
                                                        <button
                                                            type="button"
                                                            class="ep-btn ep-btn-secondary ep-btn-sm ep-btn-locked"
                                                            disabled
                                                            title="Não é possível excluir: categoria vinculada a <?= Security::e((string) $linkedCount) ?> lançamento(s)."
                                                        >
                                                            Em uso
                                                        </button>
                                                    <?php else: ?>
                                                        <form
                                                            method="POST"
                                                            action="<?= Security::e($deleteUrl) ?>"
                                                            class="ep-inline-form"
                                                            onsubmit="return confirm('Tem certeza que deseja excluir a categoria \'<?= Security::e((string) $cat['name']) ?>\'? Esta ação não pode ser desfeita.');"
                                                        >
                                                            <?= Security::csrfField() ?>
                                                            <input type="hidden" name="id" value="<?= Security::e((string) $catId) ?>">
                                                            <button type="submit" class="ep-btn ep-btn-destructive ep-btn-sm">
                                                                Excluir
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>" defer></script>
</body>
</html>
