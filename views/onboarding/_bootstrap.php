<?php

declare(strict_types=1);

/**
 * Onboarding tour scripts, CSP-safe JSON payload, and resume prompt.
 *
 * @var array<string, mixed>|null $tourPayload
 * @var callable $e
 * @var callable $t
 * @var callable $assetUrl
 * @var callable $csrfToken
 */
?>
<?php if ($tourPayload !== null): ?>
    <?php if (!empty($tourPayload['resume'])): ?>
        <dialog id="onbResumeModal" class="onb-resume" aria-labelledby="onb-resume-title">
            <h2 id="onb-resume-title"><?= $e($t('tour.resume.title')) ?></h2>
            <p><?= $e($t('tour.resume.text', [
                'part' => (int) $tourPayload['resume']['part'],
                'label' => (string) $tourPayload['resume']['label'],
            ])) ?></p>
            <div class="onb-resume-actions">
                <button type="button" class="btn btn-outline" data-onb-later><?= $e($t('tour.resume.later')) ?></button>
                <button type="button" class="btn btn-outline" data-onb-restart><?= $e($t('tour.resume.restart')) ?></button>
                <button type="button" class="btn btn-primary" data-onb-resume><?= $e($t('tour.resume.resume')) ?></button>
            </div>
        </dialog>
    <?php endif; ?>
    <div
        id="xorder-tour"
        hidden
        data-csrf="<?= $e($csrfToken()) ?>"
        data-tour-payload="<?= $e(json_encode($tourPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') ?>"
    ></div>
    <script src="<?= $e($assetUrl('/assets/vendor/driver.js/driver.js.iife.js')) ?>" defer></script>
    <script src="<?= $e($assetUrl('/assets/js/onboarding-tour.js')) ?>" defer></script>
<?php endif; ?>
