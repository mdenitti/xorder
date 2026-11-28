<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderHealthService;

function healthOrder(array $o = []): Order
{
    static $id = 0;
    $id++;
    $items = array_key_exists('items', $o) ? $o['items'] : [new OrderItem($id, $id, null, 'Taart', 'stuk', 1.0, 10.0, 10.0)];

    return Order::fromArray(array_merge([
        'id' => $id,
        'user_id' => 1,
        'order_number' => 'XO-26-' . $id,
        'customer_name' => 'Anna',
        'customer_phone' => '0470 11 22 33',
        'customer_email' => 'anna@example.be',
        'pickup_date' => '2026-12-26',
        'pickup_slot' => '10:00 - 11:00',
        'status' => 'confirmed',
        'payment_status' => 'unpaid',
        'deposit_amount' => 0,
        'total_amount' => 10,
        'notes' => '',
        'is_demo' => 0,
        'created_at' => '2026-12-01 10:00:00',
        'updated_at' => '2026-12-01 10:00:00',
    ], $o), $items);
}

function health(array $orders): array
{
    return (new OrderHealthService())->evaluate($orders, new DateTimeImmutable('2026-12-24 12:00:00'));
}

function healthMessages(array $o): array
{
    $r = health([healthOrder($o)]);

    return [$r['results'][0]['status'], $r['results'][0]['messages']];
}

test('health_clean_order_is_healthy', function (): void {
    assertSame(['healthy', []], healthMessages([]));
});

test('health_missing_name_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.name_missing']], healthMessages(['customer_name' => '  ']));
});

test('health_no_phone_and_no_email_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.contact_missing']], healthMessages(['customer_phone' => '', 'customer_email' => '']));
});

test('health_invalid_email_is_warning', function (): void {
    assertSame(['warning', ['order_check.msg.email_invalid']], healthMessages(['customer_email' => 'geen-email']));
});

test('health_invalid_or_empty_date_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.date_invalid']], healthMessages(['pickup_date' => '2026-13-45']));
    assertSame(['problem', ['order_check.msg.date_invalid']], healthMessages(['pickup_date' => '']));
});

test('health_missing_slot_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.slot_missing']], healthMessages(['pickup_slot' => '']));
});

test('health_order_without_items_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.no_items']], healthMessages(['items' => []]));
});

test('health_zero_quantity_is_problem', function (): void {
    $bad = [new OrderItem(1, 1, null, 'Taart', 'stuk', 0.0, 10.0, 0.0)];
    assertSame(['problem', ['order_check.msg.bad_quantity']], healthMessages(['items' => $bad]));
});

test('health_past_day_is_problem', function (): void {
    assertSame(['problem', ['order_check.msg.day_passed']], healthMessages(['pickup_date' => '2026-12-23']));
});

test('health_slot_ended_today_is_problem_but_later_slot_is_fine', function (): void {
    assertSame(['problem', ['order_check.msg.slot_passed']], healthMessages(['pickup_date' => '2026-12-24', 'pickup_slot' => '10:00 - 11:00']));
    assertSame(['healthy', []], healthMessages(['pickup_date' => '2026-12-24', 'pickup_slot' => '13:00 - 15:00']));
    assertSame(['healthy', []], healthMessages(['pickup_date' => '2026-12-24', 'pickup_slot' => 'later vandaag']));
});

test('health_duplicate_same_phone_digits_date_and_slot_is_warning_for_both', function (): void {
    $a = healthOrder(['customer_phone' => '0470 11 22 33', 'customer_email' => '']);
    $b = healthOrder(['customer_phone' => '0470112233', 'customer_email' => '', 'customer_name' => 'Anna B.']);
    $r = health([$a, $b]);
    assertSame(2, $r['counts']['warning']);
    assertSame(['order_check.msg.duplicate'], $r['results'][0]['messages']);
});

test('health_same_email_other_slot_is_not_duplicate', function (): void {
    $a = healthOrder(['pickup_slot' => '10:00 - 11:00']);
    $b = healthOrder(['pickup_slot' => '11:00 - 12:00']);
    assertSame(2, health([$a, $b])['counts']['healthy']);
});

test('health_cancelled_and_picked_up_are_ignored', function (): void {
    $r = health([healthOrder(['status' => 'cancelled', 'customer_name' => '']), healthOrder(['status' => 'picked_up', 'pickup_date' => '2020-01-01'])]);
    assertSame([], $r['results']);
    assertSame(0, $r['percentage']);
});

test('health_no_orders_gives_zero_percentage_without_error', function (): void {
    $r = health([]);
    assertSame(['healthy' => 0, 'warning' => 0, 'problem' => 0], $r['counts']);
    assertSame(0, $r['percentage']);
});

test('health_results_sorted_problems_first_and_percentage_rounded', function (): void {
    $ok = healthOrder(['customer_phone' => '1', 'customer_email' => 'a@b.be']);
    $warn = healthOrder(['customer_email' => 'x', 'customer_phone' => '2']);
    $bad = healthOrder(['customer_name' => '', 'customer_phone' => '3']);
    $r = health([$ok, $warn, $bad]);
    assertSame(['problem', 'warning', 'healthy'], array_column($r['results'], 'status'));
    assertSame(33, $r['percentage']);
});
