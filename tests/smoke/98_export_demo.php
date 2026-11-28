<?php

declare(strict_types=1);

/** @var Http $http */

check('export: uitgelogd geen download', function () use ($http): void {
    $http->logout();
    assertSame(302, $http->get('/app/export/xlsx')['status']);
});

check('export: xlsx bevat 5 tabbladen incl. Klanten', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/export/xlsx');
    assertSame(200, $r['status']);
    assertContains('spreadsheetml', $r['headers']);
    assertSame('PK', substr($r['body'], 0, 2));
    $tmp = tempnam(sys_get_temp_dir(), 'xo-smoke-');
    file_put_contents($tmp, $r['body']);
    $zip = new ZipArchive();
    assertTrue($zip->open($tmp) === true);
    assertSame(5, substr_count((string) $zip->getFromName('xl/workbook.xml'), '<sheet '));
    assertContains('Fam. Peeters', (string) $zip->getFromName('xl/worksheets/sheet4.xml'));
    $zip->close();
    @unlink($tmp);
});

check('demo: nieuw account met voorbeelddata heeft demoklanten en -reviews; wissen verwijdert ze', function () use ($http): void {
    $http->registerFresh(true);
    assertContains('Fam. Peeters', $http->get('/app/customers')['body']);
    assertContains('vol lof over de kreeftensoep', $http->get('/app/reviews')['body']);

    $http->post('/app/demo/clear');
    assertNotContains('Fam. Peeters', $http->get('/app/customers')['body']);
    assertNotContains('vol lof over de kreeftensoep', $http->get('/app/reviews')['body']);
});

check('seed: klanten van seedaccount zijn gekoppeld aan hun bestellingen', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $list = $http->get('/app/customers?q=Peeters');
    assertContains('Fam. Peeters', $list['body']);
    assertTrue(preg_match('#/app/customers/(\d+)"#', $list['body'], $m) === 1, 'klant-id');
    $detail = $http->get('/app/customers/' . $m[1]);
    assertContains('XO-26-001', $detail['body']);
});
