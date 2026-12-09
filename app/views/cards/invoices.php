<?php
// app/views/cards/invoices.php
// Tela de visualização de faturas de cartão de crédito.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$cardsUrl = $basePrefix . '/cards';
$invoicesUrl = $basePrefix . '/cards/invoices';
$statusUpdateUrl = $basePrefix . '/cards/invoices/status';

$statusLabels = [
    'open' => ['label' => 'Aberta', 'class' => 'ep-badge-warning'],
    'closed' => ['label' => 'Fechada', 'class' => 'ep-badge-neutral'],
    'paid' => ['label' => 'Paga', 'class' => 'ep-badge-success'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faturas de Cartão - FinFlow</title>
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
                    <button id="ep-mobile-menu-btn" type="button" class="ep-mobile-menu-btn" aria-label="Abrir menu">
                        &#9776;
                    </button>
                    <div>
                        <h1 class="ep-headline-lg">Faturas de Cartão</h1>
                        <p class="ep-body-sm ep-text-muted">Acompanhe o ciclo mensal, vencimentos e lançamentos por cartão.</p>
                    </div>
                </div>
                <div class="ep-topbar-actions">
                    <a href="<?= Security::e($cardsUrl) ?>" class="ep-btn ep-btn-secondary">Voltar aos Cartões</a>
                </div>
            </header>

            <main class="ep-content">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="ep-alert ep-alert-success" role="status"><?= Security::e($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if (!empty($flashError)): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($flashError) ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($error) ?></div>
                <?php endif; ?>

                <section class="ep-card ep-mb-lg">
                    <form method="GET" action="<?= Security::e($invoicesUrl) ?>" class="ep-filter-bar">
                        <div class="ep-form-group">
                            <label for="card_id" class="ep-label">Cartão</label>
                            <select id="card_id" name="card_id" class="ep-input">
                                <option value="">Todos os cartões</option>
                                <?php foreach ($cards as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= ($cardId === (int) $c['id']) ? 'selected' : '' ?>>
                                        <?= Security::e((string) $c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ep-form-group">
                            <label for="month" class="ep-label">Mês de referência</label>
                            <input
                                type="month"
                                id="month"
                                name="month"
                                class="ep-input ep-tnum"
                                value="<?= Security::e((string) ($monthFilter ?? '')) ?>"
                            >
                        </div>
                        <div class="ep-filter-actions">
                            <button type="submit" class="ep-btn ep-btn-primary">Filtrar</button>
                            <a href="<?= Security::e($invoicesUrl) ?>" class="ep-btn ep-btn-secondary">Limpar</a>
                        </div>
                    </form>
                </section>

                <?php if (empty($invoices)): ?>
                    <section class="ep-card">
                        <div class="ep-empty-state">
                            <p class="ep-body-md">Nenhuma fatura encontrada para os filtros selecionados.</p>
                            <p class="ep-body-sm ep-text-muted">As faturas são geradas automaticamente ao lançar despesas no cartão de crédito.</p>
                        </div>
                    </section>
                <?php else: ?>
                    <div class="ep-grid-2">
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <h2 class="ep-headline-md">Faturas</h2>
                                <span class="ep-badge ep-badge-neutral ep-tnum"><?= count($invoices) ?></span>
                            </div>
                            <div class="ep-table-wrap">
                                <table class="ep-table">
                                    <thead>
                                        <tr>
                                            <th>Cartão / Mês</th>
                                            <th>Vencimento</th>
                                            <th class="ep-text-right">Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($invoices as $inv): ?>
                                            <?php
                                            $isSelected = $selectedInvoice && (int) $selectedInvoice['id'] === (int) $inv['id'];
                                            $st = $statusLabels[$inv['status']] ?? ['label' => $inv['status'], 'class' => 'ep-badge-neutral'];
                                            $detailUrl = $invoicesUrl . '?invoice_id=' . (int) $inv['id']
                                                . ($cardId ? '&card_id=' . (int) $cardId : '')
                                                . ($monthFilter ? '&month=' . urlencode($monthFilter) : '');
                                            ?>
                                            <tr class="<?= $isSelected ? 'is-selected' : '' ?>">
                                                <td>
                                                    <a href="<?= Security::e($detailUrl) ?>" class="ep-link-strong">
                                                        <?= Security::e((string) $inv['card_name']) ?>
                                                    </a>
                                                    <div class="ep-body-sm ep-text-muted ep-tnum"><?= Security::e((string) $inv['month_reference']) ?></div>
                                                </td>
                                                <td class="ep-tnum">
                                                    <?= Security::e(date('d/m/Y', strtotime((string) $inv['due_date']))) ?>
                                                </td>
                                                <td class="ep-text-right ep-tnum">
                                                    <?= Security::e(CreditCardController::formatCurrency((float) ($inv['total_amount'] ?? 0))) ?>
                                                </td>
                                                <td>
                                                    <span class="ep-badge <?= Security::e($st['class']) ?>"><?= Security::e($st['label']) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <?php if ($selectedInvoice): ?>
                            <?php $selSt = $statusLabels[$selectedInvoice['status']] ?? ['label' => $selectedInvoice['status'], 'class' => 'ep-badge-neutral']; ?>
                            <section class="ep-card">
                                <div class="ep-card-header">
                                    <div>
                                        <h2 class="ep-headline-md"><?= Security::e((string) $selectedInvoice['card_name']) ?></h2>
                                        <p class="ep-body-sm ep-text-muted ep-tnum">
                                            Referência <?= Security::e((string) $selectedInvoice['month_reference']) ?>
                                            &middot; Vencimento <?= Security::e(date('d/m/Y', strtotime((string) $selectedInvoice['due_date']))) ?>
                                        </p>
                                    </div>
                                    <span class="ep-badge <?= Security::e($selSt['class']) ?>"><?= Security::e($selSt['label']) ?></span>
                                </div>

                                <div class="ep-invoice-summary">
                                    <div>
                                        <span class="ep-body-sm ep-text-muted">Total da Fatura</span>
                                        <div class="ep-metric-num-md ep-tnum">
                                            <?= Security::e(CreditCardController::formatCurrency((float) ($selectedInvoice['total_amount'] ?? 0))) ?>
                                        </div>
                                    </div>
                                    <form method="POST" action="<?= Security::e($statusUpdateUrl) ?>" class="ep-inline-form">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="invoice_id" value="<?= (int) $selectedInvoice['id'] ?>">
                                        <select name="status" class="ep-input ep-input-sm" aria-label="Alterar status da fatura">
                                            <option value="open" <?= $selectedInvoice['status'] === 'open' ? 'selected' : '' ?>>Aberta</option>
                                            <option value="closed" <?= $selectedInvoice['status'] === 'closed' ? 'selected' : '' ?>>Fechada</option>
                                            <option value="paid" <?= $selectedInvoice['status'] === 'paid' ? 'selected' : '' ?>>Paga</option>
                                        </select>
                                        <button type="submit" class="ep-btn ep-btn-secondary ep-btn-sm">Atualizar</button>
                                    </form>
                                </div>

                                <?php if (empty($invoiceTransactions)): ?>
                                    <div class="ep-empty-state">
                                        <p class="ep-body-sm ep-text-muted">Nenhum lançamento neste ciclo de fatura.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="ep-table-wrap">
                                        <table class="ep-table">
                                            <thead>
                                                <tr>
                                                    <th>Data</th>
                                                    <th>Descrição</th>
                                                    <th class="ep-text-right">Valor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($invoiceTransactions as $tx): ?>
                                                    <tr>
                                                        <td class="ep-tnum"><?= Security::e(date('d/m/Y', strtotime((string) $tx['date']))) ?></td>
                                                        <td>
                                                            <div><?= Security::e((string) $tx['description']) ?></div>
                                                            <?php if (!empty($tx['category_name'])): ?>
                                                                <span class="ep-body-sm ep-text-muted"><?= Security::e((string) $tx['category_name']) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="ep-text-right ep-tnum">
                                                            <?= Security::e(CreditCardController::formatCurrency((float) $tx['amount'])) ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>"></script>
</body>
</html>
