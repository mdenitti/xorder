<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Request;
use App\Core\Session;

/**
 * Cookieless Matomo analytics for public pages and registration conversions.
 */
final class MatomoService
{
    private const SESSION_KEY = '_matomo_conversions';

    private const PUBLIC_EXACT_PATHS = [
        '/',
        '/login',
        '/register',
        '/forgot',
        '/privacy',
        '/cookies',
    ];

    private Config $config;
    private Request $request;
    private Session $session;

    public function __construct(Config $config, Request $request, Session $session)
    {
        $this->config = $config;
        $this->request = $request;
        $this->session = $session;
    }

    public function isEnabled(): bool
    {
        if (!(bool) $this->config->get('matomo.enabled', false)) {
            return false;
        }

        if ($this->baseUrl() === '' || $this->siteId() === '') {
            return false;
        }

        return $this->request->header('DNT') !== '1';
    }

    public function recordConversion(string $event, string $path = '/register'): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $conversions = $this->session->get(self::SESSION_KEY, []);
        if (!is_array($conversions)) {
            $conversions = [];
        }

        $conversions[] = [
            'id' => bin2hex(random_bytes(16)),
            'event' => $event,
            'url' => $this->request->absoluteUrl($path),
        ];

        $this->session->set(self::SESSION_KEY, $conversions);
    }

    /**
     * Returns frontend configuration when either a public page view or a pending conversion should be tracked.
     *
     * @return array{
     *     trackerUrl: string,
     *     scriptUrl: string,
     *     siteId: string,
     *     trackPageView: bool,
     *     currentUrl: string,
     *     conversions: array<int, array{id: string, event: string, url: string}>
     * }|null
     */
    public function viewPayload(string $currentPath, bool $isGuest): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $trackPageView = $isGuest && $this->isPublicPath($currentPath);
        $conversions = $this->consumeConversions();

        if (!$trackPageView && $conversions === []) {
            return null;
        }

        $base = $this->baseUrl();

        return [
            'trackerUrl' => $base . '/matomo.php',
            'scriptUrl' => $base . '/matomo.js',
            'siteId' => $this->siteId(),
            'trackPageView' => $trackPageView,
            'currentUrl' => $this->request->absoluteUrl($currentPath),
            'conversions' => $conversions,
        ];
    }

    private function baseUrl(): string
    {
        return rtrim(trim((string) $this->config->get('matomo.url', '')), '/');
    }

    private function siteId(): string
    {
        return trim((string) $this->config->get('matomo.site_id', ''));
    }

    private function isPublicPath(string $path): bool
    {
        if (in_array($path, self::PUBLIC_EXACT_PATHS, true)) {
            return true;
        }

        return str_starts_with($path, '/reset/');
    }

    /**
     * @return array<int, array{id: string, event: string, url: string}>
     */
    private function consumeConversions(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);
        $this->session->remove(self::SESSION_KEY);

        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $item) {
            if (is_array($item) && isset($item['id'], $item['event'], $item['url'])) {
                $clean[] = [
                    'id' => (string) $item['id'],
                    'event' => (string) $item['event'],
                    'url' => (string) $item['url'],
                ];
            }
        }

        return $clean;
    }
}
