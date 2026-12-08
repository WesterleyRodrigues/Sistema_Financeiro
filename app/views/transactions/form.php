<?php
// app/views/transactions/form.php
// Formulário de cadastro e edição de transações.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$jsUrl = $basePrefix . '/assets/js/dashboard.js';
$transactionsUrl = $basePrefix . '/transactions';
$actionUrl = $isEdit ? ($basePrefix . '/transactions/edit') : ($basePrefix . '/transactions/create');

$amountValue = $transaction['amount'] !== '' && is_numeric($transaction['amount'])
    ? number_format((float) $transaction['amount'], 2, ',', '.')
    : (string) ($transaction['amount'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Editar Transação' : 'Nova Transação' ?> - Gestão Financeira Pessoal</title>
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
                        <h1 class="ep-headline-lg"><?= $isEdit ? 'Editar Transação' : 'Nova Transação' ?></h1>
                        <p class="ep-body-sm ep-muted">Preencha os dados do lançamento financeiro</p>
                    </div>
                </div>

                <div class="ep-topbar-actions">
                    <a href="<?= Security::e($transactionsUrl) ?>" class="ep-btn ep-btn-secondary ep-btn-sm">Voltar para lista</a>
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

                    <?php if (empty($categories)): ?>
                        <div class="ep-alert ep-alert-error" role="alert">
                            Você ainda não possui categorias cadastradas.
                            <a href="<?= Security::e($basePrefix . '/categories/create') ?>">Cadastre uma categoria</a> antes de registrar transações.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= Security::e($actionUrl) ?>" class="ep-form-grid">
                        <?= Security::csrfField() ?>
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="id" value="<?= (int) $transaction['id'] ?>">
                        <?php endif; ?>

                        <div class="ep-form-group ep-col-span-2">
                            <label for="description" class="ep-label">Descrição *</label>
                            <input type="text"
                                   id="description"
                                   name="description"
                                   maxlength="200"
                                   required
                                   class="ep-input"
                                   placeholder="Ex.: Supermercado, Salário, Aluguel"
                                   value="<?= Security::e((string) ($transaction['description'] ?? '')) ?>">
                        </div>

                        <div class="ep-form-group">
                            <label for="amount" class="ep-label">Valor (R$) *</label>
                            <input type="text"
                                   id="amount"
                                   name="amount"
                                   required
                                   class="ep-input ep-tnum"
                                   placeholder="0,00"
                                   value="<?= Security::e($amountValue) ?>">
                        </div>

                        <div class="ep-form-group">
                            <label for="date" class="ep-label">Data *</label>
                            <input type="date"
                                   id="date"
                                   name="date"
                                   required
                                   class="ep-input"
                                   value="<?= Security::e((string) ($transaction['date'] ?? date('Y-m-d'))) ?>">
                        </div>

                        <div class="ep-form-group">
                            <label for="category_id" class="ep-label">Categoria *</label>
                            <select id="category_id" name="category_id" required class="ep-input">
                                <option value="">Selecione...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($transaction['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                                        <?= Security::e($cat['name']) ?> (<?= $cat['type'] === 'income' ? 'Receita' : 'Despesa' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ep-form-group">
                            <label for="credit_card_id" class="ep-label">Cartão de Crédito (opcional)</label>
                            <select id="credit_card_id" name="credit_card_id" class="ep-input">
                                <option value="">Sem cartão (dinheiro / conta)</option>
                                <?php foreach ($cards as $card): ?>
                                    <option value="<?= (int) $card['id'] ?>" <?= (int) ($transaction['credit_card_id'] ?? 0) === (int) $card['id'] ? 'selected' : '' ?>>
                                        <?= Security::e($card['name']) ?> (vence dia <?= (int) $card['due_day'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ep-form-group">
                            <label for="status" class="ep-label">Status *</label>
                            <select id="status" name="status" required class="ep-input">
                                <option value="pending" <?= ($transaction['status'] ?? 'pending') === 'pending' ? 'selected' : '' ?>>Pendente</option>
                                <option value="paid" <?= ($transaction['status'] ?? '') === 'paid' ? 'selected' : '' ?>>Pago / Recebido</option>
                            </select>
                        </div>

                        <div class="ep-form-group ep-checkbox-group">
                            <label class="ep-checkbox-label">
                                <input type="checkbox"
                                       name="is_recurring"
                                       value="1"
                                       <?= !empty($transaction['is_recurring']) ? 'checked' : '' ?>>
                                <span>Lançamento recorrente mensal</span>
                            </label>
                            <p class="ep-body-sm ep-muted">Quando marcado, o sistema replica automaticamente nos próximos meses.</p>
                        </div>

                        <div class="ep-form-actions ep-col-span-2">
                            <a href="<?= Security::e($transactionsUrl) ?>" class="ep-btn ep-btn-secondary">Cancelar</a>
                            <button type="submit" class="ep-btn ep-btn-primary">
                                <?= $isEdit ? 'Salvar alterações' : 'Registrar transação' ?>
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
