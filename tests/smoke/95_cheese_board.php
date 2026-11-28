<?php

declare(strict_types=1);

/** @var Http $http */

check('cheese-board: uitgelogd redirect naar /login', function () use ($http): void {
    $http->logout();
    $r = $http->get('/app/cheese-board');
    assertSame(302, $r['status']);
    assertContains('/login', $r['headers']);
});

check('cheese-board: pagina gebruikt lokale module, geen CDN, geen importmap, geen inline script', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    $r = $http->get('/app/cheese-board');
    assertSame(200, $r['status']);
    assertContains('cheese-stage', $r['body']);
    assertContains('type="module"', $r['body']);
    assertContains('cheese-board.js', $r['body']);
    assertNotContains('importmap', $r['body']);
    assertNotContains('cdn.jsdelivr', $r['body']);
    assertNotContains('unpkg', $r['body']);
    assertTrue(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $r['body']) === 0, 'geen inline script');
});

check('cheese-board: vendor- en scriptbestanden worden geserveerd en importeren lokaal', function () use ($http): void {
    $three = $http->get('/assets/vendor/three/three.module.js');
    assertSame(200, $three['status']);
    assertContains('REVISION', $three['body']);
    $orbit = $http->get('/assets/vendor/three/OrbitControls.js');
    assertSame(200, $orbit['status']);
    assertContains("from './three.module.js'", $orbit['body']);
    assertNotContains("from 'three'", $orbit['body']);
    $js = $http->get('/assets/js/cheese-board.js');
    assertSame(200, $js['status']);
    assertContains("'../vendor/three/three.module.js'", $js['body']);
    assertNotContains('https://', $js['body']);
    assertNotContains('window.innerWidth', $js['body']);
});

check('cheese-board: Frans', function () use ($http): void {
    $http->login('traiteur@voorbeeld.test', 'xorder123');
    assertContains('Plateau de fromages', $http->get('/app/cheese-board?lang=fr')['body']);
    $http->get('/app/cheese-board?lang=nl');
});
