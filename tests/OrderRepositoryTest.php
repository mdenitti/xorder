<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\OrderRepository;

test('counts_by_pickup_date_counts_only_own_orders_per_day', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    newOrderFor($db, $u1, null, 'A', 10.0, 'confirmed', '2026-12-24');
    newOrderFor($db, $u1, null, 'B', 10.0, 'cancelled', '2026-12-24');
    newOrderFor($db, $u1, null, 'C', 10.0, 'confirmed', '2026-12-31');
    newOrderFor($db, $u2, null, 'D', 10.0, 'confirmed', '2026-12-24');

    $counts = (new OrderRepository($db))->countsByPickupDate($u1);
    assertSame(['2026-12-24' => 2, '2026-12-31' => 1], $counts);
    assertSame([], (new OrderRepository($db))->countsByPickupDate(999999));
});
