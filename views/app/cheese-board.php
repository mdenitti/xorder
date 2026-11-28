<?php

declare(strict_types=1);

/**
 * @var array<string, string> $labels teksten die het script nodig heeft
 * @var callable $e
 * @var callable $t
 */
?>
<div class="container app-shell cheese-page">
    <div id="cheese-stage" class="cheese-stage" data-i18n="<?= $e(json_encode($labels, JSON_UNESCAPED_UNICODE) ?: '{}') ?>">
        <div id="cheese-canvas" class="cheese-canvas"></div>

        <div class="cheese-hud-header">
            <div class="cheese-hud-title">🧀 <?= $e($t('cheese.hud_title')) ?></div>
            <p class="cheese-hud-subtitle"><?= $e($t('cheese.hud_subtitle')) ?></p>
            <div class="cheese-status-row">
                <span id="status-dot" class="cheese-status-dot"></span>
                <span id="status-text"><?= $e($t('cheese.status_idle')) ?></span>
            </div>
        </div>

        <div id="mouse-toast" class="cheese-mouse-toast">🐭 <?= $e($t('cheese.squeak')) ?></div>
        <div id="cheese-tooltip" class="cheese-tooltip"></div>

        <div class="cheese-hud-controls">
            <div class="cheese-control-group" role="group" aria-label="<?= $e($t('cheese.view_label')) ?>">
                <button type="button" class="cheese-btn" data-view="front"><?= $e($t('cheese.view_front')) ?></button>
                <button type="button" class="cheese-btn active" data-view="angled"><?= $e($t('cheese.view_angled')) ?></button>
                <button type="button" class="cheese-btn" data-view="top"><?= $e($t('cheese.view_top')) ?></button>
            </div>

            <div class="cheese-divider"></div>

            <label class="cheese-slider-wrap" title="<?= $e($t('cheese.slider_title')) ?>">
                <span><?= $e($t('cheese.slider_front')) ?></span>
                <input id="angle-slider" type="range" min="0" max="100" value="46">
                <span><?= $e($t('cheese.slider_top')) ?></span>
                <span id="angle-readout" class="cheese-angle-readout">41°</span>
            </label>

            <div class="cheese-divider"></div>

            <div class="cheese-control-group">
                <button type="button" id="toggle-idle-btn" class="cheese-btn active"><?= $e($t('cheese.idle_on')) ?></button>
                <button type="button" id="summon-mouse-btn" class="cheese-btn cheese-btn-mouse">🐭 <?= $e($t('cheese.summon')) ?></button>
            </div>
        </div>

        <div id="fallback-error" class="cheese-fallback-error">
            <div>
                <h2><?= $e($t('cheese.fallback_title')) ?></h2>
                <p><?= $e($t('cheese.fallback_text')) ?></p>
            </div>
        </div>
    </div>
</div>
