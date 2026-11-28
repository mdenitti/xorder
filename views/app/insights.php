<?php

declare(strict_types=1);

/**
 * @var array<int, string> $years
 * @var string $year
 * @var int $growth
 * @var string $businessName
 * @var string $resultsHtml
 * @var callable $e
 * @var callable $t
 * @var callable $url
 */
?>
<div class="container app-shell insights-page">
    <div class="page-top">
        <div>
            <span class="badge badge-gold"><?= $e($t('insights.badge')) ?></span>
            <h1><?= $e($t('insights.heading')) ?></h1>
            <p id="insights-period-meta" class="insights-muted"><?= $e($t('insights.period_meta', [
                'business' => $businessName,
                'period' => $year === 'all' ? $t('insights.all_years') : $year,
                'growth' => $growth,
            ])) ?></p>
        </div>

        <form id="insights-filter-form" method="get" action="<?= $e($url('/app/insights')) ?>" class="insights-filters no-print" novalidate
              data-hint="<?= $e($t('insights.growth_hint')) ?>" data-hint-invalid="<?= $e($t('insights.growth_hint_invalid')) ?>"
              data-loading="<?= $e($t('insights.refreshing')) ?>">
            <?php if ($years !== []): ?>
                <div class="insights-filter-field">
                    <label class="form-label" for="insights-year"><?= $e($t('insights.year')) ?></label>
                    <select id="insights-year" name="year" class="form-select">
                        <option value="all"<?= $year === 'all' ? ' selected' : '' ?>><?= $e($t('insights.all_years')) ?></option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?= $e($y) ?>"<?= $year === $y ? ' selected' : '' ?>><?= $e($y) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="insights-filter-field insights-filter-field--growth">
                <label class="form-label" for="insights-growth"><?= $e($t('insights.growth_label')) ?></label>
                <div class="insights-percent-wrap">
                    <input id="insights-growth" name="growth" type="number" min="2" max="99" step="1" inputmode="numeric" required
                           value="<?= $e($growth) ?>" class="form-control insights-growth-input" aria-describedby="insights-growth-hint">
                    <span class="insights-percent-suffix" aria-hidden="true">%</span>
                </div>
                <div id="insights-growth-hint" class="insights-field-hint" aria-live="polite"><?= $e($t('insights.growth_hint')) ?></div>
            </div>
            <div class="insights-filter-field insights-filter-field--submit">
                <button type="submit" class="btn btn-primary btn-sm insights-filter-btn">
                    <span class="insights-btn-spinner" aria-hidden="true"></span>
                    <span class="insights-btn-label"><?= $e($t('insights.apply')) ?></span>
                </button>
            </div>
        </form>
    </div>

    <?= $resultsHtml ?>
</div>
