<?php

declare(strict_types=1);

/**
 * @var array<int, array{id: int, product_name: string, quantity: float, unit_price: float, is_bought: bool}> $items
 * @var array{open: float, bought: float, count: int} $totals
 * @var array<int, \App\Models\Order> $recentOrders
 * @var string $season winter|spring|summer|autumn
 * @var array<int, int> $seasonItems
 * @var array<string, float> $productPrices productnaam => prijs, om de prijs automatisch in te vullen
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$pageUrl = $url('/app/shopping-list');
$eur = static fn (float $v): string => '€ ' . number_format($v, 2, ',', '.');
$qty = static fn (float $v): string => fmod($v, 1.0) === 0.0 ? (string) (int) $v : number_format($v, 2, ',', '');
$suggestions = array_keys($productPrices);
foreach ($seasonItems as $i) {
    $suggestions[] = $t('shopping.season.' . $season . '.' . $i);
}
$suggestions = array_values(array_unique($suggestions));
?>
<div class="container app-shell shopping-page">
    <div class="page-top">
        <div>
            <h1><?= $e($t('shopping.title')) ?></h1>
            <p class="shopping-muted"><?= $e($t('shopping.subtitle')) ?></p>
        </div>
    </div>

    <div class="grid-3 shopping-stats">
        <div class="stat-card"><div class="stat-label"><?= $e($t('shopping.stat_lines')) ?></div><div class="stat-value"><?= $e($totals['count']) ?></div></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('shopping.stat_open')) ?></div><div class="stat-value"><?= $e($eur($totals['open'])) ?></div></div>
        <div class="stat-card"><div class="stat-label"><?= $e($t('shopping.stat_bought')) ?></div><div class="stat-value"><?= $e($eur($totals['bought'])) ?></div></div>
    </div>

    <section class="card shopping-add">
        <h2><?= $e($t('shopping.add_title')) ?></h2>
        <form method="post" action="<?= $e($pageUrl) ?>" class="shopping-add-form" data-shopping-prices="<?= $e(json_encode($productPrices, JSON_UNESCAPED_UNICODE) ?: '{}') ?>">
            <?= $csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label class="form-label" for="shopping-product"><?= $e($t('shopping.f_product')) ?></label>
                <input id="shopping-product" class="form-control" type="text" name="product" list="shopping-products" maxlength="160" autocomplete="off" required placeholder="<?= $e($t('shopping.ph_product')) ?>">
                <datalist id="shopping-products">
                    <?php foreach ($suggestions as $suggestion): ?><option value="<?= $e($suggestion) ?>"></option><?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label class="form-label" for="shopping-qty"><?= $e($t('shopping.f_quantity')) ?></label>
                <input id="shopping-qty" class="form-control" type="number" name="quantity" value="1" min="0.01" step="any" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="shopping-price"><?= $e($t('shopping.f_price')) ?></label>
                <input id="shopping-price" class="form-control" type="number" name="price" value="0" min="0" step="0.01" data-shopping-price>
            </div>
            <button type="submit" class="btn btn-primary"><?= $e($t('shopping.add_btn')) ?></button>
        </form>
        <p class="shopping-muted"><small><?= $e($t('shopping.price_hint')) ?></small></p>
    </section>

    <div class="grid-2 shopping-suggest">
        <section class="card">
            <h2><?= $e($t('shopping.season_title', ['season' => $t('shopping.season.' . $season)])) ?></h2>
            <p class="shopping-muted"><?= $e($t('shopping.season_hint')) ?></p>
            <?php foreach ($seasonItems as $i): ?>
                <form method="post" action="<?= $e($pageUrl) ?>" class="shopping-suggest-row">
                    <?= $csrfField() ?>
                    <input type="hidden" name="action" value="add_seasonal">
                    <input type="hidden" name="season" value="<?= $e($season) ?>">
                    <input type="hidden" name="index" value="<?= $e($i) ?>">
                    <strong><?= $e($t('shopping.season.' . $season . '.' . $i)) ?></strong>
                    <button type="submit" class="btn btn-outline btn-sm"><?= $e($t('shopping.add_short')) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
        <section class="card">
            <h2><?= $e($t('shopping.reorder_title')) ?></h2>
            <p class="shopping-muted"><?= $e($t('shopping.reorder_hint')) ?></p>
            <?php if ($recentOrders === []): ?>
                <p class="shopping-muted"><?= $e($t('shopping.reorder_empty')) ?></p>
            <?php endif; ?>
            <?php foreach ($recentOrders as $order): ?>
                <form method="post" action="<?= $e($pageUrl) ?>" class="shopping-suggest-row">
                    <?= $csrfField() ?>
                    <input type="hidden" name="action" value="reorder">
                    <input type="hidden" name="order_id" value="<?= $e($order->id) ?>">
                    <span>
                        <strong><?= $e($order->customerName) ?></strong>
                        <small class="shopping-muted"><?= $e($order->orderNumber) ?> · <?= $e($order->itemsSummary()) ?></small>
                    </span>
                    <button type="submit" class="btn btn-outline btn-sm"><?= $e($t('shopping.reorder_btn')) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    </div>

    <section class="card shopping-list">
        <h2><?= $e($t('shopping.list_title')) ?></h2>
        <?php if ($items === []): ?>
            <p class="shopping-muted"><?= $e($t('shopping.empty')) ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= $e($t('shopping.f_product')) ?></th>
                            <th><?= $e($t('shopping.f_quantity')) ?></th>
                            <th><?= $e($t('shopping.col_unit')) ?></th>
                            <th><?= $e($t('shopping.col_subtotal')) ?></th>
                            <th><?= $e($t('orders.col_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr class="<?= $item['is_bought'] ? 'shopping-bought' : '' ?>">
                                <td><?= $e($item['product_name']) ?></td>
                                <td>
                                    <form method="post" action="<?= $e($pageUrl) ?>" class="shopping-qty-form">
                                        <?= $csrfField() ?>
                                        <input type="hidden" name="action" value="set_quantity">
                                        <input type="hidden" name="id" value="<?= $e($item['id']) ?>">
                                        <input class="form-control" type="number" name="quantity" value="<?= $e($item['quantity']) ?>" min="0.01" step="any" required aria-label="<?= $e($t('shopping.f_quantity')) ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $e($t('menu.save')) ?></button>
                                    </form>
                                </td>
                                <td><?= $e($eur($item['unit_price'])) ?></td>
                                <td><?= $e($eur($item['quantity'] * $item['unit_price'])) ?></td>
                                <td>
                                    <div class="shopping-actions">
                                        <form method="post" action="<?= $e($pageUrl) ?>">
                                            <?= $csrfField() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= $e($item['id']) ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?= $e($t($item['is_bought'] ? 'shopping.undo' : 'shopping.bought')) ?></button>
                                        </form>
                                        <form method="post" action="<?= $e($pageUrl) ?>">
                                            <?= $csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $e($item['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('orders.delete_btn')) ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3"><strong><?= $e($t('shopping.estimated_total')) ?></strong></td><td colspan="2"><strong><?= $e($eur($totals['open'] + $totals['bought'])) ?></strong></td></tr>
                    </tfoot>
                </table>
            </div>
            <form method="post" action="<?= $e($pageUrl) ?>" class="shopping-clear">
                <?= $csrfField() ?>
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= $e($t('shopping.confirm_clear')) ?>"><?= $e($t('shopping.clear')) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
