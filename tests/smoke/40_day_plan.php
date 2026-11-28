<?php

declare(strict_types=1);

/** @var Http $http */

check('day-plan: uitgelogd redirect naar /login', function () use ($http): void {
    $http->logout();
    $r = $http->get('/app/day-plan');
    assertSame(302, $r['status']);
    assertContains('/login', $r['headers']);
});

check('day-plan: seeddag toont tijdsloten en dagtotalen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/day-plan?date=2026-12-24');
    assertSame(200, $r['status']);
    assertContains('day-plan-page', $r['body']);
    assertContains('09:00 - 10:00', $r['body']);
    assertContains('Donderdag 24 december 2026', $r['body']);
});

check('day-plan: ongeldige datum valt netjes terug', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    foreach (['abc', '2026-13-45', '<script>', '1999-01-01', ''] as $bad) {
        $r = $http->get('/app/day-plan?date=' . rawurlencode($bad));
        assertSame(200, $r['status'], $bad);
        assertNotContains('<script>', $r['body']);
    }
});

check('day-plan: nieuw leeg account zonder datums of bestellingen', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/day-plan');
    assertSame(200, $r['status']);
    assertContains('day-plan-page', $r['body']);
});

check('day-plan: Frans heeft Franse dag- en maandnamen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/day-plan?date=2026-12-24&lang=fr');
    assertContains('Jeudi 24 décembre 2026', $r['body']);
    $http->get('/app/day-plan?lang=nl');
});
