<?php

declare(strict_types=1);

/**
 * @var string $selectedDate
 * @var array<int, string> $availableDates
 * @var array<string, int> $dateCounts
 * @var array<int, \App\Models\Order> $orders
 * @var array<int, array{label: string, orders: array<int, \App\Models\Order>}> $groups
 * @var float $totalRevenue
 * @var float $totalBalance
 * @var int $activeSlots
 * @var ?string $prevDate
 * @var ?string $nextDate
 * @var callable $formatDate
 * @var callable $e
 * @var callable $t
 * @var callable $url
 */
$statusBadge = ['new' => 'badge-info', 'confirmed' => 'badge-gold', 'ready' => 'badge-success', 'picked_up' => 'badge-pine', 'cancelled' => 'badge-danger'];
$paymentBadge = ['paid' => 'badge-success', 'deposit' => 'badge-warn', 'unpaid' => 'badge-danger'];
$count = count($orders);
?>
<div class="container app-shell day-plan-page">
    <div class="page-top">
        <div>
            <h1><?= $e($t('day_plan.title')) ?></h1>
            <p class="day-plan-sub"><?= $e($formatDate($selectedDate)) ?> &mdash; <strong><?= $e($count) ?></strong> <?= $e($t($count === 1 ? 'day_plan.order_one' : 'day_plan.order_many')) ?></p>
        </div>
        <div class="no-print day-plan-actions">
            <button type="button" data-print class="btn btn-outline"><?= $e($t('day_plan.print')) ?></button>
            <a href="<?= $e($url('/app/orders/new')) ?>" class="btn btn-primary"><?= $e($t('orders.new')) ?></a>
        </div>
    </div>

    <div class="card filter-bar no-print day-plan-filter">
        <form method="get" action="<?= $e($url('/app/day-plan')) ?>" class="day-plan-form">
            <div class="day-plan-select">
                <label class="form-label" for="select-date"><?= $e($t('day_plan.select_day')) ?></label>
                <select id="select-date" class="form-select" name="date" data-autosubmit>
                    <?php if ($availableDates === []): ?>
                        <option value="<?= $e($selectedDate) ?>"><?= $e($formatDate($selectedDate)) ?> (0)</option>
                    <?php endif; ?>
                    <?php foreach ($availableDates as $date): ?>
                        <?php $cnt = $dateCounts[$date] ?? 0; ?>
                        <option value="<?= $e($date) ?>" <?= $selectedDate === $date ? 'selected' : '' ?>><?= $e($formatDate($date)) ?> (<?= $e($cnt) ?> <?= $e($t($cnt === 1 ? 'day_plan.order_one' : 'day_plan.order_many')) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="day-plan-nav">
                <?php if ($prevDate !== null): ?>
                    <a href="<?= $e($url('/app/day-plan') . '?date=' . rawurlencode($prevDate)) ?>" class="btn btn-outline btn-sm">&larr; <?= $e($t('day_plan.prev')) ?></a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm" disabled>&larr; <?= $e($t('day_plan.prev')) ?></button>
                <?php endif; ?>
                <?php if ($nextDate !== null): ?>
                    <a href="<?= $e($url('/app/day-plan') . '?date=' . rawurlencode($nextDate)) ?>" class="btn btn-outline btn-sm"><?= $e($t('day_plan.next')) ?> &rarr;</a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm" disabled><?= $e($t('day_plan.next')) ?> &rarr;</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="grid-3 day-plan-kpis">
        <div class="stat-card"><div class="stat-label"><?= $e($t('day_plan.kpi_orders')) ?></div><div class="stat-value"><?= $e($count) ?></div><small><?= $e($t('day_plan.kpi_slots', ['n' => $activeSlots])) ?></small></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('day_plan.kpi_revenue')) ?></div><div class="stat-value">€ <?= $e(number_format($totalRevenue, 2, ',', '.')) ?></div><small><?= $e($selectedDate) ?></small></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('day_plan.kpi_balance')) ?></div><div class="stat-value <?= $totalBalance > 0 ? 'day-plan-due' : 'day-plan-ok' ?>">€ <?= $e(number_format($totalBalance, 2, ',', '.')) ?></div><small><?= $e($t('day_plan.kpi_balance_hint')) ?></small></div>
    </div>

    <?php if ($orders === []): ?>
        <div class="card day-plan-empty">
            <h2><?= $e($t('day_plan.empty_title')) ?></h2>
            <p><?= $e($t('day_plan.empty_text', ['date' => $formatDate($selectedDate)])) ?></p>
            <div class="day-plan-actions">
                <a href="<?= $e($url('/app/orders/new')) ?>" class="btn btn-primary btn-sm"><?= $e($t('day_plan.add_order')) ?></a>
                <a href="<?= $e($url('/app/orders')) ?>" class="btn btn-outline btn-sm"><?= $e($t('day_plan.all_orders')) ?></a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <?php $slotCount = count($group['orders']); $slotTotal = array_sum(array_map(static fn ($o): float => $o->totalAmount, $group['orders'])); ?>
            <section class="card day-plan-slot">
                <header class="day-plan-slot-head <?= $slotCount > 0 ? 'has-orders' : '' ?>">
                    <h2><?= $e($group['label']) ?> <span class="badge <?= $slotCount > 0 ? 'badge-gold' : '' ?>"><?= $e($slotCount) ?> <?= $e($t($slotCount === 1 ? 'day_plan.order_one' : 'day_plan.order_many')) ?></span></h2>
                    <?php if ($slotCount > 0): ?>
                        <div><?= $e($t('day_plan.slot_subtotal')) ?>: <strong>€ <?= $e(number_format($slotTotal, 2, ',', '.')) ?></strong></div>
                    <?php endif; ?>
                </header>
                <?php if ($slotCount === 0): ?>
                    <p class="day-plan-slot-empty"><?= $e($t('day_plan.slot_empty')) ?></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><?= $e($t('orders.col_number')) ?></th>
                                    <th><?= $e($t('orders.col_customer')) ?></th>
                                    <th><?= $e($t('orders.col_items')) ?></th>
                                    <th><?= $e($t('day_plan.col_amount')) ?></th>
                                    <th><?= $e($t('orders.col_status')) ?></th>
                                    <th class="no-print"><?= $e($t('orders.col_actions')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['orders'] as $order): ?>
                                    <?php $balance = $order->remainingBalance(); ?>
                                    <tr>
                                        <td>
                                            <a href="<?= $e($url('/app/orders/' . $order->id . '/edit')) ?>"><strong><?= $e($order->orderNumber) ?></strong></a>
                                            <?php if ($order->isDemo): ?><div><span class="badge badge-gold"><?= $e($t('orders.demo_tag')) ?></span></div><?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= $e($order->customerName) ?></strong>
                                            <?php if ($order->customerPhone !== ''): ?><div><a href="tel:<?= $e(preg_replace('/\s+/', '', $order->customerPhone)) ?>"><?= $e($order->customerPhone) ?></a></div><?php endif; ?>
                                            <?php if ($order->customerEmail !== ''): ?><div><a href="mailto:<?= $e($order->customerEmail) ?>"><small><?= $e($order->customerEmail) ?></small></a></div><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($order->items !== []): ?>
                                                <ul class="day-plan-items">
                                                    <?php foreach ($order->items as $item): ?>
                                                        <?php $qty = fmod($item->quantity, 1.0) === 0.0 ? (string) (int) $item->quantity : number_format($item->quantity, 2, ',', ''); ?>
                                                        <li><strong><?= $e($qty) ?>x</strong> <?= $e($item->productName) ?> <small>(€ <?= $e(number_format($item->lineTotal, 2, ',', '.')) ?>)</small></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: ?>
                                                <em><?= $e($t('day_plan.no_items')) ?></em>
                                            <?php endif; ?>
                                            <?php if ($order->notes !== ''): ?>
                                                <div class="day-plan-note"><strong><?= $e($t('day_plan.note')) ?>:</strong> <?= $e($order->notes) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong>€ <?= $e(number_format($order->totalAmount, 2, ',', '.')) ?></strong>
                                            <div class="<?= $balance > 0 ? 'day-plan-due' : 'day-plan-ok' ?>"><small><?= $balance > 0 ? $e($t('day_plan.still_due', ['amount' => number_format($balance, 2, ',', '.')])) : $e($t('day_plan.settled')) ?></small></div>
                                        </td>
                                        <td>
                                            <div class="day-plan-badges">
                                                <span class="badge <?= $e($statusBadge[$order->status] ?? '') ?>"><?= $e($t('status.' . $order->status)) ?></span>
                                                <span class="badge <?= $e($paymentBadge[$order->paymentStatus] ?? '') ?>"><?= $e($t('payment.' . $order->paymentStatus)) ?></span>
                                            </div>
                                        </td>
                                        <td class="no-print">
                                            <div class="day-plan-actions">
                                                <a href="<?= $e($url('/app/orders/' . $order->id . '/print')) ?>" target="_blank" class="btn btn-outline btn-sm"><?= $e($t('day_plan.slip')) ?></a>
                                                <a href="<?= $e($url('/app/orders/' . $order->id . '/edit')) ?>" class="btn btn-outline btn-sm"><?= $e($t('orders.edit')) ?></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
