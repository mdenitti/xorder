<?php

declare(strict_types=1);

/**
 * @var int $total
 * @var array{healthy: int, warning: int, problem: int} $counts
 * @var int $percentage
 * @var array<int, array{order: \App\Models\Order, status: string, messages: array<int, string>}> $visible
 * @var string $filter
 * @var string $search
 * @var \DateTimeImmutable $checkedAt
 * @var callable $e
 * @var callable $t
 * @var callable $url
 */
$filters = [
    'all' => $t('order_check.filter_all') . ' (' . $total . ')',
    'problem' => $t('order_check.filter_problem') . ' (' . $counts['problem'] . ')',
    'warning' => $t('order_check.filter_warning') . ' (' . $counts['warning'] . ')',
    'healthy' => $t('order_check.filter_healthy') . ' (' . $counts['healthy'] . ')',
];
$badge = ['problem' => 'badge-danger', 'warning' => 'badge-warn', 'healthy' => 'badge-success'];
?>
<div class="container app-shell order-check-page">
    <div class="page-top">
        <div>
            <h1><?= $e($t('order_check.title')) ?></h1>
            <p class="order-check-muted"><?= $e($t('order_check.subtitle')) ?></p>
        </div>
        <a class="btn btn-outline" href="<?= $e($url('/app/order-check')) ?>"><?= $e($t('order_check.recheck')) ?></a>
    </div>

    <div class="grid-4 order-check-stats">
        <div class="stat-card"><div class="stat-label"><?= $e($t('order_check.stat_checked')) ?></div><div class="stat-value"><?= $e($total) ?></div></div>
        <div class="stat-card order-check-healthy"><div class="stat-label"><?= $e($t('order_check.stat_healthy')) ?></div><div class="stat-value"><?= $e($counts['healthy']) ?></div></div>
        <div class="stat-card order-check-problem"><div class="stat-label"><?= $e($t('order_check.stat_problem')) ?></div><div class="stat-value"><?= $e($counts['problem']) ?></div></div>
        <div class="stat-card order-check-warning"><div class="stat-label"><?= $e($t('order_check.stat_warning')) ?></div><div class="stat-value"><?= $e($counts['warning']) ?></div></div>
    </div>

    <section class="card order-check-panel">
        <h2><?= $e($t('order_check.health_title')) ?></h2>
        <?php if ($total > 0): ?>
            <strong><?= $e($t('order_check.health_pct', ['pct' => $percentage])) ?></strong>
            <progress class="order-check-progress" value="<?= $e($percentage) ?>" max="100"></progress>
            <p class="order-check-muted"><?= $e($t('order_check.health_detail', ['healthy' => $counts['healthy'], 'total' => $total])) ?></p>
        <?php else: ?>
            <p><?= $e($t('order_check.none_active')) ?></p>
        <?php endif; ?>
        <small class="order-check-muted"><?= $e($t('order_check.last_check', ['time' => $checkedAt->format('d/m/Y H:i')])) ?></small>
    </section>

    <section class="card order-check-panel">
        <h2><?= $e($t('order_check.overview_title')) ?></h2>
        <form method="get" action="<?= $e($url('/app/order-check')) ?>" class="order-check-search">
            <input type="hidden" name="status" value="<?= $e($filter) ?>">
            <input class="form-control" type="search" name="search" maxlength="100" aria-label="<?= $e($t('order_check.search_label')) ?>" placeholder="<?= $e($t('order_check.search_placeholder')) ?>" value="<?= $e($search) ?>">
            <button class="btn btn-primary btn-sm" type="submit"><?= $e($t('customers.search_btn')) ?></button>
        </form>
        <nav class="order-check-filters">
            <?php foreach ($filters as $key => $label): ?>
                <a class="order-check-filter <?= $filter === $key ? 'is-active' : '' ?>" href="<?= $e($url('/app/order-check') . '?' . http_build_query(['status' => $key, 'search' => $search])) ?>"><?= $e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($visible === []): ?>
            <p class="order-check-empty"><?= $e($t('order_check.empty')) ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= $e($t('orders.col_number')) ?></th>
                            <th><?= $e($t('orders.col_customer')) ?></th>
                            <th><?= $e($t('orders.col_pickup')) ?></th>
                            <th><?= $e($t('orders.col_status')) ?></th>
                            <th><?= $e($t('order_check.col_findings')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($visible as $result): ?>
                            <?php $order = $result['order']; ?>
                            <tr>
                                <td><strong><?= $e($order->orderNumber) ?></strong></td>
                                <td><?= $e($order->customerName !== '' ? $order->customerName : '—') ?><br><small class="order-check-muted"><?= $e($order->customerPhone) ?></small></td>
                                <td><?= $e($order->pickupDate) ?><br><small class="order-check-muted"><?= $e($order->pickupSlot) ?></small></td>
                                <td><span class="badge <?= $e($badge[$result['status']]) ?>"><?= $e($t('order_check.status_' . $result['status'])) ?></span></td>
                                <td>
                                    <?php if ($result['messages'] === []): ?>
                                        <span class="order-check-muted">—</span>
                                    <?php else: ?>
                                        <ul class="order-check-messages">
                                            <?php foreach ($result['messages'] as $msg): ?>
                                                <li><?= $e($t($msg)) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td><a class="btn btn-outline btn-sm" href="<?= $e($url('/app/orders/' . $order->id . '/edit')) ?>"><?= $e($t('orders.edit')) ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card order-check-panel">
        <h2><?= $e($t('order_check.rules_title')) ?></h2>
        <ul class="order-check-rules">
            <?php foreach (['name_missing', 'contact_missing', 'email_invalid', 'date_invalid', 'slot_missing', 'no_items', 'bad_quantity', 'day_passed', 'slot_passed', 'duplicate'] as $rule): ?>
                <li><?= $e($t('order_check.msg.' . $rule)) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
