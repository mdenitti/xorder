<?php

declare(strict_types=1);

/**
 * HTTP-smoke-tests tegen een draaiende app met de seeddata (php bin/seed.php).
 *   php -S 127.0.0.1:8787 -t public      (andere terminal)
 *   php tests/smoke.php [basis-url]
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require __DIR__ . '/bootstrap.php';

final class Http
{
    private string $jar;
    private bool $loggedIn = false;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'xo-jar-') ?: sys_get_temp_dir() . '/xo-jar';
    }

    public function base(): string
    {
        return $this->base;
    }

    /** @return array{status: int, body: string, headers: string} */
    public function get(string $path): array
    {
        return $this->request('GET', $path, null);
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{status: int, body: string, headers: string}
     */
    public function post(string $path, array $fields = [], bool $withCsrf = true): array
    {
        if ($withCsrf) {
            $fields['_csrf'] = $this->csrf();
        }

        return $this->request('POST', $path, http_build_query($fields));
    }

    public function csrf(): string
    {
        $page = $this->get($this->loggedIn ? '/app' : '/login');
        if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m) !== 1) {
            throw new RuntimeException('Geen CSRF-token gevonden op ' . ($this->loggedIn ? '/app' : '/login'));
        }

        return $m[1];
    }

    public function login(string $email, string $password): void
    {
        $this->logout();
        $r = $this->post('/login', ['email' => $email, 'password' => $password]);
        if ($r['status'] !== 302) {
            throw new RuntimeException("Login mislukt voor $email (status {$r['status']})");
        }
        $this->loggedIn = true;
    }

    /** Registreert een nieuw, leeg account (zonder demodata) en meldt aan. Geeft het e-mailadres terug. */
    public function registerFresh(bool $withDemo = false): string
    {
        $this->logout();
        $email = 'smoke-' . bin2hex(random_bytes(4)) . '@voorbeeld.test';
        $fields = [
            'business_name' => 'Smoke Zaak',
            'sector' => 'traiteur',
            'email' => $email,
            'password' => 'smoke-pass-1',
        ];
        if ($withDemo) {
            $fields['seed_demo'] = '1';
        }
        $r = $this->post('/register', $fields);
        if ($r['status'] !== 302) {
            throw new RuntimeException('Registratie mislukt (status ' . $r['status'] . ')');
        }
        $this->loggedIn = true;

        return $email;
    }

    public function logout(): void
    {
        @file_put_contents($this->jar, '');
        $this->loggedIn = false;
    }

    /** @return array{status: int, body: string, headers: string} */
    private function request(string $method, string $path, ?string $body): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        return ['status' => $status, 'headers' => substr($raw, 0, $headerSize), 'body' => substr($raw, $headerSize)];
    }
}

$passed = 0;
$failed = 0;

function check(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "OK   $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL $name: " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}

$base = rtrim((string) ($argv[1] ?? 'http://127.0.0.1:8787'), '/');
$http = new Http($base);

foreach (glob(__DIR__ . '/smoke/*.php') ?: [] as $file) {
    (static function () use ($file, $http, $base): void {
        require $file;
    })();
}

echo "\n$passed geslaagd, $failed mislukt\n";
exit($failed > 0 ? 1 : 0);
