<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\OnboardingTourService;

function makeTourI18n(string $locale = 'nl'): I18n
{
    $i18n = new I18n(dirname(__DIR__) . '/lang', 'nl', ['nl', 'fr']);
    $i18n->setLocale($locale);
    return $i18n;
}

function makeTourRequest(string $path = '/app', array $query = []): Request
{
    return new Request('GET', $path, '', $query, [], ['HTTP_HOST' => 'localhost']);
}

function makeTourUser(array $overrides = []): User
{
    return User::fromArray(array_merge([
        'id' => 1,
        'business_name' => 'Traiteur Test',
        'sector' => 'traiteur',
        'email' => 'test@example.com',
        'password_hash' => 'x',
        'locale' => 'nl',
        'pickup_dates_json' => '["2026-12-24"]',
        'time_slots_json' => '["10:00 - 11:00"]',
        'is_founding_user' => 1,
        'has_demo_data' => 0,
        'onboarding_tour' => null,
        'onboarding_last_step' => null,
        'onboarding_completed_at' => null,
        'onboarding_dismissed_at' => null,
        'created_at' => '2026-12-01 10:00:00',
        'updated_at' => '2026-12-01 10:00:00',
    ], $overrides));
}

test('onboarding_config_steps_have_valid_structure_and_anchors', function (): void {
    $root = dirname(__DIR__);
    $config = require $root . '/config/onboarding.php';
    $validSides = ['top', 'right', 'bottom', 'left'];

    $viewHtml = '';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (str_ends_with((string) $file, '.php')) {
            $viewHtml .= (string) file_get_contents((string) $file) . "\n";
        }
    }

    assertTrue(isset($config['tours']) && is_array($config['tours']) && $config['tours'] !== [], 'tours geconfigureerd');

    foreach ($config['tours'] as $tourKey => $parts) {
        assertTrue(is_array($parts) && $parts !== [], "tour $tourKey heeft onderdelen");
        assertTrue(isset($parts[0]['path']) && $parts[0]['path'] !== '', "eerste deel van $tourKey heeft een pad");

        $seenKeys = [];
        foreach ($parts as $part) {
            $key = (string) ($part['key'] ?? '');
            assertTrue($key !== '', 'onderdeel heeft key');
            assertTrue(!in_array($key, $seenKeys, true), "onderdeel key uniek: $key");
            $seenKeys[] = $key;

            if (!empty($part['record_link'])) {
                assertTrue(
                    preg_match('/\[data-tour="([^"]+)"\]/', (string) $part['record_link'], $m) === 1,
                    "record_link gebruikt data-tour: {$part['record_link']}"
                );
                assertContains('data-tour="' . $m[1] . '"', $viewHtml, "record_link anchor bestaat in views: {$m[1]}");
            }

            $steps = $part['steps'] ?? [];
            assertTrue(is_array($steps) && $steps !== [], "onderdeel $key heeft stappen");
            foreach ($steps as $idx => $step) {
                $hasAnchor = isset($step['anchor']) && $step['anchor'] !== '';
                $hasSelector = isset($step['selector']) && $step['selector'] !== '';
                assertTrue($hasAnchor xor $hasSelector, "$key stap $idx heeft exact een anchor of selector");
                assertTrue(in_array($step['side'] ?? '', $validSides, true), "$key stap $idx heeft geldige side");
                assertTrue(!empty($step['title_key']) || !empty($step['title']), "$key stap $idx heeft titel");
                assertTrue(!empty($step['text_key']) || !empty($step['text']), "$key stap $idx heeft tekst");

                if ($hasAnchor) {
                    assertContains(
                        'data-tour="' . $step['anchor'] . '"',
                        $viewHtml,
                        "anchor bestaat in views: {$step['anchor']}"
                    );
                }
            }
        }
    }
});

test('onboarding_translations_and_typography_rules', function (): void {
    $root = dirname(__DIR__);
    $config = require $root . '/config/onboarding.php';
    $nl = require $root . '/lang/nl.php';
    $fr = require $root . '/lang/fr.php';

    $keys = [$config['closing_text_key']];
    foreach ($config['welcome'] as $w) {
        $keys[] = $w['title_key'];
        $keys[] = $w['text_key'];
        $keys[] = $w['button_label_key'];
    }
    foreach ($config['tours'] as $parts) {
        foreach ($parts as $part) {
            $keys[] = $part['label_key'];
            foreach ($part['steps'] as $step) {
                $keys[] = $step['title_key'];
                $keys[] = $step['text_key'];
            }
        }
    }

    foreach (array_unique($keys) as $key) {
        assertTrue(array_key_exists($key, $nl), "NL sleutel bestaat: $key");
        assertTrue(array_key_exists($key, $fr), "FR sleutel bestaat: $key");
    }

    // Geen em dash, pijlen, vinkjes of emoji in tour- en navigatieteksten
    $forbiddenPattern = '/[\x{2014}\x{2190}-\x{2193}\x{2713}\x{2714}\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u';
    foreach (['nl' => $nl, 'fr' => $fr] as $loc => $messages) {
        foreach ($messages as $k => $text) {
            if (!str_starts_with($k, 'tour.') && $k !== 'nav.tour') {
                continue;
            }
            assertTrue(
                preg_match($forbiddenPattern, $text) !== 1,
                "verboden typografie in $loc/$k: $text"
            );
        }
    }
});

test('onboarding_definition_global_indices_closing_text_and_html_escaping', function (): void {
    $root = dirname(__DIR__);
    $session = new Session();
    $service = new OnboardingTourService($root . '/config/onboarding.php', makeTourI18n('nl'), $session);

    $parts = $service->definition('merchant');
    assertSame(8, count($parts));

    $expectedGi = 0;
    $lastPart = count($parts) - 1;
    $closing = (require $root . '/lang/nl.php')['tour.closing_text'];

    foreach ($parts as $pIdx => $part) {
        assertSame($expectedGi, $part['offset'], "offset voor deel {$part['key']}");
        $lastStep = count($part['steps']) - 1;
        foreach ($part['steps'] as $sIdx => $step) {
            assertSame($expectedGi, $step['gi'], "gi opeenvolgend");
            $expectedGi++;

            $isVeryLast = ($pIdx === $lastPart && $sIdx === $lastStep);
            if ($isVeryLast) {
                assertContains($closing, $step['text'], 'afsluitzin op allerlaatste stap');
            } else {
                assertNotContains($closing, $step['text'], 'geen afsluitzin op tussenstappen');
            }
        }
    }
    assertSame($expectedGi, $service->totalSteps('merchant'));

    // Escaping en extends/roles filtering
    $customConfig = [
        'closing_text' => 'Tot <snel> & bedankt!',
        'tours' => [
            'base' => [
                [
                    'key' => 'p1', 'label' => 'Start', 'path' => '/app',
                    'steps' => [
                        ['anchor' => 'a', 'title' => '<script>alert(1)</script>', 'text' => 'Gebruik "a" & <b>b</b>', 'side' => 'bottom'],
                    ],
                ],
                [
                    'key' => 'hidden_part', 'label' => 'Hidden', 'path' => '/app/hidden', 'roles' => ['admin'],
                    'steps' => [
                        ['anchor' => 'h', 'title' => 'Hidden', 'text' => 'Skip', 'side' => 'top'],
                    ],
                ],
            ],
            'merchant' => [
                'extends' => 'base',
                'append' => [
                    [
                        'key' => 'p2', 'label' => 'End', 'path' => '/app/end',
                        'steps' => [
                            ['anchor' => 'c', 'title' => 'Einde', 'text' => 'Klaar.', 'side' => 'top'],
                        ],
                    ],
                ],
            ],
        ],
    ];
    $customService = new OnboardingTourService($customConfig, makeTourI18n('nl'), $session);
    $resolved = $customService->definition('merchant', makeTourUser());
    assertSame(2, count($resolved), 'rol-gefilterd onderdeel weggelaten');
    assertSame(0, $resolved[0]['offset']);
    assertSame(1, $resolved[1]['offset']);
    assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $resolved[0]['steps'][0]['title']);
    assertSame('Gebruik &quot;a&quot; &amp; &lt;b&gt;b&lt;/b&gt;', $resolved[0]['steps'][0]['text']);
    assertSame('Klaar. Tot &lt;snel&gt; &amp; bedankt!', $resolved[1]['steps'][0]['text']);
});

test('onboarding_current_part_matching', function (): void {
    $service = new OnboardingTourService(dirname(__DIR__) . '/config/onboarding.php', makeTourI18n('nl'), new Session());
    $parts = $service->definition('merchant');

    assertSame('dashboard', $service->matchCurrentPart($parts, '/app'));
    assertSame('orders', $service->matchCurrentPart($parts, '/app/orders'));
    assertSame('order_edit', $service->matchCurrentPart($parts, '/app/orders/15/edit'));
    assertSame('customers', $service->matchCurrentPart($parts, '/app/customers'));
    assertSame('customer_show', $service->matchCurrentPart($parts, '/app/customers/7'));
    assertSame('kitchen', $service->matchCurrentPart($parts, '/app/kitchen'));
    assertSame('products', $service->matchCurrentPart($parts, '/app/products'));
    assertSame('settings', $service->matchCurrentPart($parts, '/app/settings'));

    assertSame(null, $service->matchCurrentPart($parts, '/app/orders/new'));
    assertSame(null, $service->matchCurrentPart($parts, '/app/customers/new'));
    assertSame(null, $service->matchCurrentPart($parts, '/app/insights'));
});

test('onboarding_welcome_and_resume_conditions_all_combinations', function (): void {
    $_SESSION = [];
    $session = new Session();
    $configPath = dirname(__DIR__) . '/config/onboarding.php';
    $service = new OnboardingTourService($configPath, makeTourI18n('nl'), $session);

    // Gast krijgt niets
    assertSame(false, $service->shouldOfferWelcome(null));
    assertSame(false, $service->shouldOfferResume(null, '/app'));
    assertSame(null, $service->payloadFor(null, makeTourRequest('/app')));

    // Nieuwe gebruiker: welcome wel, resume niet
    $fresh = makeTourUser();
    assertSame(true, $service->shouldOfferWelcome($fresh));
    assertSame(false, $service->shouldOfferResume($fresh, '/app'));
    assertTrue($service->welcomeFor($fresh, makeTourRequest('/app')) !== null);
    assertSame(null, $service->welcomeFor($fresh, makeTourRequest('/app', ['start_tour' => '0'])));
    assertSame(null, $service->welcomeFor($fresh, makeTourRequest('/app/orders')));

    // Bezig met rondleiding: resume enkel op dashboard, eenmaal per sessie, niet bij ?start_tour=
    $inProgress = makeTourUser(['onboarding_tour' => 'merchant', 'onboarding_last_step' => 8]);
    assertSame(false, $service->shouldOfferWelcome($inProgress));
    assertSame(false, $service->shouldOfferResume($inProgress, '/app/orders'));
    assertSame(false, $service->shouldOfferResume($inProgress, '/app', true));
    assertSame(true, $service->shouldOfferResume($inProgress, '/app'));
    $payload1 = $service->payloadFor($inProgress, makeTourRequest('/app'));
    assertTrue($payload1 !== null && $payload1['resume'] !== null);
    assertSame(2, $payload1['resume']['part']);
    // Tweede keer in dezelfde sessie: niet opnieuw tonen
    assertSame(false, $service->shouldOfferResume($inProgress, '/app'));
    $payload2 = $service->payloadFor($inProgress, makeTourRequest('/app'));
    assertSame(null, $payload2['resume']);

    // Voltooid of genegeerd: geen welcome en geen resume
    $_SESSION = [];
    $completed = makeTourUser([
        'onboarding_tour' => 'merchant',
        'onboarding_last_step' => 5,
        'onboarding_completed_at' => '2026-12-01 12:00:00',
    ]);
    assertSame(false, $service->shouldOfferWelcome($completed));
    assertSame(false, $service->shouldOfferResume($completed, '/app'));

    $dismissed = makeTourUser([
        'onboarding_tour' => 'merchant',
        'onboarding_last_step' => 5,
        'onboarding_dismissed_at' => '2026-12-01 12:00:00',
    ]);
    assertSame(false, $service->shouldOfferWelcome($dismissed));
    assertSame(false, $service->shouldOfferResume($dismissed, '/app'));

    // Oude voortgang van een andere tour telt als NULL
    $otherTour = makeTourUser([
        'onboarding_tour' => 'other_role',
        'onboarding_last_step' => 3,
        'onboarding_completed_at' => '2026-12-01 12:00:00',
    ]);
    assertSame(null, $service->state($otherTour)['last_step']);
    assertSame(true, $service->shouldOfferWelcome($otherTour));
    assertSame(false, $service->shouldOfferResume($otherTour, '/app'));

    // Stap buiten bereik telt als NULL
    $outOfRange = makeTourUser(['onboarding_tour' => 'merchant', 'onboarding_last_step' => 999]);
    assertSame(null, $service->state($outOfRange)['last_step']);
    assertSame(false, $service->shouldOfferResume($outOfRange, '/app'));

    // Beheerders-impersonatie (preview): geen welcome, geen resume, persist false
    $_SESSION = ['admin_email' => 'admin@xorder.local', 'admin_impersonating' => true];
    assertSame(true, $service->isPreviewing());
    assertSame(false, $service->shouldOfferWelcome($fresh));
    assertSame(false, $service->shouldOfferResume($inProgress, '/app'));
    $previewPayload = $service->payloadFor($fresh, makeTourRequest('/app'));
    assertSame(false, $previewPayload['persist']);
    $_SESSION = [];
});

test('onboarding_migrator_and_user_repository_persistence', function (Database $db): void {
    $userId = makeUser($db);
    $repo = new UserRepository($db);

    $user = $repo->findById($userId);
    assertTrue($user !== null);
    assertSame(null, $user->onboardingTour);
    assertSame(null, $user->onboardingLastStep);
    assertSame(null, $user->onboardingCompletedAt);
    assertSame(null, $user->onboardingDismissedAt);

    $repo->saveOnboardingProgress($userId, 'merchant', 4);
    $afterProgress = $repo->findById($userId);
    assertSame('merchant', $afterProgress->onboardingTour);
    assertSame(4, $afterProgress->onboardingLastStep);
    assertSame(null, $afterProgress->onboardingCompletedAt);

    $repo->markOnboardingDismissed($userId);
    $afterDismiss = $repo->findById($userId);
    assertTrue($afterDismiss->onboardingDismissedAt !== null);

    $repo->markOnboardingCompleted($userId, 'merchant', 24);
    $afterComplete = $repo->findById($userId);
    assertSame(24, $afterComplete->onboardingLastStep);
    assertTrue($afterComplete->onboardingCompletedAt !== null);
});
