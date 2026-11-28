<?php

declare(strict_types=1);

/**
 * @var array{rating: ?int, sort: string, q: string} $filters
 * @var array<string, string> $filterQuery
 * @var bool $hasActiveFilters
 * @var array{count: int, average: float, distribution: array<int, int>} $stats
 * @var array<int, array<string, mixed>> $reviews
 * @var array<string, mixed>|null $editing
 * @var array{reviewer_name: string, title: string, rating: int, comment: string} $form
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$pageUrl = $url('/app/reviews');
$link = static fn (array $query): string => $pageUrl . ($query === [] ? '' : '?' . http_build_query($query));
$starSvg = '<svg class="reviews-star-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.4l2.92 5.92 6.53.95-4.72 4.6 1.11 6.5L12 17.3l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.4z"/></svg>';
$stars = static function (float $score, string $size = '') use ($e, $starSvg): string {
    $pct = round((max(0.0, min(5.0, $score)) / 5.0) * 100, 1);
    $five = str_repeat($starSvg, 5);

    return '<span class="reviews-stars ' . $e($size) . '" aria-hidden="true"><span class="reviews-stars-base">' . $five
        . '</span><span class="reviews-stars-fill" style="width:' . $pct . '%">' . $five . '</span></span>';
};
$starLabel = static fn (int $n): string => $n === 1 ? $t('reviews.star_one') : $t('reviews.star_many', ['n' => $n]);
$isEdit = $editing !== null;
$total = $stats['count'];
?>
<div class="container app-shell reviews-page">
    <div class="page-top">
        <div>
            <span class="badge badge-pine reviews-eyebrow"><?= $e($t('reviews.eyebrow')) ?></span>
            <h1><?= $e($t('reviews.title')) ?></h1>
            <p class="reviews-subtitle"><?= $e($t('reviews.subtitle', ['business' => $user->businessName])) ?></p>
        </div>
        <div class="reviews-header-actions">
            <form method="post" action="<?= $e($pageUrl) ?>" style="margin:0;">
                <?= $csrfField() ?>
                <input type="hidden" name="action" value="seed_demo">
                <button type="submit" class="btn btn-outline btn-sm"><?= $e($t('reviews.reload_demo')) ?></button>
            </form>
        </div>
    </div>

    <div class="reviews-top-grid">
        <div class="reviews-left-col">
            <section class="card reviews-summary-card" aria-labelledby="reviews-summary-heading">
                <div class="reviews-card-title-row">
                    <h2 id="reviews-summary-heading"><?= $e($t('reviews.summary_title')) ?></h2>
                    <?php if ($filters['rating'] !== null): ?>
                        <a href="<?= $e($link(array_diff_key($filterQuery, ['rating' => 1]))) ?>" class="badge badge-gold"><?= $e($starLabel($filters['rating'])) ?> &times;</a>
                    <?php endif; ?>
                </div>
                <div class="reviews-summary-head">
                    <div class="reviews-avg-score"><?= $e(number_format($stats['average'], 1, '.', '')) ?><span class="reviews-avg-denom">/5</span></div>
                    <div class="reviews-avg-meta">
                        <?= $stars($stats['average'], 'reviews-stars-lg') ?>
                        <div class="reviews-avg-count">
                            <?= $e($total === 0 ? $t('reviews.summary_empty') : ($total === 1 ? $t('reviews.summary_one') : $t('reviews.summary_many', ['count' => $total]))) ?>
                        </div>
                    </div>
                </div>
                <div class="reviews-breakdown">
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <?php
                        $cnt = $stats['distribution'][$star];
                        $barPct = $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0;
                        $isCurrent = $filters['rating'] === $star;
                        $target = $filterQuery;
                        unset($target['rating']);
                        if (!$isCurrent) {
                            $target['rating'] = (string) $star;
                        }
                        ?>
                        <a href="<?= $e($link($target)) ?>" class="reviews-bar-row <?= $isCurrent ? 'is-active' : '' ?>" title="<?= $e($isCurrent ? $t('reviews.filter_star_clear') : $starLabel($star)) ?>">
                            <span class="reviews-bar-label"><?= $e($starLabel($star)) ?></span>
                            <span class="reviews-bar-track"><span class="reviews-bar-fill" style="display:block;width:<?= $e($barPct) ?>%"></span></span>
                            <span class="reviews-bar-count"><?= $e($cnt) ?></span>
                        </a>
                    <?php endfor; ?>
                </div>
            </section>

            <section class="card reviews-toolbar">
                <form method="get" action="<?= $e($pageUrl) ?>" class="reviews-filter-form">
                    <div class="reviews-filter-search">
                        <label class="form-label" for="reviews-q"><?= $e($t('reviews.filter_search_label')) ?></label>
                        <input id="reviews-q" class="form-control" type="search" name="q" maxlength="120" value="<?= $e($filters['q']) ?>" placeholder="<?= $e($t('reviews.filter_search_ph')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="reviews-filter-rating"><?= $e($t('reviews.filter_rating_label')) ?></label>
                        <select id="reviews-filter-rating" class="form-select" name="rating" data-autosubmit>
                            <option value=""><?= $e($t('reviews.filter_rating_all')) ?></option>
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                <option value="<?= $e($s) ?>" <?= $filters['rating'] === $s ? 'selected' : '' ?>><?= $e($starLabel($s)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="reviews-sort"><?= $e($t('reviews.filter_sort_label')) ?></label>
                        <select id="reviews-sort" class="form-select" name="sort" data-autosubmit>
                            <?php foreach (['newest', 'oldest', 'highest', 'lowest'] as $sort): ?>
                                <option value="<?= $e($sort) ?>" <?= $filters['sort'] === $sort ? 'selected' : '' ?>><?= $e($t('reviews.sort_' . $sort)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="reviews-filter-actions">
                        <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('reviews.filter_apply')) ?></button>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= $e($pageUrl) ?>" class="btn btn-outline btn-sm"><?= $e($t('orders.reset_btn')) ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        </div>

        <section class="card reviews-form-card" aria-labelledby="reviews-form-heading">
            <div class="reviews-card-title-row">
                <h2 id="reviews-form-heading"><?= $e($isEdit ? $t('reviews.form_edit_title') : $t('reviews.form_add_title')) ?></h2>
                <?php if ($isEdit): ?>
                    <a href="<?= $e($link($filterQuery)) ?>" class="btn btn-outline btn-sm"><?= $e($t('menu.cancel')) ?></a>
                <?php endif; ?>
            </div>
            <form method="post" action="<?= $e($pageUrl) ?>">
                <?= $csrfField() ?>
                <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
                <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $e($editing['id']) ?>"><?php endif; ?>
                <div class="form-group">
                    <span class="form-label"><?= $e($t('reviews.field_rating')) ?></span>
                    <div class="reviews-star-input" role="radiogroup" aria-label="<?= $e($t('reviews.field_rating')) ?>">
                        <?php for ($r = 5; $r >= 1; $r--): ?>
                            <input type="radio" id="reviews-rating-<?= $e($r) ?>" name="rating" value="<?= $e($r) ?>" <?= (int) $form['rating'] === $r ? 'checked' : '' ?> required>
                            <label for="reviews-rating-<?= $e($r) ?>" title="<?= $e($r) ?> / 5"><?= $starSvg ?></label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reviews-reviewer-name"><?= $e($t('reviews.field_name')) ?></label>
                    <input id="reviews-reviewer-name" class="form-control" type="text" name="reviewer_name" maxlength="120" required value="<?= $e($form['reviewer_name']) ?>" placeholder="<?= $e($t('reviews.field_name_ph')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reviews-title"><?= $e($t('reviews.field_title')) ?></label>
                    <input id="reviews-title" class="form-control" type="text" name="title" maxlength="160" value="<?= $e($form['title']) ?>" placeholder="<?= $e($t('reviews.field_title_ph')) ?>">
                </div>
                <div class="form-group reviews-comment-group">
                    <label class="form-label" for="reviews-comment"><?= $e($t('reviews.field_comment')) ?></label>
                    <textarea id="reviews-comment" class="form-textarea" name="comment" rows="3" maxlength="1500" required placeholder="<?= $e($t('reviews.field_comment_ph')) ?>"><?= $e($form['comment']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary reviews-form-submit"><?= $e($isEdit ? $t('reviews.submit_edit') : $t('reviews.submit_add')) ?></button>
            </form>
        </section>
    </div>

    <?php if ($total > 0): ?>
        <p class="reviews-results-meta"><?= $e($t('reviews.showing_count', ['shown' => count($reviews), 'total' => $total])) ?></p>
    <?php endif; ?>

    <?php if ($reviews === []): ?>
        <div class="card reviews-empty">
            <?php if ($total > 0 && $hasActiveFilters): ?>
                <h3><?= $e($t('reviews.empty_filtered_title')) ?></h3>
                <p><?= $e($t('reviews.empty_filtered_desc')) ?></p>
                <a href="<?= $e($pageUrl) ?>" class="btn btn-outline btn-sm"><?= $e($t('orders.reset_btn')) ?></a>
            <?php else: ?>
                <h3><?= $e($t('reviews.empty_none_title')) ?></h3>
                <p><?= $e($t('reviews.empty_none_desc')) ?></p>
                <form method="post" action="<?= $e($pageUrl) ?>" style="display:inline-block;margin:0;">
                    <?= $csrfField() ?>
                    <input type="hidden" name="action" value="seed_demo">
                    <button type="submit" class="btn btn-gold btn-sm"><?= $e($t('reviews.reload_demo')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="reviews-list">
            <?php foreach ($reviews as $review): ?>
                <?php
                $revId = (int) $review['id'];
                $title = trim((string) $review['title']);
                $ts = strtotime((string) $review['created_at']);
                $initial = $review['reviewer_name'] !== '' ? mb_strtoupper(mb_substr((string) $review['reviewer_name'], 0, 1)) : '?';
                ?>
                <article class="card reviews-review-card <?= $isEdit && (int) $editing['id'] === $revId ? 'is-editing' : '' ?>">
                    <div class="reviews-review-top">
                        <div class="reviews-rating-pill">
                            <?= $stars((float) $review['rating']) ?>
                            <span class="reviews-score-text"><?= $e($review['rating']) ?> / 5</span>
                            <?php if ($review['is_demo'] === 1): ?><span class="badge badge-gold"><?= $e($t('orders.demo_tag')) ?></span><?php endif; ?>
                        </div>
                        <span class="reviews-review-date"><?= $e($ts !== false ? date('d/m/Y H:i', $ts) : $review['created_at']) ?></span>
                    </div>
                    <?php if ($title !== ''): ?><h3 class="reviews-review-title"><?= $e($title) ?></h3><?php endif; ?>
                    <p class="reviews-review-comment"><?= nl2br($e($review['comment'])) ?></p>
                    <div class="reviews-review-bottom">
                        <div class="reviews-author"><span class="reviews-avatar" aria-hidden="true"><?= $e($initial) ?></span><span><?= $e($review['reviewer_name']) ?></span></div>
                        <div class="reviews-review-actions">
                            <a href="<?= $e($link(array_merge($filterQuery, ['edit' => (string) $revId]))) ?>" class="btn btn-outline btn-sm"><?= $e($t('customers.edit_btn')) ?></a>
                            <form method="post" action="<?= $e($link($filterQuery)) ?>" style="margin:0;">
                                <?= $csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $e($revId) ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= $e($t('reviews.confirm_delete')) ?>"><?= $e($t('orders.delete_btn')) ?></button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
