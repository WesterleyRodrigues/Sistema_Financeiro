<?php
// app/views/transactions/index.php
// Listagem mensal de transações com filtros, paginação (20/página) e recorrência.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$transactionsUrl = $basePrefix . '/transactions';
$createUrl = $basePrefix . '/transactions/create?month=' . urlencode($yearMonth);
$editBaseUrl = $basePrefix . '/transactions/edit?id=';
$toggleUrl = $basePrefix . '/transactions/toggle-status';
$deleteUrl = $basePrefix . '/transactions/delete';

$items = $pagination['items'] ?? [];
$currentPage = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$totalItems = (int) ($pagination['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transações - Gestão Financeira Pessoal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Security::e($cssUrl) ?>">
</head>
<body class="ep-app-body">
    <div class="ep-app-shell">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="ep-main-wrapper">
            <header class="ep-topbar">
                <div class="ep-topbar-left">
                    <button id="ep-mobile-menu-btn" type="button" class="ep-icon-btn ep-mobile-only" aria-label="Abrir menu">
                        &#9776;
                    </button>
                    <div>
                        <h1 class="ep-headline-lg">Transações</h1>
                        <p class="ep-body-sm ep-muted">Controle de entradas, saídas e lançamentos recorrentes</p>
                    </div>
                </div>

                <div class="ep-topbar-actions">
                    <div class="ep-month-nav" aria-label="Navegação mensal">
                        <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($prevMonth) . '&status=' . urlencode($status) . '&category_id=' . $categoryId) ?>" class="ep-btn ep-btn-secondary ep-btn-sm" title="Mês anterior">&lsaquo;</a>
                        <span class="ep-month-label"><?= Security::e($monthLabel) ?></span>
                        <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($nextMonth) . '&status=' . urlencode($status) . '&category_id=' . $categoryId) ?>" class="ep-btn ep-btn-secondary ep-btn-sm" title="Próximo mês">&rsaquo;</a>
                    </div>

                    <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary ep-btn-sm">+ Nova Transação</a>
                </div>
            </header>

            <main class="ep-content">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="ep-alert ep-alert-success" role="status">
                        <?= Security::e($flashSuccess) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($flashError)): ?>
                    <div class="ep-alert ep-alert-error" role="alert">
                        <?= Security::e($flashError) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($generatedCount) && $generatedCount > 0): ?>
                    <div class="ep-alert ep-alert-success" role="status">
                        <?= (int) $generatedCount ?> lançamento(s) recorrente(s) gerado(s) automaticamente para <?= Security::e($monthLabel) ?>.
                    </div>
                <?php endif; ?>

                <section class="ep-kpi-grid" aria-label="Resumo do mês">
                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-head">
                            <span class="ep-label-sm ep-muted">ENTRADAS DO MÊS</span>
                            <span class="ep-badge ep-badge-success">Receitas</span>
                        </div>
                        <div class="ep-metric-num-lg ep-tnum ep-text-success">
                            <?= Security::e(TransactionController::formatCurrency((float) ($totals['income'] ?? 0))) ?>
                        </div>
                    </article>

                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-head">
                            <span class="ep-label-sm ep-muted">SAÍDAS DO MÊS</span>
                            <span class="ep-badge ep-badge-danger">Despesas</span>
                        </div>
                        <div class="ep-metric-num-lg ep-tnum ep-text-danger">
                            <?= Security::e(TransactionController::formatCurrency((float) ($totals['expense'] ?? 0))) ?>
                        </div>
                    </article>

                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-head">
                            <span class="ep-label-sm ep-muted">SALDO DO MÊS</span>
                            <span class="ep-badge ep-badge-neutral"><?= (int) ($totals['pending_count'] ?? 0) ?> pendente(s)</span>
                        </div>
                        <?php $balance = (float) ($totals['balance'] ?? 0); ?>
                        <div class="ep-metric-num-lg ep-tnum <?= $balance < 0 ? 'ep-text-danger' : '' ?>">
                            <?= Security::e(TransactionController::formatCurrency($balance)) ?>
                        </div>
                    </article>
                </section>

                <section class="ep-card">
                    <div class="ep-card-header ep-filter-bar">
                        <div class="ep-filter-pills" role="group" aria-label="Filtrar por status">
                            <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($yearMonth) . '&status=all&category_id=' . $categoryId) ?>"
                               class="ep-filter-pill <?= $status === 'all' ? 'is-active' : '' ?>">Todos</a>
                            <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($yearMonth) . '&status=pending&category_id=' . $categoryId) ?>"
                               class="ep-filter-pill <?= $status === 'pending' ? 'is-active' : '' ?>">Pendentes</a>
                            <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($yearMonth) . '&status=paid&category_id=' . $categoryId) ?>"
                               class="ep-filter-pill <?= $status === 'paid' ? 'is-active' : '' ?>">Pagos / Recebidos</a>
                        </div>

                        <form method="GET" action="<?= Security::e($transactionsUrl) ?>" class="ep-inline-filter-form">
                            <input type="hidden" name="month" value="<?= Security::e($yearMonth) ?>">
                            <input type="hidden" name="status" value="<?= Security::e($status) ?>">
                            <select name="category_id" class="ep-input ep-input-sm" aria-label="Filtrar por categoria" onchange="this.form.submit()">
                                <option value="0">Todas as categorias</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                        <?= Security::e($cat['name']) ?> (<?= $cat['type'] === 'income' ? 'Receita' : 'Despesa' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <?php if (empty($items)): ?>
                        <div class="ep-empty-state">
                            <p class="ep-body-md ep-muted">Nenhuma transação encontrada para este período e filtro.</p>
                            <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary ep-btn-sm">Registrar primeira transação</a>
                        </div>
                    <?php else: ?>
                        <div class="ep-table-responsive">
                            <table class="ep-table">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Descrição</th>
                                        <th>Categoria</th>
                                        <th>Status</th>
                                        <th class="ep-text-right">Valor</th>
                                        <th class="ep-text-right">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $isIncome = $item['category_type'] === 'income';
                                        $isPaid = $item['status'] === 'paid';
                                        $formattedDate = date('d/m/Y', strtotime($item['date']));
                                        ?>
                                        <tr>
                                            <td class="ep-tnum"><?= Security::e($formattedDate) ?></td>
                                            <td>
                                                <div class="ep-fw-medium"><?= Security::e($item['description']) ?></div>
                                                <div class="ep-body-sm ep-muted">
                                                    <?php if (!empty($item['credit_card_name'])): ?>
                                                        <span class="ep-badge ep-badge-neutral">Cartão: <?= Security::e($item['credit_card_name']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ((int) $item['is_recurring'] === 1): ?>
                                                        <span class="ep-badge ep-badge-neutral">Recorrente</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><?= Security::e($item['category_name']) ?></td>
                                            <td>
                                                <form method="POST" action="<?= Security::e($toggleUrl) ?>" class="ep-inline-form">
                                                    <?= Security::csrfField() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                    <input type="hidden" name="month" value="<?= Security::e($yearMonth) ?>">
                                                    <button type="submit"
                                                            class="ep-badge ep-badge-btn <?= $isPaid ? 'ep-badge-success' : 'ep-badge-warning' ?>"
                                                            title="Clique para alternar status">
                                                        <?= $isPaid ? ($isIncome ? 'Recebido' : 'Pago') : 'Pendente' ?>
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="ep-text-right ep-tnum <?= $isIncome ? 'ep-text-success' : 'ep-text-danger' ?>">
                                                <?= $isIncome ? '+' : '-' ?> <?= Security::e(TransactionController::formatCurrency((float) $item['amount'])) ?>
                                            </td>
                                            <td class="ep-text-right">
                                                <div class="ep-table-actions">
                                                    <a href="<?= Security::e($editBaseUrl . (int) $item['id']) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Editar</a>
                                                    <form method="POST" action="<?= Security::e($deleteUrl) ?>" class="ep-inline-form" onsubmit="return confirm('Deseja excluir permanentemente esta transação?');">
                                                        <?= Security::csrfField() ?>
                                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                        <input type="hidden" name="month" value="<?= Security::e($yearMonth) ?>">
                                                        <button type="submit" class="ep-btn ep-btn-destructive ep-btn-sm">Excluir</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <div class="ep-pagination">
                                <span class="ep-body-sm ep-muted">
                                    Página <?= $currentPage ?> de <?= $totalPages ?> (<?= $totalItems ?> registro(s))
                                </span>
                                <div class="ep-pagination-links">
                                    <?php if ($currentPage > 1): ?>
                                        <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($yearMonth) . '&status=' . urlencode($status) . '&category_id=' . $categoryId . '&page=' . ($currentPage - 1)) ?>"
                                           class="ep-btn ep-btn-secondary ep-btn-sm">Anterior</a>
                                    <?php endif; ?>
                                    <?php if ($currentPage < $totalPages): ?>
                                        <a href="<?= Security::e($transactionsUrl . '?month=' . urlencode($yearMonth) . '&status=' . urlencode($status) . '&category_id=' . $categoryId . '&page=' . ($currentPage + 1)) ?>"
                                           class="ep-btn ep-btn-secondary ep-btn-sm">Próxima</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>"></script>
</body>
</html>
