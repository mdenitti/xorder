<?php

declare(strict_types=1);

/**
 * @var array<int, string> $sectors
 * @var array<int, string> $supportedLocales
 * @var string $locale
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
?>
<div class="container app-shell admin-page" style="max-width:720px;">
    <div class="admin-breadcrumb">
        <a href="<?= $e($url('/admin')) ?>">← <?= $e($t('admin.back_to_list')) ?></a>
    </div>

    <div class="page-top">
        <div>
            <h1><?= $e($t('admin.new_title')) ?></h1>
            <p style="margin:0;color:var(--ink-600);"><?= $e($t('admin.new_subtitle')) ?></p>
        </div>
    </div>

    <div class="card">
        <form method="post" action="<?= $e($url('/admin/registrations')) ?>">
            <?= $csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="new-business"><?= $e($t('auth.business_name')) ?></label>
                <input class="form-control" id="new-business" type="text" name="business_name" required maxlength="160" placeholder="<?= $e($t('auth.business_placeholder')) ?>">
            </div>

            <div class="grid-2" style="gap:14px;">
                <div class="form-group">
                    <label class="form-label" for="new-email"><?= $e($t('auth.email')) ?></label>
                    <input class="form-control" id="new-email" type="email" name="email" required maxlength="190" placeholder="<?= $e($t('auth.email_placeholder')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-password"><?= $e($t('auth.password')) ?></label>
                    <input class="form-control" id="new-password" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="<?= $e($t('auth.password_hint')) ?>">
                </div>
            </div>

            <div class="grid-2" style="gap:14px;">
                <div class="form-group">
                    <label class="form-label" for="new-sector"><?= $e($t('auth.sector')) ?></label>
                    <select class="form-control" id="new-sector" name="sector">
                        <?php foreach ($sectors as $sectorKey): ?>
                            <option value="<?= $e($sectorKey) ?>"><?= $e($t('auth.sector_' . $sectorKey)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-locale"><?= $e($t('admin.col_locale')) ?></label>
                    <select class="form-control" id="new-locale" name="locale">
                        <?php foreach ($supportedLocales as $loc): ?>
                            <option value="<?= $e($loc) ?>" <?= $locale === $loc ? 'selected' : '' ?>><?= $e(strtoupper($loc)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="admin-checkbox-group">
                <label class="admin-checkbox-row">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>
                        <strong><?= $e($t('admin.field_active_label')) ?></strong>
                        <small><?= $e($t('admin.field_active_hint')) ?></small>
                    </span>
                </label>
                <label class="admin-checkbox-row">
                    <input type="checkbox" name="is_founding_user" value="1" checked>
                    <span>
                        <strong><?= $e($t('admin.field_founding_label')) ?></strong>
                        <small><?= $e($t('admin.field_founding_hint')) ?></small>
                    </span>
                </label>
                <label class="admin-checkbox-row">
                    <input type="checkbox" name="seed_demo" value="1">
                    <span>
                        <strong><?= $e($t('admin.field_seed_demo_label')) ?></strong>
                        <small><?= $e($t('admin.field_seed_demo_hint')) ?></small>
                    </span>
                </label>
            </div>

            <div class="form-group" style="margin-top:16px;">
                <label class="form-label" for="new-notes"><?= $e($t('admin.label_notes')) ?></label>
                <textarea class="form-control" id="new-notes" name="admin_notes" rows="3" placeholder="<?= $e($t('admin.notes_placeholder')) ?>"></textarea>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;">
                <button type="submit" class="btn btn-primary"><?= $e($t('admin.create_submit_btn')) ?></button>
                <a href="<?= $e($url('/admin')) ?>" class="btn btn-outline"><?= $e($t('menu.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
