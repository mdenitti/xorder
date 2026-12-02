<?php

declare(strict_types=1);

/**
 * @var \App\Models\Customer $customer
 * @var array<int, \App\Models\Order> $orders
 * @var float $totalAmount
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$lastDate = $orders !== [] ? $orders[0]->pickupDate : '—';
?>
<div class="container app-shell customers-page">
    <div class="page-top">
        <div>
            <h1><?= $e($customer->name) ?></h1>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= $e($url('/app/orders/new?customer_id=' . $customer->id)) ?>" class="btn btn-primary"><?= $e($t('customers.new_order')) ?></a>
            <a href="<?= $e($url('/app/customers/' . $customer->id . '/edit')) ?>" class="btn btn-outline"><?= $e($t('customers.edit_btn')) ?></a>
            <a href="<?= $e($url('/app/customers')) ?>" class="btn btn-outline"><?= $e($t('customers.back')) ?></a>
        </div>
    </div>

    <div class="grid-3 customers-stats" data-tour="customer-stats">
        <div class="stat-card"><div class="stat-label"><?= $e($t('customers.order_count')) ?></div><div class="stat-value"><?= $e(count($orders)) ?></div></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('customers.col_total')) ?></div><div class="stat-value">€ <?= $e(number_format($totalAmount, 2, ',', '.')) ?></div></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('customers.col_last')) ?></div><div class="stat-value" style="font-size:1.2rem;"><?= $e($lastDate) ?></div></div>
    </div>

    <div class="card customers-details">
        <dl>
            <dt><?= $e($t('customers.phone')) ?></dt><dd><?= $e($customer->phone !== '' ? $customer->phone : '—') ?></dd>
            <dt><?= $e($t('customers.email')) ?></dt><dd><?= $e($customer->email !== '' ? $customer->email : '—') ?></dd>
            <dt><?= $e($t('customers.address')) ?></dt><dd><?= $e($customer->address !== '' ? $customer->address : '—') ?></dd>
            <dt><?= $e($t('customers.notes')) ?></dt><dd><?= $e($customer->notes !== '' ? $customer->notes : '—') ?></dd>
        </dl>
    </div>

    <h2><?= $e($t('customers.history')) ?></h2>
    <?php if ($orders === []): ?>
        <div class="card" data-tour="customer-history"><p style="margin:0;color:var(--ink-600);"><?= $e($t('customers.no_orders')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap" data-tour="customer-history">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= $e($t('orders.col_number')) ?></th>
                        <th><?= $e($t('orders.col_pickup')) ?></th>
                        <th><?= $e($t('orders.col_items')) ?></th>
                        <th><?= $e($t('orders.col_total')) ?></th>
                        <th><?= $e($t('orders.col_status')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="<?= $e($url('/app/orders/' . $order->id . '/edit')) ?>"><strong><?= $e($order->orderNumber) ?></strong></a></td>
                            <td><?= $e($order->pickupDate) ?><br><small style="color:var(--ink-600);"><?= $e($order->pickupSlot) ?></small></td>
                            <td><?= $e($order->itemsSummary()) ?></td>
                            <td>€ <?= $e(number_format($order->totalAmount, 2, ',', '.')) ?></td>
                            <td><span class="badge badge-info"><?= $e($t('status.' . $order->status)) ?></span> <span class="badge badge-gold"><?= $e($t('payment.' . $order->paymentStatus)) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
