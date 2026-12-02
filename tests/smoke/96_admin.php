<?php

declare(strict_types=1);

/** @var Http $http */

function adminCsrf(Http $http, string $path = '/admin/login'): string
{
    $page = $http->get($path);
    if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m) !== 1) {
        throw new RuntimeException('Geen CSRF-token gevonden op ' . $path);
    }

    return $m[1];
}

function adminLogin(Http $http): void
{
    $http->logout();
    $csrf = adminCsrf($http, '/admin/login');
    $r = $http->post('/admin/login', [
        '_csrf' => $csrf,
        'email' => 'admin@xorder.local',
        'password' => 'admin123',
    ], false);
    assertSame(302, $r['status'], 'admin login redirect');
    assertContains('/admin', $r['headers']);
}

check('admin: /admin zonder admin-login redirect naar /admin/login (ook als handelaar ingelogd is)', function () use ($http): void {
    $http->logout();
    $r = $http->get('/admin');
    assertSame(302, $r['status']);
    assertContains('/admin/login', $r['headers']);

    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r2 = $http->get('/admin');
    assertSame(302, $r2['status']);
    assertContains('/admin/login', $r2['headers']);
});

check('admin: footer bevat /admin link en /admin/login toont aparte loginpagina', function () use ($http): void {
    $http->logout();
    $home = $http->get('/');
    assertSame(200, $home['status']);
    assertContains('/admin', $home['body']);

    $login = $http->get('/admin/login');
    assertSame(200, $login['status']);
    assertContains('Admin aanmelden', $login['body']);
    assertContains('/admin/login', $login['body']);
});

check('admin: foute admin-login wordt geweigerd en geldige login toont alle inschrijvingen', function () use ($http): void {
    $http->logout();
    $csrf = adminCsrf($http, '/admin/login');
    $bad = $http->post('/admin/login', [
        '_csrf' => $csrf,
        'email' => 'admin@xorder.local',
        'password' => 'verkeerd',
    ], false);
    assertSame(302, $bad['status']);
    assertContains('/admin/login', $bad['headers']);

    adminLogin($http);
    $dash = $http->get('/admin');
    assertSame(200, $dash['status']);
    assertContains('Traiteur De Gouden Lepel', $dash['body']);
    assertContains('Slagerij Van Damme', $dash['body']);
    assertContains('Boulangerie Le Petit Four', $dash['body']);
});

check('admin: filteren, zoeken en CSV-export werken', function () use ($http): void {
    adminLogin($http);
    $filtered = $http->get('/admin?sector=bakker');
    assertSame(200, $filtered['status']);
    assertContains('Boulangerie Le Petit Four', $filtered['body']);
    assertNotContains('Slagerij Van Damme', $filtered['body']);

    $csv = $http->get('/admin/export/csv?sector=bakker');
    assertSame(200, $csv['status']);
    assertContains('text/csv', strtolower($csv['headers']));
    assertContains('Boulangerie Le Petit Four', $csv['body']);
    assertNotContains('Slagerij Van Damme', $csv['body']);
});

check('admin: volledige levenscyclus van een inschrijving (aanmaken, bewerken, wachtwoord, blokkeren, impersoneren, verwijderen)', function () use ($http): void {
    adminLogin($http);

    // 1. Aanmaken vanuit backoffice
    $email = 'backoffice-' . bin2hex(random_bytes(4)) . '@voorbeeld.test';
    $csrf = adminCsrf($http, '/admin/registrations/new');
    $create = $http->post('/admin/registrations', [
        '_csrf' => $csrf,
        'business_name' => 'Vishandel Noordzee',
        'email' => $email,
        'password' => 'eerste123',
        'sector' => 'vishandel',
        'locale' => 'nl',
        'is_active' => '1',
        'is_founding_user' => '1',
        'admin_notes' => 'Telefonisch ingeschreven',
    ], false);
    assertSame(302, $create['status']);
    assertTrue(preg_match('#Location:\s*[^\r\n]*/admin/registrations/(\d+)#i', $create['headers'], $m) === 1, 'redirect naar detailpagina');
    $id = (int) $m[1];

    $detail = $http->get('/admin/registrations/' . $id);
    assertSame(200, $detail['status']);
    assertContains('Vishandel Noordzee', $detail['body']);
    assertContains('Telefonisch ingeschreven', $detail['body']);

    // 2. Bewerken + notitie aanpassen
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $upd = $http->post('/admin/registrations/' . $id, [
        '_csrf' => $csrf,
        'business_name' => 'Vishandel De Noordzee',
        'email' => $email,
        'sector' => 'vishandel',
        'locale' => 'nl',
        'is_active' => '1',
        'is_founding_user' => '1',
        'admin_notes' => 'Bijgewerkte notitie',
    ], false);
    assertSame(302, $upd['status']);
    $detail2 = $http->get('/admin/registrations/' . $id);
    assertContains('Vishandel De Noordzee', $detail2['body']);
    assertContains('Bijgewerkte notitie', $detail2['body']);

    // 3. Wachtwoord resetten
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $pw = $http->post('/admin/registrations/' . $id . '/password', [
        '_csrf' => $csrf,
        'new_password' => 'tweede456',
    ], false);
    assertSame(302, $pw['status']);

    // 4. Blokkeren
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $block = $http->post('/admin/registrations/' . $id . '/toggle-active', [
        '_csrf' => $csrf,
        '_redirect' => '/admin/registrations/' . $id,
    ], false);
    assertSame(302, $block['status']);

    // Geblokkeerde handelaar kan niet inloggen op /login
    $http->logout();
    $blockedLogin = $http->post('/login', ['email' => $email, 'password' => 'tweede456']);
    assertSame(302, $blockedLogin['status']);
    assertContains('/login', $blockedLogin['headers']);

    // 5. Terug activeren + controleren dat handelaar met nieuw wachtwoord kan inloggen
    adminLogin($http);
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $activate = $http->post('/admin/registrations/' . $id . '/toggle-active', [
        '_csrf' => $csrf,
        '_redirect' => '/admin/registrations/' . $id,
    ], false);
    assertSame(302, $activate['status']);

    $http->login($email, 'tweede456');
    assertSame(200, $http->get('/app')['status']);

    // 6. Impersoneren vanuit admin en terugkeren
    adminLogin($http);
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $imp = $http->post('/admin/registrations/' . $id . '/impersonate', ['_csrf' => $csrf], false);
    assertSame(302, $imp['status']);
    assertContains('/app', $imp['headers']);
    $appView = $http->get('/app');
    assertSame(200, $appView['status']);
    assertContains('Vishandel De Noordzee', $appView['body']);
    assertContains('Terug naar Admin', $appView['body']);

    assertTrue(preg_match('/name="_csrf" value="([a-f0-9]+)"/', $appView['body'], $cm) === 1);
    $stop = $http->post('/admin/impersonate/stop', ['_csrf' => $cm[1]], false);
    assertSame(302, $stop['status']);
    assertContains('/admin', $stop['headers']);

    // 7. Verwijderen
    $csrf = adminCsrf($http, '/admin/registrations/' . $id);
    $del = $http->post('/admin/registrations/' . $id . '/delete', ['_csrf' => $csrf], false);
    assertSame(302, $del['status']);
    $afterDelFlash = $http->get('/admin');
    assertContains('werd definitief verwijderd', $afterDelFlash['body']);
    $afterDel = $http->get('/admin');
    assertNotContains('Vishandel De Noordzee', $afterDel['body']);

    // 8. Admin uitloggen
    $csrf = adminCsrf($http, '/admin');
    $out = $http->post('/admin/logout', ['_csrf' => $csrf], false);
    assertSame(302, $out['status']);
    assertContains('/admin/login', $out['headers']);
    assertSame(302, $http->get('/admin')['status']);
});
