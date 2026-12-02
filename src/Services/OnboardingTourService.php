<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\I18n;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;

/**
 * Resolves the onboarding tour (config/onboarding.php) for a merchant user:
 * which tour they get, its parts with global step numbers, and their saved
 * progress. Only the active user's resolved tour is sent to the browser.
 */
final class OnboardingTourService
{
    private const ROLE_TOURS = ['merchant'];
    private const RESUME_SESSION_KEY = 'onboarding_resume_prompted';

    /** @var array<string, mixed> */
    private array $config;
    private I18n $i18n;
    private Session $session;

    /**
     * @param array<string, mixed>|string $configOrPath
     */
    public function __construct(array|string $configOrPath, I18n $i18n, Session $session)
    {
        if (is_string($configOrPath)) {
            $loaded = is_file($configOrPath) ? require $configOrPath : [];
            $this->config = is_array($loaded) ? $loaded : [];
        } else {
            $this->config = $configOrPath;
        }
        $this->i18n = $i18n;
        $this->session = $session;
    }

    public function isPreviewing(): bool
    {
        return $this->session->isAdminImpersonating();
    }

    public function tourKeyFor(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return in_array('merchant', self::ROLE_TOURS, true) ? 'merchant' : null;
    }

    /**
     * Parts of a tour in order. Each part gets its 'offset' (the global index
     * of its first step); each step gets 'gi' and one CSS 'selector'.
     * Texts are translated and escaped server-side because Driver.js sets
     * title and description with innerHTML. The closing text is appended to
     * the very last step only.
     *
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     path: ?string,
     *     path_pattern: ?string,
     *     record_link: ?string,
     *     offset: int,
     *     steps: array<int, array{gi: int, selector: string, title: string, text: string, side: string}>
     * }>
     */
    public function definition(string $key, ?User $user = null): array
    {
        /** @var array<string, mixed> $tours */
        $tours = $this->config['tours'] ?? [];
        $raw = $tours[$key] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        if (isset($raw['extends']) && is_string($raw['extends'])) {
            $base = is_array($tours[$raw['extends']] ?? null) ? $tours[$raw['extends']] : [];
            $append = is_array($raw['append'] ?? null) ? $raw['append'] : [];
            $parts = array_merge($base, $append);
        } else {
            $parts = $raw;
        }

        $resolved = [];
        $offset = 0;

        foreach ($parts as $part) {
            if (!is_array($part) || !$this->canAccessPart($user, $part)) {
                continue;
            }

            $steps = [];
            foreach (($part['steps'] ?? []) as $step) {
                if (!is_array($step)) {
                    continue;
                }
                $selector = isset($step['anchor'])
                    ? '[data-tour="' . (string) $step['anchor'] . '"]'
                    : (string) ($step['selector'] ?? '');
                $rawTitle = isset($step['title_key'])
                    ? $this->i18n->t((string) $step['title_key'])
                    : (string) ($step['title'] ?? '');
                $rawText = isset($step['text_key'])
                    ? $this->i18n->t((string) $step['text_key'])
                    : (string) ($step['text'] ?? '');

                $steps[] = [
                    'gi' => $offset + count($steps),
                    'selector' => $selector,
                    'title' => $this->escapeHtml($rawTitle),
                    'text' => $this->escapeHtml($rawText),
                    'side' => (string) ($step['side'] ?? 'bottom'),
                ];
            }

            if ($steps === []) {
                continue;
            }

            $label = isset($part['label_key'])
                ? $this->i18n->t((string) $part['label_key'])
                : (string) ($part['label'] ?? '');

            $resolved[] = [
                'key' => (string) $part['key'],
                'label' => $label,
                'path' => isset($part['path']) ? (string) $part['path'] : null,
                'path_pattern' => isset($part['path_pattern']) ? (string) $part['path_pattern'] : null,
                'record_link' => isset($part['record_link']) ? (string) $part['record_link'] : null,
                'offset' => $offset,
                'steps' => $steps,
            ];
            $offset += count($steps);
        }

        if ($resolved !== []) {
            $closingKey = (string) ($this->config['closing_text_key'] ?? '');
            $closing = $closingKey !== ''
                ? $this->i18n->t($closingKey)
                : (string) ($this->config['closing_text'] ?? '');
            if ($closing !== '') {
                $lastPart = count($resolved) - 1;
                $lastStep = count($resolved[$lastPart]['steps']) - 1;
                $resolved[$lastPart]['steps'][$lastStep]['text'] .= ' ' . $this->escapeHtml($closing);
            }
        }

        return $resolved;
    }

    public function totalSteps(string $key, ?User $user = null): int
    {
        return array_sum(array_map(
            static fn (array $part): int => count($part['steps']),
            $this->definition($key, $user)
        ));
    }

    /**
     * Saved progress only counts for the tour the user gets now; after a role
     * change or shorter tour, an out-of-range step becomes null.
     *
     * @return array{tour: ?string, last_step: ?int, completed_at: ?string, dismissed_at: ?string, total_steps: int}
     */
    public function state(?User $user): array
    {
        if ($user === null) {
            return [
                'tour' => null,
                'last_step' => null,
                'completed_at' => null,
                'dismissed_at' => null,
                'total_steps' => 0,
            ];
        }

        $key = $this->tourKeyFor($user);
        $total = $key !== null ? $this->totalSteps($key, $user) : 0;
        $matchesTour = $key !== null && $user->onboardingTour === $key;
        $last = $user->onboardingLastStep;
        $validStep = $matchesTour && $last !== null && $last >= 0 && $last < $total;

        return [
            'tour' => $key,
            'last_step' => $validStep ? $last : null,
            'completed_at' => $matchesTour ? $user->onboardingCompletedAt : null,
            'dismissed_at' => $matchesTour ? $user->onboardingDismissedAt : null,
            'total_steps' => $total,
        ];
    }

    public function shouldOfferWelcome(?User $user): bool
    {
        if ($user === null || $this->isPreviewing() || $this->tourKeyFor($user) === null) {
            return false;
        }

        $state = $this->state($user);

        return $state['completed_at'] === null
            && $state['dismissed_at'] === null
            && $state['last_step'] === null;
    }

    public function shouldOfferResume(?User $user, string $currentPath, bool $hasStartTourParam = false): bool
    {
        if (
            $user === null
            || $currentPath !== '/app'
            || $hasStartTourParam
            || $this->isPreviewing()
            || $this->tourKeyFor($user) === null
            || (bool) $this->session->get(self::RESUME_SESSION_KEY, false)
        ) {
            return false;
        }

        $state = $this->state($user);

        return $state['last_step'] !== null
            && $state['completed_at'] === null
            && $state['dismissed_at'] === null;
    }

    /**
     * @return array{title: string, text: string, button_label: string, button_url: string}|null
     */
    public function welcomeFor(?User $user, Request $request): ?array
    {
        if ($request->path() !== '/app' || $request->query('start_tour') !== null) {
            return null;
        }
        if (!$this->shouldOfferWelcome($user)) {
            return null;
        }

        $key = $this->tourKeyFor($user);
        $welcomeCfg = $key !== null ? ($this->config['welcome'][$key] ?? null) : null;
        if (!is_array($welcomeCfg)) {
            return null;
        }

        return [
            'title' => $this->i18n->t((string) $welcomeCfg['title_key']),
            'text' => $this->i18n->t((string) $welcomeCfg['text_key']),
            'button_label' => $this->i18n->t((string) $welcomeCfg['button_label_key']),
            'button_url' => $request->url((string) $welcomeCfg['button_path']),
        ];
    }

    /**
     * Payload for public/assets/js/onboarding-tour.js.
     *
     * @return array<string, mixed>|null
     */
    public function payloadFor(?User $user, Request $request): ?array
    {
        $key = $this->tourKeyFor($user);
        if ($key === null) {
            return null;
        }

        $parts = $this->definition($key, $user);
        if ($parts === []) {
            return null;
        }

        $currentPath = $request->path();
        $currentPart = $this->matchCurrentPart($parts, $currentPath);
        $hasStartTourParam = $request->query('start_tour') !== null;
        $state = $this->state($user);
        $resume = $this->resumeFor($user, $parts, $currentPath, $hasStartTourParam, $state);
        if ($resume !== null) {
            $this->markResumeOffered();
        }

        return [
            'tour' => $key,
            'parts' => array_map(static fn (array $part): array => [
                'key' => $part['key'],
                'label' => $part['label'],
                'url' => $part['record_link'] !== null || $part['path'] === null
                    ? null
                    : $request->url($part['path']),
                'record_link' => $part['record_link'],
                'offset' => $part['offset'],
                'steps' => $part['steps'],
            ], $parts),
            'currentPart' => $currentPart,
            'persist' => !$this->isPreviewing(),
            'autoAdvanceMs' => (int) ($this->config['auto_advance_ms'] ?? 8000),
            'state' => ['last_step' => $state['last_step']],
            'resume' => $resume,
            'labels' => [
                'progress' => $this->i18n->t('tour.ui.progress'),
                'part' => $this->i18n->t('tour.ui.part'),
                'next' => $this->i18n->t('tour.ui.next'),
                'back' => $this->i18n->t('tour.ui.back'),
                'finish' => $this->i18n->t('tour.ui.finish'),
                'to' => $this->i18n->t('tour.ui.to'),
                'backTo' => $this->i18n->t('tour.ui.back_to'),
                'close' => $this->i18n->t('tour.ui.close'),
            ],
            'endpoints' => [
                'progress' => $request->url('/app/onboarding/progress'),
                'complete' => $request->url('/app/onboarding/complete'),
                'dismiss' => $request->url('/app/onboarding/dismiss'),
            ],
        ];
    }

    public function startUrlFor(?User $user, Request $request): ?string
    {
        $key = $this->tourKeyFor($user);
        if ($key === null) {
            return null;
        }

        $parts = $this->definition($key, $user);
        $first = $parts[0] ?? null;
        if ($first === null || $first['path'] === null) {
            return null;
        }

        return $request->url($first['path']) . '?start_tour=0';
    }

    /**
     * @param array<int, array<string, mixed>> $parts
     */
    public function partIndexForStep(array $parts, int $gi): int
    {
        $index = 0;
        foreach ($parts as $i => $part) {
            if ($gi >= (int) $part['offset']) {
                $index = $i;
            }
        }

        return $index;
    }

    /**
     * @param array<int, array<string, mixed>> $parts
     */
    public function matchCurrentPart(array $parts, string $currentPath): ?string
    {
        foreach ($parts as $part) {
            if (isset($part['path']) && $part['path'] !== null && $part['path'] === $currentPath) {
                return (string) $part['key'];
            }
            if (isset($part['path_pattern']) && $part['path_pattern'] !== null) {
                if (preg_match((string) $part['path_pattern'], $currentPath) === 1) {
                    return (string) $part['key'];
                }
            }
        }

        return null;
    }

    public function markResumeOffered(): void
    {
        $this->session->set(self::RESUME_SESSION_KEY, true);
    }

    /**
     * @param array<int, array<string, mixed>> $parts
     * @param array{last_step: ?int, completed_at: ?string, dismissed_at: ?string, total_steps: int, tour: ?string} $state
     * @return array{part: int, label: string}|null
     */
    private function resumeFor(
        ?User $user,
        array $parts,
        string $currentPath,
        bool $hasStartTourParam,
        array $state
    ): ?array {
        if (!$this->shouldOfferResume($user, $currentPath, $hasStartTourParam) || $state['last_step'] === null) {
            return null;
        }

        $index = $this->partIndexForStep($parts, $state['last_step']);

        return [
            'part' => $index + 1,
            'label' => (string) $parts[$index]['label'],
        ];
    }

    /**
     * @param array<string, mixed> $part
     */
    private function canAccessPart(?User $user, array $part): bool
    {
        if (isset($part['roles']) && is_array($part['roles'])) {
            $role = $this->tourKeyFor($user);
            if ($role === null || !in_array($role, $part['roles'], true)) {
                return false;
            }
        }

        return true;
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
