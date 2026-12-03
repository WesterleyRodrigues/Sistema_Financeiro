<?php
// app/views/dashboard.php
$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$dashboardUrl = $basePrefix . '/dashboard';

$monthlyBalance = (float) ($summary['monthly_balance'] ?? 0);
$totalIncome = (float) ($summary['total_income'] ?? 0);
$totalExpense = (float) ($summary['total_expense'] ?? 0);
$paidIncome = (float) ($summary['paid_income'] ?? 0);
$paidExpense = (float) ($summary['paid_expense'] ?? 0);
$realizedBalance = (float) ($summary['realized_balance'] ?? 0);
$pendingIncome = (float) ($summary['pending_income'] ?? 0);
$pendingExpense = (float) ($summary['pending_expense'] ?? 0);
$totalCount = (int) ($summary['total_count'] ?? 0);

$balanceClass = $monthlyBalance > 0 ? 'is-positive' : ($monthlyBalance < 0 ? 'is-negative' : '');
$balanceBadgeClass = $monthlyBalance > 0 ? 'ep-badge-success' : ($monthlyBalance < 0 ? 'ep-badge-critical' : 'ep-badge-neutral');
$balanceBadgeLabel = $monthlyBalance > 0 ? 'Superávit' : ($monthlyBalance < 0 ? 'Déficit' : 'Equilibrado');

$prevUrl = $dashboardUrl . '?period=' . urlencode($periodInfo['prevPeriod']);
$nextUrl = $dashboardUrl . '?period=' . urlencode($periodInfo['nextPeriod']);
$currentUrl = $dashboardUrl . '?period=' . urlencode($periodInfo['currentPeriod']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Principal — Gestão Financeira Pessoal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Security::e($cssUrl) ?>">
</head>
<body class="ep-body">
    <div class="ep-app-shell">
        <?php
        $activeNav = 'dashboard';
        require __DIR__ . '/partials/sidebar.php';
        ?>

        <!-- Área Principal -->
        <div class="ep-main-wrapper">
            <header class="ep-topbar">
                <div class="ep-topbar-left">
                    <button id="ep-mobile-menu-btn" type="button" class="ep-mobile-menu-btn" aria-label="Abrir menu" aria-expanded="false" aria-controls="ep-sidebar">
                        &#9776;
                    </button>
                    <div>
                        <div class="ep-headline-sm">Painel Principal</div>
                    </div>
                </div>

                <div class="ep-topbar-actions">
                    <nav class="ep-month-nav" aria-label="Navegação por mês">
                        <a href="<?= Security::e($prevUrl) ?>" class="ep-month-btn" title="Mês anterior" aria-label="Mês anterior">&lsaquo;</a>
                        <span class="ep-month-label"><?= Security::e($periodInfo['label']) ?></span>
                        <a href="<?= Security::e($nextUrl) ?>" class="ep-month-btn" title="Próximo mês" aria-label="Próximo mês">&rsaquo;</a>
                    </nav>

                    <?php if (!$periodInfo['isCurrentMonth']): ?>
                        <a href="<?= Security::e($currentUrl) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Mês atual</a>
                    <?php endif; ?>

                    <button id="privacy-toggle-btn" type="button" class="ep-btn ep-btn-secondary ep-btn-sm" aria-pressed="false">
                        <svg id="privacy-icon-show" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg id="privacy-icon-hide" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                        <span id="privacy-toggle-label">Ocultar valores</span>
                    </button>
                </div>
            </header>

            <main class="ep-content">
                <div class="ep-page-header">
                    <div>
                        <h1 class="ep-headline-lg">Visão Geral Financeira</h1>
                        <p class="ep-text-muted">Resumo consolidado do seu orçamento em <?= Security::e($periodInfo['label']) ?>.</p>
                    </div>
                    <div class="ep-badge ep-badge-neutral ep-tnum">
                        <?= Security::e((string) $totalCount) ?> <?= $totalCount === 1 ? 'lançamento no mês' : 'lançamentos no mês' ?>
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

                <!-- Banner de Alertas de Vencimento -->
                <?php if ($overdueCount > 0): ?>
                    <div class="ep-alert-banner ep-alert-banner-critical" role="status">
                        <div>
                            <strong>Atenção:</strong> você possui <?= Security::e((string) $overdueCount) ?> <?= $overdueCount === 1 ? 'pendência vencida' : 'pendências vencidas' ?>
                            <?php if ($upcomingCount > 0): ?>
                                e <?= Security::e((string) $upcomingCount) ?> a vencer nos próximos 7 dias
                            <?php endif; ?>.
                        </div>
                        <div class="ep-tnum">
                            Total pendente: <strong data-privacy-value><?= Security::e(DashboardController::formatCurrency($alertsTotalAmount)) ?></strong>
                        </div>
                    </div>
                <?php elseif ($upcomingCount > 0): ?>
                    <div class="ep-alert-banner ep-alert-banner-warning" role="status">
                        <div>
                            <strong>Lembrete de vencimento:</strong> <?= Security::e((string) $upcomingCount) ?> <?= $upcomingCount === 1 ? 'conta vence' : 'contas vencem' ?> nos próximos 7 dias.
                        </div>
                        <div class="ep-tnum">
                            Total previsto: <strong data-privacy-value><?= Security::e(DashboardController::formatCurrency($alertsTotalAmount)) ?></strong>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="ep-alert-banner ep-alert-banner-success" role="status">
                        <div>
                            <strong>Tudo em dia:</strong> não há despesas ou faturas pendentes vencendo nos próximos 7 dias.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Cards KPI -->
                <section class="ep-kpi-grid" aria-label="Indicadores financeiros do mês">
                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-top">
                            <span class="ep-kpi-title">Saldo Mensal Previsto</span>
                            <span class="ep-badge <?= Security::e($balanceBadgeClass) ?>"><?= Security::e($balanceBadgeLabel) ?></span>
                        </div>
                        <div class="ep-kpi-value ep-tnum <?= Security::e($balanceClass) ?>" data-privacy-value>
                            <?= Security::e(DashboardController::formatCurrency($monthlyBalance)) ?>
                        </div>
                        <div class="ep-kpi-sub">
                            <span>Saldo realizado (pago/recebido)</span>
                            <strong class="ep-tnum" data-privacy-value><?= Security::e(DashboardController::formatCurrency($realizedBalance)) ?></strong>
                        </div>
                    </article>

                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-top">
                            <span class="ep-kpi-title">Total de Entradas</span>
                            <span class="ep-badge ep-badge-success">Receitas</span>
                        </div>
                        <div class="ep-kpi-value ep-tnum is-positive" data-privacy-value>
                            <?= Security::e(DashboardController::formatCurrency($totalIncome)) ?>
                        </div>
                        <div class="ep-kpi-sub">
                            <span>Recebido: <strong class="ep-tnum" data-privacy-value><?= Security::e(DashboardController::formatCurrency($paidIncome)) ?></strong></span>
                            <span>Pendente: <strong class="ep-tnum" data-privacy-value><?= Security::e(DashboardController::formatCurrency($pendingIncome)) ?></strong></span>
                        </div>
                    </article>

                    <article class="ep-card ep-kpi-card">
                        <div class="ep-kpi-top">
                            <span class="ep-kpi-title">Total de Saídas</span>
                            <span class="ep-badge ep-badge-critical">Despesas</span>
                        </div>
                        <div class="ep-kpi-value ep-tnum is-negative" data-privacy-value>
                            <?= Security::e(DashboardController::formatCurrency($totalExpense)) ?>
                        </div>
                        <div class="ep-kpi-sub">
                            <span>Pago: <strong class="ep-tnum" data-privacy-value><?= Security::e(DashboardController::formatCurrency($paidExpense)) ?></strong></span>
                            <span>Pendente: <strong class="ep-tnum" data-privacy-value><?= Security::e(DashboardController::formatCurrency($pendingExpense)) ?></strong></span>
                        </div>
                    </article>
                </section>

                <!-- Listagem Resumida + Alertas de Vencimento -->
                <section class="ep-dashboard-grid">
                    <div class="ep-card">
                        <div class="ep-panel-header">
                            <div>
                                <h2 class="ep-headline-sm">Lançamentos do Mês</h2>
                                <p class="ep-text-muted">Últimas movimentações registradas em <?= Security::e($periodInfo['label']) ?>.</p>
                            </div>
                        </div>

                        <?php if (empty($recentTransactions)): ?>
                            <div class="ep-empty-state">
                                Nenhuma transação registrada para <?= Security::e($periodInfo['label']) ?>.
                            </div>
                        <?php else: ?>
                            <div class="ep-table-wrap">
                                <table class="ep-table">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th>Descrição</th>
                                            <th>Categoria</th>
                                            <th>Status</th>
                                            <th class="ep-text-right">Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentTransactions as $tx): ?>
                                            <?php
                                            $isIncome = ($tx['category_type'] ?? '') === 'income';
                                            $isPaid = ($tx['status'] ?? '') === 'paid';
                                            $formattedDate = date('d/m/Y', strtotime((string) $tx['date']));
                                            $amountText = ($isIncome ? '+ ' : '- ') . DashboardController::formatCurrency((float) $tx['amount']);
                                            ?>
                                            <tr>
                                                <td class="ep-tnum"><?= Security::e($formattedDate) ?></td>
                                                <td>
                                                    <strong><?= Security::e((string) $tx['description']) ?></strong>
                                                    <?php if (!empty($tx['credit_card_name'])): ?>
                                                        <div class="ep-brand-subtitle">Cartão: <?= Security::e((string) $tx['credit_card_name']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= Security::e((string) $tx['category_name']) ?></td>
                                                <td>
                                                    <?php if ($isPaid): ?>
                                                        <span class="ep-badge ep-badge-success"><?= $isIncome ? 'Recebido' : 'Pago' ?></span>
                                                    <?php else: ?>
                                                        <span class="ep-badge ep-badge-warning">Pendente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="ep-text-right ep-tnum <?= $isIncome ? 'ep-amount-income' : 'ep-amount-expense' ?>" data-privacy-value>
                                                    <?= Security::e($amountText) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ep-card">
                        <div class="ep-panel-header">
                            <div>
                                <h2 class="ep-headline-sm">Alertas de Vencimento</h2>
                                <p class="ep-text-muted">Pendências vencidas ou nos próximos 7 dias.</p>
                            </div>
                        </div>

                        <?php if (empty($dueAlerts)): ?>
                            <div class="ep-empty-state">
                                Nenhum vencimento próximo encontrado.
                            </div>
                        <?php else: ?>
                            <ul class="ep-alert-list">
                                <?php foreach ($dueAlerts as $alert): ?>
                                    <?php
                                    $dueDateFormatted = date('d/m/Y', strtotime((string) $alert['due_date']));
                                    $isOverdue = !empty($alert['is_overdue']);
                                    $isDueToday = !empty($alert['is_due_today']);
                                    $badgeClass = $isOverdue ? 'ep-badge-critical' : 'ep-badge-warning';
                                    $badgeText = $isOverdue ? 'Vencida' : ($isDueToday ? 'Vence hoje' : 'A vencer');
                                    ?>
                                    <li class="ep-alert-item">
                                        <div>
                                            <div class="ep-alert-item-title"><?= Security::e((string) $alert['title']) ?></div>
                                            <div class="ep-alert-item-meta">
                                                <?= Security::e((string) $alert['subtitle']) ?> &bull; Venc.: <span class="ep-tnum"><?= Security::e($dueDateFormatted) ?></span>
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <div class="ep-tnum ep-amount-expense" data-privacy-value>
                                                <?= Security::e(DashboardController::formatCurrency((float) $alert['amount'])) ?>
                                            </div>
                                            <span class="ep-badge <?= Security::e($badgeClass) ?>" style="margin-top: 0.25rem;"><?= Security::e($badgeText) ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>"></script>
</body>
</html>
