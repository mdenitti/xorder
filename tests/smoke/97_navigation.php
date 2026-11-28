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
    assertContains('Planning du jour', $header);
    $http->get('/app?lang=nl');
});
