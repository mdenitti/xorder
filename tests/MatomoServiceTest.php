<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Session;
use App\Services\MatomoService;

function makeMatomoService(array $matomoConfig, array $server = [], string $path = '/'): MatomoService
{
    $_SESSION = [];
    $config = new Config(['matomo' => $matomoConfig]);
    $request = new Request('GET', $path, '', [], [], array_merge(['HTTPS' => 'on', 'HTTP_HOST' => 'assurio.be'], $server));
    $session = new Session();

    return new MatomoService($config, $request, $session);
}

test('matomo_disabled_without_flag_or_config', function (): void {
    $disabled = makeMatomoService(['enabled' => false, 'url' => 'https://assurio.be/pulse/matomo/', 'site_id' => '2']);
    assertSame(false, $disabled->isEnabled());
    assertSame(null, $disabled->viewPayload('/', true));

    $missingUrl = makeMatomoService(['enabled' => true, 'url' => '', 'site_id' => '2']);
    assertSame(false, $missingUrl->isEnabled());

    $missingSite = makeMatomoService(['enabled' => true, 'url' => 'https://assurio.be/pulse/matomo/', 'site_id' => '']);
    assertSame(false, $missingSite->isEnabled());
});

test('matomo_respects_do_not_track_header', function (): void {
    $service = makeMatomoService(
        ['enabled' => true, 'url' => 'https://assurio.be/pulse/matomo/', 'site_id' => '2'],
        ['HTTP_DNT' => '1']
    );
    assertSame(false, $service->isEnabled());
    $service->recordConversion('Registration', '/register');
    assertSame(null, $service->viewPayload('/', true));
});

test('matomo_tracks_only_public_pages_for_guests', function (): void {
    $cfg = ['enabled' => true, 'url' => 'https://assurio.be/pulse/matomo/', 'site_id' => '2'];
    $service = makeMatomoService($cfg);

    $landing = $service->viewPayload('/', true);
    assertTrue($landing !== null);
    assertSame('https://assurio.be/pulse/matomo/matomo.php', $landing['trackerUrl']);
    assertSame('https://assurio.be/pulse/matomo/matomo.js', $landing['scriptUrl']);
    assertSame('2', $landing['siteId']);
    assertSame(true, $landing['trackPageView']);
    assertSame([], $landing['conversions']);

    $reset = $service->viewPayload('/reset/token123', true);
    assertTrue($reset !== null);
    assertSame(true, $reset['trackPageView']);

    // Logged-in users and /app routes must not emit pageviews
    assertSame(null, $service->viewPayload('/', false));
    assertSame(null, $service->viewPayload('/app', true));
    assertSame(null, $service->viewPayload('/app/orders', false));
});

test('matomo_conversion_is_emitted_once_on_app_redirect', function (): void {
    $cfg = ['enabled' => true, 'url' => 'https://assurio.be/pulse/matomo/', 'site_id' => '2'];
    $service = makeMatomoService($cfg);

    $service->recordConversion('Registration', '/register');

    $firstRender = $service->viewPayload('/app', false);
    assertTrue($firstRender !== null);
    assertSame(false, $firstRender['trackPageView']);
    assertSame(1, count($firstRender['conversions']));
    assertSame('Registration', $firstRender['conversions'][0]['event']);
    assertSame('https://assurio.be/register', $firstRender['conversions'][0]['url']);

    // Subsequent render must not re-emit the same conversion
    assertSame(null, $service->viewPayload('/app', false));
});
