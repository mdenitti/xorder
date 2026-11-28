<?php

declare(strict_types=1);

/** @var Http $http */

check('baseline: /app zonder login redirect naar /login', function () use ($http): void {
    $http->logout();
    $r = $http->get('/app');
    assertSame(302, $r['status']);
    assertContains('/login', $r['headers']);
});

check('baseline: traiteur ziet /app/orders na login', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertSame(200, $http->get('/app/orders')['status']);
});
