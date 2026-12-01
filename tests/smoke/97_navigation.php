<?php

declare(strict_types=1);

/** @var Http $http */

function headerHtml(string $body): string
{
    assertTrue(preg_match('#<header.*?</header>#s', $body, $m) === 1, 'header gevonden');

    return $m[0];
}

$expectedLinks = [
    '/app/day-plan', '/app/order-check', '/app/insights', '/app/menu',
    '/app/reviews', '/app/newsletter', '/app/shopping-list', '/app/cheese-board',
];
$primaryLinks = ['/app', '/app/orders', '/app/customers', '/app/kitchen', '/app/products', '/app/settings'];

check('navigation: ingelogd menu heeft primaire links en een Meer-menu met alle functies', function () use ($http, $expectedLinks, $primaryLinks): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $header = headerHtml($http->get('/app')['body']);
    assertContains('<details class="nav-more"', $header);
    foreach (array_merge($primaryLinks, $expectedLinks) as $path) {
        assertTrue(preg_match('#href="[^"]*' . preg_quote($path, '#') . '"#', $header) === 1, 'link naar ' . $path);
    }
});

check('navigation: geen namen van cursisten in de header of op de pagina-titels', function () use ($http, $expectedLinks): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $names = ['jeroen', 'robin', 'lily', 'timothy', 'wesley', 'joachim', 'maarten', 'wesley1', 'wesley2'];
    foreach (array_merge(['/app'], $expectedLinks) as $path) {
        $body = $http->get($path)['body'];
        $header = strtolower(headerHtml($body));
        preg_match('#<title>(.*?)</title>#s', $body, $t);
        foreach ($names as $name) {
            assertNotContains($name, $header, 'header op ' . $path);
            assertNotContains($name, strtolower($t[1] ?? ''), 'title op ' . $path);
        }
    }
});

check('navigation: elke gelinkte pagina geeft 200 en markeert het Meer-menu als actief', function () use ($http, $expectedLinks): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    foreach ($expectedLinks as $path) {
        $r = $http->get($path);
        assertSame(200, $r['status'], $path);
        assertContains('nav-link is-active', headerHtml($r['body']), 'actief item op ' . $path);
    }
});

check('navigation: uitgelogd menu toont geen app-links', function () use ($http): void {
    $http->logout();
    $header = headerHtml($http->get('/login')['body']);
    assertNotContains('/app', $header);
    assertNotContains('nav-more', $header);
});

check('navigation: Frans menu', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $header = headerHtml($http->get('/app?lang=fr')['body']);
    assertContains('Clients', $header);
    assertTrue(preg_match('#href="[^"]*/app/day-plan"[^>]*>.*?Planning\\s*</a>#s', $header) === 1, 'Planning in Meer-menu');
    $http->get('/app?lang=nl');
});

check('navigation: menu-items hebben een icoon, instellingen en Excel-backup zijn icoonknoppen met label', function () use ($http, $expectedLinks, $primaryLinks): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $header = headerHtml($http->get('/app')['body']);
    // elk primair item en elk item in Meer heeft een svg-icoon
    foreach (array_merge(array_slice($primaryLinks, 0, 5), $expectedLinks) as $path) {
        assertTrue(preg_match('#<a [^>]*href="[^"]*' . preg_quote($path, '#') . '"[^>]*>\s*<svg class="nav-icon#', $header) === 1, 'icoon bij ' . $path);
    }
    // instellingen: enkel icoon, toegankelijk via aria-label
    assertTrue(preg_match('#<a [^>]*nav-icon-only[^>]*href="[^"]*/app/settings"[^>]*aria-label="Instellingen"#', $header) === 1, 'instellingen icoonknop');
    // Excel-backup: icoonknop met toegankelijke naam
    assertTrue(preg_match('#<a [^>]*href="[^"]*/app/export/xlsx"[^>]*class="[^"]*btn-excel[^"]*"[^>]*aria-label="Backup naar Excel"#', $header) === 1, 'excel-icoonknop');
    assertContains('nav-icon-excel', $header);
    assertNotContains('>Backup naar Excel<', $header);
});

check('navigation: korte namen in de primaire balk (NL en FR)', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $nl = headerHtml($http->get('/app?lang=nl')['body']);
    assertTrue(preg_match('#<a [^>]*href="[^"]*/app/kitchen"[^>]*>.*?Keuken\\s*</a>#s', $nl) === 1, 'korte naam Keuken');
    assertNotContains('Keukenlijst', $nl);
    $fr = headerHtml($http->get('/app?lang=fr')['body']);
    assertNotContains('Tableau de bord', $fr);
    assertNotContains('Liste cuisine', $fr);
    $http->get('/app?lang=nl');
});

check('navigation: mobiel hamburgermenu en vaste onderste navigatiebalk', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $loggedIn = $http->get('/app')['body'];
    assertContains('id="mobile-nav-toggle"', $loggedIn);
    assertContains('id="mobile-nav-drawer"', $loggedIn);
    assertContains('class="bottom-nav no-print"', $loggedIn);
    assertContains('class="has-bottom-nav"', $loggedIn);

    $http->logout();
    $loggedOut = $http->get('/login')['body'];
    assertContains('id="mobile-nav-toggle"', $loggedOut);
    assertContains('id="mobile-nav-drawer"', $loggedOut);
    assertNotContains('class="bottom-nav', $loggedOut);
    assertNotContains('class="has-bottom-nav"', $loggedOut);
});
