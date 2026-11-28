<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\InsightsRepository;
use App\Services\AuthService;

/**
 * Inzichten: omzet, topgerechten, topklanten, piekmomenten en een groeiprognose voor volgend jaar.
 * Met ?partial=1 enkel het resultaatblok (voor de AJAX-verversing van het filterformulier).
 */
final class InsightsController extends BaseController
{
    private InsightsRepository $insights;

    public function __construct(App $app, AuthService $auth, InsightsRepository $insights)
    {
        parent::__construct($app, $auth);
        $this->insights = $insights;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $t = fn (string $key, array $params = []): string => $this->app->i18n->t($key, $params);

        $years = $this->insights->years($user->id);
        $rawYear = $request->query('year', 'all');
        $year = is_string($rawYear) && in_array($rawYear, $years, true) ? $rawYear : 'all';
        $yearFilter = $year === 'all' ? null : $year;

        [$growth, $growthNoticeKey] = $this->parseGrowth($request->query('growth'));

        $summary = $this->insights->summary($user->id, $yearFilter);
        $topDishes = $this->insights->topDishes($user->id, $yearFilter);
        $topCustomers = $this->insights->topCustomers($user->id, $yearFilter, 10);
        $customerStats = $this->insights->customerStats($user->id, $yearFilter);
        $peakDays = $this->insights->peakDays($user->id, $yearFilter);
        $peakSlots = $this->insights->peakSlots($user->id, $yearFilter);
        $unsold = $this->insights->unsoldProducts($user->id, $yearFilter);

        $totalOrders = $summary['total_orders'];
        $activeOrders = $summary['active_orders'];
        $cancelledOrders = $summary['cancelled_orders'];
        $revenue = $summary['revenue'];
        $openBalance = $summary['open_balance'];
        $paidOrders = $summary['paid_orders'];

        $avgOrder = $activeOrders > 0 ? $revenue / $activeOrders : 0.0;
        $paidRate = $activeOrders > 0 ? ($paidOrders / $activeOrders) * 100 : 0.0;
        $cancelRate = $totalOrders > 0 ? ($cancelledOrders / $totalOrders) * 100 : 0.0;
        $successRate = max(0.0, min(100.0, 100.0 - $cancelRate));

        $factor = 1.0 + ($growth / 100.0);
        $projectedRevenue = $revenue * $factor;
        $maxDayOrders = $peakDays !== [] ? max(1, $peakDays[0]['order_count']) : 1;
        $maxSlotOrders = $peakSlots !== [] ? max(1, $peakSlots[0]['order_count']) : 1;
        $noSlot = $t('insights.no_slot');
        $eur = static fn (float $v): string => '€ ' . number_format($v, 2, ',', '.');

        $data = [
            'year' => $year,
            'growth' => $growth,
            'growthNotice' => $growthNoticeKey !== null ? $t($growthNoticeKey) : '',
            'businessName' => $user->businessName,
            'totalOrders' => $totalOrders,
            'activeOrders' => $activeOrders,
            'cancelledOrders' => $cancelledOrders,
            'paidOrders' => $paidOrders,
            'revenue' => $revenue,
            'openBalance' => $openBalance,
            'avgOrder' => $avgOrder,
            'paidRate' => $paidRate,
            'cancelRate' => $cancelRate,
            'successRate' => $successRate,
            'projectedRevenue' => $projectedRevenue,
            'revenueDelta' => max(0.0, $projectedRevenue - $revenue),
            'projectedOrders' => (int) ceil($activeOrders * $factor),
            'currentBarPct' => $projectedRevenue > 0 ? round(($revenue / $projectedRevenue) * 100, 1) : 100.0,
            'factor' => $factor,
            'topDishes' => $topDishes,
            'topCustomers' => $topCustomers,
            'uniqueCustomers' => $customerStats['unique_customers'],
            'repeatCustomers' => $customerStats['repeat_customers'],
            'peakDays' => $peakDays,
            'peakSlots' => array_map(static fn (array $s): array => array_merge($s, ['slot' => $s['slot'] !== '' ? $s['slot'] : $noSlot]), $peakSlots),
            'maxDayOrders' => $maxDayOrders,
            'maxSlotOrders' => $maxSlotOrders,
            'unsold' => array_column($unsold, 'name'),
            'donutSlices' => $this->donutSlices($topDishes, $t('insights.other_dishes')),
            'gauges' => $this->gauges($paidRate, $successRate),
            'bars' => $this->bars($peakDays, $factor),
            'actions' => $this->actions(
                $t, $eur, $growth, $factor, $activeOrders, $cancelledOrders, $revenue, $openBalance, $paidRate,
                $cancelRate, $peakDays, $peakSlots, $topCustomers, $topDishes, array_column($unsold, 'name'), $noSlot
            ),
            'eur' => $eur,
            'qtyFmt' => static fn (float $v): string => fmod($v, 1.0) === 0.0 ? (string) (int) $v : number_format($v, 2, ',', '.'),
        ];

        $results = $this->app->view->renderPartial('app/insights-results', $data);
        if ((string) $request->query('partial', '') === '1') {
            return Response::html($results);
        }

        $html = $this->app->view->render('app/insights', [
            'pageTitle' => $t('insights.title'),
            'user' => $user,
            'years' => $years,
            'year' => $year,
            'growth' => $growth,
            'businessName' => $user->businessName,
            'resultsHtml' => $results,
            'pageStyles' => ['insights.css'],
            'pageScripts' => ['insights.js'],
        ]);

        return Response::html($html);
    }

    /**
     * @return array{0: int, 1: ?string} groeipercentage (2..99, standaard 10) en eventuele meldingssleutel
     */
    private function parseGrowth(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [10, null];
        }

        $normalized = str_replace(',', '.', trim($raw));
        if (!is_numeric($normalized)) {
            return [10, 'insights.growth_notice_invalid'];
        }

        $value = (float) $normalized;
        if ($value <= 1.0) {
            return [2, 'insights.growth_notice_range'];
        }
        if ($value >= 100.0) {
            return [99, 'insights.growth_notice_range'];
        }

        return [max(2, min(99, (int) round($value))), null];
    }

    /**
     * @param array<int, array{product_name: string, total_revenue: float}> $topDishes
     * @return array<int, array{label: string, pct: int, color: string, dash: string, offset: string}>
     */
    private function donutSlices(array $topDishes, string $otherLabel): array
    {
        $circ = 2.0 * M_PI * 66.0;
        $palette = ['#e9be6c', '#c88a2e', '#4da388', '#2d7a65', '#6c837c'];
        $total = 0.0;
        foreach ($topDishes as $dish) {
            $total += max(0.0, $dish['total_revenue']);
        }
        if ($total <= 0.0) {
            return [];
        }

        $buckets = [];
        foreach (array_slice($topDishes, 0, 4) as $i => $dish) {
            $buckets[] = ['label' => $dish['product_name'], 'revenue' => max(0.0, $dish['total_revenue']), 'color' => $palette[$i]];
        }
        $other = 0.0;
        foreach (array_slice($topDishes, 4) as $dish) {
            $other += max(0.0, $dish['total_revenue']);
        }
        if ($other > 0.0) {
            $buckets[] = ['label' => $otherLabel, 'revenue' => $other, 'color' => $palette[4]];
        }

        $slices = [];
        $offset = 0.0;
        foreach ($buckets as $b) {
            $fraction = $b['revenue'] / $total;
            $len = $fraction * $circ;
            $slices[] = [
                'label' => $b['label'],
                'pct' => (int) round($fraction * 100),
                'color' => $b['color'],
                'dash' => number_format($len, 2, '.', '') . ' ' . number_format($circ, 2, '.', ''),
                'offset' => number_format(-$offset, 2, '.', ''),
            ];
            $offset += $len;
        }

        return $slices;
    }

    /**
     * @return array{paid: string, success: string}
     */
    private function gauges(float $paidRate, float $successRate): array
    {
        $circ = 2.0 * M_PI * 44.0;
        $dash = static fn (float $pct): string => number_format((max(0.0, min(100.0, $pct)) / 100.0) * $circ, 2, '.', '')
            . ' ' . number_format($circ, 2, '.', '');

        return ['paid' => $dash($paidRate), 'success' => $dash($successRate)];
    }

    /**
     * Staafgrafiek van de (max. 6) drukste dagen, chronologisch, met prognose.
     *
     * @param array<int, array{pickup_date: string, order_count: int}> $peakDays
     * @return array{bars: array<int, array<string, string>>, width: int, height: int, axisY: int}
     */
    private function bars(array $peakDays, float $factor): array
    {
        $days = array_slice($peakDays, 0, 6);
        usort($days, static fn (array $a, array $b): int => strcmp($a['pickup_date'], $b['pickup_date']));

        $width = 300;
        $height = 148;
        $top = 20;
        $bottom = 116;
        $plot = $bottom - $top;
        $count = max(1, count($days));
        $slot = $width / $count;
        $barW = min(28, max(14, (int) floor($slot * 0.46)));
        $maxProj = $peakDays !== [] ? max(1, (int) ceil($peakDays[0]['order_count'] * $factor)) : 1;
        $f = static fn (float $v): string => number_format($v, 1, '.', '');

        $bars = [];
        foreach ($days as $i => $day) {
            $cnt = $day['order_count'];
            $proj = (int) ceil($cnt * $factor);
            $cx = ($i * $slot) + ($slot / 2);
            $x = $cx - ($barW / 2);
            $curH = max(4.0, ($cnt / $maxProj) * $plot);
            $projH = max($curH, ($proj / $maxProj) * $plot);
            $raw = $day['pickup_date'];
            $bars[] = [
                'x' => $f($x),
                'w' => (string) $barW,
                'curY' => $f($bottom - $curH),
                'curH' => $f($curH),
                'projY' => $f($bottom - $projH),
                'projH' => $f($projH),
                'cx' => $f($cx),
                'valY' => $f($bottom - $projH - 5),
                'lblY' => (string) ($bottom + 16),
                'value' => $cnt . '→' . $proj,
                'label' => strlen($raw) >= 10 ? substr($raw, 8, 2) . '/' . substr($raw, 5, 2) : $raw,
            ];
        }

        return ['bars' => $bars, 'width' => $width, 'height' => $height, 'axisY' => $bottom];
    }

    /**
     * Aanbevelingen als [vertaalsleutel, parameters].
     *
     * @return array<int, string> reeds vertaalde zinnen
     */
    private function actions(
        callable $t,
        callable $eur,
        int $growth,
        float $factor,
        int $activeOrders,
        int $cancelledOrders,
        float $revenue,
        float $openBalance,
        float $paidRate,
        float $cancelRate,
        array $peakDays,
        array $peakSlots,
        array $topCustomers,
        array $topDishes,
        array $unsoldNames,
        string $noSlot
    ): array {
        $actions = [];

        if ($peakDays !== []) {
            $count = $peakDays[0]['order_count'];
            $actions[] = $t('insights.act.peak_day', [
                'date' => $peakDays[0]['pickup_date'], 'count' => $count, 'growth' => $growth, 'projected' => (int) ceil($count * $factor),
            ]);
        }
        if ($topCustomers !== []) {
            $actions[] = $t('insights.act.top_customer', [
                'name' => $topCustomers[0]['customer_name'], 'count' => $topCustomers[0]['order_count'], 'total' => $eur($topCustomers[0]['total_spent']),
            ]);
        }
        if ($peakSlots !== [] && $activeOrders > 0) {
            $slotCount = $peakSlots[0]['order_count'];
            $actions[] = $t('insights.act.peak_slot', [
                'slot' => $peakSlots[0]['slot'] !== '' ? $peakSlots[0]['slot'] : $noSlot,
                'pct' => (int) round(($slotCount / $activeOrders) * 100),
                'count' => $slotCount,
            ]);
        }
        if ($topDishes !== [] && $revenue > 0) {
            $top = array_slice($topDishes, 0, 3);
            $topRevenue = array_sum(array_column($top, 'total_revenue'));
            $actions[] = $t('insights.act.top_dishes', [
                'n' => count($top), 'names' => implode(', ', array_column($top, 'product_name')), 'pct' => (int) round(($topRevenue / $revenue) * 100),
            ]);
        }
        if ($openBalance > 0 || $paidRate < 80.0) {
            $actions[] = $t('insights.act.open_balance', ['open' => $eur($openBalance), 'pct' => (int) round($paidRate)]);
        } else {
            $actions[] = $t('insights.act.payments_ok', ['pct' => (int) round($paidRate)]);
        }
        if ($cancelRate >= 10.0) {
            $actions[] = $t('insights.act.cancel_rate', ['pct' => (int) round($cancelRate), 'count' => $cancelledOrders]);
        }
        if ($unsoldNames !== []) {
            $preview = implode(', ', array_slice($unsoldNames, 0, 6)) . (count($unsoldNames) > 6 ? ', ...' : '');
            $actions[] = $t('insights.act.unsold', ['count' => count($unsoldNames), 'names' => $preview]);
        }

        return $actions;
    }
}
