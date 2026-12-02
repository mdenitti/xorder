<?php

declare(strict_types=1);

/**
 * @var \App\Models\User $user
 * @var \App\Models\Order|null $order
 * @var array<int, \App\Models\Product> $catalog
 * @var \App\Models\Customer|null $selectedCustomer
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */

$isEdit = $order !== null;
$actionUrl = $isEdit ? $url('/app/orders/' . $order->id) : $url('/app/orders');

$existingItems = $isEdit && $order->items !== []
    ? $order->items
    : [new \App\Models\OrderItem(0, 0, null, '', 'stuk', 1, 0.0, 0.0)];

$pickupDateVal = $isEdit ? $order->pickupDate : ($user->pickupDates[0] ?? '2026-12-24');
$pickupSlotVal = $isEdit ? $order->pickupSlot : ($user->timeSlots[0] ?? '10:00 - 11:00');
?>
<div class="container app-shell">
    <div class="page-top">
        <div>
            <h1><?= $e($isEdit ? $t('orders.edit') . ' ' . $order->orderNumber : $t('orders.new')) ?></h1>
        </div>
        <a href="<?= $e($url('/app/orders')) ?>" class="btn btn-outline"><?= $e($t('orders.print_back')) ?></a>
    </div>

    <div class="card customers-picker" data-customer-picker data-tour="order-customer-picker"
         data-search-url="<?= $e($url('/app/customers/search')) ?>"
         data-quick-url="<?= $e($url('/app/customers/quick')) ?>"
         data-msg-none="<?= $e($t('customers.picker_none')) ?>"
         data-msg-error="<?= $e($t('customers.picker_error')) ?>">
        <label class="form-label" for="customer-search"><?= $e($t('customers.picker_label')) ?></label>
        <div class="customers-picker-row">
            <div class="customers-picker-field">
                <input id="customer-search" class="form-control" type="search" autocomplete="off" maxlength="100"
                       placeholder="<?= $e($t('customers.picker_placeholder')) ?>" data-picker-input
                       role="combobox" aria-expanded="false" aria-controls="customer-results">
                <ul id="customer-results" class="customers-picker-results" role="listbox" hidden data-picker-results></ul>
            </div>
            <button type="button" class="btn btn-outline" data-picker-new><?= $e($t('customers.picker_new')) ?></button>
        </div>
        <div class="customers-picker-chip" data-picker-chip <?= $selectedCustomer === null ? 'hidden' : '' ?>>
            <span data-picker-chip-name><?= $e($selectedCustomer !== null ? $selectedCustomer->name : '') ?></span>
            <button type="button" class="btn btn-outline btn-sm" data-picker-clear><?= $e($t('customers.picker_clear')) ?></button>
        </div>
    </div>

    <form method="post" action="<?= $e($actionUrl) ?>" class="card" id="order-form">
        <?= $csrfField() ?>
        <input type="hidden" name="customer_id" value="<?= $e($selectedCustomer !== null ? $selectedCustomer->id : '') ?>" data-picker-id>

        <div class="grid-3">
            <div class="form-group">
                <label class="form-label" for="o-name"><?= $e($t('orders.customer_name')) ?> *</label>
                <input id="o-name" class="form-control" type="text" name="customer_name" data-picker-name required value="<?= $e($isEdit ? $order->customerName : ($selectedCustomer !== null ? $selectedCustomer->name : '')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="o-phone"><?= $e($t('orders.customer_phone')) ?></label>
                <input id="o-phone" class="form-control" type="text" name="customer_phone" data-picker-phone value="<?= $e($isEdit ? $order->customerPhone : ($selectedCustomer !== null ? $selectedCustomer->phone : '')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="o-email"><?= $e($t('orders.customer_email')) ?></label>
                <input id="o-email" class="form-control" type="email" name="customer_email" data-picker-email value="<?= $e($isEdit ? $order->customerEmail : ($selectedCustomer !== null ? $selectedCustomer->email : '')) ?>">
            </div>
        </div>

        <div class="grid-4" data-tour="order-pickup-fields">
            <div class="form-group">
                <label class="form-label" for="o-date"><?= $e($t('orders.pickup_date')) ?> *</label>
                <input id="o-date" class="form-control" type="date" name="pickup_date" list="pickup-dates-list" required value="<?= $e($pickupDateVal) ?>">
                <datalist id="pickup-dates-list">
                    <?php foreach ($user->pickupDates as $d): ?>
                        <option value="<?= $e($d) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label class="form-label" for="o-slot"><?= $e($t('orders.pickup_slot')) ?></label>
                <input id="o-slot" class="form-control" type="text" name="pickup_slot" list="pickup-slots-list" value="<?= $e($pickupSlotVal) ?>">
                <datalist id="pickup-slots-list">
                    <?php foreach ($user->timeSlots as $slot): ?>
                        <option value="<?= $e($slot) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label class="form-label" for="o-status"><?= $e($t('orders.status')) ?></label>
                <select id="o-status" class="form-select" name="status">
                    <?php $curStatus = $isEdit ? $order->status : 'confirmed'; ?>
                    <?php foreach (\App\Models\Order::STATUSES as $st): ?>
                        <option value="<?= $e($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= $e($t('status.' . $st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="o-payment"><?= $e($t('orders.payment_status')) ?></label>
                <select id="o-payment" class="form-select" name="payment_status">
                    <?php $curPay = $isEdit ? $order->paymentStatus : 'unpaid'; ?>
                    <?php foreach (\App\Models\Order::PAYMENT_STATUSES as $pst): ?>
                        <option value="<?= $e($pst) ?>" <?= $curPay === $pst ? 'selected' : '' ?>><?= $e($t('payment.' . $pst)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="o-deposit"><?= $e($t('orders.deposit_amount')) ?></label>
                <input id="o-deposit" class="form-control" type="number" step="0.01" min="0" name="deposit_amount" value="<?= $e($isEdit ? number_format($order->depositAmount, 2, '.', '') : '0.00') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="o-notes"><?= $e($t('orders.notes')) ?></label>
                <input id="o-notes" class="form-control" type="text" name="notes" value="<?= $e($isEdit ? $order->notes : '') ?>">
            </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">

        <div data-tour="order-items">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;font-size:1.15rem;"><?= $e($t('orders.items_title')) ?></h2>
            <button type="button" id="add-order-item-btn" class="btn btn-outline btn-sm"><?= $e($t('orders.add_item')) ?></button>
        </div>

        <div id="order-items-container">
            <?php foreach ($existingItems as $item): ?>
                <div class="item-row">
                    <select class="form-select" name="item_product_id[]" data-field="product-select">
                        <option value=""><?= $e($t('orders.select_product')) ?></option>
                        <?php foreach ($catalog as $prod): ?>
                            <option
                                value="<?= $e($prod->id) ?>"
                                data-name="<?= $e($prod->name) ?>"
                                data-unit="<?= $e($prod->unit) ?>"
                                data-price="<?= $e(number_format($prod->price, 2, '.', '')) ?>"
                                <?= $item->productId === $prod->id ? 'selected' : '' ?>
                            ><?= $e($prod->name) ?> (€ <?= $e(number_format($prod->price, 2, ',', '.')) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input class="form-control" type="text" name="item_name[]" data-field="name" placeholder="<?= $e($t('orders.item_name')) ?>" value="<?= $e($item->productName) ?>" required>
                    <input class="form-control" type="text" name="item_unit[]" data-field="unit" placeholder="<?= $e($t('orders.item_unit')) ?>" value="<?= $e($item->unit) ?>">
                    <input class="form-control" type="number" step="0.5" min="0.5" name="item_qty[]" data-field="qty" placeholder="<?= $e($t('orders.item_qty')) ?>" value="<?= $e($item->quantity) ?>" required>
                    <input class="form-control" type="number" step="0.01" min="0" name="item_price[]" data-field="price" placeholder="<?= $e($t('orders.item_price')) ?>" value="<?= $e(number_format($item->unitPrice, 2, '.', '')) ?>" required>
                    <strong data-field="line-total" style="text-align:right;font-size:0.9rem;">EUR 0,00</strong>
                    <button type="button" class="btn btn-danger btn-sm" data-action="remove-row">×</button>
                </div>
            <?php endforeach; ?>
        </div>

        <template id="order-item-row-template">
            <div class="item-row">
                <select class="form-select" name="item_product_id[]" data-field="product-select">
                    <option value=""><?= $e($t('orders.select_product')) ?></option>
                    <?php foreach ($catalog as $prod): ?>
                        <option
                            value="<?= $e($prod->id) ?>"
                            data-name="<?= $e($prod->name) ?>"
                            data-unit="<?= $e($prod->unit) ?>"
                            data-price="<?= $e(number_format($prod->price, 2, '.', '')) ?>"
                        ><?= $e($prod->name) ?> (€ <?= $e(number_format($prod->price, 2, ',', '.')) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input class="form-control" type="text" name="item_name[]" data-field="name" placeholder="<?= $e($t('orders.item_name')) ?>" required>
                <input class="form-control" type="text" name="item_unit[]" data-field="unit" placeholder="<?= $e($t('orders.item_unit')) ?>" value="stuk">
                <input class="form-control" type="number" step="0.5" min="0.5" name="item_qty[]" data-field="qty" placeholder="<?= $e($t('orders.item_qty')) ?>" value="1" required>
                <input class="form-control" type="number" step="0.01" min="0" name="item_price[]" data-field="price" placeholder="<?= $e($t('orders.item_price')) ?>" value="0.00" required>
                <strong data-field="line-total" style="text-align:right;font-size:0.9rem;">EUR 0,00</strong>
                <button type="button" class="btn btn-danger btn-sm" data-action="remove-row">×</button>
            </div>
        </template>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;padding-top:16px;border-top:1px solid var(--border);flex-wrap:wrap;gap:12px;">
            <div style="font-size:1.15rem;">
                <?= $e($t('orders.grand_total')) ?>: <strong id="order-grand-total" style="color:var(--pine-900);">EUR 0,00</strong>
            </div>
            <button type="submit" class="btn btn-primary"><?= $e($t('orders.save_btn')) ?></button>
        </div>
        </div>
    </form>
</div>

<dialog class="customers-modal" data-picker-dialog aria-labelledby="customer-modal-title">
    <form method="post" action="<?= $e($url('/app/customers/quick')) ?>" data-picker-form>
        <?= $csrfField() ?>
        <h2 id="customer-modal-title"><?= $e($t('customers.new')) ?></h2>
        <div class="form-group">
            <label class="form-label" for="qc-name"><?= $e($t('customers.name')) ?> *</label>
            <input id="qc-name" class="form-control" type="text" name="name" maxlength="160" required>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="qc-phone"><?= $e($t('customers.phone')) ?></label>
                <input id="qc-phone" class="form-control" type="text" name="phone" maxlength="60">
            </div>
            <div class="form-group">
                <label class="form-label" for="qc-email"><?= $e($t('customers.email')) ?></label>
                <input id="qc-email" class="form-control" type="email" name="email" maxlength="190">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="qc-address"><?= $e($t('customers.address')) ?></label>
            <input id="qc-address" class="form-control" type="text" name="address" maxlength="255">
        </div>
        <p class="customers-modal-error" data-picker-error role="alert" hidden></p>
        <div class="customers-modal-actions">
            <button type="button" class="btn btn-outline" data-picker-cancel><?= $e($t('customers.picker_cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= $e($t('customers.save_btn')) ?></button>
        </div>
    </form>
</dialog>
