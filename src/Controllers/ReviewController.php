<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ReviewRepository;
use App\Services\AuthService;

/**
 * Klantbeoordelingen: lijst met filters, sterrenoverzicht, toevoegen, bewerken en (zacht) verwijderen.
 */
final class ReviewController extends BaseController
{
    private const OLD_INPUT_KEY = '_reviews_old';

    private ReviewRepository $reviews;

    public function __construct(App $app, AuthService $auth, ReviewRepository $reviews)
    {
        parent::__construct($app, $auth);
        $this->reviews = $reviews;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $session = $this->app->session;
        $old = $session->get(self::OLD_INPUT_KEY);
        $session->remove(self::OLD_INPUT_KEY);

        $filters = $this->filters($request);
        $editRaw = $request->query('edit', '');
        $editing = is_string($editRaw) && ctype_digit($editRaw) ? $this->reviews->find((int) $editRaw, $user->id) : null;

        $form = [
            'reviewer_name' => $editing['reviewer_name'] ?? '',
            'title' => $editing['title'] ?? '',
            'rating' => $editing['rating'] ?? 5,
            'comment' => $editing['comment'] ?? '',
        ];
        if (is_array($old)) {
            $matchesCreate = $editing === null && ($old['mode'] ?? '') === 'create';
            $matchesEdit = $editing !== null && ($old['mode'] ?? '') === 'edit' && (int) ($old['id'] ?? 0) === $editing['id'];
            if ($matchesCreate || $matchesEdit) {
                $rating = (int) ($old['rating'] ?? 5);
                $form = [
                    'reviewer_name' => (string) ($old['reviewer_name'] ?? ''),
                    'title' => (string) ($old['title'] ?? ''),
                    'rating' => $rating >= 1 && $rating <= 5 ? $rating : 5,
                    'comment' => (string) ($old['comment'] ?? ''),
                ];
            }
        }

        $stats = $this->reviews->stats($user->id);

        $html = $this->app->view->render('app/reviews', [
            'pageTitle' => $this->app->i18n->t('reviews.title'),
            'user' => $user,
            'filters' => $filters,
            'filterQuery' => $this->filterQuery($filters),
            'hasActiveFilters' => $filters['rating'] !== null || $filters['q'] !== '' || $filters['sort'] !== 'newest',
            'stats' => $stats,
            'reviews' => $this->reviews->list($user->id, $filters),
            'editing' => $editing,
            'form' => $form,
            'pageStyles' => ['reviews.css'],
        ]);

        return Response::html($html);
    }

    public function action(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/reviews')) !== null) {
            return $csrfError;
        }

        $i18n = $this->app->i18n;
        $session = $this->app->session;
        $base = $request->url('/app/reviews');
        $withFilters = $base . $this->queryString($this->filterQuery($this->filters($request)));
        $redirect = function (string $type, string $message, string $to) use ($session): Response {
            $session->flash($type, $message);

            return Response::redirect($to);
        };
        $idField = (string) $request->post('id', '');
        $id = ctype_digit($idField) ? (int) $idField : 0;
        $input = [
            'reviewer_name' => $request->post('reviewer_name', ''),
            'title' => $request->post('title', ''),
            'rating' => $request->post('rating'),
            'comment' => $request->post('comment', ''),
        ];

        switch ((string) $request->post('action', '')) {
            case 'create':
                $result = ReviewRepository::validate($input);
                if (!$result['ok']) {
                    $session->set(self::OLD_INPUT_KEY, array_merge(['mode' => 'create'], $result['data']));

                    return $redirect('error', $i18n->t($result['error']), $base);
                }
                $this->reviews->create($user->id, $result['data']);

                return $redirect('success', $i18n->t('reviews.flash_created'), $base);

            case 'update':
                if ($id < 1 || $this->reviews->find($id, $user->id) === null) {
                    return $redirect('error', $i18n->t('error.not_found'), $base);
                }
                $result = ReviewRepository::validate($input);
                if (!$result['ok']) {
                    $session->set(self::OLD_INPUT_KEY, array_merge(['mode' => 'edit', 'id' => $id], $result['data']));

                    return $redirect('error', $i18n->t($result['error']), $base . '?edit=' . $id);
                }
                $this->reviews->update($id, $user->id, $result['data']);

                return $redirect('success', $i18n->t('reviews.flash_updated'), $base);

            case 'delete':
                if ($id < 1 || !$this->reviews->softDelete($id, $user->id)) {
                    return $redirect('error', $i18n->t('error.not_found'), $withFilters);
                }

                return $redirect('success', $i18n->t('reviews.flash_deleted'), $withFilters);

            case 'seed_demo':
                $seeded = $this->reviews->seedDemo($user->id, $i18n->locale(), false);
                if ($seeded > 0) {
                    return $redirect('success', $i18n->t('reviews.flash_demo_loaded', ['count' => $seeded]), $base);
                }

                return $redirect('info', $i18n->t('reviews.flash_demo_already'), $base);
        }

        return $redirect('error', $i18n->t('reviews.err_unknown_action'), $base);
    }

    /**
     * @return array{rating: ?int, sort: string, q: string}
     */
    private function filters(Request $request): array
    {
        $rating = $request->query('rating', '');
        $sort = $request->query('sort', 'newest');
        $q = $request->query('q', '');

        return [
            'rating' => is_string($rating) && in_array($rating, ['1', '2', '3', '4', '5'], true) ? (int) $rating : null,
            'sort' => is_string($sort) && in_array($sort, ['newest', 'oldest', 'highest', 'lowest'], true) ? $sort : 'newest',
            'q' => is_string($q) ? mb_substr(trim($q), 0, 120) : '',
        ];
    }

    /**
     * @param array{rating: ?int, sort: string, q: string} $filters
     * @return array<string, string>
     */
    private function filterQuery(array $filters): array
    {
        $query = [];
        if ($filters['rating'] !== null) {
            $query['rating'] = (string) $filters['rating'];
        }
        if ($filters['sort'] !== 'newest') {
            $query['sort'] = $filters['sort'];
        }
        if ($filters['q'] !== '') {
            $query['q'] = $filters['q'];
        }

        return $query;
    }

    /**
     * @param array<string, string> $query
     */
    private function queryString(array $query): string
    {
        return $query === [] ? '' : '?' . http_build_query($query);
    }
}
