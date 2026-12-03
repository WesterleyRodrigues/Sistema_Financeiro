<?php
// app/views/auth/register.php
$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$logoUrl = $basePrefix . '/assets/img/logo.svg';
$registerAction = $basePrefix . '/register';
$loginUrl = $basePrefix . '/login';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta — Gestão Financeira Pessoal</title>
    <link rel="stylesheet" href="<?= Security::e($cssUrl) ?>">
</head>
<body class="ep-body">
    <main class="ep-auth-shell">
        <section class="ep-card ep-auth-card" aria-labelledby="register-title">
            <div class="ep-brand">
                <img src="<?= Security::e($logoUrl) ?>" alt="FinFlow" class="ep-brand-logo">
                <div>
                    <div class="ep-headline-sm">FinFlow</div>
                    <div class="ep-brand-subtitle">Gestão Financeira Pessoal</div>
                </div>
            </div>

            <h1 id="register-title" class="ep-headline-lg" style="margin-bottom: 0.25rem;">Criar nova conta</h1>
            <p class="ep-text-muted" style="margin-bottom: 1.5rem;">Cadastre-se para organizar suas finanças pessoais com segurança.</p>

            <?php if (!empty($flashError)): ?>
                <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($flashError) ?></div>
            <?php endif; ?>

            <?php if (!empty($errors['general'])): ?>
                <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($errors['general']) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= Security::e($registerAction) ?>" novalidate>
                <?= Security::csrfField() ?>

                <div class="ep-form-group">
                    <label for="name" class="ep-label">Nome completo</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="ep-input<?= !empty($errors['name']) ? ' is-invalid' : '' ?>"
                        value="<?= Security::e($old['name'] ?? '') ?>"
                        placeholder="Ex.: Maria Silva"
                        maxlength="100"
                        autocomplete="name"
                        required
                        autofocus
                    >
                    <?php if (!empty($errors['name'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="ep-form-group">
                    <label for="email" class="ep-label">E-mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="ep-input<?= !empty($errors['email']) ? ' is-invalid' : '' ?>"
                        value="<?= Security::e($old['email'] ?? '') ?>"
                        placeholder="seu@email.com"
                        maxlength="150"
                        autocomplete="email"
                        required
                    >
                    <?php if (!empty($errors['email'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="ep-form-group">
                    <label for="password" class="ep-label">Senha</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="ep-input<?= !empty($errors['password']) ? ' is-invalid' : '' ?>"
                        placeholder="Mínimo de 8 caracteres"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <?php if (!empty($errors['password'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['password']) ?></div>
                    <?php else: ?>
                        <div class="ep-field-hint">Use pelo menos 8 caracteres.</div>
                    <?php endif; ?>
                </div>

                <div class="ep-form-group" style="margin-bottom: 1.5rem;">
                    <label for="password_confirmation" class="ep-label">Confirmar senha</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="ep-input<?= !empty($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                        placeholder="Repita a senha"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <?php if (!empty($errors['password_confirmation'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['password_confirmation']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="ep-btn ep-btn-primary ep-btn-block">Criar conta</button>
            </form>

            <div class="ep-auth-footer">
                Já possui uma conta?
                <a href="<?= Security::e($loginUrl) ?>" class="ep-link">Fazer login</a>
            </div>
        </section>
    </main>
</body>
</html>
