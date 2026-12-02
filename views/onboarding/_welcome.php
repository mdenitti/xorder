<?php

declare(strict_types=1);

/**
 * Offered once on the dashboard until the merchant finishes or dismisses the tour.
 *
 * @var \App\Models\User|null $user
 * @var \App\Services\OnboardingTourService|null $onboarding
 * @var \App\Core\Request|null $request
 * @var callable $e
 * @var callable $t
 */
$onbWelcome = ($user ?? null) !== null
    && isset($onboarding, $request)
    && $onboarding instanceof \App\Services\OnboardingTourService
    && $request instanceof \App\Core\Request
    ? $onboarding->welcomeFor($user, $request)
    : null;
?>
<?php if ($onbWelcome !== null): ?>
    <section class="onb-welcome" data-onb-panel aria-labelledby="onb-welcome-title">
        <button type="button" class="onb-welcome-close" data-onb-dismiss aria-label="<?= $e($t('tour.welcome.close')) ?>">&times;</button>
        <p class="onb-welcome-kicker"><?= $e($t('tour.welcome.kicker')) ?></p>
        <h2 id="onb-welcome-title"><?= $e($onbWelcome['title']) ?></h2>
        <p><?= $e($onbWelcome['text']) ?></p>
        <div class="onb-welcome-actions">
            <button type="button" class="btn btn-primary" data-onb-start><?= $e($t('tour.welcome.start')) ?></button>
            <a href="<?= $e($onbWelcome['button_url']) ?>" class="btn btn-outline"><?= $e($onbWelcome['button_label']) ?></a>
        </div>
    </section>
<?php endif; ?>
