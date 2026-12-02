<?php

declare(strict_types=1);

/**
 * @var \App\Models\User $account
 * @var array{
 *     order_count: int,
 *     real_order_count: int,
 *     demo_order_count: int,
 *     total_revenue: float,
 *     open_balance: float,
 *     product_count: int,
 *     customer_count: int,
 *     review_count: int,
 *     newsletter_count: int,
 *     recipient_count: int
 * } $stats
 * @var array<int, \App\Models\Order> $recentOrders
 * @var array<int, string> $sectors
 * @var array<int, string> $supportedLocales
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
?>
<div class="container app-shell admin-page">
    <div class="admin-breadcrumb">
        <a href="<?= $e($url('/admin')) ?>">← <?= $e($t('admin.back_to_list')) ?></a>
    </div>

    <div class="page-top">
        <div>
            <div class="admin-badge-stack" style="margin-bottom:8px;">
                <?php if ($account->isActive): ?>
                    <span class="badge badge-success"><?= $e($t('admin.status_active')) ?></span>
                <?php else: ?>
                    <span class="badge badge-danger"><?= $e($t('admin.status_blocked')) ?></span>
                <?php endif; ?>
                <?php if ($account->isFoundingUser): ?>
                    <span class="badge badge-gold"><?= $e($t('admin.badge_founding')) ?></span>
                <?php endif; ?>
                <?php if ($account->hasDemoData): ?>
                    <span class="badge badge-info"><?= $e($t('admin.badge_demo')) ?></span>
                <?php endif; ?>
                <span class="badge badge-pine">#<?= $e($account->id) ?></span>
            </div>
            <h1><?= $e($account->businessName) ?></h1>
            <p style="margin:0;color:var(--ink-600);">
                <?= $e($account->email) ?> · <?= $e($t('auth.sector_' . $account->sector)) ?> · <?= $e(strtoupper($account->locale)) ?>
            </p>
        </div>

        <div class="admin-detail-actions">
            <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/impersonate')) ?>" style="margin:0;">
                <?= $csrfField() ?>
                <button type="submit" class="btn btn-gold"><?= $e($t('admin.impersonate_btn')) ?></button>
            </form>
            <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/toggle-active')) ?>" style="margin:0;">
                <?= $csrfField() ?>
                <input type="hidden" name="_redirect" value="/admin/registrations/<?= $e($account->id) ?>">
                <button type="submit" class="btn <?= $account->isActive ? 'btn-danger' : 'btn-primary' ?>">
                    <?= $e($account->isActive ? $t('admin.block_btn') : $t('admin.activate_btn')) ?>
                </button>
            </form>
            <?php if ($account->hasDemoData): ?>
                <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/clear-demo')) ?>" style="margin:0;">
                    <?= $csrfField() ?>
                    <button type="submit" class="btn btn-outline"><?= $e($t('admin.clear_demo_btn')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-4 admin-kpi-grid">
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.col_orders')) ?></div>
            <div class="stat-value"><?= $e($stats['order_count']) ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('admin.kpi_real_orders', ['count' => $stats['real_order_count']])) ?>
                <?php if ($stats['demo_order_count'] > 0): ?>
                    · <?= $e($stats['demo_order_count']) ?> demo
                <?php endif; ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.col_revenue')) ?></div>
            <div class="stat-value">€ <?= $e(number_format($stats['total_revenue'], 2, ',', '.')) ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('dash.stat_open_balance')) ?>: € <?= $e(number_format($stats['open_balance'], 2, ',', '.')) ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.col_customers')) ?> & <?= $e($t('admin.col_products')) ?></div>
            <div class="stat-value"><?= $e($stats['customer_count']) ?> / <?= $e($stats['product_count']) ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('admin.stat_reviews_newsletters', ['reviews' => $stats['review_count'], 'newsletters' => $stats['newsletter_count']])) ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.col_last_login')) ?></div>
            <div class="stat-value admin-stat-date"><?= $e($account->lastLoginAt !== null ? substr($account->lastLoginAt, 0, 16) : '-') ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('admin.col_last_backup')) ?>: <?= $e($account->lastBackupAt !== null ? substr($account->lastBackupAt, 0, 16) : '-') ?>
            </div>
        </div>
    </div>

    <div class="admin-detail-grid">
        <div class="card">
            <h2 style="margin-top:0;font-size:1.22rem;"><?= $e($t('admin.edit_section_title')) ?></h2>
            <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id)) ?>">
                <?= $csrfField() ?>

                <div class="form-group">
                    <label class="form-label" for="edit-business"><?= $e($t('auth.business_name')) ?></label>
                    <input class="form-control" id="edit-business" type="text" name="business_name" required maxlength="160" value="<?= $e($account->businessName) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-email"><?= $e($t('auth.email')) ?></label>
                    <input class="form-control" id="edit-email" type="email" name="email" required maxlength="190" value="<?= $e($account->email) ?>">
                </div>

                <div class="grid-2" style="gap:14px;">
                    <div class="form-group">
                        <label class="form-label" for="edit-sector"><?= $e($t('auth.sector')) ?></label>
                        <select class="form-control" id="edit-sector" name="sector">
                            <?php foreach ($sectors as $sectorKey): ?>
                                <option value="<?= $e($sectorKey) ?>" <?= $account->sector === $sectorKey ? 'selected' : '' ?>>
                                    <?= $e($t('auth.sector_' . $sectorKey)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit-locale"><?= $e($t('admin.col_locale')) ?></label>
                        <select class="form-control" id="edit-locale" name="locale">
                            <?php foreach ($supportedLocales as $loc): ?>
                                <option value="<?= $e($loc) ?>" <?= $account->locale === $loc ? 'selected' : '' ?>>
                                    <?= $e(strtoupper($loc)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="admin-checkbox-group">
                    <label class="admin-checkbox-row">
                        <input type="checkbox" name="is_active" value="1" <?= $account->isActive ? 'checked' : '' ?>>
                        <span>
                            <strong><?= $e($t('admin.field_active_label')) ?></strong>
                            <small><?= $e($t('admin.field_active_hint')) ?></small>
                        </span>
                    </label>
                    <label class="admin-checkbox-row">
                        <input type="checkbox" name="is_founding_user" value="1" <?= $account->isFoundingUser ? 'checked' : '' ?>>
                        <span>
                            <strong><?= $e($t('admin.field_founding_label')) ?></strong>
                            <small><?= $e($t('admin.field_founding_hint')) ?></small>
                        </span>
                    </label>
                </div>

                <div class="form-group" style="margin-top:16px;">
                    <label class="form-label" for="edit-notes"><?= $e($t('admin.label_notes')) ?></label>
                    <textarea
                        class="form-control"
                        id="edit-notes"
                        name="admin_notes"
                        rows="4"
                        placeholder="<?= $e($t('admin.notes_placeholder')) ?>"
                    ><?= $e($account->adminNotes) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary"><?= $e($t('admin.save_changes_btn')) ?></button>
            </form>
        </div>

        <div class="admin-side-stack">
            <div class="card">
                <h2 style="margin-top:0;font-size:1.15rem;"><?= $e($t('admin.account_info_title')) ?></h2>
                <dl class="admin-dl">
                    <dt><?= $e($t('admin.col_created')) ?></dt>
                    <dd><?= $e($account->createdAt) ?></dd>
                    <dt><?= $e($t('admin.col_updated')) ?></dt>
                    <dd><?= $e($account->updatedAt) ?></dd>
                    <dt><?= $e($t('admin.col_last_login')) ?></dt>
                    <dd><?= $e($account->lastLoginAt ?? '-') ?></dd>
                    <dt><?= $e($t('admin.col_last_backup')) ?></dt>
                    <dd><?= $e($account->lastBackupAt ?? '-') ?></dd>
                    <dt><?= $e($t('admin.pickup_dates_label')) ?></dt>
                    <dd><?= $e($account->pickupDates !== [] ? implode(', ', $account->pickupDates) : '-') ?></dd>
                    <dt><?= $e($t('admin.mailing_recipients_label')) ?></dt>
                    <dd><?= $e($stats['recipient_count']) ?></dd>
                </dl>
            </div>

            <div class="card">
                <h2 style="margin-top:0;font-size:1.15rem;"><?= $e($t('admin.password_section_title')) ?></h2>
                <p style="margin:0 0 14px;font-size:0.9rem;color:var(--ink-600);"><?= $e($t('admin.password_section_desc')) ?></p>
                <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/password')) ?>">
                    <?= $csrfField() ?>
                    <div class="form-group">
                        <label class="form-label" for="new-password"><?= $e($t('admin.new_password_label')) ?></label>
                        <input class="form-control" id="new-password" type="password" name="new_password" required minlength="6" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-outline"><?= $e($t('admin.update_password_btn')) ?></button>
                </form>
            </div>

            <div class="card admin-danger-card">
                <h2 style="margin-top:0;font-size:1.15rem;color:var(--danger-ink);"><?= $e($t('admin.danger_title')) ?></h2>
                <p style="margin:0 0 14px;font-size:0.9rem;color:var(--ink-600);"><?= $e($t('admin.danger_desc')) ?></p>
                <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/delete')) ?>" style="margin:0;">
                    <?= $csrfField() ?>
                    <button
                        type="submit"
                        class="btn btn-danger"
                        data-confirm="<?= $e($t('admin.confirm_delete', ['business' => $account->businessName])) ?>"
                    >
                        <?= $e($t('admin.delete_btn')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:24px;">
        <h2 style="margin-top:0;font-size:1.18rem;"><?= $e($t('admin.recent_orders_title')) ?></h2>
        <?php if ($recentOrders === []): ?>
            <p style="margin:0;color:var(--ink-600);"><?= $e($t('admin.no_orders_for_account')) ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= $e($t('orders.col_number')) ?></th>
                            <th><?= $e($t('orders.col_customer')) ?></th>
                            <th><?= $e($t('orders.col_pickup')) ?></th>
                            <th><?= $e($t('orders.col_total')) ?></th>
                            <th><?= $e($t('orders.col_status')) ?></th>
                            <th><?= $e($t('orders.col_payment')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= $e($order->orderNumber) ?></strong>
                                    <?php if ($order->isDemo): ?>
                                        <span class="badge badge-gold" style="margin-left:6px;"><?= $e($t('orders.demo_tag')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $e($order->customerName) ?>
                                    <?php if ($order->customerPhone !== ''): ?>
                                        <div class="admin-meta-line"><?= $e($order->customerPhone) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $e($order->pickupDate) ?>
                                    <?php if ($order->pickupSlot !== ''): ?>
                                        <div class="admin-meta-line"><?= $e($order->pickupSlot) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong>€ <?= $e(number_format($order->totalAmount, 2, ',', '.')) ?></strong></td>
                                <td><span class="badge badge-pine"><?= $e($t('status.' . $order->status)) ?></span></td>
                                <td><span class="badge badge-info"><?= $e($t('payment.' . $order->paymentStatus)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
