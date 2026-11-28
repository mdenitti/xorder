<?php

declare(strict_types=1);

/** @var Http $http */

function shop(Http $http, array $fields): array
{
    return $http->post('/app/shopping-list', $fields);
}

check('shopping: uitgelogd redirect naar /login (GET en POST)', function () use ($http): void {
    $http->logout();
    assertContains('/login', $http->get('/app/shopping-list')['headers']);
    assertContains('/login', $http->post('/app/shopping-list', ['action' => 'clear'], false)['headers']);
});

check('shopping: pagina laadt met bestellingen om opnieuw in te kopen, zonder inline script', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/shopping-list');
    assertSame(200, $r['status']);
    assertContains('shopping-page', $r['body']);
    assertContains('value="reorder"', $r['body']);
    assertContains('shopping-list.js', $r['body']);
    assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $r['body']) === 0, 'geen inline script');
    assertNotContains('onsubmit=', $r['body']);
});

check('shopping: toevoegen met escaping, ongeldige invoer geweigerd, zonder CSRF niets', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    shop($http, ['action' => 'clear']);
    shop($http, ['action' => 'add', 'product' => '<i>Boter</i>', 'quantity' => '2,5', 'price' => '3,20']);
    $page = $http->get('/app/shopping-list')['body'];
    assertContains('&lt;i&gt;Boter&lt;/i&gt;', $page);
    assertContains('€ 8,00', $page);

    shop($http, ['action' => 'add', 'product' => 'NulAantal', 'quantity' => '0', 'price' => '1']);
    shop($http, ['action' => 'add', 'product' => '', 'quantity' => '1', 'price' => '1']);
    shop($http, ['action' => 'add', 'product' => 'NegPrijs', 'quantity' => '1', 'price' => '-1']);
    $http->post('/app/shopping-list', ['action' => 'add', 'product' => 'CsrfLoos', 'quantity' => '1', 'price' => '1'], false);
    $page = $http->get('/app/shopping-list')['body'];
    foreach (['NulAantal', 'NegPrijs', 'CsrfLoos'] as $bad) {
        assertNotContains($bad, $page);
    }
});

check('shopping: aantal wijzigen, afvinken, verwijderen, seizoensitem en leegmaken', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    shop($http, ['action' => 'clear']);
    shop($http, ['action' => 'add', 'product' => 'Room', 'quantity' => '1', 'price' => '2']);
    assertTrue(preg_match('/name="id" value="(\d+)"/', $http->get('/app/shopping-list')['body'], $m) === 1, 'item id');
    $id = $m[1];
    shop($http, ['action' => 'set_quantity', 'id' => $id, 'quantity' => '4']);
    assertContains('€ 8,00', $http->get('/app/shopping-list')['body']);
    shop($http, ['action' => 'set_quantity', 'id' => $id, 'quantity' => '-4']);
    assertContains('€ 8,00', $http->get('/app/shopping-list')['body']);
    shop($http, ['action' => 'toggle', 'id' => $id]);
    assertContains('shopping-bought', $http->get('/app/shopping-list')['body']);
    shop($http, ['action' => 'delete', 'id' => $id]);
    assertNotContains('Room', $http->get('/app/shopping-list')['body']);

    shop($http, ['action' => 'add_seasonal', 'season' => 'winter', 'index' => '1']);
    assertContains('Pompoensoep', $http->get('/app/shopping-list')['body']);
    shop($http, ['action' => 'add_seasonal', 'season' => 'onzin', 'index' => '9']);
    shop($http, ['action' => 'clear']);
    assertNotContains('Pompoensoep</td>', $http->get('/app/shopping-list')['body']);
});

check('shopping: bestelling opnieuw inkopen kopieert echte regels', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    shop($http, ['action' => 'clear']);
    $page = $http->get('/app/shopping-list')['body'];
    assertTrue(preg_match('/name="order_id" value="(\d+)"/', $page, $m) === 1, 'order id');
    shop($http, ['action' => 'reorder', 'order_id' => $m[1]]);
    assertContains('shopping-qty-form', $http->get('/app/shopping-list')['body']);
    shop($http, ['action' => 'clear']);
});

check('shopping: bestelling of regel van andere handelaar is onaantastbaar', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    shop($http, ['action' => 'clear']);
    shop($http, ['action' => 'add', 'product' => 'Slager Geheim Item', 'quantity' => '1', 'price' => '1']);
    assertTrue(preg_match('/name="id" value="(\d+)"/', $http->get('/app/shopping-list')['body'], $m) === 1);
    $foreignItem = $m[1];
    assertTrue(preg_match('/name="order_id" value="(\d+)"/', $http->get('/app/shopping-list')['body'], $m2) === 1);
    $slagerOrder = $m2[1];

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    shop($http, ['action' => 'clear']);
    shop($http, ['action' => 'delete', 'id' => $foreignItem]);
    shop($http, ['action' => 'toggle', 'id' => $foreignItem]);
    shop($http, ['action' => 'set_quantity', 'id' => $foreignItem, 'quantity' => '99']);
    shop($http, ['action' => 'reorder', 'order_id' => $slagerOrder]);
    $page = $http->get('/app/shopping-list')['body'];
    assertNotContains('shopping-qty-form', $page);
    assertNotContains('Slager Geheim Item', $page);

    $http->login('slager@voorbeeld.test', 'xorder123');
    $own = $http->get('/app/shopping-list')['body'];
    assertContains('Slager Geheim Item', $own);
    assertNotContains('shopping-bought', $own);
    shop($http, ['action' => 'clear']);
});

check('shopping: nieuw leeg account en Frans', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/shopping-list');
    assertSame(200, $r['status']);
    assertContains('shopping-page', $r['body']);
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Liste d&#039;achats', $http->get('/app/shopping-list?lang=fr')['body']);
    $http->get('/app/shopping-list?lang=nl');
});
