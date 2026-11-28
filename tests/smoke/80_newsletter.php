<?php

declare(strict_types=1);

/** @var Http $http */

function nl(Http $http, array $fields, string $query = ''): array
{
    return $http->post('/app/newsletter' . $query, $fields);
}

function draftFields(array $o = []): array
{
    return array_merge(['action' => 'save', 'subject' => 'Kerstbrief', 'preheader' => 'Voor onze klanten', 'headline' => 'Feestelijke groeten', 'body' => "Beste klant,\nbestel tijdig.", 'cta_label' => '', 'cta_url' => ''], $o);
}

check('newsletter: uitgelogd redirect naar /login (GET en POST)', function () use ($http): void {
    $http->logout();
    assertContains('/login', $http->get('/app/newsletter')['headers']);
    assertContains('/login', $http->get('/app/newsletter?view=recipients')['headers']);
    assertContains('/login', $http->post('/app/newsletter', ['action' => 'save'], false)['headers']);
});

check('newsletter: editor en mailinglijst laden zonder inline script', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    foreach (['/app/newsletter', '/app/newsletter?view=recipients', '/app/newsletter?view=onzin', '/app/newsletter?view[]=x'] as $path) {
        $r = $http->get($path);
        assertSame(200, $r['status'], $path);
        assertContains('newsletter-page', $r['body'], $path);
        assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $r['body']) === 0, 'geen inline script ' . $path);
    }
});

check('newsletter: concept opslaan, escapen, bewerken en verwijderen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = nl($http, draftFields(['subject' => '<b>Brief</b> & Co']));
    assertSame(302, $r['status']);
    assertTrue(preg_match('#\?id=(\d+)#', $r['headers'], $m) === 1, 'redirect met id');
    $id = $m[1];
    $page = $http->get('/app/newsletter?id=' . $id);
    assertContains('&lt;b&gt;Brief&lt;/b&gt; &amp; Co', $page['body']);
    assertNotContains('<b>Brief</b>', $page['body']);

    nl($http, draftFields(['id' => $id, 'subject' => 'Aangepast onderwerp', 'cta_label' => 'Menu', 'cta_url' => 'https://voorbeeld.be/menu']));
    assertContains('Aangepast onderwerp', $http->get('/app/newsletter?id=' . $id)['body']);
    nl($http, ['action' => 'delete', 'id' => $id]);
    assertSame(302, $http->get('/app/newsletter?id=' . $id)['status']);
});

check('newsletter: ongeldig concept wordt geweigerd met foutmelding', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = nl($http, draftFields(['subject' => 'Ongeldige-link-brief', 'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)']));
    assertSame(422, $r['status']);
    assertContains('http', $r['body']);
    assertNotContains('Ongeldige-link-brief</h3>', $http->get('/app/newsletter')['body']);
    assertSame(422, nl($http, draftFields(['subject' => '']))['status']);
    $noCsrf = $http->post('/app/newsletter', draftFields(['subject' => 'CsrfLoos-brief']), false);
    assertSame(302, $noCsrf['status']);
    assertNotContains('CsrfLoos-brief', $http->get('/app/newsletter')['body']);
});

check('newsletter: contacten toevoegen, dubbele weigeren, uitschrijven, bewerken, verwijderen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $q = '?view=recipients';
    nl($http, ['action' => 'save_recipient', 'recipient_name' => 'Alex Test', 'recipient_email' => 'ALEX@Example.be'], $q);
    $page = $http->get('/app/newsletter' . $q)['body'];
    assertContains('alex@example.be', $page);

    $dup = nl($http, ['action' => 'save_recipient', 'recipient_name' => 'Alex 2', 'recipient_email' => 'alex@example.be'], $q);
    assertSame(422, $dup['status']);
    assertSame(422, nl($http, ['action' => 'save_recipient', 'recipient_name' => 'X', 'recipient_email' => 'geen'], $q)['status']);

    assertTrue(preg_match('/name="recipient_id" value="(\d+)"/', $page, $m) === 1, 'recipient id');
    $rid = $m[1];
    nl($http, ['action' => 'toggle_recipient', 'recipient_id' => $rid, 'next_status' => 'unsubscribed'], $q);
    assertContains('Uitgeschreven', $http->get('/app/newsletter' . $q)['body']);
    assertSame(200, $http->get('/app/newsletter' . $q . '&recipient_id=' . $rid)['status']);
    nl($http, ['action' => 'save_recipient', 'recipient_id' => $rid, 'recipient_name' => 'Alex Hernoemd', 'recipient_email' => 'alex@example.be'], $q);
    assertContains('Alex Hernoemd', $http->get('/app/newsletter' . $q)['body']);
    nl($http, ['action' => 'delete_recipient', 'recipient_id' => $rid], $q);
    assertNotContains('Alex Hernoemd', $http->get('/app/newsletter' . $q)['body']);
});

check('newsletter: klanten importeren', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $http->post('/app/customers', ['name' => 'Import Klant', 'email' => 'import.klant@example.be']);
    nl($http, ['action' => 'import_customers'], '?view=recipients');
    assertContains('import.klant@example.be', $http->get('/app/newsletter?view=recipients')['body']);
});

check('newsletter: andere handelaar kan concepten en contacten niet zien of wijzigen', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    $r = nl($http, draftFields(['subject' => 'Slager Geheim Concept']));
    assertTrue(preg_match('#\?id=(\d+)#', $r['headers'], $m) === 1);
    $draftId = $m[1];
    nl($http, ['action' => 'save_recipient', 'recipient_name' => 'Slager Contact', 'recipient_email' => 'slager.contact@example.be'], '?view=recipients');
    assertTrue(preg_match('/name="recipient_id" value="(\d+)"/', $http->get('/app/newsletter?view=recipients')['body'], $m2) === 1);
    $recipientId = $m2[1];

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertSame(302, $http->get('/app/newsletter?id=' . $draftId)['status']);
    nl($http, draftFields(['id' => $draftId, 'subject' => 'Gekaapt']));
    nl($http, ['action' => 'delete', 'id' => $draftId]);
    nl($http, ['action' => 'delete_recipient', 'recipient_id' => $recipientId], '?view=recipients');
    assertSame(302, $http->get('/app/newsletter?view=recipients&recipient_id=' . $recipientId)['status']);
    assertNotContains('Slager Geheim Concept', $http->get('/app/newsletter')['body']);
    assertNotContains('slager.contact@example.be', $http->get('/app/newsletter?view=recipients')['body']);

    $http->login('slager@voorbeeld.test', 'xorder123');
    assertContains('Slager Geheim Concept', $http->get('/app/newsletter?id=' . $draftId)['body']);
    assertContains('slager.contact@example.be', $http->get('/app/newsletter?view=recipients')['body']);
});

check('newsletter: nieuw leeg account en Frans', function () use ($http): void {
    $http->registerFresh();
    assertSame(200, $http->get('/app/newsletter')['status']);
    assertSame(200, $http->get('/app/newsletter?view=recipients')['status']);
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Studio newsletter', $http->get('/app/newsletter?lang=fr')['body']);
    $http->get('/app/newsletter?lang=nl');
});
