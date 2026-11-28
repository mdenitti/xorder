<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\ShoppingListRepository;

test('shopping_add_requires_name_and_positive_quantity', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ShoppingListRepository($db);

    assertSame(0, $repo->add($uid, '  ', 1.0, 1.0));
    assertSame(0, $repo->add($uid, 'Boter', 0.0, 1.0));
    assertSame(0, $repo->add($uid, 'Boter', -2.0, 1.0));
    assertSame(0, $repo->add($uid, 'Boter', 100000.0, 1.0));
    assertSame(0, $repo->add($uid, 'Boter', 1.0, -0.5));
    assertTrue($repo->add($uid, '  Boter ' . str_repeat('x', 200), 2.5, 3.456) > 0);
    $item = $repo->items($uid)[0];
    assertSame(160, mb_strlen($item['product_name']));
    assertSame(2.5, $item['quantity']);
    assertSame(3.46, $item['unit_price']);
    assertSame(false, $item['is_bought']);
});

test('shopping_set_quantity_validates_and_is_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new ShoppingListRepository($db);
    $id = $repo->add($u1, 'Boter', 1.0, 2.0);

    assertSame(false, $repo->setQuantity($id, $u2, 5.0));
    assertSame(false, $repo->setQuantity($id, $u1, 0.0));
    assertSame(true, $repo->setQuantity($id, $u1, 4.0));
    assertSame(4.0, $repo->items($u1)[0]['quantity']);
});

test('shopping_toggle_and_delete_are_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new ShoppingListRepository($db);
    $id = $repo->add($u1, 'Boter', 1.0, 2.0);

    assertSame(false, $repo->toggleBought($id, $u2));
    assertSame(false, $repo->delete($id, $u2));
    assertSame(true, $repo->toggleBought($id, $u1));
    assertSame(true, $repo->items($u1)[0]['is_bought']);
    assertSame(true, $repo->toggleBought($id, $u1));
    assertSame(false, $repo->items($u1)[0]['is_bought']);
    assertSame(true, $repo->delete($id, $u1));
    assertSame([], $repo->items($u1));
});

test('shopping_totals_split_open_and_bought', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ShoppingListRepository($db);
    $a = $repo->add($uid, 'A', 2.0, 5.0);
    $repo->add($uid, 'B', 1.0, 3.5);
    $repo->toggleBought($a, $uid);

    assertSame(['open' => 3.5, 'bought' => 10.0, 'count' => 2], $repo->totals($uid));
    assertSame(['open' => 0.0, 'bought' => 0.0, 'count' => 0], $repo->totals(999999));
});

test('shopping_clear_only_own_items', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new ShoppingListRepository($db);
    $repo->add($u1, 'A', 1.0, 1.0);
    $repo->add($u2, 'B', 1.0, 1.0);

    $repo->clear($u1);
    assertSame([], $repo->items($u1));
    assertSame(1, count($repo->items($u2)));
});

test('shopping_add_from_order_copies_items_and_rejects_foreign_order', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $orders = new App\Repositories\OrderRepository($db);
    $orderId = $orders->createWithItems(
        $u1,
        ['customer_name' => 'Anna', 'pickup_date' => '2026-12-24'],
        [
            ['product_id' => null, 'product_name' => 'Taart', 'unit' => 'stuk', 'quantity' => 2.0, 'unit_price' => 12.5],
            ['product_id' => null, 'product_name' => 'Soep', 'unit' => 'liter', 'quantity' => 0.5, 'unit_price' => 8.0],
        ]
    );
    $repo = new ShoppingListRepository($db);

    assertSame(0, $repo->addFromOrder($u2, $orderId));
    assertSame(0, $repo->addFromOrder($u1, 999999));
    assertSame(2, $repo->addFromOrder($u1, $orderId));
    $items = $repo->items($u1);
    assertSame(['Taart', 'Soep'], array_column($items, 'product_name'));
    assertSame([2.0, 0.5], array_column($items, 'quantity'));
    assertSame([12.5, 8.0], array_column($items, 'unit_price'));
    assertSame([], $repo->items($u2));
});

test('shopping_items_order_is_insertion_order_and_html_stored_verbatim', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ShoppingListRepository($db);
    $repo->add($uid, '<b>eerste</b>', 1.0, 0.0);
    $repo->add($uid, 'tweede', 1.0, 0.0);

    assertSame(['<b>eerste</b>', 'tweede'], array_column($repo->items($uid), 'product_name'));
});

test('shopping_unchanged_quantity_and_toggle_twice_still_succeed', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new ShoppingListRepository($db);
    $id = $repo->add($uid, 'Boter', 2.0, 1.0);

    assertSame(true, $repo->setQuantity($id, $uid, 2.0));
}
);
