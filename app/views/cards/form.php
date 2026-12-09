<?php
// app/views/cards/form.php
// Formulário de cadastro e edição de cartão de crédito.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$backUrl = $basePrefix . '/cards';
$actionUrl = $isEdit ? ($basePrefix . '/cards/edit') : ($basePrefix . '/cards/create');
$pageTitle = $isEdit ? 'Editar Cartão de Crédito' : 'Novo Cartão de Crédito';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($pageTitle) ?> - FinFlow</title>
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
                        <h1 class="ep-headline-lg"><?= Security::e($pageTitle) ?></h1>
                        <p class="ep-body-sm ep-text-muted">Defina o nome, limite e dias de fechamento e vencimento da fatura.</p>
                    </div>
                </div>
                <div class="ep-topbar-actions">
                    <a href="<?= Security::e($backUrl) ?>" class="ep-btn ep-btn-secondary">Voltar</a>
                </div>
            </header>

            <main class="ep-content">
                <section class="ep-card ep-form-card">
                    <?php if (!empty($errors)): ?>
                        <div class="ep-alert ep-alert-error" role="alert">
                            <ul class="ep-error-list">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= Security::e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= Security::e($actionUrl) ?>" class="ep-form">
                        <?= Security::csrfField() ?>
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="id" value="<?= (int) ($card['id'] ?? 0) ?>">
                        <?php endif; ?>

                        <div class="ep-form-group">
                            <label for="name" class="ep-label">Nome do cartão</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="ep-input"
                                maxlength="100"
                                required
                                placeholder="Ex.: Nubank Principal, Itaú Platinum"
                                value="<?= Security::e((string) ($card['name'] ?? '')) ?>"
                            >
                        </div>

                        <div class="ep-form-group">
                            <label for="limit_amount" class="ep-label">Limite total (R$)</label>
                            <input
                                type="text"
                                id="limit_amount"
                                name="limit_amount"
                                class="ep-input ep-tnum"
                                required
                                placeholder="Ex.: 5000,00"
                                value="<?= Security::e((string) ($card['limit_amount'] ?? '')) ?>"
                            >
                        </div>

                        <div class="ep-form-row">
                            <div class="ep-form-group">
                                <label for="closing_day" class="ep-label">Dia de fechamento (1 a 31)</label>
                                <input
                                    type="number"
                                    id="closing_day"
                                    name="closing_day"
                                    class="ep-input ep-tnum"
                                    min="1"
                                    max="31"
                                    required
                                    value="<?= Security::e((string) ($card['closing_day'] ?? '10')) ?>"
                                >
                            </div>

                            <div class="ep-form-group">
                                <label for="due_day" class="ep-label">Dia de vencimento (1 a 31)</label>
                                <input
                                    type="number"
                                    id="due_day"
                                    name="due_day"
                                    class="ep-input ep-tnum"
                                    min="1"
                                    max="31"
                                    required
                                    value="<?= Security::e((string) ($card['due_day'] ?? '17')) ?>"
                                >
                            </div>
                        </div>

                        <div class="ep-form-actions">
                            <a href="<?= Security::e($backUrl) ?>" class="ep-btn ep-btn-secondary">Cancelar</a>
                            <button type="submit" class="ep-btn ep-btn-primary">
                                <?= $isEdit ? 'Salvar alterações' : 'Cadastrar cartão' ?>
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script src="<?= Security::e($jsUrl) ?>"></script>
</body>
</html>
