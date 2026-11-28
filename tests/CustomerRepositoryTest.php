<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;

function newCustomer(CustomerRepository $repo, int $userId, string $name, array $extra = []): int
{
    return $repo->create($userId, array_merge(['name' => $name], $extra));
}

function newOrderFor(Database $db, int $userId, ?int $customerId, string $name, float $price = 10.0, string $status = 'confirmed', string $date = '2026-12-24'): int
{
    return (new OrderRepository($db))->createWithItems(
        $userId,
        [
            'customer_name' => $name,
            'pickup_date' => $date,
            'status' => $status,
            'customer_id' => $customerId,
        ],
        [['product_id' => null, 'product_name' => 'Taart', 'unit' => 'stuk', 'quantity' => 1.0, 'unit_price' => $price]]
    );
}

test('customer_search_is_literal_for_wildcards', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    newCustomer($repo, $uid, '100% Vers');
    newCustomer($repo, $uid, 'Piet_X');
    newCustomer($repo, $uid, 'Piet Y');

    assertSame(['100% Vers'], array_map(static fn ($c) => $c->name, $repo->search($uid, '%')));
    assertSame(['Piet_X'], array_map(static fn ($c) => $c->name, $repo->search($uid, '_')));
    assertSame(0, count($repo->search($uid, "x' OR '1'='1")));
});

test('customer_search_scoped_to_tenant', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new CustomerRepository($db);
    newCustomer($repo, $u1, 'Anna Peeters');
    newCustomer($repo, $u2, 'Anna Jansen');

    $found = $repo->search($u1, 'anna');
    assertSame(1, count($found));
    assertSame('Anna Peeters', $found[0]->name);
});

test('customer_search_returns_empty_for_blank_and_limits_to_10', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    for ($i = 1; $i <= 15; $i++) {
        newCustomer($repo, $uid, 'Klant ' . $i);
    }

    assertSame([], $repo->search($uid, ''));
    assertSame([], $repo->search($uid, '   '));
    assertSame(10, count($repo->search($uid, 'Klant')));
    assertSame(3, count($repo->search($uid, 'Klant', 3)));
});

test('customer_create_trims_and_truncates_long_name', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    $id = newCustomer($repo, $uid, '  ' . str_repeat('a', 300) . '  ', ['phone' => ' 0470 ', 'email' => ' a@b.be ']);

    $c = $repo->findForUser($id, $uid);
    assertSame(160, mb_strlen($c->name));
    assertSame('0470', $c->phone);
    assertSame('a@b.be', $c->email);
});

test('customer_unicode_and_html_roundtrip_verbatim', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    $a = newCustomer($repo, $uid, 'Zoë Bœuf');
    $b = newCustomer($repo, $uid, '<script>alert("x")</script>');

    assertSame('Zoë Bœuf', $repo->findForUser($a, $uid)->name);
    assertSame('<script>alert("x")</script>', $repo->findForUser($b, $uid)->name);
    assertSame(1, count($repo->search($uid, 'Zoë')));
});

test('customer_update_and_delete_are_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new CustomerRepository($db);
    $id = newCustomer($repo, $u1, 'Anna');

    assertSame(false, $repo->update($id, $u2, ['name' => 'Gekaapt']));
    $repo->delete($id, $u2);
    $c = $repo->findForUser($id, $u1);
    assertSame('Anna', $c->name);

    assertSame(true, $repo->update($id, $u1, ['name' => 'Anna B', 'phone' => '1']));
    assertSame('Anna B', $repo->findForUser($id, $u1)->name);
    assertSame(null, $repo->findForUser($id, $u2));
});

test('customer_delete_keeps_orders_and_nulls_customer_id', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    $cid = newCustomer($repo, $uid, 'Anna');
    $oid = newOrderFor($db, $uid, $cid, 'Anna');

    $repo->delete($cid, $uid);

    $row = $db->fetchOne('SELECT customer_id, customer_name FROM orders WHERE id = ?', [$oid]);
    assertSame(null, $row['customer_id']);
    assertSame('Anna', $row['customer_name']);
    assertSame(null, $repo->findForUser($cid, $uid));
});

test('customer_validate_for_user_rejects_foreign_customer', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new CustomerRepository($db);
    $id = newCustomer($repo, $u1, 'Anna');

    assertSame($id, $repo->validateForUser($id, $u1));
    assertSame(null, $repo->validateForUser($id, $u2));
    assertSame(null, $repo->validateForUser(null, $u1));
    assertSame(null, $repo->validateForUser(999999, $u1));
});

test('customer_list_for_user_aggregates_orders', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    $a = newCustomer($repo, $uid, 'Anna');
    $b = newCustomer($repo, $uid, 'Bert');
    newOrderFor($db, $uid, $a, 'Anna', 10.0, 'confirmed', '2026-12-24');
    newOrderFor($db, $uid, $a, 'Anna', 5.5, 'confirmed', '2026-12-31');
    newOrderFor($db, $uid, $a, 'Anna', 100.0, 'cancelled', '2027-01-01');

    $rows = $repo->listForUser($uid);
    assertSame(2, count($rows));
    assertSame('Anna', $rows[0]['customer']->name);
    assertSame(3, $rows[0]['order_count']);
    assertSame(15.5, $rows[0]['total_amount']);
    assertSame('2027-01-01', $rows[0]['last_order_date']);
    assertSame(0, $rows[1]['order_count']);
    assertSame(null, $rows[1]['last_order_date']);
    assertSame(1, count($repo->listForUser($uid, 'ber')));
    assertSame(0, $repo->listForUser($uid, 'zzz') === [] ? 0 : 1);
});

test('customer_orders_listing_is_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new CustomerRepository($db);
    $cid = newCustomer($repo, $u1, 'Anna');
    newOrderFor($db, $u1, $cid, 'Anna');

    assertSame(1, count($repo->ordersFor($cid, $u1)));
    assertSame(0, count($repo->ordersFor($cid, $u2)));
});

test('order_customer_id_is_saved_and_hydrated', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new CustomerRepository($db);
    $cid = newCustomer($repo, $uid, 'Anna');
    $orders = new OrderRepository($db);
    $oid = newOrderFor($db, $uid, $cid, 'Anna');

    assertSame($cid, $orders->findForUserWithItems($oid, $uid)->customerId);

    $orders->updateWithItems(
        $oid,
        $uid,
        ['customer_name' => 'Anna', 'pickup_date' => '2026-12-24', 'customer_id' => null],
        [['product_id' => null, 'product_name' => 'Taart', 'unit' => 'stuk', 'quantity' => 1.0, 'unit_price' => 10.0]]
    );
    assertSame(null, $orders->findForUserWithItems($oid, $uid)->customerId);
});
