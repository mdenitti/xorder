<?php

declare(strict_types=1);

/** @var Http $http */

check('matomo: privacy-pagina vermeldt Matomo in NL en FR', function () use ($http): void {
    $http->logout();
    $nl = $http->get('/privacy?lang=nl');
    assertSame(200, $nl['status']);
    assertContains('Matomo', $nl['body']);

    $fr = $http->get('/privacy?lang=fr');
    assertSame(200, $fr['status']);
    assertContains('Matomo', $fr['body']);
    $http->get('/?lang=nl');
});

check('matomo: static script is bereikbaar en voldoet aan CSP', function () use ($http): void {
    $js = $http->get('/assets/js/matomo.js');
    assertSame(200, $js['status']);
    assertContains('disableCookies', $js['body']);
});
