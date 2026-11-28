<?php

declare(strict_types=1);

/** @var Http $http */

check('insights: uitgelogd redirect naar /login', function () use ($http): void {
    $http->logout();
    $r = $http->get('/app/insights');
    assertSame(302, $r['status']);
    assertContains('/login', $r['headers']);
});

check('insights: seeddata toont kerncijfers en laadt extern script/css', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/insights');
    assertSame(200, $r['status']);
    assertContains('insights-page', $r['body']);
    assertContains('insights-root', $r['body']);
    assertContains('insights.js', $r['body']);
    assertContains('Actieplan', $r['body']);
    assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $r['body']) === 0, 'geen inline script');
});

check('insights: groeipercentage-randgevallen geven 200 en juiste melding', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    foreach (['abc' => 'moet een getal', '1' => 'groter zijn dan 1%', '100' => 'groter zijn dan 1%', '-5' => 'groter zijn dan 1%', '0' => 'groter zijn dan 1%'] as $g => $needle) {
        $r = $http->get('/app/insights?growth=' . rawurlencode((string) $g));
        assertSame(200, $r['status'], "growth=$g");
        assertContains($needle, $r['body'], "growth=$g");
    }
    $ok = $http->get('/app/insights?growth=25');
    assertContains('data-growth="25"', $ok['body']);
    assertNotContains('insights-notice', $ok['body']);
    assertContains('data-growth="10"', $http->get('/app/insights')['body']);
    assertSame(200, $http->get('/app/insights?growth[]=5')['status']);
});

check('insights: ongeldig jaar valt terug op alle jaren; geldig jaar werkt', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('data-year="all"', $http->get('/app/insights?year=1999')['body']);
    assertContains('data-year="all"', $http->get('/app/insights?year=%3Cscript%3E')['body']);
    assertContains('data-year="2026"', $http->get('/app/insights?year=2026')['body']);
});

check('insights: partial geeft enkel het resultaatblok', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/insights?partial=1&growth=20');
    assertSame(200, $r['status']);
    assertNotContains('<html', $r['body']);
    assertContains('id="insights-root"', $r['body']);
    assertContains('data-growth="20"', $r['body']);
});

check('insights: nieuw leeg account toont lege toestand zonder fout', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/insights');
    assertSame(200, $r['status']);
    assertContains('insights-root', $r['body']);
    assertSame(200, $http->get('/app/insights?growth=50&year=2026')['status']);
});

check('insights: Frans', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Plan d&#039;action', $http->get('/app/insights?lang=fr')['body']);
    $http->get('/app/insights?lang=nl');
});
