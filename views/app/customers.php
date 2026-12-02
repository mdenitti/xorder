<?php

declare(strict_types=1);

/**
 * @var array<int, array{customer: \App\Models\Customer, order_count: int, total_amount: float, last_order_date: ?string}> $rows
 * @var string $search
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
?>
<div class="container app-shell customers-page">
    <div class="page-top">
        <div>
            <h1><?= $e($t('customers.title')) ?></h1>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= $e($url('/app/customers/new')) ?>" class="btn btn-primary" data-tour="customers-new"><?= $e($t('customers.new')) ?></a>
        </div>
    </div>

    <form method="get" action="<?= $e($url('/app/customers')) ?>" class="card filter-bar" style="padding:16px;" data-tour="customers-search">
        <div style="flex:1;min-width:240px;">
            <label class="form-label" for="c-search"><?= $e($t('customers.search_label')) ?></label>
            <input id="c-search" class="form-control" type="search" name="q" value="<?= $e($search) ?>" placeholder="<?= $e($t('customers.search_placeholder')) ?>">
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('customers.search_btn')) ?></button>
            <a href="<?= $e($url('/app/customers')) ?>" class="btn btn-outline btn-sm"><?= $e($t('orders.reset_btn')) ?></a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="card">
            <p style="margin:0;color:var(--ink-600);"><?= $e($search !== '' ? $t('customers.no_results') : $t('customers.empty')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap" data-tour="customers-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= $e($t('customers.col_name')) ?></th>
                        <th><?= $e($t('customers.col_contact')) ?></th>
                        <th><?= $e($t('customers.col_orders')) ?></th>
                        <th><?= $e($t('customers.col_total')) ?></th>
                        <th><?= $e($t('customers.col_last')) ?></th>
                        <th><?= $e($t('orders.col_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $c = $row['customer']; ?>
                        <tr>
                            <td><a href="<?= $e($url('/app/customers/' . $c->id)) ?>" data-tour="customer-show-link"><strong><?= $e($c->name) ?></strong></a></td>
                            <td>
                                <?php if ($c->phone !== ''): ?><div><?= $e($c->phone) ?></div><?php endif; ?>
                                <?php if ($c->email !== ''): ?><div><small style="color:var(--ink-600);"><?= $e($c->email) ?></small></div><?php endif; ?>
                            </td>
                            <td><?= $e($row['order_count']) ?></td>
                            <td>€ <?= $e(number_format($row['total_amount'], 2, ',', '.')) ?></td>
                            <td><?= $e($row['last_order_date'] ?? '—') ?></td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="<?= $e($url('/app/orders/new?customer_id=' . $c->id)) ?>" class="btn btn-outline btn-sm"><?= $e($t('customers.new_order')) ?></a>
                                    <a href="<?= $e($url('/app/customers/' . $c->id . '/edit')) ?>" class="btn btn-outline btn-sm"><?= $e($t('customers.edit_btn')) ?></a>
                                    <form method="post" action="<?= $e($url('/app/customers/' . $c->id . '/delete')) ?>" style="margin:0;">
                                        <?= $csrfField() ?>
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= $e($t('customers.confirm_delete')) ?>"><?= $e($t('orders.delete_btn')) ?></button>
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
