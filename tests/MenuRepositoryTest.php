<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\MenuRepository;
use App\Repositories\ProductRepository;

function menuProduct(Database $db, int $uid, string $name, string $category, float $price = 10.0, bool $active = true): int
{
    return (new ProductRepository($db))->create($uid, $name, $category, 'stuk', $price, $active, false);
}

test('menu_course_for_category_matches_original_words', function (Database $db): void {
    assertSame('starter', MenuRepository::courseForCategory('Voorgerecht'));
    assertSame('starter', MenuRepository::courseForCategory('Soep'));
    assertSame('starter', MenuRepository::courseForCategory('Aperitief'));
    assertSame('dessert', MenuRepository::courseForCategory('Dessert'));
    assertSame('dessert', MenuRepository::courseForCategory('Kerststronk'));
    assertSame('main', MenuRepository::courseForCategory('Hoofdgerecht'));
    assertSame('main', MenuRepository::courseForCategory('Fondue'));
    assertSame('main', MenuRepository::courseForCategory(''));
});

test('menu_parse_price_accepts_comma_and_rejects_negative_or_text', function (Database $db): void {
    assertSame(12.5, MenuRepository::parsePrice('12,50'));
    assertSame(12.5, MenuRepository::parsePrice(' 12.5 '));
    assertSame(0.0, MenuRepository::parsePrice('0'));
    assertSame(99999.0, MenuRepository::parsePrice('99999'));
    assertSame(null, MenuRepository::parsePrice('-1'));
    assertSame(null, MenuRepository::parsePrice('abc'));
    assertSame(null, MenuRepository::parsePrice(''));
    assertSame(null, MenuRepository::parsePrice('100000'));
    assertSame(1.24, MenuRepository::parsePrice('1.235'));
});

test('menu_card_defaults_to_null_and_saves_per_tenant', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new MenuRepository($db);

    assertSame(null, $repo->card($u1));
    $repo->saveCard($u1, 'Kerstmenu', 'Bestel tijdig');
    $repo->saveCard($u1, 'Kerstmenu 2', '');
    assertSame(['title' => 'Kerstmenu 2', 'subtitle' => ''], $repo->card($u1));
    assertSame(null, $repo->card($u2));
});

test('menu_add_from_product_rejects_foreign_or_inactive_product', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $mine = menuProduct($db, $u1, 'Soep', 'Soep', 5.0);
    $inactive = menuProduct($db, $u1, 'Oud', 'Hoofd', 5.0, false);
    $theirs = menuProduct($db, $u2, 'Hunne taart', 'Dessert', 5.0);
    $repo = new MenuRepository($db);

    assertSame('not_found', $repo->addFromProduct($u1, $theirs));
    assertSame('not_found', $repo->addFromProduct($u1, $inactive));
    assertSame('not_found', $repo->addFromProduct($u1, 999999));
    assertSame('ok', $repo->addFromProduct($u1, $mine));
    assertSame(1, count($repo->items($u1)));
    assertSame(0, count($repo->items($u2)));
});

test('menu_no_duplicate_product_on_card', function (Database $db): void {
    $uid = makeUser($db);
    $p = menuProduct($db, $uid, 'Soep', 'Soep');
    $repo = new MenuRepository($db);

    assertSame('ok', $repo->addFromProduct($uid, $p));
    assertSame('duplicate', $repo->addFromProduct($uid, $p));
    assertSame(1, count($repo->items($uid)));
});

test('menu_take_over_adds_only_missing_active_products_with_course', function (Database $db): void {
    $uid = makeUser($db);
    $soup = menuProduct($db, $uid, 'Soep', 'Soep', 5.0);
    menuProduct($db, $uid, 'Stronk', 'Dessert', 7.5);
    menuProduct($db, $uid, 'Oud', 'Hoofd', 1.0, false);
    $repo = new MenuRepository($db);
    $repo->addFromProduct($uid, $soup);

    assertSame(1, $repo->takeOverAll($uid));
    assertSame(0, $repo->takeOverAll($uid));
    $items = $repo->items($uid);
    assertSame(['Soep', 'Stronk'], array_column($items, 'name'));
    assertSame(['starter', 'dessert'], array_column($items, 'course'));
    assertSame(7.5, $items[1]['price']);
    assertSame(0, count($repo->availableProducts($uid)));
});

test('menu_items_sorted_by_course_then_position', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new MenuRepository($db);
    $repo->addCustom($uid, ['name' => 'Tiramisu', 'description' => '', 'price' => 6.0, 'course' => 'dessert']);
    $repo->addCustom($uid, ['name' => 'Biefstuk', 'description' => '', 'price' => 20.0, 'course' => 'main']);
    $repo->addCustom($uid, ['name' => 'Tomatensoep', 'description' => '', 'price' => 5.0, 'course' => 'starter']);
    $repo->addCustom($uid, ['name' => 'Kalkoen', 'description' => '', 'price' => 18.0, 'course' => 'main']);

    assertSame(['Tomatensoep', 'Biefstuk', 'Kalkoen', 'Tiramisu'], array_column($repo->items($uid), 'name'));
});

test('menu_move_swaps_only_within_course_and_tenant', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new MenuRepository($db);
    $a = $repo->addCustom($u1, ['name' => 'A', 'description' => '', 'price' => 1.0, 'course' => 'main']);
    $b = $repo->addCustom($u1, ['name' => 'B', 'description' => '', 'price' => 1.0, 'course' => 'main']);
    $d = $repo->addCustom($u1, ['name' => 'D', 'description' => '', 'price' => 1.0, 'course' => 'dessert']);

    assertSame('moved', $repo->move($b, $u1, 'up'));
    assertSame(['B', 'A', 'D'], array_column($repo->items($u1), 'name'));
    assertSame('edge', $repo->move($b, $u1, 'up'));
    assertSame('edge', $repo->move($a, $u1, 'down'));
    assertSame('edge', $repo->move($d, $u1, 'up'));
    assertSame('not_found', $repo->move($a, $u2, 'down'));
    assertSame(['B', 'A', 'D'], array_column($repo->items($u1), 'name'));
});

test('menu_item_ops_are_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new MenuRepository($db);
    $id = $repo->addCustom($u1, ['name' => 'Soep', 'description' => 'warm', 'price' => 5.0, 'course' => 'starter']);

    assertSame(false, $repo->updateItem($id, $u2, ['name' => 'Gekaapt', 'description' => '', 'price' => 1.0, 'course' => 'main']));
    assertSame(false, $repo->deleteItem($id, $u2));
    assertSame('Soep', $repo->items($u1)[0]['name']);

    assertSame(true, $repo->updateItem($id, $u1, ['name' => 'Verse soep', 'description' => 'heet', 'price' => 6.5, 'course' => 'main']));
    $item = $repo->items($u1)[0];
    assertSame(['Verse soep', 'heet', 6.5, 'main'], [$item['name'], $item['description'], $item['price'], $item['course']]);
    assertSame(true, $repo->deleteItem($id, $u1));
    assertSame([], $repo->items($u1));
});

test('menu_custom_item_truncates_and_stores_html_verbatim', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new MenuRepository($db);
    $repo->addCustom($uid, ['name' => str_repeat('x', 300) . '<b>', 'description' => '<i>' . str_repeat('y', 400), 'price' => 1.0, 'course' => 'main']);
    $item = $repo->items($uid)[0];
    assertSame(160, mb_strlen($item['name']));
    assertSame(300, mb_strlen($item['description']));
});

test('menu_update_item_with_unchanged_values_still_succeeds', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new MenuRepository($db);
    $id = $repo->addCustom($uid, ['name' => 'Soep', 'description' => 'warm', 'price' => 5.0, 'course' => 'starter']);

    assertSame(true, $repo->updateItem($id, $uid, ['name' => 'Soep', 'description' => 'warm', 'price' => 5.0, 'course' => 'starter']));
});
