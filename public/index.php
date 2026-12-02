<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CheeseBoardController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\DayPlanController;
use App\Controllers\ExportController;
use App\Controllers\FeatureController;
use App\Controllers\InsightsController;
use App\Controllers\KitchenController;
use App\Controllers\LandingController;
use App\Controllers\OrderController;
use App\Controllers\MenuController;
use App\Controllers\NewsletterController;
use App\Controllers\OnboardingController;
use App\Controllers\OrderCheckController;
use App\Controllers\PageController;
use App\Controllers\PasswordController;
use App\Controllers\ReviewController;
use App\Controllers\TrackController;
use App\Services\PasswordResetService;
use App\Controllers\ProductController;
use App\Controllers\SettingsController;
use App\Controllers\ShoppingListController;
use App\Core\App;
use App\Core\Response;
use App\Core\Router;
use App\Repositories\AdminRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InsightsRepository;
use App\Repositories\MenuRepository;
use App\Repositories\NewsletterRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\ShoppingListRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\AdminAuthService;
use App\Services\AuthService;
use App\Services\DemoSeederService;
use App\Services\LoginThrottle;
use App\Services\OnboardingTourService;
use App\Services\OrderHealthService;
use App\Services\XlsxExporter;

// Standaard staat de app-code naast public/. Op een server waar enkel public/ in de webroot
// staat (bv. assurio.be/xorder), wijst public/xorder-path.php naar de map met de app-code.
$rootDir = dirname(__DIR__);
if (is_file(__DIR__ . '/xorder-path.php')) {
    $rootDir = (string) require __DIR__ . '/xorder-path.php';
}

// Webroot (public/) voor cache-busting van css/js, ook als de app-code elders staat
define('XORDER_PUBLIC_DIR', __DIR__);

require_once $rootDir . '/src/autoload.php';

try {
    $app = new App($rootDir);

    $userRepo = new UserRepository($app->db);
    $productRepo = new ProductRepository($app->db);
    $orderRepo = new OrderRepository($app->db);
    $customerRepo = new CustomerRepository($app->db);

    $seeder = new DemoSeederService($productRepo, $orderRepo, $userRepo, $app->i18n, $customerRepo, new ReviewRepository($app->db));
    $authService = new AuthService($userRepo, $app->session, $app->i18n, $seeder);
    $xlsxExporter = new XlsxExporter($app->i18n);

    $landing = new LandingController($app, $authService);
    $auth = new AuthController($app, $authService);
    $dashboard = new DashboardController($app, $authService, $orderRepo, $productRepo, $seeder);
    $products = new ProductController($app, $authService, $productRepo);
    $orders = new OrderController($app, $authService, $orderRepo, $productRepo, $customerRepo);
    $customers = new CustomerController($app, $authService, $customerRepo, $orderRepo);
    $orderCheck = new OrderCheckController($app, $authService, $orderRepo, new OrderHealthService());
    $dayPlan = new DayPlanController($app, $authService, $orderRepo);
    $insights = new InsightsController($app, $authService, new InsightsRepository($app->db));
    $menuCard = new MenuController($app, $authService, new MenuRepository($app->db));
    $reviewsPage = new ReviewController($app, $authService, new ReviewRepository($app->db));
    $newsletter = new NewsletterController($app, $authService, new NewsletterRepository($app->db));
    $shoppingList = new ShoppingListController($app, $authService, new ShoppingListRepository($app->db), $orderRepo, $productRepo);
    $cheeseBoard = new CheeseBoardController($app, $authService);
    $kitchen = new KitchenController($app, $authService, $orderRepo);
    $export = new ExportController($app, $authService, $orderRepo, $userRepo, $xlsxExporter, $customerRepo);
    $settings = new SettingsController($app, $authService, $userRepo);
    $onboardingService = new OnboardingTourService($app->rootDir . '/config/onboarding.php', $app->i18n, $app->session);
    $app->view->share('onboarding', $onboardingService);
    $onboarding = new OnboardingController($app, $authService, $userRepo, $onboardingService);
    $resetService = new PasswordResetService($app->db, $userRepo, $app->i18n, $app->config);
    $throttle = new LoginThrottle($app->db);
    $auth->setThrottle($throttle);
    $adminAuth = new AdminAuthService($app->config, $app->session);
    $adminRepo = new AdminRepository($app->db);
    $admin = new AdminController($app, $authService, $adminAuth, $adminRepo, $seeder);
    $admin->setThrottle($throttle);
    $password = new PasswordController($app, $authService, $resetService, $throttle);
    $pages = new PageController($app, $authService);
    $tracker = new TrackController($app, $authService);
    $features = new FeatureController($app, $authService);

    $router = new Router();

    // Public routes
    $router->get('/', static fn ($req): Response => $landing->index($req));

    // Legal pages, password reset and widget analytics
    $router->get('/privacy', static fn ($req): Response => $pages->privacy($req));
    $router->get('/cookies', static fn ($req): Response => $pages->cookies($req));
    $router->get('/forgot', static fn ($req): Response => $password->showForgot($req));
    $router->post('/forgot', static fn ($req): Response => $password->forgot($req));
    $router->get('/reset/:token', static fn ($req, $params): Response => $password->showReset($req, $params));
    $router->post('/reset/:token', static fn ($req, $params): Response => $password->reset($req, $params));
    $router->post('/track', static fn ($req): Response => $tracker->track($req));

    // Auth routes
    $router->get('/login', static fn ($req): Response => $auth->showLogin($req));
    $router->post('/login', static fn ($req): Response => $auth->login($req));
    $router->get('/register', static fn ($req): Response => $auth->showRegister($req));
    $router->post('/register', static fn ($req): Response => $auth->register($req));
    $router->post('/logout', static fn ($req): Response => $auth->logout($req));

    // Authenticated merchant workspace
    $router->get('/app', static fn ($req): Response => $dashboard->index($req));
    $router->post('/app/demo/clear', static fn ($req): Response => $dashboard->clearDemo($req));

    $router->get('/app/products', static fn ($req): Response => $products->index($req));
    $router->post('/app/products', static fn ($req): Response => $products->store($req));
    $router->post('/app/products/:id/update', static fn ($req, $params): Response => $products->update($req, $params));
    $router->post('/app/products/:id/delete', static fn ($req, $params): Response => $products->delete($req, $params));

    $router->get('/app/orders', static fn ($req): Response => $orders->index($req));
    $router->get('/app/orders/new', static fn ($req): Response => $orders->create($req));
    $router->post('/app/orders', static fn ($req): Response => $orders->store($req));
    $router->get('/app/orders/:id/edit', static fn ($req, $params): Response => $orders->edit($req, $params));
    $router->post('/app/orders/:id', static fn ($req, $params): Response => $orders->update($req, $params));
    $router->post('/app/orders/:id/status', static fn ($req, $params): Response => $orders->updateStatus($req, $params));
    $router->post('/app/orders/:id/delete', static fn ($req, $params): Response => $orders->delete($req, $params));
    $router->get('/app/orders/:id/print', static fn ($req, $params): Response => $orders->printSlip($req, $params));

    // Klanten: statische routes (new, search, quick) vóór de :id-routes
    $router->get('/app/customers', static fn ($req): Response => $customers->index($req));
    $router->get('/app/customers/new', static fn ($req): Response => $customers->create($req));
    $router->get('/app/customers/search', static fn ($req): Response => $customers->search($req));
    $router->post('/app/customers/quick', static fn ($req): Response => $customers->quick($req));
    $router->post('/app/customers', static fn ($req): Response => $customers->store($req));
    $router->get('/app/customers/:id', static fn ($req, $params): Response => $customers->show($req, $params));
    $router->get('/app/customers/:id/edit', static fn ($req, $params): Response => $customers->edit($req, $params));
    $router->post('/app/customers/:id', static fn ($req, $params): Response => $customers->update($req, $params));
    $router->post('/app/customers/:id/delete', static fn ($req, $params): Response => $customers->delete($req, $params));

    $router->get('/app/cheese-board', static fn ($req): Response => $cheeseBoard->index($req));
    $router->get('/app/shopping-list', static fn ($req): Response => $shoppingList->index($req));
    $router->post('/app/shopping-list', static fn ($req): Response => $shoppingList->action($req));
    $router->get('/app/newsletter', static fn ($req): Response => $newsletter->index($req));
    $router->post('/app/newsletter', static fn ($req): Response => $newsletter->action($req));
    $router->get('/app/reviews', static fn ($req): Response => $reviewsPage->index($req));
    $router->post('/app/reviews', static fn ($req): Response => $reviewsPage->action($req));
    $router->get('/app/menu', static fn ($req): Response => $menuCard->index($req));
    $router->post('/app/menu', static fn ($req): Response => $menuCard->action($req));
    $router->get('/app/insights', static fn ($req): Response => $insights->index($req));
    $router->get('/app/day-plan', static fn ($req): Response => $dayPlan->index($req));
    $router->get('/app/order-check', static fn ($req): Response => $orderCheck->index($req));

    $router->get('/app/kitchen', static fn ($req): Response => $kitchen->index($req));
    $router->get('/app/export/xlsx', static fn ($req): Response => $export->exportXlsx($req));

    $router->get('/app/settings', static fn ($req): Response => $settings->index($req));
    $router->post('/app/settings', static fn ($req): Response => $settings->update($req));

    $router->get('/app/onboarding/state', static fn ($req): Response => $onboarding->state($req));
    $router->post('/app/onboarding/progress', static fn ($req): Response => $onboarding->progress($req));
    $router->post('/app/onboarding/complete', static fn ($req): Response => $onboarding->complete($req));
    $router->post('/app/onboarding/dismiss', static fn ($req): Response => $onboarding->dismiss($req));

    // Admin / Backoffice routes (aparte /admin login + inschrijvingenbeheer)
    $router->get('/admin/login', static fn ($req): Response => $admin->showLogin($req));
    $router->post('/admin/login', static fn ($req): Response => $admin->login($req));
    $router->post('/admin/logout', static fn ($req): Response => $admin->logout($req));
    $router->get('/admin', static fn ($req): Response => $admin->index($req));
    $router->get('/admin/export/csv', static fn ($req): Response => $admin->exportCsv($req));
    $router->post('/admin/impersonate/stop', static fn ($req): Response => $admin->stopImpersonation($req));
    $router->get('/admin/registrations/new', static fn ($req): Response => $admin->create($req));
    $router->post('/admin/registrations', static fn ($req): Response => $admin->store($req));
    $router->get('/admin/registrations/:id', static fn ($req, $params): Response => $admin->show($req, $params));
    $router->post('/admin/registrations/:id', static fn ($req, $params): Response => $admin->update($req, $params));
    $router->post('/admin/registrations/:id/toggle-active', static fn ($req, $params): Response => $admin->toggleActive($req, $params));
    $router->post('/admin/registrations/:id/toggle-founding', static fn ($req, $params): Response => $admin->toggleFounding($req, $params));
    $router->post('/admin/registrations/:id/password', static fn ($req, $params): Response => $admin->updatePassword($req, $params));
    $router->post('/admin/registrations/:id/clear-demo', static fn ($req, $params): Response => $admin->clearDemo($req, $params));
    $router->post('/admin/registrations/:id/impersonate', static fn ($req, $params): Response => $admin->impersonate($req, $params));
    $router->post('/admin/registrations/:id/delete', static fn ($req, $params): Response => $admin->delete($req, $params));

    // Cursistfeatures: elk bestand features/<voornaam>.php wordt automatisch een pagina
    $router->get('/features', static fn ($req): Response => $features->index($req));
    $router->get('/features/:name', static fn ($req, $params): Response => $features->show($req, $params));
    $router->post('/features/:name', static fn ($req, $params): Response => $features->show($req, $params));

    $response = $router->dispatch($app->request);
    $response->send();
} catch (Throwable $e) {
    http_response_code(500);
    // Fouten altijd loggen (buiten de webroot), nooit tonen in productie
    $logDir = $rootDir . '/storage/logs';
    if (is_dir($logDir) || @mkdir($logDir, 0775, true)) {
        @error_log(
            '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n",
            3,
            $logDir . '/app.log'
        );
    }
    $isLocal = isset($app) && $app->config->isDebug();
    if ($isLocal) {
        echo '<pre style="font-family:monospace;padding:24px;">'
            . htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8')
            . '</pre>';
    } else {
        echo '<h1>Er ging iets mis</h1><p>Probeer het later opnieuw.</p>';
    }
}
