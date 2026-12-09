<?php
// app/views/cards/index.php
// Listagem de cartões de crédito seguindo o design system Executive Precision.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$createUrl = $basePrefix . '/cards/create';
$invoicesUrl = $basePrefix . '/cards/invoices';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartões de Crédito - FinFlow</title>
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
                        <h1 class="ep-headline-lg">Cartões de Crédito</h1>
                        <p class="ep-body-sm ep-text-muted">Gerencie seus cartões, limites, fechamento e faturas mensais.</p>
                    </div>
                </div>
                <div class="ep-topbar-actions">
                    <a href="<?= Security::e($invoicesUrl) ?>" class="ep-btn ep-btn-secondary">Ver Faturas</a>
                    <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary">+ Novo Cartão</a>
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

                <section class="ep-card">
                    <div class="ep-card-header">
                        <h2 class="ep-headline-md">Meus Cartões</h2>
                        <span class="ep-badge ep-badge-neutral ep-tnum"><?= count($cards) ?> cadastrado(s)</span>
                    </div>

                    <?php if (empty($cards)): ?>
                        <div class="ep-empty-state">
                            <p class="ep-body-md">Você ainda não cadastrou nenhum cartão de crédito.</p>
                            <a href="<?= Security::e($createUrl) ?>" class="ep-btn ep-btn-primary">Cadastrar primeiro cartão</a>
                        </div>
                    <?php else: ?>
                        <div class="ep-table-wrap">
                            <table class="ep-table">
                                <thead>
                                    <tr>
                                        <th>Cartão</th>
                                        <th class="ep-text-right">Limite</th>
                                        <th class="ep-text-center">Fechamento</th>
                                        <th class="ep-text-center">Vencimento</th>
                                        <th class="ep-text-right">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cards as $card): ?>
                                        <?php
                                        $editUrl = $basePrefix . '/cards/edit?id=' . (int) $card['id'];
                                        $cardInvoicesUrl = $basePrefix . '/cards/invoices?card_id=' . (int) $card['id'];
                                        $deleteUrl = $basePrefix . '/cards/delete';
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= Security::e((string) $card['name']) ?></strong>
                                            </td>
                                            <td class="ep-text-right ep-tnum">
                                                <?= Security::e(CreditCardController::formatCurrency((float) $card['limit_amount'])) ?>
                                            </td>
                                            <td class="ep-text-center ep-tnum">
                                                Dia <?= str_pad((string) (int) $card['closing_day'], 2, '0', STR_PAD_LEFT) ?>
                                            </td>
                                            <td class="ep-text-center ep-tnum">
                                                Dia <?= str_pad((string) (int) $card['due_day'], 2, '0', STR_PAD_LEFT) ?>
                                            </td>
                                            <td class="ep-text-right">
                                                <div class="ep-table-actions">
                                                    <a href="<?= Security::e($cardInvoicesUrl) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Faturas</a>
                                                    <a href="<?= Security::e($editUrl) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Editar</a>
                                                    <?php if (!empty($card['has_links'])): ?>
                                                        <button type="button" class="ep-btn ep-btn-secondary ep-btn-sm" disabled title="Possui faturas ou transações vinculadas">Excluir</button>
                                                    <?php else: ?>
                                                        <form method="POST" action="<?= Security::e($deleteUrl) ?>" class="ep-inline-form" onsubmit="return confirm('Deseja realmente excluir este cartão?');">
                                                            <?= Security::csrfField() ?>
                                                            <input type="hidden" name="id" value="<?= (int) $card['id'] ?>">
                                                            <button type="submit" class="ep-btn ep-btn-danger ep-btn-sm">Excluir</button>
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

    <script src="<?= Security::e($jsUrl) ?>"></script>
</body>
</html>
