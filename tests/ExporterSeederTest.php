<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\I18n;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Services\DemoSeederService;
use App\Services\XlsxExporter;

function testI18n(string $locale = 'nl'): I18n
{
    return new I18n(dirname(__DIR__) . '/lang', $locale, ['nl', 'fr']);
}

test('exporter_creates_five_sheets_including_customers', function (Database $db): void {
    $uid = makeUser($db);
    $customers = new CustomerRepository($db);
    $cid = $customers->create($uid, ['name' => 'Anna <Peeters>', 'phone' => '0470', 'email' => 'anna@x.be', 'address' => 'Dorpstraat 1']);
    (new OrderRepository($db))->createWithItems(
        $uid,
        ['customer_name' => 'Anna <Peeters>', 'pickup_date' => '2026-12-24', 'customer_id' => $cid],
        [['product_id' => null, 'product_name' => 'Taart', 'unit' => 'stuk', 'quantity' => 2.0, 'unit_price' => 12.5]]
    );
    $user = (new UserRepository($db))->findById($uid);
    $orders = (new OrderRepository($db))->getAllWithItemsForExport($uid);

    $binary = (new XlsxExporter(testI18n()))->generate($user, $orders, [], $customers->listForUser($uid));

    $tmp = tempnam(sys_get_temp_dir(), 'xo-test-');
    file_put_contents($tmp, $binary);
    $zip = new ZipArchive();
    assertTrue($zip->open($tmp) === true, 'zip opent');
    $workbook = (string) $zip->getFromName('xl/workbook.xml');
    assertSame(5, substr_count($workbook, '<sheet '));
    assertContains('Klanten', $workbook);
    $sheet4 = (string) $zip->getFromName('xl/worksheets/sheet4.xml');
    assertContains('Anna &lt;Peeters&gt;', $sheet4);
    assertContains('Dorpstraat 1', $sheet4);
    $zip->close();
    @unlink($tmp);
});

test('exporter_without_customers_argument_still_works_with_empty_customers_sheet', function (Database $db): void {
    $uid = makeUser($db);
    $user = (new UserRepository($db))->findById($uid);
    $binary = (new XlsxExporter(testI18n('fr')))->generate($user, [], []);
    $tmp = tempnam(sys_get_temp_dir(), 'xo-test-');
    file_put_contents($tmp, $binary);
    $zip = new ZipArchive();
    $zip->open($tmp);
    assertContains('Clients', (string) $zip->getFromName('xl/workbook.xml'));
    $zip->close();
    @unlink($tmp);
});

function seederFor(Database $db, string $locale = 'nl'): DemoSeederService
{
    return new DemoSeederService(
        new ProductRepository($db),
        new OrderRepository($db),
        new UserRepository($db),
        testI18n($locale),
        new CustomerRepository($db),
        new ReviewRepository($db)
    );
}

test('demo_seeder_creates_linked_demo_customers_and_reviews', function (Database $db): void {
    $uid = makeUser($db);
    seederFor($db)->seedForUser($uid);

    $rows = (new CustomerRepository($db))->listForUser($uid);
    assertSame(3, count($rows));
    foreach ($rows as $row) {
        assertSame(true, $row['customer']->isDemo);
        assertSame(1, $row['order_count']);
    }
    assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM orders WHERE user_id = ? AND customer_id IS NULL', [$uid])['c']);
    assertSame(6, (new ReviewRepository($db))->stats($uid)['count']);
});

test('demo_seeder_clear_removes_only_demo_customers_and_reviews', function (Database $db): void {
    $uid = makeUser($db);
    $customers = new CustomerRepository($db);
    $reviews = new ReviewRepository($db);
    $seeder = seederFor($db);
    $seeder->seedForUser($uid);
    assertSame(3, count($customers->listForUser($uid)));
    assertSame(6, $reviews->stats($uid)['count']);
    $own = $customers->create($uid, ['name' => 'Eigen Klant']);
    $reviews->create($uid, ['reviewer_name' => 'Eigen', 'title' => '', 'rating' => 5, 'comment' => 'Top']);

    $seeder->clearForUser($uid);

    assertSame(['Eigen Klant'], array_map(static fn (array $r): string => $r['customer']->name, $customers->listForUser($uid)));
    assertSame(1, $reviews->stats($uid)['count']);
    assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM orders WHERE user_id = ?', [$uid])['c']);
});
