<?php $currentUser = $_SESSION['user'] ?? null; ?>
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if (is_array($currentUser)): ?>
<header class="daan-dashboard-topbar">
    <nav class="daan-dashboard-topbar-inner mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="Dashboard navigation">
        <a href="<?= ($currentUser['role'] ?? '') === 'administrator' ? '/admin' : '/dashboard' ?>" class="daan-brand">
            <span class="daan-brand-mark" aria-hidden="true"><i data-lucide="route"></i></span>
            <span>DAAN</span>
        </a>
        <div class="daan-topbar-actions">
            <a class="daan-topbar-public-link" href="/information">Public information</a>
            <span class="daan-account-name"><?= e($currentUser['name'] ?? 'Account') ?></span>
            <form action="/logout" method="post" class="inline-form">
                <?= csrf_field() ?>
                <button class="text-link" type="submit">Sign out</button>
            </form>
        </div>
    </nav>
</header>
<?php else: ?>
<header class="daan-public-header<?= ($path ?? '') === '/' ? ' daan-public-header-home' : '' ?>" data-public-header>
    <nav class="daan-navbar mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="Main navigation">
        <a href="/" class="daan-brand" aria-label="DAAN home" <?= ($path ?? '') === '/' ? 'aria-current="page"' : '' ?>>
            <span class="daan-brand-mark" aria-hidden="true"><i data-lucide="route"></i></span>
            <span>DAAN</span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-links" aria-label="Toggle navigation">
            <i data-lucide="menu"></i>
        </button>
        <div id="primary-links" class="nav-links">
            <a href="/" <?= ($path ?? '') === '/' ? 'aria-current="page"' : '' ?>>Home</a>
            <a href="/about" <?= ($path ?? '') === '/about' ? 'aria-current="page"' : '' ?>>About</a>
            <a href="<?= ($path ?? '') === '/' ? '#features' : '/#features' ?>">Features</a>
            <a href="<?= ($path ?? '') === '/' ? '#learning-resources' : '/#learning-resources' ?>">Learning resources</a>
            <a href="<?= ($path ?? '') === '/' ? '#faq' : '/#faq' ?>">FAQ</a>
            <a href="/login">Sign in</a>
            <a class="daan-button daan-button-primary" href="/register">Get started</a>
        </div>
    </nav>
</header>
<?php endif; ?>
