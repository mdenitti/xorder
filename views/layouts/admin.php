<?php

declare(strict_types=1);

/**
 * Dedicated layout for the /admin backoffice.
 *
 * @var string $pageTitle
 * @var string $content
 * @var bool $isAdminAuthenticated
 * @var string|null $adminEmail
 * @var string $locale
 * @var array<int, string> $supportedLocales
 * @var array<int, array{type: string, message: string}> $flashes
 * @var string $currentPath
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $assetUrl
 * @var callable $csrfField
 */
$icons = require __DIR__ . '/icons.php';
$icon = static fn (string $name, string $class = 'nav-icon'): string => '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($icons[$name] ?? '') . '</svg>';
?>
<!DOCTYPE html>
<html lang="<?= $e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0c211b">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $e($pageTitle) ?> | <?= $e($t('brand.full')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= $e($assetUrl('/assets/css/app.css')) ?>">
    <?php foreach (($pageStyles ?? []) as $pageStyle): ?>
        <link rel="stylesheet" href="<?= $e($assetUrl('/assets/css/' . $pageStyle)) ?>">
    <?php endforeach; ?>
</head>
<body class="admin-body">
<header class="admin-header no-print">
    <div class="container admin-header-inner">
        <a href="<?= $e($url($isAdminAuthenticated ? '/admin' : '/admin/login')) ?>" class="admin-brand">
            <img src="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>" alt="" width="38" height="38" class="admin-brand-mark">
            <span class="admin-brand-text">
                <span class="admin-brand-name"><?= $e($t('brand.name')) ?></span>
                <span class="admin-brand-badge"><?= $e($t('admin.brand_sub')) ?></span>
            </span>
        </a>

        <?php if ($isAdminAuthenticated): ?>
            <nav class="admin-nav" aria-label="<?= $e($t('admin.nav_aria')) ?>">
                <a class="admin-nav-link <?= $currentPath === '/admin' ? 'is-active' : '' ?>" href="<?= $e($url('/admin')) ?>">
                    <?= $icon('customers') ?>
                    <span><?= $e($t('admin.nav_registrations')) ?></span>
                </a>
                <a class="admin-nav-link <?= $currentPath === '/admin/registrations/new' ? 'is-active' : '' ?>" href="<?= $e($url('/admin/registrations/new')) ?>">
                    <?= $icon('plus') ?>
                    <span><?= $e($t('admin.nav_new')) ?></span>
                </a>
                <a class="admin-nav-link" href="<?= $e($url('/admin/export/csv')) ?>">
                    <?= $icon('download') ?>
                    <span><?= $e($t('admin.nav_export')) ?></span>
                </a>
            </nav>
        <?php endif; ?>

        <div class="admin-header-actions">
            <div class="lang-switch admin-lang-switch" aria-label="<?= $e($t('nav.language')) ?>">
                <?php foreach ($supportedLocales as $loc): ?>
                    <a href="<?= $e($url($currentPath)) ?>?lang=<?= $e($loc) ?>" class="<?= $locale === $loc ? 'is-active' : '' ?>"><?= $e(strtoupper($loc)) ?></a>
                <?php endforeach; ?>
            </div>

            <a href="<?= $e($url('/')) ?>" class="admin-ghost-link"><?= $e($t('admin.back_to_site')) ?></a>

            <?php if ($isAdminAuthenticated): ?>
                <?php if ($adminEmail !== null): ?>
                    <span class="admin-user-pill" title="<?= $e($adminEmail) ?>"><?= $icon('shield') ?><span><?= $e($adminEmail) ?></span></span>
                <?php endif; ?>
                <form method="post" action="<?= $e($url('/admin/logout')) ?>" style="margin:0;">
                    <?= $csrfField() ?>
                    <button type="submit" class="btn btn-sm admin-logout-btn"><?= $e($t('nav.logout')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($flashes !== []): ?>
    <div class="container flash-wrap no-print">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= $e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')) ?>">
                <?= $e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main class="admin-main">
    <?= $content ?>
</main>

<footer class="site-footer no-print">
    <div class="container footer-inner">
        <div class="footer-brand">
            <img src="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>" alt="" width="24" height="24" class="footer-logo-mark">
            <span><strong><?= $e($t('brand.full')) ?></strong> · <?= $e($t('admin.brand_sub')) ?></span>
        </div>
        <div class="footer-links">
            <a href="<?= $e($url('/login')) ?>"><?= $e($t('admin.merchant_login_link')) ?></a>
            <a href="<?= $e($url('/')) ?>"><?= $e($t('admin.back_to_site')) ?></a>
            <span><?= $e($t('footer.rights')) ?></span>
        </div>
    </div>
</footer>

<script src="<?= $e($assetUrl('/assets/js/app.js')) ?>"></script>
</body>
</html>
