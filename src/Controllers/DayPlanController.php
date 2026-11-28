<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Services\AuthService;

/**
 * Dagplanning: alle bestellingen van één afhaaldag, gegroepeerd per tijdslot.
 */
final class DayPlanController extends BaseController
{
    private OrderRepository $orders;

    public function __construct(App $app, AuthService $auth, OrderRepository $orders)
    {
        parent::__construct($app, $auth);
        $this->orders = $orders;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $dateCounts = $this->orders->countsByPickupDate($user->id);
        $availableDates = array_values(array_unique(array_merge(array_keys($dateCounts), $user->pickupDates)));
        sort($availableDates);

        $requested = (string) $request->query('date', '');
        $today = date('Y-m-d');
        if (in_array($requested, $availableDates, true)) {
            $selected = $requested;
        } elseif (in_array($today, $availableDates, true)) {
            $selected = $today;
        } else {
            $selected = $availableDates[0] ?? $today;
        }

        $orders = $this->orders->listForUser($user->id, ['pickup_date' => $selected]);

        // Eerst de ingestelde tijdsloten, dan andere sloten uit bestellingen, tot slot "zonder tijdslot"
        $slots = [];
        foreach ($user->timeSlots as $slot) {
            $label = trim((string) $slot);
            if ($label !== '') {
                $slots[$label] = [];
            }
        }
        $withoutSlot = [];
        foreach ($orders as $order) {
            $label = trim($order->pickupSlot);
            if ($label === '') {
                $withoutSlot[] = $order;
                continue;
            }
            $slots[$label][] = $order;
        }
        $groups = [];
        foreach ($slots as $label => $slotOrders) {
            $groups[] = ['label' => (string) $label, 'orders' => $slotOrders];
        }
        if ($withoutSlot !== []) {
            $groups[] = ['label' => $this->app->i18n->t('day_plan.no_slot'), 'orders' => $withoutSlot];
        }

        $index = array_search($selected, $availableDates, true);

        $html = $this->app->view->render('app/day-plan', [
            'pageTitle' => $this->app->i18n->t('day_plan.title'),
            'user' => $user,
            'selectedDate' => $selected,
            'availableDates' => $availableDates,
            'dateCounts' => $dateCounts,
            'orders' => $orders,
            'groups' => $groups,
            'totalRevenue' => round(array_sum(array_map(static fn (Order $o): float => $o->totalAmount, $orders)), 2),
            'totalBalance' => round(array_sum(array_map(static fn (Order $o): float => $o->remainingBalance(), $orders)), 2),
            'activeSlots' => count(array_filter($groups, static fn (array $g): bool => $g['orders'] !== [])),
            'prevDate' => $index !== false && $index > 0 ? $availableDates[$index - 1] : null,
            'nextDate' => $index !== false && $index < count($availableDates) - 1 ? $availableDates[$index + 1] : null,
            'formatDate' => fn (string $iso): string => $this->formatDate($iso),
            'pageStyles' => ['day-plan.css'],
        ]);

        return Response::html($html);
    }

    private function formatDate(string $iso): string
    {
        $ts = strtotime($iso);
        if ($ts === false) {
            return $iso;
        }
        $i18n = $this->app->i18n;

        return $i18n->t('date.day.' . date('w', $ts)) . ' ' . date('j', $ts) . ' '
            . $i18n->t('date.month.' . date('n', $ts)) . ' ' . date('Y', $ts);
    }
}
