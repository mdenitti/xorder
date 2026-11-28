<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\ReviewRepository;

function reviewData(array $o = []): array
{
    return array_merge(['reviewer_name' => 'Sofie', 'title' => 'Top', 'rating' => 5, 'comment' => 'Heerlijk'], $o);
}

test('review_validate_rejects_bad_rating_name_comment_title', function (Database $db): void {
    assertSame(true, ReviewRepository::validate(reviewData())['ok']);
    assertSame('reviews.err_rating', ReviewRepository::validate(reviewData(['rating' => 0]))['error']);
    assertSame('reviews.err_rating', ReviewRepository::validate(reviewData(['rating' => 6]))['error']);
    assertSame('reviews.err_rating', ReviewRepository::validate(reviewData(['rating' => 'abc']))['error']);
    assertSame('reviews.err_rating', ReviewRepository::validate(reviewData(['rating' => '3.5']))['error']);
    assertSame('reviews.err_name', ReviewRepository::validate(reviewData(['reviewer_name' => '  ']))['error']);
    assertSame('reviews.err_name', ReviewRepository::validate(reviewData(['reviewer_name' => str_repeat('a', 121)]))['error']);
    assertSame('reviews.err_comment', ReviewRepository::validate(reviewData(['comment' => '']))['error']);
    assertSame('reviews.err_comment', ReviewRepository::validate(reviewData(['comment' => str_repeat('a', 1501)]))['error']);
    assertSame('reviews.err_title', ReviewRepository::validate(reviewData(['title' => str_repeat('a', 161)]))['error']);
    $ok = ReviewRepository::validate(reviewData(['rating' => '4', 'reviewer_name' => ' Zoë ']));
    assertSame(4, $ok['data']['rating']);
    assertSame('Zoë', $ok['data']['reviewer_name']);
});

test('review_stats_on_empty_is_zero_without_error', function (Database $db): void {
    $uid = makeUser($db);
    $stats = (new ReviewRepository($db))->stats($uid);
    assertSame(0, $stats['count']);
    assertSame(0.0, $stats['average']);
    assertSame([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0], $stats['distribution']);
    assertSame([], (new ReviewRepository($db))->list($uid, ['rating' => null, 'sort' => 'newest', 'q' => '']));
});

test('review_stats_average_and_distribution', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);
    $repo->create($uid, reviewData(['rating' => 5]));
    $repo->create($uid, reviewData(['rating' => 4]));
    $repo->create($uid, reviewData(['rating' => 4]));
    $stats = $repo->stats($uid);

    assertSame(3, $stats['count']);
    assertSame(4.3, $stats['average']);
    assertSame([5 => 1, 4 => 2, 3 => 0, 2 => 0, 1 => 0], $stats['distribution']);
});

test('review_soft_delete_hides_from_list_and_stats', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);
    $id = $repo->create($uid, reviewData());
    $repo->create($uid, reviewData(['reviewer_name' => 'Bert']));

    assertSame(true, $repo->softDelete($id, $uid));
    assertSame(false, $repo->softDelete($id, $uid));
    assertSame(1, $repo->stats($uid)['count']);
    assertSame(['Bert'], array_column($repo->list($uid, ['rating' => null, 'sort' => 'newest', 'q' => '']), 'reviewer_name'));
    assertSame(null, $repo->find($id, $uid));
});

test('review_ops_are_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new ReviewRepository($db);
    $id = $repo->create($u1, reviewData());

    assertSame(null, $repo->find($id, $u2));
    assertSame(false, $repo->update($id, $u2, reviewData(['comment' => 'Gekaapt'])));
    assertSame(false, $repo->softDelete($id, $u2));
    assertSame(0, $repo->stats($u2)['count']);
    assertSame('Heerlijk', $repo->find($id, $u1)['comment']);
    assertSame(true, $repo->update($id, $u1, reviewData(['comment' => 'Aangepast', 'rating' => 3])));
    assertSame([3, 'Aangepast'], [$repo->find($id, $u1)['rating'], $repo->find($id, $u1)['comment']]);
});

test('review_list_filters_search_literally_and_sorts', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);
    $repo->create($uid, reviewData(['reviewer_name' => 'A', 'rating' => 2, 'comment' => '100% top_x']));
    $repo->create($uid, reviewData(['reviewer_name' => 'B', 'rating' => 5, 'comment' => 'prima']));
    $repo->create($uid, reviewData(['reviewer_name' => 'C', 'rating' => 5, 'comment' => 'ok', 'title' => 'Kerst']));
    $f = static fn (array $o = []): array => array_merge(['rating' => null, 'sort' => 'newest', 'q' => ''], $o);

    assertSame(['A'], array_column($repo->list($uid, $f(['q' => '%'])), 'reviewer_name'));
    assertSame(['A'], array_column($repo->list($uid, $f(['q' => '_x'])), 'reviewer_name'));
    assertSame(['C'], array_column($repo->list($uid, $f(['q' => 'kerst'])), 'reviewer_name'));
    assertSame(2, count($repo->list($uid, $f(['rating' => 5]))));
    assertSame('A', $repo->list($uid, $f(['sort' => 'lowest']))[0]['reviewer_name']);
    assertSame(2, $repo->list($uid, $f(['sort' => 'lowest']))[0]['rating']);
    assertSame(5, $repo->list($uid, $f(['sort' => 'highest']))[0]['rating']);
    assertSame(0, count($repo->list($uid, $f(['q' => "x' OR '1'='1"]))));
});

test('review_demo_seed_only_once_when_flagged', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);

    assertSame(6, $repo->seedDemo($uid, 'nl', true));
    assertSame(0, $repo->seedDemo($uid, 'nl', true));
    assertSame(0, $repo->seedDemo($uid, 'nl', false));
    assertSame(6, $repo->stats($uid)['count']);

    $other = makeUser($db, 'two@test.local');
    $repo->create($other, reviewData());
    assertSame(0, $repo->seedDemo($other, 'fr', true));
});

test('review_demo_reload_restores_soft_deleted_demo_reviews', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);
    $repo->seedDemo($uid, 'fr', true);
    $first = $repo->list($uid, ['rating' => null, 'sort' => 'newest', 'q' => '']);
    foreach ($first as $row) {
        $repo->softDelete((int) $row['id'], $uid);
    }
    assertSame(0, $repo->stats($uid)['count']);

    assertSame(6, $repo->seedDemo($uid, 'fr', false));
    assertSame(6, $repo->stats($uid)['count']);
    assertSame(true, (bool) $repo->list($uid, ['rating' => null, 'sort' => 'newest', 'q' => ''])[0]['is_demo']);
});

test('review_comment_html_is_stored_verbatim', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ReviewRepository($db);
    $id = $repo->create($uid, reviewData(['comment' => "<script>alert('x')</script>\nregel2"]));
    assertSame("<script>alert('x')</script>\nregel2", $repo->find($id, $uid)['comment']);
});
