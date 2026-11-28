<?php

declare(strict_types=1);

/**
 * Resultaatblok van de Inzichten-pagina. Wordt ook los teruggegeven bij ?partial=1.
 * Alle waarden komen uit InsightsController::index().
 *
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $eur
 * @var callable $qtyFmt
 */
$periodLabel = $year === 'all' ? $t('insights.all_years') : $year;
?>
<div id="insights-root" class="insights-root" data-growth="<?= $e($growth) ?>" data-year="<?= $e($year) ?>"
     data-period="<?= $e($t('insights.period_meta', ['business' => $businessName, 'period' => $periodLabel, 'growth' => $growth])) ?>">
    <?php if ($growthNotice !== ''): ?>
        <div class="alert alert-info insights-notice" role="status"><?= $e($growthNotice) ?></div>
    <?php endif; ?>

    <?php if ($totalOrders === 0): ?>
        <div class="card">
            <h2><?= $e($t('insights.empty_title')) ?></h2>
            <p class="insights-muted"><?= $e($t('insights.empty_text')) ?></p>
            <p><a href="<?= $e($url('/app/orders/new')) ?>" class="btn btn-primary btn-sm"><?= $e($t('insights.empty_cta')) ?></a></p>
        </div>
    <?php else: ?>
        <div class="grid-4 insights-section">
            <div class="stat-card">
                <div class="stat-label"><?= $e($t('insights.kpi_revenue')) ?></div>
                <div class="stat-value"><?= $e($eur($revenue)) ?></div>
                <div class="insights-stat-sub"><?= $e($t('insights.kpi_forecast', ['growth' => $growth, 'amount' => $eur($projectedRevenue)])) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= $e($t('insights.kpi_orders')) ?></div>
                <div class="stat-value"><?= $e($activeOrders) ?></div>
                <div class="insights-stat-sub"><?= $e($t('insights.kpi_orders_sub', ['avg' => $eur($avgOrder), 'projected' => $projectedOrders])) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= $e($t('insights.kpi_paid')) ?></div>
                <div class="stat-value"><?= $e(number_format($paidRate, 0)) ?>%</div>
                <div class="insights-stat-sub"><?= $e($t('insights.kpi_open', ['amount' => $eur($openBalance)])) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= $e($t('insights.kpi_cancelled')) ?></div>
                <div class="stat-value"><?= $e(number_format($cancelRate, 0)) ?>%</div>
                <div class="insights-stat-sub"><?= $e($t('insights.kpi_cancelled_sub', ['cancelled' => $cancelledOrders, 'total' => $totalOrders])) ?></div>
            </div>
        </div>

        <section class="insights-infographic insights-section" aria-label="<?= $e($t('insights.info_aria')) ?>">
            <div class="insights-info-hero">
                <div class="insights-info-hero-copy">
                    <span class="insights-info-eyebrow"><?= $e($t('insights.info_eyebrow')) ?></span>
                    <h2><?= $e($t('insights.info_title', ['growth' => $growth])) ?></h2>
                    <p class="insights-info-sub"><?= $e($t('insights.info_sub', ['period' => $periodLabel])) ?></p>
                </div>
                <div class="insights-info-delta">
                    <div class="insights-info-delta-pill">+<?= $e($eur($revenueDelta)) ?></div>
                    <div class="insights-info-delta-cap"><?= $e($t('insights.info_delta_cap', ['growth' => $growth])) ?></div>
                </div>
            </div>

            <div class="insights-trajectory">
                <div class="insights-traj-bars">
                    <div class="insights-traj-row">
                        <div class="insights-traj-label"><span><?= $e($t('insights.traj_current')) ?></span><strong><?= $e($eur($revenue)) ?></strong></div>
                        <div class="insights-traj-track"><div class="insights-traj-fill insights-traj-fill--current" style="width: <?= $e($currentBarPct) ?>%"></div></div>
                    </div>
                    <div class="insights-traj-row">
                        <div class="insights-traj-label"><span><?= $e($t('insights.traj_next', ['growth' => $growth])) ?></span><strong><?= $e($eur($projectedRevenue)) ?></strong></div>
                        <div class="insights-traj-track"><div class="insights-traj-fill insights-traj-fill--projected" style="width: 100%"></div></div>
                    </div>
                </div>
                <div class="insights-traj-spark" aria-hidden="true">
                    <svg viewBox="0 0 180 64" class="insights-spark-svg">
                        <defs>
                            <linearGradient id="insightsSparkGrad" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#4da388"/><stop offset="100%" stop-color="#e9be6c"/></linearGradient>
                            <linearGradient id="insightsSparkFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#e9be6c" stop-opacity="0.28"/><stop offset="100%" stop-color="#e9be6c" stop-opacity="0"/></linearGradient>
                        </defs>
                        <path d="M8,52 C46,50 68,36 102,30 C130,25 148,14 170,10 L170,58 L8,58 Z" fill="url(#insightsSparkFill)"/>
                        <path d="M8,52 C46,50 68,36 102,30 C130,25 148,14 170,10" fill="none" stroke="url(#insightsSparkGrad)" stroke-width="3" stroke-linecap="round"/>
                        <circle cx="8" cy="52" r="4" fill="#4da388"/><circle cx="170" cy="10" r="5" fill="#e9be6c"/>
                    </svg>
                </div>
            </div>

            <div class="insights-info-grid">
                <div class="insights-info-panel">
                    <div class="insights-info-panel-head">
                        <h3><?= $e($t('insights.mix_title')) ?></h3>
                        <span class="insights-info-tag"><?= $e($t('insights.top_n', ['n' => min(4, count($topDishes))])) ?></span>
                    </div>
                    <?php if ($donutSlices === []): ?>
                        <p class="insights-info-empty"><?= $e($t('insights.mix_empty')) ?></p>
                    <?php else: ?>
                        <div class="insights-donut-wrap">
                            <div class="insights-donut-box">
                                <svg viewBox="0 0 180 180" class="insights-donut-svg" role="img" aria-label="<?= $e($t('insights.mix_aria')) ?>">
                                    <circle cx="90" cy="90" r="66" class="insights-donut-track" />
                                    <?php foreach ($donutSlices as $slice): ?>
                                        <circle cx="90" cy="90" r="66" class="insights-donut-slice" stroke="<?= $e($slice['color']) ?>" stroke-dasharray="<?= $e($slice['dash']) ?>" stroke-dashoffset="<?= $e($slice['offset']) ?>" />
                                    <?php endforeach; ?>
                                </svg>
                                <div class="insights-donut-center"><strong><?= $e($eur($revenue)) ?></strong><span><?= $e($t('insights.donut_orders', ['n' => $activeOrders])) ?></span></div>
                            </div>
                            <ul class="insights-donut-legend">
                                <?php foreach ($donutSlices as $slice): ?>
                                    <li><span class="insights-legend-dot" style="background: <?= $e($slice['color']) ?>"></span><span class="insights-legend-name"><?= $e($slice['label']) ?></span><strong class="insights-legend-pct"><?= $e($slice['pct']) ?>%</strong></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="insights-info-panel">
                    <div class="insights-info-panel-head">
                        <h3><?= $e($t('insights.health_title')) ?></h3>
                        <span class="insights-info-tag"><?= $e($t('insights.active_n', ['n' => $activeOrders])) ?></span>
                    </div>
                    <div class="insights-gauges-row">
                        <div class="insights-gauge-card">
                            <div class="insights-gauge-ring">
                                <svg viewBox="0 0 110 110" class="insights-gauge-svg" role="img" aria-label="<?= $e($t('insights.paid_ratio')) ?> <?= $e(round($paidRate)) ?>%">
                                    <circle cx="55" cy="55" r="44" class="insights-gauge-track" />
                                    <circle cx="55" cy="55" r="44" class="insights-gauge-fill insights-gauge-fill--gold" stroke-dasharray="<?= $e($gauges['paid']) ?>" />
                                </svg>
                                <div class="insights-gauge-val"><?= $e(round($paidRate)) ?>%</div>
                            </div>
                            <div class="insights-gauge-label"><?= $e($t('insights.paid_ratio')) ?></div>
                        </div>
                        <div class="insights-gauge-card">
                            <div class="insights-gauge-ring">
                                <svg viewBox="0 0 110 110" class="insights-gauge-svg" role="img" aria-label="<?= $e($t('insights.success_ratio')) ?> <?= $e(round($successRate)) ?>%">
                                    <circle cx="55" cy="55" r="44" class="insights-gauge-track" />
                                    <circle cx="55" cy="55" r="44" class="insights-gauge-fill insights-gauge-fill--mint" stroke-dasharray="<?= $e($gauges['success']) ?>" />
                                </svg>
                                <div class="insights-gauge-val"><?= $e(round($successRate)) ?>%</div>
                            </div>
                            <div class="insights-gauge-label"><?= $e($t('insights.success_ratio')) ?></div>
                        </div>
                    </div>
                    <div class="insights-health-pills">
                        <span><?= $e($t('insights.pill_paid')) ?>: <strong><?= $e($paidOrders) ?></strong></span>
                        <span><?= $e($t('insights.pill_open')) ?>: <strong><?= $e($eur($openBalance)) ?></strong></span>
                        <span><?= $e($t('insights.pill_cancelled')) ?>: <strong><?= $e($cancelledOrders) ?></strong></span>
                    </div>
                </div>

                <div class="insights-info-panel">
                    <div class="insights-info-panel-head">
                        <h3><?= $e($t('insights.peaks_title')) ?></h3>
                        <span class="insights-info-tag"><?= $e($t('insights.forecast_tag', ['growth' => $growth])) ?></span>
                    </div>
                    <?php if ($bars['bars'] === []): ?>
                        <p class="insights-info-empty"><?= $e($t('insights.peaks_empty')) ?></p>
                    <?php else: ?>
                        <svg viewBox="0 0 <?= $e($bars['width']) ?> <?= $e($bars['height']) ?>" class="insights-bars-svg" role="img" aria-label="<?= $e($t('insights.peaks_aria')) ?>">
                            <line x1="8" y1="<?= $e($bars['axisY']) ?>" x2="<?= $e($bars['width'] - 8) ?>" y2="<?= $e($bars['axisY']) ?>" class="insights-bars-axis" />
                            <?php foreach ($bars['bars'] as $bar): ?>
                                <rect x="<?= $e($bar['x']) ?>" y="<?= $e($bar['projY']) ?>" width="<?= $e($bar['w']) ?>" height="<?= $e($bar['projH']) ?>" rx="5" class="insights-bar-proj" />
                                <rect x="<?= $e($bar['x']) ?>" y="<?= $e($bar['curY']) ?>" width="<?= $e($bar['w']) ?>" height="<?= $e($bar['curH']) ?>" rx="5" class="insights-bar-cur" />
                                <text x="<?= $e($bar['cx']) ?>" y="<?= $e($bar['valY']) ?>" text-anchor="middle" class="insights-bar-val"><?= $e($bar['value']) ?></text>
                                <text x="<?= $e($bar['cx']) ?>" y="<?= $e($bar['lblY']) ?>" text-anchor="middle" class="insights-bar-lbl"><?= $e($bar['label']) ?></text>
                            <?php endforeach; ?>
                        </svg>
                    <?php endif; ?>
                    <div class="insights-spotlight">
                        <div class="insights-spotlight-item">
                            <span class="insights-spotlight-kicker"><?= $e($t('insights.top_customer')) ?></span>
                            <?php if ($topCustomers !== []): ?>
                                <strong><?= $e($topCustomers[0]['customer_name']) ?></strong>
                                <small><?= $e($t('insights.spot_customer', ['count' => $topCustomers[0]['order_count'], 'total' => $eur($topCustomers[0]['total_spent'])])) ?></small>
                            <?php else: ?>
                                <strong>—</strong><small><?= $e($t('insights.no_customer_data')) ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="insights-spotlight-item">
                            <span class="insights-spotlight-kicker"><?= $e($t('insights.top_dish')) ?></span>
                            <?php if ($topDishes !== []): ?>
                                <strong><?= $e($topDishes[0]['product_name']) ?></strong>
                                <small><?= $e($qtyFmt($topDishes[0]['total_qty'])) ?> <?= $e($topDishes[0]['unit']) ?> · <?= $e($eur($topDishes[0]['total_revenue'])) ?></small>
                            <?php else: ?>
                                <strong>—</strong><small><?= $e($t('insights.no_dish_data')) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="card card-pine insights-section">
            <div class="insights-card-head">
                <h2><?= $e($t('insights.plan_title')) ?></h2>
                <span class="badge badge-gold"><?= $e($t('insights.forecast_tag', ['growth' => $growth])) ?></span>
            </div>
            <?php if ($actions === []): ?>
                <p><?= $e($t('insights.plan_empty')) ?></p>
            <?php else: ?>
                <ul class="sheet-list">
                    <?php foreach ($actions as $action): ?><li><?= $e($action) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($unsold !== []): ?>
                <p class="insights-unsold"><strong><?= $e($t('insights.unsold_title')) ?>:</strong> <?= $e(implode(', ', $unsold)) ?></p>
            <?php endif; ?>
        </div>

        <div class="card insights-section">
            <div class="insights-card-head">
                <h2><?= $e($t('insights.customers_title')) ?></h2>
                <span class="badge badge-pine"><?= $e($t('insights.customers_badge', ['unique' => $uniqueCustomers, 'repeat' => $repeatCustomers])) ?></span>
            </div>
            <?php if ($topCustomers === []): ?>
                <p class="insights-muted"><?= $e($t('insights.customers_empty')) ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= $e($t('orders.col_customer')) ?></th>
                                <th class="insights-num"><?= $e($t('customers.col_orders')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_revenue_share')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_avg_order')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_last_pickup')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topCustomers as $idx => $cust): ?>
                                <?php
                                $rank = $idx + 1;
                                $rankClass = match ($rank) { 1 => 'insights-rank-badge--1', 2 => 'insights-rank-badge--2', 3 => 'insights-rank-badge--3', default => 'insights-rank-badge--n' };
                                $share = $revenue > 0 ? min(100, (int) round(($cust['total_spent'] / $revenue) * 100)) : 0;
                                $contact = array_filter([$cust['customer_email'], $cust['customer_phone']], static fn (string $v): bool => $v !== '');
                                ?>
                                <tr>
                                    <td><span class="insights-rank-badge <?= $e($rankClass) ?>">#<?= $e($rank) ?></span></td>
                                    <td>
                                        <strong><?= $e($cust['customer_name']) ?></strong>
                                        <?php if ($contact !== []): ?><div class="insights-customer-meta"><?= $e(implode(' · ', $contact)) ?></div><?php endif; ?>
                                    </td>
                                    <td class="insights-num">
                                        <strong><?= $e($cust['order_count']) ?> <?= $e($t($cust['order_count'] === 1 ? 'day_plan.order_one' : 'day_plan.order_many')) ?></strong>
                                        <div class="insights-customer-meta"><?= $e($qtyFmt($cust['total_items'])) ?> <?= $e($t('insights.items')) ?></div>
                                    </td>
                                    <td class="insights-num">
                                        <div><?= $e($eur($cust['total_spent'])) ?> (<?= $e($share) ?>%)</div>
                                        <progress class="insights-progress insights-progress-gold" value="<?= $e($share) ?>" max="100"></progress>
                                    </td>
                                    <td class="insights-num"><?= $e($eur($cust['avg_order'])) ?></td>
                                    <td class="insights-num"><?= $e($cust['last_pickup_date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card insights-section">
            <div class="insights-card-head">
                <h2><?= $e($t('insights.dishes_title')) ?></h2>
                <span class="badge badge-pine"><?= $e($t('insights.forecast_tag', ['growth' => $growth])) ?></span>
            </div>
            <?php if ($topDishes === []): ?>
                <p class="insights-muted"><?= $e($t('insights.dishes_empty')) ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><?= $e($t('insights.col_dish')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_sold')) ?></th>
                                <th class="insights-num"><?= $e($t('customers.col_orders')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_revenue_share')) ?></th>
                                <th class="insights-num"><?= $e($t('insights.col_prepare')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topDishes as $dish): ?>
                                <?php $share = $revenue > 0 ? min(100, (int) round(($dish['total_revenue'] / $revenue) * 100)) : 0; ?>
                                <tr>
                                    <td><strong><?= $e($dish['product_name']) ?></strong></td>
                                    <td class="insights-num"><?= $e($qtyFmt($dish['total_qty'])) ?> <?= $e($dish['unit']) ?></td>
                                    <td class="insights-num"><?= $e($dish['order_count']) ?></td>
                                    <td class="insights-num">
                                        <div><?= $e($eur($dish['total_revenue'])) ?> (<?= $e($share) ?>%)</div>
                                        <progress class="insights-progress insights-progress-gold" value="<?= $e($share) ?>" max="100"></progress>
                                    </td>
                                    <td class="insights-num"><strong><?= $e((int) ceil($dish['total_qty'] * $factor)) ?> <?= $e($dish['unit']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="insights-card-head"><h2><?= $e($t('insights.days_title')) ?></h2></div>
                <?php if ($peakDays === []): ?>
                    <p class="insights-muted"><?= $e($t('insights.days_empty')) ?></p>
                <?php else: ?>
                    <div class="insights-bar-list">
                        <?php foreach ($peakDays as $day): ?>
                            <div>
                                <div class="insights-bar-meta">
                                    <strong><?= $e($day['pickup_date']) ?></strong>
                                    <span><?= $e($t('insights.day_line', ['count' => $day['order_count'], 'projected' => (int) ceil($day['order_count'] * $factor), 'revenue' => $eur($day['revenue'])])) ?></span>
                                </div>
                                <progress class="insights-progress" value="<?= $e($day['order_count']) ?>" max="<?= $e($maxDayOrders) ?>"></progress>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card">
                <div class="insights-card-head"><h2><?= $e($t('insights.slots_title')) ?></h2></div>
                <?php if ($peakSlots === []): ?>
                    <p class="insights-muted"><?= $e($t('insights.slots_empty')) ?></p>
                <?php else: ?>
                    <div class="insights-bar-list">
                        <?php foreach ($peakSlots as $slot): ?>
                            <div>
                                <div class="insights-bar-meta">
                                    <strong><?= $e($slot['slot']) ?></strong>
                                    <span><?= $e($t('insights.slot_line', ['count' => $slot['order_count'], 'pct' => $activeOrders > 0 ? (int) round(($slot['order_count'] / $activeOrders) * 100) : 0, 'revenue' => $eur($slot['revenue'])])) ?></span>
                                </div>
                                <progress class="insights-progress insights-progress-gold" value="<?= $e($slot['order_count']) ?>" max="<?= $e($maxSlotOrders) ?>"></progress>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
