<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\OrderRepository;
use App\Services\AuthService;
use App\Services\OrderHealthService;
use DateTimeImmutable;

/**
 * Bestelcontrole: toont welke actieve bestellingen aandacht nodig hebben.
 */
final class OrderCheckController extends BaseController
{
    private OrderRepository $orders;
    private OrderHealthService $health;

    public function __construct(App $app, AuthService $auth, OrderRepository $orders, OrderHealthService $health)
    {
        parent::__construct($app, $auth);
        $this->orders = $orders;
        $this->health = $health;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $now = new DateTimeImmutable('now');
        $evaluation = $this->health->evaluate($this->orders->listForUser($user->id), $now);

        $filter = (string) $request->query('status', 'all');
        if (!in_array($filter, ['all', 'healthy', 'warning', 'problem'], true)) {
            $filter = 'all';
        }
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);

        $visible = array_values(array_filter(
            $evaluation['results'],
            static function (array $r) use ($filter, $search): bool {
                if ($filter !== 'all' && $r['status'] !== $filter) {
                    return false;
                }

                return $search === ''
                    || mb_stripos($r['order']->customerName, $search) !== false
                    || mb_stripos($r['order']->orderNumber, $search) !== false;
            }
        ));

        $html = $this->app->view->render('app/order-check', [
            'pageTitle' => $this->app->i18n->t('order_check.title'),
            'user' => $user,
            'total' => count($evaluation['results']),
            'counts' => $evaluation['counts'],
            'percentage' => $evaluation['percentage'],
            'visible' => $visible,
            'filter' => $filter,
            'search' => $search,
            'checkedAt' => $now,
            'pageStyles' => ['order-check.css'],
        ]);

        return Response::html($html);
    }
}
