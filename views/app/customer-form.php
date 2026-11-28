<?php

declare(strict_types=1);

/**
 * @var \App\Models\Customer|null $customer
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$isEdit = $customer !== null;
$actionUrl = $isEdit ? $url('/app/customers/' . $customer->id) : $url('/app/customers');
?>
<div class="container app-shell customers-page">
    <div class="page-top">
        <div>
            <h1><?= $e($isEdit ? $t('customers.edit') : $t('customers.new')) ?></h1>
        </div>
        <a href="<?= $e($url('/app/customers')) ?>" class="btn btn-outline"><?= $e($t('customers.back')) ?></a>
    </div>

    <form method="post" action="<?= $e($actionUrl) ?>" class="card">
        <?= $csrfField() ?>
        <div class="grid-3">
            <div class="form-group">
                <label class="form-label" for="cu-name"><?= $e($t('customers.name')) ?> *</label>
                <input id="cu-name" class="form-control" type="text" name="name" maxlength="160" required value="<?= $e($isEdit ? $customer->name : '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="cu-phone"><?= $e($t('customers.phone')) ?></label>
                <input id="cu-phone" class="form-control" type="text" name="phone" maxlength="60" value="<?= $e($isEdit ? $customer->phone : '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="cu-email"><?= $e($t('customers.email')) ?></label>
                <input id="cu-email" class="form-control" type="email" name="email" maxlength="190" value="<?= $e($isEdit ? $customer->email : '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="cu-address"><?= $e($t('customers.address')) ?></label>
            <input id="cu-address" class="form-control" type="text" name="address" maxlength="255" value="<?= $e($isEdit ? $customer->address : '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="cu-notes"><?= $e($t('customers.notes')) ?></label>
            <textarea id="cu-notes" class="form-textarea" name="notes" rows="3" maxlength="2000"><?= $e($isEdit ? $customer->notes : '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= $e($t('customers.save_btn')) ?></button>
    </form>
</div>
