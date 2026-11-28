<?php

declare(strict_types=1);

/** @var Http $http */

function postOrder(Http $http, array $fields): array
{
    return $http->post('/app/orders', array_merge([
        'customer_name' => '',
        'pickup_date' => '2026-12-24',
        'pickup_slot' => '10:00 - 11:00',
        'status' => 'confirmed',
        'payment_status' => 'unpaid',
        'deposit_amount' => '0',
        'item_product_id' => [''],
        'item_name' => ['Smoke-taart'],
        'item_unit' => ['stuk'],
        'item_qty' => ['2'],
        'item_price' => ['12.50'],
    ], $fields));
}

function createCustomer(Http $http, string $name): int
{
    $r = $http->post('/app/customers', ['name' => $name]);
    assertTrue(preg_match('#/app/customers/(\d+)#', $r['headers'], $m) === 1, 'klant aangemaakt');

    return (int) $m[1];
}

check('order-customer: bestelformulier heeft picker, dialog en extern script (geen inline script)', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $body = $http->get('/app/orders/new')['body'];
    assertContains('data-customer-picker', $body);
    assertContains('<dialog', $body);
    assertContains('customer-picker.js', $body);
    assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $body) === 0, 'geen inline <script>');
    assertNotContains('onclick=', $body);
});

check('order-customer: bestelling met klant wordt gekoppeld en staat op klantdetail', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $cid = createCustomer($http, 'Koppel Test Klant');
    $r = postOrder($http, ['customer_id' => (string) $cid, 'customer_name' => 'Koppel Test Klant', 'item_name' => ['Gekoppelde-taart-123']]);
    assertSame(302, $r['status']);
    assertContains('Gekoppelde-taart-123', $http->get('/app/customers/' . $cid)['body']);
});

check('order-customer: klantnaam wordt ingevuld uit klant als het naamveld leeg is', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $cid = createCustomer($http, 'Alleen Via Klant');
    postOrder($http, ['customer_id' => (string) $cid, 'customer_name' => '', 'item_name' => ['Auto-naam-taart-456']]);
    assertContains('Auto-naam-taart-456', $http->get('/app/customers/' . $cid)['body']);
    assertContains('Alleen Via Klant', $http->get('/app/orders?search=Alleen+Via')['body']);
});

check('order-customer: klant van andere handelaar wordt niet gekoppeld', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    $foreign = createCustomer($http, 'Slager Eigen Klant');

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = postOrder($http, ['customer_id' => (string) $foreign, 'customer_name' => 'Handmatige Naam', 'item_name' => ['Vreemd-item-xyz']]);
    assertSame(302, $r['status']);
    assertContains('Vreemd-item-xyz', $http->get('/app/orders?search=Handmatige')['body']);

    $prefill = $http->get('/app/orders/new?customer_id=' . $foreign)['body'];
    assertNotContains('Slager Eigen Klant', $prefill);

    $http->login('slager@voorbeeld.test', 'xorder123');
    assertNotContains('Vreemd-item-xyz', $http->get('/app/customers/' . $foreign)['body']);
});

check('order-customer: ?customer_id= vult de eigen klant voor', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $cid = createCustomer($http, 'Voorgevulde Klant');
    $body = $http->get('/app/orders/new?customer_id=' . $cid)['body'];
    assertContains('Voorgevulde Klant', $body);
    assertContains('name="customer_id" value="' . $cid . '"', $body);
});

check('order-customer: klant verwijderen laat de bestelling bestaan', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $cid = createCustomer($http, 'Tijdelijke Klant Del');
    postOrder($http, ['customer_id' => (string) $cid, 'customer_name' => 'Tijdelijke Klant Del', 'item_name' => ['Blijft-bestaan-taart']]);
    $http->post('/app/customers/' . $cid . '/delete');
    assertSame(302, $http->get('/app/customers/' . $cid)['status']);
    assertContains('Blijft-bestaan-taart', $http->get('/app/orders?search=Tijdelijke+Klant+Del')['body']);
});
