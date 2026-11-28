<?php

declare(strict_types=1);

/** @var Http $http */

function locationId(array $r): int
{
    assertTrue(preg_match('#/app/customers/(\d+)#', $r['headers'], $m) === 1, 'Location met klant-id verwacht, kreeg: ' . $r['headers']);

    return (int) $m[1];
}

check('customers: uitgelogd redirect naar /login (GET, search, quick)', function () use ($http): void {
    $http->logout();
    assertSame(302, $http->get('/app/customers')['status']);
    assertContains('/login', $http->get('/app/customers')['headers']);
    $search = $http->get('/app/customers/search?q=a');
    assertTrue(in_array($search['status'], [401, 302], true), 'search zonder login geweigerd');
    $decoded = json_decode($search['body'], true);
    assertTrue(!is_array($decoded) || count($decoded['customers'] ?? []) === 0, 'geen klantdata zonder login');
    $quick = $http->post('/app/customers/quick', ['name' => 'X'], false);
    assertTrue(in_array($quick['status'], [401, 403, 302], true), 'quick zonder login geweigerd');
});

check('customers: lijstpagina is bereikbaar na login', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/customers');
    assertSame(200, $r['status']);
    assertContains('customers-page', $r['body']);
});

check('customers: POST zonder CSRF maakt niets aan', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->post('/app/customers', ['name' => 'CsrfLoos Persoon'], false);
    assertSame(302, $r['status']);
    assertNotContains('CsrfLoos Persoon', $http->get('/app/customers')['body']);
});

check('customers: aanmaken, escapen en zoeken (vijandige naam)', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->post('/app/customers', ['name' => '<script>x</script> 50%_Zoë', 'phone' => '0470 11 22 33', 'email' => 'zoe@example.be']);
    $id = locationId($r);
    $detail = $http->get('/app/customers/' . $id);
    assertSame(200, $detail['status']);
    assertContains('&lt;script&gt;x&lt;/script&gt;', $detail['body']);
    assertNotContains('<script>x</script>', $detail['body']);

    $json = json_decode($http->get('/app/customers/search?q=' . rawurlencode('%'))['body'], true);
    assertTrue(is_array($json) && isset($json['customers']), 'JSON met customers');
    assertSame(1, count($json['customers']));
    assertSame('<script>x</script> 50%_Zoë', $json['customers'][0]['name']);
    assertSame(0, count(json_decode($http->get('/app/customers/search?q=')['body'], true)['customers']));
    assertContains('application/json', $http->get('/app/customers/search?q=zo')['headers']);
});

check('customers: quick zonder naam geeft 422, met naam ok', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $bad = $http->post('/app/customers/quick', ['name' => '  ']);
    assertSame(422, $bad['status']);
    assertSame(false, json_decode($bad['body'], true)['ok']);

    $good = $http->post('/app/customers/quick', ['name' => 'Snelle Klant', 'phone' => '012']);
    assertSame(200, $good['status']);
    $data = json_decode($good['body'], true);
    assertSame(true, $data['ok']);
    assertSame('Snelle Klant', $data['customer']['name']);
    assertTrue($data['customer']['id'] > 0);

    $noCsrf = $http->post('/app/customers/quick', ['name' => 'Zonder token'], false);
    assertSame(403, $noCsrf['status']);
});

check('customers: andere handelaar kan klant niet zien, bewerken of verwijderen', function () use ($http): void {
    $http->login('slager@voorbeeld.test', 'xorder123');
    $id = locationId($http->post('/app/customers', ['name' => 'Slager Klant Geheim']));
    $http->login('traiteur@voorbeeld.test', 'xorder123');

    assertSame(302, $http->get('/app/customers/' . $id)['status']);
    assertSame(302, $http->get('/app/customers/' . $id . '/edit')['status']);
    $http->post('/app/customers/' . $id, ['name' => 'Gekaapt']);
    $http->post('/app/customers/' . $id . '/delete');
    assertNotContains('Slager Klant Geheim', $http->get('/app/customers')['body']);
    assertNotContains('Slager Klant Geheim', $http->get('/app/customers/search?q=Slager')['body']);

    $http->login('slager@voorbeeld.test', 'xorder123');
    $detail = $http->get('/app/customers/' . $id);
    assertSame(200, $detail['status']);
    assertContains('Slager Klant Geheim', $detail['body']);
});

check('customers: bewerken en verwijderen van eigen klant', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $id = locationId($http->post('/app/customers', ['name' => 'Te Wijzigen']));
    assertSame(200, $http->get('/app/customers/' . $id . '/edit')['status']);
    $http->post('/app/customers/' . $id, ['name' => 'Gewijzigd Nu', 'email' => 'geen-email']);
    assertNotContains('Gewijzigd Nu', $http->get('/app/customers/' . $id)['body']);
    $http->post('/app/customers/' . $id, ['name' => 'Gewijzigd Nu', 'email' => 'ok@example.be']);
    assertContains('Gewijzigd Nu', $http->get('/app/customers/' . $id)['body']);
    $http->post('/app/customers/' . $id . '/delete');
    assertSame(302, $http->get('/app/customers/' . $id)['status']);
});

check('customers: Frans werkt', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/customers?lang=fr');
    assertSame(200, $r['status']);
    assertContains('Nouveau client', $r['body']);
    $http->get('/app/customers?lang=nl');
});
