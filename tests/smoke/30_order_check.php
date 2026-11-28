<?php

declare(strict_types=1);

/** @var Http $http */

check('order-check: uitgelogd redirect naar /login', function () use ($http): void {
    $http->logout();
    $r = $http->get('/app/order-check');
    assertSame(302, $r['status']);
    assertContains('/login', $r['headers']);
});

check('order-check: ingelogd met seeddata toont samenvatting en filters', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/order-check');
    assertSame(200, $r['status']);
    assertContains('order-check-page', $r['body']);
    foreach (['?status=problem', '?status=warning&search=Peeters', '?status=onzin&search=%3Cscript%3E', '?search=' . str_repeat('x', 400)] as $qs) {
        assertSame(200, $http->get('/app/order-check' . $qs)['status'], $qs);
    }
    assertNotContains('<script>', $http->get('/app/order-check?search=%3Cscript%3E')['body']);
});

check('order-check: nieuw leeg account geeft nette lege toestand', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/order-check');
    assertSame(200, $r['status']);
    assertContains('order-check-page', $r['body']);
});

check('order-check: Frans', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Contrôle des commandes', $http->get('/app/order-check?lang=fr')['body']);
    $http->get('/app/order-check?lang=nl');
});
