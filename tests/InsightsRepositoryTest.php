<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\CustomerRepository;
use App\Repositories\InsightsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;

function insightsOrder(Database $db, int $uid, string $name, float $price, string $status = 'confirmed', string $date = '2026-12-24', ?int $customerId = null, string $slot = '10:00 - 11:00', string $product = 'Taart', string $payment = 'unpaid'): int
{
    return (new OrderRepository($db))->createWithItems(
        $uid,
        ['customer_name' => $name, 'pickup_date' => $date, 'pickup_slot' => $slot, 'status' => $status, 'payment_status' => $payment, 'customer_id' => $customerId],
        [['product_id' => null, 'product_name' => $product, 'unit' => 'stuk', 'quantity' => 1.0, 'unit_price' => $price]]
    );
}

test('insights_summary_excludes_cancelled_from_revenue', function (Database $db): void {
    $uid = makeUser($db);
    insightsOrder($db, $uid, 'A', 10.0);
    insightsOrder($db, $uid, 'B', 20.0, 'cancelled');
    $s = (new InsightsRepository($db))->summary($uid, null);

    assertSame(2, $s['total_orders']);
    assertSame(1, $s['active_orders']);
    assertSame(1, $s['cancelled_orders']);
    assertSame(10.0, $s['revenue']);
});

test('insights_year_filter_limits_rows_and_lists_years_desc', function (Database $db): void {
    $uid = makeUser($db);
    insightsOrder($db, $uid, 'A', 10.0, 'confirmed', '2026-12-24');
    insightsOrder($db, $uid, 'B', 5.0, 'confirmed', '2027-01-01');
    $repo = new InsightsRepository($db);

    assertSame(['2027', '2026'], $repo->years($uid));
    assertSame(10.0, $repo->summary($uid, '2026')['revenue']);
    assertSame(5.0, $repo->summary($uid, '2027')['revenue']);
    assertSame(15.0, $repo->summary($uid, null)['revenue']);
    assertSame(1, count($repo->peakDays($uid, '2027')));
});

test('insights_top_customers_group_by_customer_id_else_name', function (Database $db): void {
    $uid = makeUser($db);
    $cid = (new CustomerRepository($db))->create($uid, ['name' => 'Anna']);
    insightsOrder($db, $uid, 'Anna', 10.0, 'confirmed', '2026-12-24', $cid);
    insightsOrder($db, $uid, 'Anna V.', 30.0, 'confirmed', '2026-12-25', $cid);
    insightsOrder($db, $uid, 'bert', 5.0);
    insightsOrder($db, $uid, 'Bert ', 5.0);
    insightsOrder($db, $uid, 'Cleo', 1.0);
    $repo = new InsightsRepository($db);

    $top = $repo->topCustomers($uid, null);
    assertSame(3, count($top));
    assertSame(2, $top[0]['order_count']);
    assertSame(40.0, $top[0]['total_spent']);
    assertSame('2026-12-25', $top[0]['last_pickup_date']);
    assertSame(2, $top[1]['order_count']);
    assertSame(['unique_customers' => 3, 'repeat_customers' => 2], $repo->customerStats($uid, null));
});

test('insights_top_dishes_sorted_by_revenue', function (Database $db): void {
    $uid = makeUser($db);
    insightsOrder($db, $uid, 'A', 10.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00', 'Taart');
    insightsOrder($db, $uid, 'B', 50.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00', 'Menu');
    insightsOrder($db, $uid, 'C', 99.0, 'cancelled', '2026-12-24', null, '10:00 - 11:00', 'Geannuleerd');
    $dishes = (new InsightsRepository($db))->topDishes($uid, null);

    assertSame(['Menu', 'Taart'], array_column($dishes, 'product_name'));
    assertSame(50.0, $dishes[0]['total_revenue']);
});

test('insights_peak_slots_blank_slot_is_empty_string', function (Database $db): void {
    $uid = makeUser($db);
    insightsOrder($db, $uid, 'A', 10.0, 'confirmed', '2026-12-24', null, '  ');
    insightsOrder($db, $uid, 'B', 10.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00');
    insightsOrder($db, $uid, 'C', 10.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00');
    $slots = (new InsightsRepository($db))->peakSlots($uid, null);

    assertSame(['10:00 - 11:00', ''], array_column($slots, 'slot'));
    assertSame(2, $slots[0]['order_count']);
});

test('insights_unsold_products_only_active_and_unsold', function (Database $db): void {
    $uid = makeUser($db);
    $products = new ProductRepository($db);
    $products->create($uid, 'Taart', 'Dessert', 'stuk', 10.0, true, false);
    $products->create($uid, 'Soep', 'Soep', 'liter', 5.0, true, false);
    $products->create($uid, 'Oud gerecht', 'Hoofd', 'stuk', 5.0, false, false);
    insightsOrder($db, $uid, 'A', 10.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00', 'taart');

    assertSame(['Soep'], array_column((new InsightsRepository($db))->unsoldProducts($uid, null), 'name'));
});

test('insights_ignores_other_tenants', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    insightsOrder($db, $u2, 'Vreemd', 999.0);
    $repo = new InsightsRepository($db);

    assertSame(0, $repo->summary($u1, null)['total_orders']);
    assertSame([], $repo->topCustomers($u1, null));
    assertSame([], $repo->years($u1));
});

test('insights_empty_tenant_returns_zeroes_without_errors', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new InsightsRepository($db);

    $s = $repo->summary($uid, null);
    assertSame(0, $s['total_orders']);
    assertSame(0.0, $s['revenue']);
    assertSame(0.0, $s['open_balance']);
    assertSame([], $repo->topDishes($uid, null));
    assertSame([], $repo->topCustomers($uid, '2026'));
    assertSame(['unique_customers' => 0, 'repeat_customers' => 0], $repo->customerStats($uid, null));
    assertSame([], $repo->peakDays($uid, null));
    assertSame([], $repo->peakSlots($uid, null));
    assertSame([], $repo->unsoldProducts($uid, null));
});

test('insights_open_balance_counts_unpaid_remainder', function (Database $db): void {
    $uid = makeUser($db);
    insightsOrder($db, $uid, 'A', 100.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00', 'Taart', 'unpaid');
    insightsOrder($db, $uid, 'B', 50.0, 'confirmed', '2026-12-24', null, '10:00 - 11:00', 'Taart', 'paid');
    $s = (new InsightsRepository($db))->summary($uid, null);

    assertSame(100.0, $s['open_balance']);
    assertSame(1, $s['paid_orders']);
});
