<?php
// app/views/auth/login.php
$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$cssUrl = $basePrefix . '/assets/css/app.css';
$logoUrl = $basePrefix . '/assets/img/logo.svg';
$loginAction = $basePrefix . '/login';
$registerUrl = $basePrefix . '/register';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar — Gestão Financeira Pessoal</title>
    <link rel="stylesheet" href="<?= Security::e($cssUrl) ?>">
</head>
<body class="ep-body">
    <main class="ep-auth-shell">
        <section class="ep-card ep-auth-card" aria-labelledby="login-title">
            <div class="ep-brand">
                <img src="<?= Security::e($logoUrl) ?>" alt="FinFlow" class="ep-brand-logo">
                <div>
                    <div class="ep-headline-sm">FinFlow</div>
                    <div class="ep-brand-subtitle">Gestão Financeira Pessoal</div>
                </div>
            </div>

            <h1 id="login-title" class="ep-headline-lg" style="margin-bottom: 0.25rem;">Acesse sua conta</h1>
            <p class="ep-text-muted" style="margin-bottom: 1.5rem;">Entre com seu e-mail e senha para acompanhar seu orçamento.</p>

            <?php if (!empty($flashSuccess)): ?>
                <div class="ep-alert ep-alert-success" role="status"><?= Security::e($flashSuccess) ?></div>
            <?php endif; ?>

            <?php if (!empty($flashError)): ?>
                <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($flashError) ?></div>
            <?php endif; ?>

            <?php if (!empty($errors['general'])): ?>
                <div class="ep-alert ep-alert-error" role="alert"><?= Security::e($errors['general']) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= Security::e($loginAction) ?>" novalidate>
                <?= Security::csrfField() ?>

                <div class="ep-form-group">
                    <label for="email" class="ep-label">E-mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="ep-input<?= !empty($errors['email']) ? ' is-invalid' : '' ?>"
                        value="<?= Security::e($old['email'] ?? '') ?>"
                        placeholder="seu@email.com"
                        autocomplete="email"
                        required
                        autofocus
                    >
                    <?php if (!empty($errors['email'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="ep-form-group" style="margin-bottom: 1.5rem;">
                    <label for="password" class="ep-label">Senha</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="ep-input<?= !empty($errors['password']) ? ' is-invalid' : '' ?>"
                        placeholder="Digite sua senha"
                        autocomplete="current-password"
                        required
                    >
                    <?php if (!empty($errors['password'])): ?>
                        <div class="ep-field-error"><?= Security::e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="ep-btn ep-btn-primary ep-btn-block">Entrar</button>
            </form>

            <div class="ep-auth-footer">
                Ainda não tem uma conta?
                <a href="<?= Security::e($registerUrl) ?>" class="ep-link">Criar conta</a>
            </div>
        </section>
    </main>
</body>
</html>
