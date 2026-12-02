<?php

declare(strict_types=1);

/**
 * @var bool $adminConfigured
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $assetUrl
 * @var callable $csrfField
 */
?>
<section class="section admin-login-section">
    <div class="container" style="max-width:460px;">
        <div class="card admin-login-card">
            <div class="admin-login-eyebrow">
                <span class="badge badge-gold"><?= $e($t('admin.login_badge')) ?></span>
            </div>
            <div class="auth-card-brand" style="margin-bottom:14px;">
                <img src="<?= $e($assetUrl('/assets/img/xorder-mark.svg')) ?>" alt="" width="42" height="42">
                <span class="brand-wordmark">
                    <span class="brand-name" style="font-size:1.22rem;"><?= $e($t('brand.name')) ?></span>
                    <span class="brand-sub"><?= $e($t('admin.brand_sub')) ?></span>
                </span>
            </div>

            <h1 style="margin:0 0 6px;font-size:1.55rem;"><?= $e($t('admin.login_title')) ?></h1>
            <p style="margin:0 0 22px;color:var(--ink-600);"><?= $e($t('admin.login_subtitle')) ?></p>

            <?php if (!$adminConfigured): ?>
                <div class="alert alert-error" style="margin-bottom:0;">
                    <?= $e($t('admin.not_configured')) ?>
                </div>
            <?php else: ?>
                <form method="post" action="<?= $e($url('/admin/login')) ?>">
                    <?= $csrfField() ?>

                    <div class="form-group">
                        <label class="form-label" for="admin-email"><?= $e($t('auth.email')) ?></label>
                        <input
                            class="form-control"
                            id="admin-email"
                            type="email"
                            name="email"
                            required
                            autocomplete="username"
                            placeholder="<?= $e($t('admin.email_placeholder')) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="admin-password"><?= $e($t('auth.password')) ?></label>
                        <input
                            class="form-control"
                            id="admin-password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">
                        <?= $e($t('admin.login_btn')) ?>
                    </button>
                </form>
            <?php endif; ?>

            <p style="margin:20px 0 0;font-size:0.88rem;color:var(--ink-600);text-align:center;">
                <?= $e($t('admin.merchant_prompt')) ?>
                <a href="<?= $e($url('/login')) ?>" style="font-weight:700;"><?= $e($t('admin.merchant_login_link')) ?></a>
            </p>
        </div>
    </div>
</section>
