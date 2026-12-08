<?php
// app/views/partials/sidebar.php
// Barra lateral de navegação compartilhada entre as telas autenticadas.

$basePrefix = ($baseUrl ?? '') === '' ? '' : rtrim($baseUrl, '/');
$logoUrl = $basePrefix . '/assets/img/logo.svg';
$dashboardUrl = $basePrefix . '/dashboard';
$transactionsUrl = $basePrefix . '/transactions';
$cardsUrl = $basePrefix . '/cards';
$categoriesUrl = $basePrefix . '/categories';
$logoutUrl = $basePrefix . '/logout';
$currentNav = $activeNav ?? 'dashboard';

$userName = (string) ($user['name'] ?? 'Usuário');
$userEmail = (string) ($user['email'] ?? '');
$nameParts = preg_split('/\s+/', trim($userName)) ?: [];
$initials = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
}
if ($initials === '') {
    $initials = 'U';
}
?>
<div id="ep-sidebar-backdrop" class="ep-sidebar-backdrop" aria-hidden="true"></div>

<aside id="ep-sidebar" class="ep-sidebar" aria-label="Navegação principal">
    <div>
        <div class="ep-sidebar-header">
            <a href="<?= Security::e($dashboardUrl) ?>" class="ep-sidebar-brand">
                <img src="<?= Security::e($logoUrl) ?>" alt="FinFlow" class="ep-brand-logo">
                <div>
                    <div class="ep-headline-sm">FinFlow</div>
                    <div class="ep-brand-subtitle">Gestão Financeira</div>
                </div>
            </a>
            <button id="ep-sidebar-close-btn" type="button" class="ep-sidebar-close" aria-label="Fechar menu">
                &#10005;
            </button>
        </div>

        <nav class="ep-sidebar-nav">
            <div class="ep-nav-section-label">Operações Principais</div>
            <a href="<?= Security::e($dashboardUrl) ?>" class="ep-nav-link <?= $currentNav === 'dashboard' ? 'is-active' : '' ?>" <?= $currentNav === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <span class="ep-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                        <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                        <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                        <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                    </svg>
                    <span>Visão Geral</span>
                </span>
            </a>

            <a href="<?= Security::e($transactionsUrl) ?>" class="ep-nav-link <?= $currentNav === 'transactions' ? 'is-active' : '' ?>" <?= $currentNav === 'transactions' ? 'aria-current="page"' : '' ?>>
                <span class="ep-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                        <path d="M8 7h8"></path>
                        <path d="M8 11h8"></path>
                        <path d="M8 15h5"></path>
                    </svg>
                    <span>Transações</span>
                </span>
            </a>

            <a href="<?= Security::e($cardsUrl) ?>" class="ep-nav-link <?= $currentNav === 'cards' ? 'is-active' : '' ?>" <?= $currentNav === 'cards' ? 'aria-current="page"' : '' ?>>
                <span class="ep-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                    <span>Cartões e Faturas</span>
                </span>
            </a>

            <a href="<?= Security::e($categoriesUrl) ?>" class="ep-nav-link <?= $currentNav === 'categories' ? 'is-active' : '' ?>" <?= $currentNav === 'categories' ? 'aria-current="page"' : '' ?>>
                <span class="ep-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16"></path>
                        <path d="M4 12h16"></path>
                        <path d="M4 17h10"></path>
                    </svg>
                    <span>Categorias</span>
                </span>
            </a>
        </nav>
    </div>

    <div class="ep-sidebar-footer">
        <div class="ep-user-box">
            <div class="ep-user-avatar" aria-hidden="true"><?= Security::e($initials) ?></div>
            <div class="ep-user-meta">
                <div class="ep-user-name"><?= Security::e($userName) ?></div>
                <div class="ep-user-email"><?= Security::e($userEmail) ?></div>
            </div>
        </div>

        <form method="POST" action="<?= Security::e($logoutUrl) ?>">
            <?= Security::csrfField() ?>
            <button type="submit" class="ep-btn ep-btn-secondary ep-btn-sm ep-btn-block">Sair da conta</button>
        </form>
    </div>
</aside>
