<?php

declare(strict_types=1);

/** @var Http $http */

function menuAction(Http $http, array $fields): array
{
    return $http->post('/app/menu', $fields);
}

check('menu: uitgelogd redirect naar /login (GET en POST)', function () use ($http): void {
    $http->logout();
    assertSame(302, $http->get('/app/menu')['status']);
    assertContains('/login', $http->get('/app/menu')['headers']);
    $post = $http->post('/app/menu', ['action' => 'take_over'], false);
    assertSame(302, $post['status']);
    assertContains('/login', $post['headers']);
});

check('menu: seeddata toont lege kaart met overnemen-knop en geen inline script', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/menu');
    assertSame(200, $r['status']);
    assertContains('menu-app', $r['body']);
    assertContains('menu.js', $r['body']);
    assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $r['body']) === 0, 'geen inline script');
    assertContains('value="take_over"', $r['body']);
});

check('menu: POST zonder CSRF verandert niets', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    $http->post('/app/menu', ['action' => 'add_custom', 'name' => 'CsrfLoos Gerecht', 'price' => '5', 'course' => 'main'], false);
    assertNotContains('CsrfLoos Gerecht', $http->get('/app/menu')['body']);
});

check('menu: overnemen, bewerken, verplaatsen en verwijderen', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    menuAction($http, ['action' => 'settings', 'title' => '<b>Kerst</b> & Co', 'subtitle' => 'Ondertitel X']);
    $page = $http->get('/app/menu')['body'];
    assertContains('&lt;b&gt;Kerst&lt;/b&gt; &amp; Co', $page);
    assertNotContains('<b>Kerst</b>', $page);

    menuAction($http, ['action' => 'take_over']);
    $page = $http->get('/app/menu')['body'];
    assertContains('Gevulde kalkoen', $page);

    menuAction($http, ['action' => 'add_custom', 'name' => 'Eigen <i>tiramisu</i>', 'description' => 'zoet', 'price' => '6,50', 'course' => 'dessert']);
    $page = $http->get('/app/menu')['body'];
    assertContains('Eigen &lt;i&gt;tiramisu&lt;/i&gt;', $page);
    assertContains('€ 6,50', $page);
    assertTrue(preg_match('/name="item_id" value="(\d+)"/', $page, $m) === 1, 'item-id gevonden');
    $itemId = $m[1];

    menuAction($http, ['action' => 'move_down', 'item_id' => $itemId]);
    menuAction($http, ['action' => 'update', 'item_id' => $itemId, 'name' => 'Aangepast gerecht', 'description' => '', 'price' => '7', 'course' => 'starter']);
    assertContains('Aangepast gerecht', $http->get('/app/menu')['body']);
    menuAction($http, ['action' => 'delete', 'item_id' => $itemId]);
    assertNotContains('Aangepast gerecht', $http->get('/app/menu')['body']);
});

check('menu: ongeldige invoer wordt geweigerd', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    foreach ([['price' => '-1', 'course' => 'main', 'name' => 'NegPrijs'], ['price' => 'abc', 'course' => 'main', 'name' => 'TekstPrijs'], ['price' => '5', 'course' => 'onzin', 'name' => 'RareGang'], ['price' => '5', 'course' => 'main', 'name' => '']] as $bad) {
        menuAction($http, array_merge(['action' => 'add_custom'], $bad));
    }
    $page = $http->get('/app/menu')['body'];
    foreach (['NegPrijs', 'TekstPrijs', 'RareGang'] as $name) {
        assertNotContains($name, $page);
    }
    assertSame(302, menuAction($http, ['action' => 'onzin'])['status']);
});

check('menu: item van andere handelaar is onaantastbaar', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    menuAction($http, ['action' => 'add_custom', 'name' => 'Traiteur Geheim Gerecht', 'price' => '9', 'course' => 'main']);
    assertTrue(preg_match('/name="item_id" value="(\d+)"/', $http->get('/app/menu')['body'], $m) === 1);
    $foreignId = $m[1];

    $http->login('bakker@voorbeeld.test', 'xorder123');
    menuAction($http, ['action' => 'delete', 'item_id' => $foreignId]);
    menuAction($http, ['action' => 'update', 'item_id' => $foreignId, 'name' => 'Gekaapt', 'description' => '', 'price' => '1', 'course' => 'main']);
    assertNotContains('Traiteur Geheim Gerecht', $http->get('/app/menu')['body']);

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $page = $http->get('/app/menu')['body'];
    assertContains('Traiteur Geheim Gerecht', $page);
    assertNotContains('Gekaapt', $page);
});

check('menu: nieuw leeg account toont lege toestand', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/menu');
    assertSame(200, $r['status']);
    assertContains('menu-leeg', $r['body']);
});

check('menu: Frans', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Carte de menu festive', $http->get('/app/menu?lang=fr')['body']);
    $http->get('/app/menu?lang=nl');
});
