<?php

declare(strict_types=1);

/**
 * @var array{
 *     total_users: int,
 *     active_users: int,
 *     blocked_users: int,
 *     founding_users: int,
 *     demo_users: int,
 *     with_backup: int,
 *     new_last_7_days: int,
 *     new_last_30_days: int,
 *     total_orders: int,
 *     real_orders: int,
 *     total_revenue: float,
 *     total_products: int,
 *     total_customers: int,
 *     total_reviews: int,
 *     by_sector: array<string, int>,
 *     by_locale: array<string, int>,
 *     widget_events: array<string, int>
 * } $stats
 * @var array<int, array{
 *     user: \App\Models\User,
 *     order_count: int,
 *     real_order_count: int,
 *     total_revenue: float,
 *     product_count: int,
 *     customer_count: int,
 *     review_count: int
 * }> $rows
 * @var array{q: string, sector: string, status: string, locale: string, founding: string, demo: string, sort: string} $filters
 * @var array<int, string> $sectors
 * @var array<int, string> $supportedLocales
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$exportQuery = http_build_query(array_filter($filters, static fn (string $v): bool => $v !== ''));
$exportUrl = $url('/admin/export/csv') . ($exportQuery !== '' ? '?' . $exportQuery : '');
$hasActiveFilters = $filters['q'] !== ''
    || $filters['sector'] !== ''
    || $filters['status'] !== ''
    || $filters['locale'] !== ''
    || $filters['founding'] !== ''
    || $filters['demo'] !== '';
?>
<div class="container app-shell admin-page">
    <div class="page-top">
        <div>
            <span class="badge badge-gold"><?= $e($t('admin.brand_sub')) ?></span>
            <h1 style="margin-top:8px;"><?= $e($t('admin.dashboard_title')) ?></h1>
            <p style="margin:0;color:var(--ink-600);"><?= $e($t('admin.dashboard_subtitle')) ?></p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= $e($exportUrl) ?>" class="btn btn-outline"><?= $e($t('admin.export_csv_btn')) ?></a>
            <a href="<?= $e($url('/admin/registrations/new')) ?>" class="btn btn-primary"><?= $e($t('admin.new_btn')) ?></a>
        </div>
    </div>

    <div class="grid-4 admin-kpi-grid">
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.kpi_total_registrations')) ?></div>
            <div class="stat-value"><?= $e($stats['total_users']) ?></div>
            <div class="admin-stat-sub">
                <span class="admin-dot admin-dot-ok"></span><?= $e($t('admin.kpi_active_count', ['count' => $stats['active_users']])) ?>
                <?php if ($stats['blocked_users'] > 0): ?>
                    · <span class="admin-text-danger"><?= $e($t('admin.kpi_blocked_count', ['count' => $stats['blocked_users']])) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.kpi_new_30d')) ?></div>
            <div class="stat-value"><?= $e($stats['new_last_30_days']) ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('admin.kpi_new_7d', ['count' => $stats['new_last_7_days']])) ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.kpi_platform_orders')) ?></div>
            <div class="stat-value"><?= $e($stats['total_orders']) ?></div>
            <div class="admin-stat-sub">
                € <?= $e(number_format($stats['total_revenue'], 2, ',', '.')) ?> · <?= $e($t('admin.kpi_real_orders', ['count' => $stats['real_orders']])) ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?= $e($t('admin.kpi_founding_backup')) ?></div>
            <div class="stat-value"><?= $e($stats['founding_users']) ?></div>
            <div class="admin-stat-sub">
                <?= $e($t('admin.kpi_backups_done', ['count' => $stats['with_backup']])) ?> · <?= $e($t('admin.kpi_customers_total', ['count' => $stats['total_customers']])) ?>
            </div>
        </div>
    </div>

    <div class="admin-breakdown-strip card">
        <div class="admin-breakdown-group">
            <span class="admin-breakdown-label"><?= $e($t('admin.breakdown_sectors')) ?></span>
            <div class="admin-pill-row">
                <a href="<?= $e($url('/admin')) ?>" class="admin-filter-pill <?= $filters['sector'] === '' ? 'is-active' : '' ?>">
                    <?= $e($t('admin.filter_all')) ?> <strong><?= $e($stats['total_users']) ?></strong>
                </a>
                <?php foreach ($sectors as $sectorKey): ?>
                    <a href="<?= $e($url('/admin?sector=' . urlencode($sectorKey))) ?>" class="admin-filter-pill <?= $filters['sector'] === $sectorKey ? 'is-active' : '' ?>">
                        <?= $e($t('auth.sector_' . $sectorKey)) ?> <strong><?= $e($stats['by_sector'][$sectorKey] ?? 0) ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="admin-breakdown-group">
            <span class="admin-breakdown-label"><?= $e($t('admin.breakdown_locales')) ?></span>
            <div class="admin-pill-row">
                <?php foreach ($supportedLocales as $loc): ?>
                    <a href="<?= $e($url('/admin?locale=' . urlencode($loc))) ?>" class="admin-filter-pill <?= $filters['locale'] === $loc ? 'is-active' : '' ?>">
                        <?= $e(strtoupper($loc)) ?> <strong><?= $e($stats['by_locale'][$loc] ?? 0) ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($stats['widget_events'] !== []): ?>
            <div class="admin-breakdown-group">
                <span class="admin-breakdown-label"><?= $e($t('admin.breakdown_widget')) ?></span>
                <div class="admin-pill-row">
                    <?php foreach ($stats['widget_events'] as $event => $count): ?>
                        <span class="admin-filter-pill is-static"><?= $e($event) ?> <strong><?= $e($count) ?></strong></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <form method="get" action="<?= $e($url('/admin')) ?>" class="card admin-filter-form">
        <div class="admin-filter-grid">
            <div class="admin-filter-search">
                <label class="form-label" for="admin-q"><?= $e($t('admin.filter_search')) ?></label>
                <input
                    id="admin-q"
                    class="form-control"
                    type="search"
                    name="q"
                    value="<?= $e($filters['q']) ?>"
                    placeholder="<?= $e($t('admin.filter_search_placeholder')) ?>"
                >
            </div>
            <div>
                <label class="form-label" for="admin-sector"><?= $e($t('admin.col_sector')) ?></label>
                <select id="admin-sector" class="form-control" name="sector">
                    <option value=""><?= $e($t('admin.filter_all')) ?></option>
                    <?php foreach ($sectors as $sectorKey): ?>
                        <option value="<?= $e($sectorKey) ?>" <?= $filters['sector'] === $sectorKey ? 'selected' : '' ?>>
                            <?= $e($t('auth.sector_' . $sectorKey)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="admin-status"><?= $e($t('admin.col_status')) ?></label>
                <select id="admin-status" class="form-control" name="status">
                    <option value=""><?= $e($t('admin.filter_all')) ?></option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>><?= $e($t('admin.status_active')) ?></option>
                    <option value="blocked" <?= $filters['status'] === 'blocked' ? 'selected' : '' ?>><?= $e($t('admin.status_blocked')) ?></option>
                </select>
            </div>
            <div>
                <label class="form-label" for="admin-locale"><?= $e($t('admin.col_locale')) ?></label>
                <select id="admin-locale" class="form-control" name="locale">
                    <option value=""><?= $e($t('admin.filter_all')) ?></option>
                    <?php foreach ($supportedLocales as $loc): ?>
                        <option value="<?= $e($loc) ?>" <?= $filters['locale'] === $loc ? 'selected' : '' ?>><?= $e(strtoupper($loc)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="admin-founding"><?= $e($t('admin.label_founding')) ?></label>
                <select id="admin-founding" class="form-control" name="founding">
                    <option value=""><?= $e($t('admin.filter_all')) ?></option>
                    <option value="1" <?= $filters['founding'] === '1' ? 'selected' : '' ?>><?= $e($t('admin.filter_founding_yes')) ?></option>
                    <option value="0" <?= $filters['founding'] === '0' ? 'selected' : '' ?>><?= $e($t('admin.filter_founding_no')) ?></option>
                </select>
            </div>
            <div>
                <label class="form-label" for="admin-sort"><?= $e($t('admin.filter_sort')) ?></label>
                <select id="admin-sort" class="form-control" name="sort">
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= $e($t('admin.sort_newest')) ?></option>
                    <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= $e($t('admin.sort_oldest')) ?></option>
                    <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>><?= $e($t('admin.sort_name')) ?></option>
                    <option value="orders" <?= $filters['sort'] === 'orders' ? 'selected' : '' ?>><?= $e($t('admin.sort_orders')) ?></option>
                    <option value="revenue" <?= $filters['sort'] === 'revenue' ? 'selected' : '' ?>><?= $e($t('admin.sort_revenue')) ?></option>
                    <option value="last_login" <?= $filters['sort'] === 'last_login' ? 'selected' : '' ?>><?= $e($t('admin.sort_last_login')) ?></option>
                </select>
            </div>
        </div>
        <div class="admin-filter-actions">
            <span class="admin-result-count">
                <?= $e($t('admin.showing_count', ['shown' => count($rows), 'total' => $stats['total_users']])) ?>
            </span>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('admin.filter_apply')) ?></button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= $e($url('/admin')) ?>" class="btn btn-outline btn-sm"><?= $e($t('orders.reset_btn')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="card">
            <p style="margin:0;color:var(--ink-600);">
                <?= $e($hasActiveFilters ? $t('admin.empty_filtered') : $t('admin.empty_all')) ?>
            </p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table admin-table">
                <thead>
                    <tr>
                        <th><?= $e($t('admin.col_business')) ?></th>
                        <th><?= $e($t('admin.col_sector')) ?></th>
                        <th><?= $e($t('admin.col_status')) ?></th>
                        <th><?= $e($t('admin.col_activity')) ?></th>
                        <th><?= $e($t('admin.col_dates')) ?></th>
                        <th><?= $e($t('orders.col_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $account = $row['user']; ?>
                        <tr class="<?= $account->isActive ? '' : 'is-blocked-row' ?>">
                            <td>
                                <a href="<?= $e($url('/admin/registrations/' . $account->id)) ?>" class="admin-biz-link">
                                    <strong><?= $e($account->businessName) ?></strong>
                                </a>
                                <div class="admin-meta-line"><?= $e($account->email) ?></div>
                                <?php if ($account->adminNotes !== ''): ?>
                                    <div class="admin-note-preview" title="<?= $e($account->adminNotes) ?>">
                                        <?= $e(mb_strlen($account->adminNotes) > 70 ? mb_substr($account->adminNotes, 0, 70) . '...' : $account->adminNotes) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= $e($t('auth.sector_' . $account->sector)) ?></div>
                                <div class="admin-meta-line"><?= $e(strtoupper($account->locale)) ?></div>
                            </td>
                            <td>
                                <div class="admin-badge-stack">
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
                                </div>
                            </td>
                            <td>
                                <div>
                                    <strong><?= $e($row['order_count']) ?></strong> <?= $e($t('admin.unit_orders')) ?>
                                    · <strong>€ <?= $e(number_format($row['total_revenue'], 2, ',', '.')) ?></strong>
                                </div>
                                <div class="admin-meta-line">
                                    <?= $e($t('admin.activity_sub', ['customers' => $row['customer_count'], 'products' => $row['product_count']])) ?>
                                </div>
                            </td>
                            <td>
                                <div><?= $e(substr($account->createdAt, 0, 10)) ?></div>
                                <div class="admin-meta-line">
                                    <?= $e($t('admin.last_login_short')) ?>:
                                    <?= $e($account->lastLoginAt !== null ? substr($account->lastLoginAt, 0, 16) : '-') ?>
                                </div>
                            </td>
                            <td>
                                <div class="admin-row-actions">
                                    <a href="<?= $e($url('/admin/registrations/' . $account->id)) ?>" class="btn btn-primary btn-sm">
                                        <?= $e($t('admin.manage_btn')) ?>
                                    </a>
                                    <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/impersonate')) ?>" style="margin:0;">
                                        <?= $csrfField() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" title="<?= $e($t('admin.impersonate_btn')) ?>">
                                            <?= $e($t('admin.impersonate_short')) ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= $e($url('/admin/registrations/' . $account->id . '/toggle-active')) ?>" style="margin:0;">
                                        <?= $csrfField() ?>
                                        <input type="hidden" name="_redirect" value="/admin">
                                        <button type="submit" class="btn btn-sm <?= $account->isActive ? 'btn-danger' : 'btn-outline' ?>">
                                            <?= $e($account->isActive ? $t('admin.block_btn') : $t('admin.activate_btn')) ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
