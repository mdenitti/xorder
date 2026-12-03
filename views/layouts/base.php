<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $content
 * @var \App\Models\User|null $user
 * @var string $locale
 * @var array<int, string> $supportedLocales
 * @var array<int, array{type: string, message: string}> $flashes
 * @var string $currentPath
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 * @var array<int, string> $featureNames
 */
$icons = require __DIR__ . '/icons.php';
$icon = static fn (string $name, string $class = 'nav-icon'): string => '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($icons[$name] ?? '') . '</svg>';

$moreItems = [
    ['/app/day-plan', 'nav.day_plan'],
    ['/app/order-check', 'nav.order_check'],
    ['/app/insights', 'nav.insights'],
    ['/app/menu', 'nav.menu'],
    ['/app/reviews', 'nav.reviews'],
    ['/app/newsletter', 'nav.newsletter'],
    ['/app/shopping-list', 'nav.shopping_list'],
    ['/app/cheese-board', 'nav.cheese_board'],
];
$moreActive = false;
foreach ($moreItems as [$morePath]) {
    if (str_starts_with($currentPath, $morePath)) {
        $moreActive = true;
        break;
    }
}
$bottomMoreActive = $moreActive
    || $currentPath === '/app/products'
    || $currentPath === '/app/settings'
    || str_starts_with($currentPath, '/features');

$tourPayload = ($user ?? null) !== null
    && isset($onboarding, $request)
    && $onboarding instanceof \App\Services\OnboardingTourService
    && $request instanceof \App\Core\Request
    ? $onboarding->payloadFor($user, $request)
    : null;
$tourStartUrl = ($user ?? null) !== null
    && isset($onboarding, $request)
    && $onboarding instanceof \App\Services\OnboardingTourService
    && $request instanceof \App\Core\Request
    ? $onboarding->startUrlFor($user, $request)
    : null;
?>
<!DOCTYPE html>
<html lang="<?= $e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#14332b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title><?= $e($pageTitle) ?> | <?= $e($t('brand.full')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= $e($assetUrl('/assets/css/app.css')) ?>">
    <?php foreach (($pageStyles ?? []) as $pageStyle): ?>
        <link rel="stylesheet" href="<?= $e($assetUrl('/assets/css/' . $pageStyle)) ?>">
    <?php endforeach; ?>
    <?php if ($tourPayload !== null): ?>
        <link rel="stylesheet" href="<?= $e($assetUrl('/assets/vendor/driver.js/driver.css')) ?>">
        <link rel="stylesheet" href="<?= $e($assetUrl('/assets/css/onboarding-tour.css')) ?>">
    <?php endif; ?>
</head>
<body class="<?= $user !== null ? 'has-bottom-nav' : '' ?>">
<header class="site-header no-print">
    <div class="container header-inner">
        <a href="<?= $e($url($user !== null ? '/app' : '/')) ?>" class="brand-mark">
            <svg class="brand-logo-svg" width="46" height="46" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <defs>
                  <linearGradient id="xo-hdr-pine" x1="6" y1="6" x2="42" y2="42" gradientUnits="userSpaceOnUse">
                    <stop offset="0" stop-color="#1f4d41"/><stop offset=".55" stop-color="#14332b"/><stop offset="1" stop-color="#0c211b"/>
                  </linearGradient>
                  <linearGradient id="xo-hdr-gold" x1="13" y1="30" x2="25" y2="18" gradientUnits="userSpaceOnUse">
                    <stop offset="0" stop-color="#b2771f"/><stop offset=".55" stop-color="#d9a046"/><stop offset="1" stop-color="#f2d38c"/>
                  </linearGradient>
                </defs>
                <path d="M8 8 H40 a4 4 0 0 1 4 4 V20.5 a3.5 3.5 0 0 0 0 7 V36 a4 4 0 0 1 -4 4 H8 a4 4 0 0 1 -4 -4 V27.5 a3.5 3.5 0 0 0 0 -7 V12 a4 4 0 0 1 4 -4 Z" fill="url(#xo-hdr-pine)"/>
                <path d="M33 12 V36" stroke="#f6efe1" stroke-opacity=".45" stroke-width="1.2" stroke-dasharray="1.6 2.2" stroke-linecap="round"/>
                <path d="M24.4 18.4 L13.6 29.6" stroke="#f6efe1" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                <path d="M13.6 18.4 L24.4 29.6" stroke="url(#xo-hdr-gold)" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                <path d="M38.5 20.6 Q38.85 23.65 41.9 24 Q38.85 24.35 38.5 27.4 Q38.15 24.35 35.1 24 Q38.15 23.65 38.5 20.6 Z" fill="#e9be6c"/>
            </svg>
            <span class="brand-wordmark">
                <span class="brand-name"><?= $e($t('brand.name')) ?></span>
                <span class="brand-sub"><?= $e($t('brand.by')) ?></span>
            </span>
        </a>

        <nav class="main-nav"<?= $user !== null ? ' data-tour="dash-nav"' : '' ?>>
            <?php if ($featureNames !== []): ?>
                <a class="nav-link nav-link-features <?= str_starts_with($currentPath, '/features') ? 'is-active' : '' ?>" href="<?= $e($url('/features')) ?>">Features</a>
            <?php endif; ?>
            <?php if ($user !== null): ?>
                <a class="nav-link <?= $currentPath === '/app' ? 'is-active' : '' ?>" href="<?= $e($url('/app')) ?>"><?= $icon('dashboard') ?><?= $e($t('nav.dashboard')) ?></a>
                <a class="nav-link <?= str_starts_with($currentPath, '/app/orders') ? 'is-active' : '' ?>" href="<?= $e($url('/app/orders')) ?>"><?= $icon('orders') ?><?= $e($t('nav.orders')) ?></a>
                <a class="nav-link <?= str_starts_with($currentPath, '/app/customers') ? 'is-active' : '' ?>" href="<?= $e($url('/app/customers')) ?>"><?= $icon('customers') ?><?= $e($t('nav.customers')) ?></a>
                <a class="nav-link <?= $currentPath === '/app/kitchen' ? 'is-active' : '' ?>" href="<?= $e($url('/app/kitchen')) ?>"><?= $icon('kitchen') ?><?= $e($t('nav.kitchen')) ?></a>
                <a class="nav-link <?= $currentPath === '/app/products' ? 'is-active' : '' ?>" href="<?= $e($url('/app/products')) ?>"><?= $icon('products') ?><?= $e($t('nav.products')) ?></a>
                <details class="nav-more" data-tour="dash-more">
                    <summary class="nav-link <?= $moreActive ? 'is-active' : '' ?>"><?= $icon('more') ?><?= $e($t('nav.more')) ?></summary>
                    <div class="nav-more-list">
                        <?php foreach ($moreItems as [$morePath, $moreKey]): ?>
                            <a class="nav-more-link <?= str_starts_with($currentPath, $morePath) ? 'is-active' : '' ?>" href="<?= $e($url($morePath)) ?>"><?= $icon(substr($moreKey, 4)) ?><?= $e($t($moreKey)) ?></a>
                        <?php endforeach; ?>
                        <?php if ($tourStartUrl !== null): ?>
                            <div class="nav-more-divider"></div>
                            <a class="nav-more-link" href="<?= $e($tourStartUrl) ?>" data-onb-start><?= $icon('tour') ?><?= $e($t('nav.tour')) ?></a>
                        <?php endif; ?>
                    </div>
                </details>
            <?php else: ?>
                <a class="nav-link" href="<?= $e($url('/#voordelen')) ?>"><?= $e($t('nav.features')) ?></a>
                <a class="nav-link" href="<?= $e($url('/#excel-backup')) ?>"><?= $e($t('nav.excel')) ?></a>
                <a class="nav-link" href="<?= $e($url('/#waarom-gratis')) ?>"><?= $e($t('nav.why_free')) ?></a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <div class="lang-switch" aria-label="<?= $e($t('nav.language')) ?>">
                <?php foreach ($supportedLocales as $loc): ?>
                    <a href="<?= $e($url($currentPath)) ?>?lang=<?= $e($loc) ?>" class="<?= $locale === $loc ? 'is-active' : '' ?>"><?= $e(strtoupper($loc)) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if ($user !== null): ?>
                <?php if ($tourStartUrl !== null): ?>
                    <a class="nav-link nav-icon-only" href="<?= $e($tourStartUrl) ?>" data-onb-start aria-label="<?= $e($t('nav.tour')) ?>" title="<?= $e($t('nav.tour')) ?>"><?= $icon('tour') ?></a>
                <?php endif; ?>
                <a class="nav-link nav-icon-only <?= $currentPath === '/app/settings' ? 'is-active' : '' ?>" href="<?= $e($url('/app/settings')) ?>" aria-label="<?= $e($t('nav.settings')) ?>" title="<?= $e($t('nav.settings')) ?>"><?= $icon('settings') ?></a>
                <a href="<?= $e($url('/app/export/xlsx')) ?>" class="btn btn-excel btn-sm" aria-label="<?= $e($t('nav.backup_now')) ?>" title="<?= $e($t('nav.backup_now')) ?>"><?= $icon('excel', 'nav-icon nav-icon-excel') ?></a>
                <form method="post" action="<?= $e($url('/logout')) ?>" style="margin:0;">
                    <?= $csrfField() ?>
                    <button type="submit" class="btn btn-outline btn-sm"><?= $e($t('nav.logout')) ?></button>
                </form>
            <?php else: ?>
                <a href="<?= $e($url('/login')) ?>" class="btn btn-outline btn-sm header-login-btn"><?= $e($t('nav.login')) ?></a>
                <a href="<?= $e($url('/#registreren')) ?>" class="btn btn-primary btn-sm header-register-btn"><?= $e($t('nav.register')) ?></a>
            <?php endif; ?>

            <button
                type="button"
                class="nav-toggle"
                id="mobile-nav-toggle"
                data-drawer-toggle
                aria-expanded="false"
                aria-controls="mobile-nav-drawer"
                aria-label="<?= $e($t('nav.menu_open')) ?>"
            >
                <span class="nav-toggle-bars" aria-hidden="true">
                    <span></span><span></span><span></span>
                </span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-nav-backdrop no-print" id="mobile-nav-backdrop" hidden></div>
<aside
    class="mobile-nav-drawer no-print"
    id="mobile-nav-drawer"
    role="dialog"
    aria-modal="true"
    aria-label="<?= $e($t('nav.drawer_aria')) ?>"
    aria-hidden="true"
    hidden
>
    <div class="mobile-drawer-head">
        <div class="mobile-drawer-brand">
            <img src="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>" alt="" width="32" height="32">
            <div>
                <div class="mobile-drawer-title"><?= $e($user !== null ? $user->businessName : $t('brand.name')) ?></div>
                <div class="mobile-drawer-sub"><?= $e($t('brand.full')) ?></div>
            </div>
        </div>
        <button type="button" class="mobile-drawer-close" id="mobile-nav-close" aria-label="<?= $e($t('nav.menu_close')) ?>">
            <?= $icon('close') ?>
        </button>
    </div>

    <div class="mobile-drawer-body">
        <?php if ($user !== null): ?>
            <nav class="mobile-drawer-section" aria-label="<?= $e($t('nav.drawer_aria')) ?>">
                <a class="mobile-drawer-link <?= $currentPath === '/app' ? 'is-active' : '' ?>" href="<?= $e($url('/app')) ?>"><?= $icon('dashboard') ?><span><?= $e($t('nav.dashboard')) ?></span></a>
                <a class="mobile-drawer-link <?= str_starts_with($currentPath, '/app/orders') ? 'is-active' : '' ?>" href="<?= $e($url('/app/orders')) ?>"><?= $icon('orders') ?><span><?= $e($t('nav.orders')) ?></span></a>
                <a class="mobile-drawer-link <?= str_starts_with($currentPath, '/app/customers') ? 'is-active' : '' ?>" href="<?= $e($url('/app/customers')) ?>"><?= $icon('customers') ?><span><?= $e($t('nav.customers')) ?></span></a>
                <a class="mobile-drawer-link <?= $currentPath === '/app/kitchen' ? 'is-active' : '' ?>" href="<?= $e($url('/app/kitchen')) ?>"><?= $icon('kitchen') ?><span><?= $e($t('nav.kitchen')) ?></span></a>
                <a class="mobile-drawer-link <?= $currentPath === '/app/products' ? 'is-active' : '' ?>" href="<?= $e($url('/app/products')) ?>"><?= $icon('products') ?><span><?= $e($t('nav.products')) ?></span></a>
            </nav>

            <div class="mobile-drawer-label"><?= $e($t('nav.tools')) ?></div>
            <nav class="mobile-drawer-grid" aria-label="<?= $e($t('nav.tools')) ?>">
                <?php foreach ($moreItems as [$morePath, $moreKey]): ?>
                    <a class="mobile-drawer-tile <?= str_starts_with($currentPath, $morePath) ? 'is-active' : '' ?>" href="<?= $e($url($morePath)) ?>">
                        <?= $icon(substr($moreKey, 4)) ?>
                        <span><?= $e($t($moreKey)) ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if ($featureNames !== []): ?>
                    <a class="mobile-drawer-tile <?= str_starts_with($currentPath, '/features') ? 'is-active' : '' ?>" href="<?= $e($url('/features')) ?>">
                        <?= $icon('features') ?>
                        <span>Features</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="mobile-drawer-label"><?= $e($t('nav.account')) ?></div>
            <div class="mobile-drawer-section">
                <a class="mobile-drawer-link <?= $currentPath === '/app/settings' ? 'is-active' : '' ?>" href="<?= $e($url('/app/settings')) ?>"><?= $icon('settings') ?><span><?= $e($t('nav.settings')) ?></span></a>
                <a class="mobile-drawer-link mobile-drawer-excel" href="<?= $e($url('/app/export/xlsx')) ?>"><?= $icon('excel', 'nav-icon nav-icon-excel') ?><span><?= $e($t('nav.backup_now')) ?></span></a>
                <?php if ($tourStartUrl !== null): ?>
                    <a class="mobile-drawer-link" href="<?= $e($tourStartUrl) ?>" data-onb-start><?= $icon('tour') ?><span><?= $e($t('nav.tour')) ?></span></a>
                <?php endif; ?>
            </div>

            <div class="mobile-drawer-footer">
                <div class="mobile-drawer-lang">
                    <span><?= $e($t('nav.language')) ?></span>
                    <div class="lang-switch" aria-label="<?= $e($t('nav.language')) ?>">
                        <?php foreach ($supportedLocales as $loc): ?>
                            <a href="<?= $e($url($currentPath)) ?>?lang=<?= $e($loc) ?>" class="<?= $locale === $loc ? 'is-active' : '' ?>"><?= $e(strtoupper($loc)) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <form method="post" action="<?= $e($url('/logout')) ?>" style="margin:0;">
                    <?= $csrfField() ?>
                    <button type="submit" class="btn btn-outline mobile-drawer-logout">
                        <?= $icon('logout') ?>
                        <span><?= $e($t('nav.logout')) ?></span>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <nav class="mobile-drawer-section" aria-label="<?= $e($t('nav.drawer_aria')) ?>">
                <a class="mobile-drawer-link" href="<?= $e($url('/#voordelen')) ?>"><?= $e($t('nav.features')) ?></a>
                <a class="mobile-drawer-link" href="<?= $e($url('/#excel-backup')) ?>"><?= $e($t('nav.excel')) ?></a>
                <a class="mobile-drawer-link" href="<?= $e($url('/#waarom-gratis')) ?>"><?= $e($t('nav.why_free')) ?></a>
                <?php if ($featureNames !== []): ?>
                    <a class="mobile-drawer-link <?= str_starts_with($currentPath, '/features') ? 'is-active' : '' ?>" href="<?= $e($url('/features')) ?>">Features</a>
                <?php endif; ?>
            </nav>

            <div class="mobile-drawer-footer">
                <div class="mobile-drawer-lang">
                    <span><?= $e($t('nav.language')) ?></span>
                    <div class="lang-switch" aria-label="<?= $e($t('nav.language')) ?>">
                        <?php foreach ($supportedLocales as $loc): ?>
                            <a href="<?= $e($url($currentPath)) ?>?lang=<?= $e($loc) ?>" class="<?= $locale === $loc ? 'is-active' : '' ?>"><?= $e(strtoupper($loc)) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mobile-drawer-auth-actions">
                    <a href="<?= $e($url('/login')) ?>" class="btn btn-outline"><?= $e($t('nav.login')) ?></a>
                    <a href="<?= $e($url('/#registreren')) ?>" class="btn btn-primary"><?= $e($t('nav.register')) ?></a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</aside>

<?php if ($user !== null): ?>
    <nav class="bottom-nav no-print" aria-label="<?= $e($t('nav.bottom_aria')) ?>">
        <a class="bottom-nav-item <?= $currentPath === '/app' ? 'is-active' : '' ?>" href="<?= $e($url('/app')) ?>">
            <?= $icon('dashboard', 'bottom-nav-icon') ?>
            <span class="bottom-nav-label"><?= $e($t('nav.dashboard')) ?></span>
        </a>
        <a class="bottom-nav-item <?= str_starts_with($currentPath, '/app/orders') ? 'is-active' : '' ?>" href="<?= $e($url('/app/orders')) ?>">
            <?= $icon('orders', 'bottom-nav-icon') ?>
            <span class="bottom-nav-label"><?= $e($t('nav.orders')) ?></span>
        </a>
        <a class="bottom-nav-item <?= str_starts_with($currentPath, '/app/customers') ? 'is-active' : '' ?>" href="<?= $e($url('/app/customers')) ?>">
            <?= $icon('customers', 'bottom-nav-icon') ?>
            <span class="bottom-nav-label"><?= $e($t('nav.customers')) ?></span>
        </a>
        <a class="bottom-nav-item <?= $currentPath === '/app/kitchen' ? 'is-active' : '' ?>" href="<?= $e($url('/app/kitchen')) ?>">
            <?= $icon('kitchen', 'bottom-nav-icon') ?>
            <span class="bottom-nav-label"><?= $e($t('nav.kitchen')) ?></span>
        </a>
        <button
            type="button"
            class="bottom-nav-item <?= $bottomMoreActive ? 'is-active' : '' ?>"
            data-drawer-toggle
            aria-expanded="false"
            aria-controls="mobile-nav-drawer"
        >
            <?= $icon('more', 'bottom-nav-icon') ?>
            <span class="bottom-nav-label"><?= $e($t('nav.more')) ?></span>
        </button>
    </nav>
<?php endif; ?>

<?php if (!empty($isAdminImpersonating) && $user !== null): ?>
    <div class="admin-impersonate-bar no-print">
        <div class="container admin-impersonate-inner">
            <span><?= $e($t('admin.impersonate_banner', ['business' => $user->businessName])) ?></span>
            <form method="post" action="<?= $e($url('/admin/impersonate/stop')) ?>" style="margin:0;">
                <?= $csrfField() ?>
                <button type="submit" class="btn btn-gold btn-sm"><?= $e($t('admin.impersonate_return')) ?></button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($flashes !== []): ?>
    <div class="container flash-wrap no-print">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= $e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')) ?>">
                <?= $e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main>
    <?= $content ?>
</main>

<footer class="site-footer no-print">
    <div class="container footer-inner">
        <div class="footer-brand">
            <img src="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>" alt="" width="26" height="26" class="footer-logo-mark">
            <span><strong><?= $e($t('brand.full')) ?></strong> · <?= $e($t('footer.tagline')) ?></span>
        </div>
        <div class="footer-links">
            <a href="<?= $e($url('/privacy')) ?>"><?= $e($t('footer.privacy')) ?></a>
            <a href="<?= $e($url('/cookies')) ?>"><?= $e($t('footer.cookies')) ?></a>
            <a href="<?= $e($url('/')) ?>"><?= $e($t('nav.back_to_site')) ?></a>
            <a href="<?= $e($url('/admin')) ?>"><?= $e($t('footer.admin')) ?></a>
            <span><?= $e($t('footer.rights')) ?></span>
        </div>
    </div>
</footer>

<script src="<?= $e($assetUrl('/assets/js/app.js')) ?>"></script>
<?php foreach (($pageScripts ?? []) as $pageScript): ?>
    <?php $scriptSrc = is_array($pageScript) ? (string) $pageScript['src'] : (string) $pageScript; ?>
    <?php if (is_array($pageScript) && !empty($pageScript['module'])): ?>
        <script type="module" src="<?= $e($assetUrl('/assets/js/' . $scriptSrc)) ?>"></script>
    <?php else: ?>
        <script src="<?= $e($assetUrl('/assets/js/' . $scriptSrc)) ?>" defer></script>
    <?php endif; ?>
<?php endforeach; ?>
<?php
$matomoPayload = isset($matomo) && $matomo instanceof \App\Services\MatomoService
    ? $matomo->viewPayload($currentPath, ($user ?? null) === null)
    : null;
?>
<?php if ($matomoPayload !== null): ?>
    <div
        id="xorder-matomo"
        hidden
        data-tracker-url="<?= $e($matomoPayload['trackerUrl']) ?>"
        data-script-url="<?= $e($matomoPayload['scriptUrl']) ?>"
        data-site-id="<?= $e($matomoPayload['siteId']) ?>"
        data-track-pageview="<?= $matomoPayload['trackPageView'] ? '1' : '0' ?>"
        data-current-url="<?= $e($matomoPayload['currentUrl']) ?>"
        data-conversions="<?= $e(json_encode($matomoPayload['conversions'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]') ?>"
    ></div>
    <script src="<?= $e($assetUrl('/assets/js/matomo.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($tourPayload !== null): ?>
    <?php require dirname(__DIR__) . '/onboarding/_bootstrap.php'; ?>
<?php endif; ?>
</body>
</html>
