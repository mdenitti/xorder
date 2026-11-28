<?php

declare(strict_types=1);

/** @var Http $http */

function reviewPost(Http $http, array $fields, string $query = ''): array
{
    return $http->post('/app/reviews' . $query, $fields);
}

check('reviews: uitgelogd redirect naar /login (GET en POST)', function () use ($http): void {
    $http->logout();
    assertSame(302, $http->get('/app/reviews')['status']);
    assertContains('/login', $http->get('/app/reviews')['headers']);
    $post = $http->post('/app/reviews', ['action' => 'seed_demo'], false);
    assertContains('/login', $post['headers']);
});

check('reviews: lege lijst voor seedaccount, geen automatische voorbeelddata', function () use ($http): void {
    $http->login('bakker@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/reviews');
    assertSame(200, $r['status']);
    assertContains('reviews-page', $r['body']);
    assertContains('reviews-empty', $r['body']);
});

check('reviews: voorbeeldreviews laden, filteren, zoeken en sorteren', function () use ($http): void {
    $http->login('bakker@voorbeeld.test', 'xorder123');
    reviewPost($http, ['action' => 'seed_demo']);
    $r = $http->get('/app/reviews');
    assertContains('Sofie Peeters', $r['body']);
    $five = $http->get('/app/reviews?rating=5');
    assertContains('Sofie Peeters', $five['body']);
    assertNotContains('Pieter Maes', $five['body']);
    foreach (['abc', '9', '%25', '<script>'] as $q) {
        $r = $http->get('/app/reviews?q=' . rawurlencode($q) . '&sort=onzin&rating=' . rawurlencode($q));
        assertSame(200, $r['status'], $q);
        assertNotContains('<script>', $r['body']);
    }
    assertSame(200, $http->get('/app/reviews?q[]=x&rating[]=1&sort[]=a&edit[]=2')['status']);
});

check('reviews: aanmaken met vijandige tekst wordt geëscaped, validatie werkt, zonder CSRF niets', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    reviewPost($http, ['action' => 'create', 'reviewer_name' => '<b>Evil</b>', 'title' => '', 'rating' => '4', 'comment' => "<script>alert(1)</script>\nregel2"]);
    $page = $http->get('/app/reviews')['body'];
    assertContains('&lt;b&gt;Evil&lt;/b&gt;', $page);
    assertNotContains('<script>alert(1)</script>', $page);

    reviewPost($http, ['action' => 'create', 'reviewer_name' => 'Ongeldig Rating', 'rating' => '9', 'comment' => 'x']);
    reviewPost($http, ['action' => 'create', 'reviewer_name' => '', 'rating' => '3', 'comment' => 'x']);
    $http->post('/app/reviews', ['action' => 'create', 'reviewer_name' => 'CsrfLoos', 'rating' => '3', 'comment' => 'x'], false);
    $page = $http->get('/app/reviews')['body'];
    assertNotContains('Ongeldig Rating', $page);
    assertNotContains('CsrfLoos', $page);
});

check('reviews: bewerken en verwijderen van eigen review', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    reviewPost($http, ['action' => 'create', 'reviewer_name' => 'Te Wijzigen', 'rating' => '3', 'comment' => 'oud']);
    assertTrue(preg_match('/name="id" value="(\d+)"/', $http->get('/app/reviews?q=Te+Wijzigen')['body'], $m) === 1, 'id');
    $id = $m[1];
    assertContains('Wijzigingen opslaan', $http->get('/app/reviews?edit=' . $id)['body']);
    reviewPost($http, ['action' => 'update', 'id' => $id, 'reviewer_name' => 'Gewijzigd', 'rating' => '5', 'comment' => 'nieuw']);
    assertContains('Gewijzigd', $http->get('/app/reviews')['body']);
    reviewPost($http, ['action' => 'delete', 'id' => $id]);
    assertNotContains('Gewijzigd', $http->get('/app/reviews')['body']);
});

check('reviews: review van andere handelaar is onaantastbaar', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    reviewPost($http, ['action' => 'create', 'reviewer_name' => 'Slager Review Geheim', 'rating' => '5', 'comment' => 'prima']);
    assertTrue(preg_match('/name="id" value="(\d+)"/', $http->get('/app/reviews?q=Slager+Review')['body'], $m) === 1);
    $foreign = $m[1];

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    reviewPost($http, ['action' => 'delete', 'id' => $foreign]);
    reviewPost($http, ['action' => 'update', 'id' => $foreign, 'reviewer_name' => 'Gekaapt', 'rating' => '1', 'comment' => 'x']);
    $page = $http->get('/app/reviews?edit=' . $foreign)['body'];
    assertNotContains('Slager Review Geheim', $page);
    assertNotContains('Wijzigingen opslaan', $page);

    $http->login('slager@voorbeeld.test', 'xorder123');
    $own = $http->get('/app/reviews')['body'];
    assertContains('Slager Review Geheim', $own);
    assertNotContains('Gekaapt', $own);
});

check('reviews: nieuw leeg account en Frans', function () use ($http): void {
    $http->registerFresh();
    $r = $http->get('/app/reviews');
    assertSame(200, $r['status']);
    assertContains('reviews-empty', $r['body']);
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Avis clients', $http->get('/app/reviews?lang=fr')['body']);
    $http->get('/app/reviews?lang=nl');
});
