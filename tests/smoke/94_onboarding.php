<?php

declare(strict_types=1);

/** @var Http $http */

function tourCsrf(Http $http): string
{
    $dash = $http->get('/app');
    if (preg_match('/data-csrf="([a-f0-9]+)"/', $dash['body'], $m) === 1) {
        return $m[1];
    }

    return $http->csrf();
}

check('onboarding: uitgelogd krijgt 401 op endpoints en ziet geen tour-scripts op /login', function () use ($http): void {
    $http->logout();
    $login = $http->get('/login');
    assertSame(200, $login['status']);
    assertNotContains('onboarding-tour.js', $login['body']);
    assertNotContains('xorder-tour', $login['body']);

    $state = $http->get('/app/onboarding/state');
    assertSame(401, $state['status']);

    $prog = $http->post('/app/onboarding/progress', ['step' => 0], false);
    assertSame(401, $prog['status']);
});

check('onboarding: nieuwe gebruiker ziet welkomstpaneel, menu-ingang en CSP-veilige bootstrap', function () use ($http): void {
    $http->registerFresh(true);
    $dash = $http->get('/app');
    assertSame(200, $dash['status']);
    assertContains('data-onb-panel', $dash['body']);
    assertContains('Welkom bij XOrder', $dash['body']);
    assertContains('Rondleiding', $dash['body']);
    assertContains('id="xorder-tour"', $dash['body']);
    assertContains('driver.js.iife.js', $dash['body']);
    assertContains('onboarding-tour.js', $dash['body']);
    assertNotContains('id="onbResumeModal"', $dash['body']);
});

check('onboarding: progress, resume prompt (eenmalig per sessie), dismiss en complete werken', function () use ($http): void {
    $email = $http->registerFresh(true);
    $csrf = tourCsrf($http);

    // Zonder geldig CSRF -> 403
    $bad = $http->post('/app/onboarding/progress', ['step' => 2, '_csrf' => 'invalid'], false);
    assertSame(403, $bad['status']);

    // Stap opslaan (ook clamping op bovengrens en ondergrens)
    $ok = $http->post('/app/onboarding/progress', ['step' => 999, '_csrf' => $csrf], false);
    assertSame(200, $ok['status']);
    $json = json_decode($ok['body'], true);
    assertSame(true, $json['success'] ?? false);
    $totalMinusOne = (int) ($json['step'] ?? -1);
    assertTrue($totalMinusOne > 5, 'step geclampt naar total - 1');

    $okZero = $http->post('/app/onboarding/progress', ['step' => 7, '_csrf' => $csrf], false);
    assertSame(200, $okZero['status']);

    // Na progress: welkomstpaneel verdwenen; in nieuwe sessie verschijnt resume prompt eenmaal op /app
    $http->login($email, 'smoke-pass-1');
    $dashFirst = $http->get('/app');
    assertNotContains('data-onb-panel', $dashFirst['body']);
    assertContains('id="onbResumeModal"', $dashFirst['body']);

    $dashSecond = $http->get('/app');
    assertNotContains('id="onbResumeModal"', $dashSecond['body']);

    // Dismiss verbergt resume in volgende sessie
    $csrf2 = tourCsrf($http);
    $dis = $http->post('/app/onboarding/dismiss', ['_csrf' => $csrf2], false);
    assertSame(200, $dis['status']);
    $http->login($email, 'smoke-pass-1');
    $afterDismiss = $http->get('/app');
    assertNotContains('id="onbResumeModal"', $afterDismiss['body']);
    assertNotContains('data-onb-panel', $afterDismiss['body']);

    // Complete zet completed_at en last_step = total - 1
    $csrf3 = tourCsrf($http);
    $comp = $http->post('/app/onboarding/complete', ['_csrf' => $csrf3], false);
    assertSame(200, $comp['status']);
    $state = json_decode($http->get('/app/onboarding/state')['body'], true);
    assertSame($totalMinusOne, $state['last_step'] ?? null);
    assertTrue(!empty($state['completed_at']));
});

check('onboarding: Franstalige UI laadt Franse rondleiding', function () use ($http): void {
    $http->registerFresh(true);
    $fr = $http->get('/app?lang=fr');
    assertSame(200, $fr['status']);
    assertContains('Bienvenue sur XOrder', $fr['body']);
    assertContains('Visite guidée', $fr['body']);
    assertContains('Terminer la visite', $fr['body']);
    $http->get('/app?lang=nl');
});

check('onboarding: alle tour-onderdelen en data-tour ankers zijn aanwezig in de echte schermen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');

    $pages = [
        '/app' => ['dash-nav', 'dash-more', 'dash-actions', 'dash-kpis', 'dash-backup', 'dash-upcoming', 'dash-recent'],
        '/app/orders' => ['orders-new', 'orders-filters', 'orders-table', 'order-edit-link'],
        '/app/customers' => ['customers-new', 'customers-search', 'customers-table', 'customer-show-link'],
        '/app/kitchen' => ['kitchen-filter', 'kitchen-actions', 'kitchen-list'],
        '/app/products' => ['products-add', 'products-table'],
        '/app/settings' => ['settings-business', 'settings-schedule'],
    ];

    foreach ($pages as $path => $anchors) {
        $resp = $http->get($path);
        assertSame(200, $resp['status'], "GET $path");
        foreach ($anchors as $anchor) {
            assertContains('data-tour="' . $anchor . '"', $resp['body'], "data-tour=$anchor op $path");
        }
    }

    // Record-onderdelen volgen de eerste record-link op orders en customers
    $ordersHtml = $http->get('/app/orders')['body'];
    assertTrue(preg_match('#href="([^"]*/app/orders/\d+/edit)"#', $ordersHtml, $om) === 1, 'eerste bestelling edit-link');
    $orderEditPath = parse_url($om[1], PHP_URL_PATH) ?: '/app/orders/1/edit';
    $orderEditHtml = $http->get($orderEditPath)['body'];
    foreach (['order-customer-picker', 'order-pickup-fields', 'order-items'] as $a) {
        assertContains('data-tour="' . $a . '"', $orderEditHtml, "data-tour=$a op $orderEditPath");
    }

    $custHtml = $http->get('/app/customers')['body'];
    assertTrue(preg_match('#href="([^"]*/app/customers/\d+)"#', $custHtml, $cm) === 1, 'eerste klant show-link');
    $custShowPath = parse_url($cm[1], PHP_URL_PATH) ?: '/app/customers/1';
    $custShowHtml = $http->get($custShowPath)['body'];
    foreach (['customer-stats', 'customer-history'] as $a) {
        assertContains('data-tour="' . $a . '"', $custShowHtml, "data-tour=$a op $custShowPath");
    }
});
