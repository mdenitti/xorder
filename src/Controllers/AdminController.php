<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AdminRepository;
use App\Services\AdminAuthService;
use App\Services\AuthService;
use App\Services\DemoSeederService;
use App\Services\LoginThrottle;

/**
 * Backoffice controller for /admin: separate admin login and full management of merchant registrations.
 */
final class AdminController extends BaseController
{
    private AdminAuthService $adminAuth;
    private AdminRepository $adminRepo;
    private DemoSeederService $seeder;
    private ?LoginThrottle $throttle = null;

    public function __construct(
        App $app,
        AuthService $auth,
        AdminAuthService $adminAuth,
        AdminRepository $adminRepo,
        DemoSeederService $seeder
    ) {
        parent::__construct($app, $auth);
        $this->adminAuth = $adminAuth;
        $this->adminRepo = $adminRepo;
        $this->seeder = $seeder;
    }

    public function setThrottle(LoginThrottle $throttle): void
    {
        $this->throttle = $throttle;
    }

    public function showLogin(Request $request): Response
    {
        if ($this->adminAuth->isAuthenticated()) {
            return Response::redirect($request->url('/admin'));
        }

        $html = $this->app->view->render('admin/login', [
            'pageTitle' => $this->app->i18n->t('admin.login_title'),
            'adminConfigured' => $this->adminAuth->isConfigured(),
            'isAdminAuthenticated' => false,
            'adminEmail' => null,
            'pageStyles' => ['admin.css'],
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function login(Request $request): Response
    {
        if (($csrfError = $this->verifyCsrf($request, '/admin/login')) !== null) {
            return $csrfError;
        }

        if (!$this->adminAuth->isConfigured()) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_configured'));
            return Response::redirect($request->url('/admin/login'));
        }

        $email = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');
        $throttleKey = $email . '|' . $request->ip();

        if ($this->throttle !== null && $this->throttle->tooManyAttempts('admin_login', $throttleKey)) {
            $this->app->session->flash('error', $this->app->i18n->t('auth.too_many_attempts'));
            return Response::redirect($request->url('/admin/login'));
        }

        if ($this->adminAuth->attemptLogin($email, $password)) {
            $this->throttle?->clear('admin_login', $throttleKey);
            return Response::redirect($request->url('/admin'));
        }

        $this->throttle?->hit('admin_login', $throttleKey);
        $this->app->session->flash('error', $this->app->i18n->t('admin.login_failed'));
        return Response::redirect($request->url('/admin/login'));
    }

    public function logout(Request $request): Response
    {
        if (($csrfError = $this->verifyCsrf($request, '/admin')) !== null) {
            return $csrfError;
        }

        $this->adminAuth->logout();
        $this->app->session->flash('success', $this->app->i18n->t('admin.logged_out'));
        return Response::redirect($request->url('/admin/login'));
    }

    public function index(Request $request): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $filters = $this->extractFilters($request);
        $stats = $this->adminRepo->platformStats();
        $rows = $this->adminRepo->listRegistrations($filters);

        $html = $this->app->view->render('admin/dashboard', [
            'pageTitle' => $this->app->i18n->t('admin.dashboard_title'),
            'isAdminAuthenticated' => true,
            'adminEmail' => $this->adminAuth->currentAdminEmail(),
            'stats' => $stats,
            'rows' => $rows,
            'filters' => $filters,
            'sectors' => AdminRepository::ALLOWED_SECTORS,
            'pageStyles' => ['admin.css'],
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function create(Request $request): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $html = $this->app->view->render('admin/registration-new', [
            'pageTitle' => $this->app->i18n->t('admin.new_title'),
            'isAdminAuthenticated' => true,
            'adminEmail' => $this->adminAuth->currentAdminEmail(),
            'sectors' => AdminRepository::ALLOWED_SECTORS,
            'pageStyles' => ['admin.css'],
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function store(Request $request): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }
        if (($csrfError = $this->verifyCsrf($request, '/admin/registrations/new')) !== null) {
            return $csrfError;
        }

        $businessName = trim((string) $request->post('business_name', ''));
        $sector = (string) $request->post('sector', 'traiteur');
        $email = trim((string) $request->post('email', ''));
        $password = (string) $request->post('password', '');
        $locale = (string) $request->post('locale', $this->app->i18n->locale());
        $isFounding = $request->post('is_founding_user') === '1';
        $isActive = $request->post('is_active') === '1';
        $seedDemo = $request->post('seed_demo') === '1';
        $adminNotes = (string) $request->post('admin_notes', '');

        if (!$this->app->i18n->isSupported($locale)) {
            $locale = $this->app->i18n->locale();
        }

        if ($businessName === '' || $email === '' || $password === '') {
            $this->app->session->flash('error', $this->app->i18n->t('error.required_fields'));
            return Response::redirect($request->url('/admin/registrations/new'));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->session->flash('error', $this->app->i18n->t('error.invalid_email'));
            return Response::redirect($request->url('/admin/registrations/new'));
        }

        if (strlen($password) < 6) {
            $this->app->session->flash('error', $this->app->i18n->t('error.password_short'));
            return Response::redirect($request->url('/admin/registrations/new'));
        }

        $result = $this->adminRepo->createRegistration([
            'business_name' => $businessName,
            'sector' => $sector,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'locale' => $locale,
            'is_founding_user' => $isFounding,
            'is_active' => $isActive,
            'has_demo_data' => $seedDemo,
            'admin_notes' => $adminNotes,
        ]);

        if (!$result['ok']) {
            $this->app->session->flash('error', $this->app->i18n->t('auth.email_taken'));
            return Response::redirect($request->url('/admin/registrations/new'));
        }

        $id = (int) $result['id'];
        if ($seedDemo) {
            $this->seeder->seedForUser($id);
        }

        $this->app->session->flash('success', $this->app->i18n->t('admin.created_success', ['business' => $businessName]));
        return Response::redirect($request->url('/admin/registrations/' . $id));
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $html = $this->app->view->render('admin/registration-show', [
            'pageTitle' => $detail['user']->businessName . ' | ' . $this->app->i18n->t('admin.brand_sub'),
            'isAdminAuthenticated' => true,
            'adminEmail' => $this->adminAuth->currentAdminEmail(),
            'account' => $detail['user'],
            'stats' => $detail['stats'],
            'recentOrders' => $detail['recent_orders'],
            'sectors' => AdminRepository::ALLOWED_SECTORS,
            'pageStyles' => ['admin.css'],
        ], 'layouts/admin');

        return Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $detailPath = '/admin/registrations/' . $id;
        if (($csrfError = $this->verifyCsrf($request, $detailPath)) !== null) {
            return $csrfError;
        }

        $businessName = trim((string) $request->post('business_name', ''));
        $sector = (string) $request->post('sector', 'traiteur');
        $email = trim((string) $request->post('email', ''));
        $locale = (string) $request->post('locale', 'nl');
        $isFounding = $request->post('is_founding_user') === '1';
        $isActive = $request->post('is_active') === '1';
        $adminNotes = (string) $request->post('admin_notes', '');

        if (!$this->app->i18n->isSupported($locale)) {
            $locale = 'nl';
        }

        if ($businessName === '' || $email === '') {
            $this->app->session->flash('error', $this->app->i18n->t('error.required_fields'));
            return Response::redirect($request->url($detailPath));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->session->flash('error', $this->app->i18n->t('error.invalid_email'));
            return Response::redirect($request->url($detailPath));
        }

        $status = $this->adminRepo->updateRegistration($id, [
            'business_name' => $businessName,
            'sector' => $sector,
            'email' => $email,
            'locale' => $locale,
            'is_founding_user' => $isFounding,
            'is_active' => $isActive,
            'admin_notes' => $adminNotes,
        ]);

        if ($status === 'not_found') {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }
        if ($status === 'duplicate_email') {
            $this->app->session->flash('error', $this->app->i18n->t('auth.email_taken'));
            return Response::redirect($request->url($detailPath));
        }

        $this->app->session->flash('success', $this->app->i18n->t('admin.updated_success'));
        return Response::redirect($request->url($detailPath));
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleActive(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $redirectPath = $this->safeAdminRedirect((string) $request->post('_redirect', '/admin'));
        if (($csrfError = $this->verifyCsrf($request, $redirectPath)) !== null) {
            return $csrfError;
        }

        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $newState = !$detail['user']->isActive;
        $this->adminRepo->setActive($id, $newState);

        $flashKey = $newState ? 'admin.activated_success' : 'admin.blocked_success';
        $this->app->session->flash('success', $this->app->i18n->t($flashKey, ['business' => $detail['user']->businessName]));
        return Response::redirect($request->url($redirectPath));
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleFounding(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $redirectPath = $this->safeAdminRedirect((string) $request->post('_redirect', '/admin/registrations/' . $id));
        if (($csrfError = $this->verifyCsrf($request, $redirectPath)) !== null) {
            return $csrfError;
        }

        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $newState = !$detail['user']->isFoundingUser;
        $this->adminRepo->setFounding($id, $newState);

        $this->app->session->flash('success', $this->app->i18n->t('admin.updated_success'));
        return Response::redirect($request->url($redirectPath));
    }

    /**
     * @param array<string, string> $params
     */
    public function updatePassword(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $detailPath = '/admin/registrations/' . $id;
        if (($csrfError = $this->verifyCsrf($request, $detailPath)) !== null) {
            return $csrfError;
        }

        $newPassword = (string) $request->post('new_password', '');
        if (strlen($newPassword) < 6) {
            $this->app->session->flash('error', $this->app->i18n->t('error.password_short'));
            return Response::redirect($request->url($detailPath));
        }

        if (!$this->adminRepo->updatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT))) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $this->app->session->flash('success', $this->app->i18n->t('admin.password_updated'));
        return Response::redirect($request->url($detailPath));
    }

    /**
     * @param array<string, string> $params
     */
    public function clearDemo(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        $detailPath = '/admin/registrations/' . $id;
        if (($csrfError = $this->verifyCsrf($request, $detailPath)) !== null) {
            return $csrfError;
        }

        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $this->seeder->clearDemoForUser($id);
        $this->app->session->flash('success', $this->app->i18n->t('admin.demo_cleared'));
        return Response::redirect($request->url($detailPath));
    }

    /**
     * @param array<string, string> $params
     */
    public function impersonate(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        if (($csrfError = $this->verifyCsrf($request, '/admin')) !== null) {
            return $csrfError;
        }

        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $this->adminAuth->impersonateUser($id);
        $this->app->session->flash(
            'info',
            $this->app->i18n->t('admin.impersonating_notice', ['business' => $detail['user']->businessName])
        );

        return Response::redirect($request->url('/app'));
    }

    public function stopImpersonation(Request $request): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app')) !== null) {
            return $csrfError;
        }

        $this->adminAuth->stopImpersonation();
        $this->app->session->flash('success', $this->app->i18n->t('admin.impersonation_stopped'));
        return Response::redirect($request->url('/admin'));
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $id = (int) ($params['id'] ?? 0);
        if (($csrfError = $this->verifyCsrf($request, '/admin')) !== null) {
            return $csrfError;
        }

        $detail = $this->adminRepo->findRegistrationDetail($id);
        if ($detail === null) {
            $this->app->session->flash('error', $this->app->i18n->t('admin.not_found'));
            return Response::redirect($request->url('/admin'));
        }

        $businessName = $detail['user']->businessName;
        if ($this->app->session->userId() === $id) {
            $this->app->session->clearUser();
        }
        $this->adminRepo->deleteRegistration($id);

        $this->app->session->flash('success', $this->app->i18n->t('admin.deleted_success', ['business' => $businessName]));
        return Response::redirect($request->url('/admin'));
    }

    public function exportCsv(Request $request): Response
    {
        if (($guard = $this->requireAdmin($request)) !== null) {
            return $guard;
        }

        $filters = $this->extractFilters($request);
        $rows = $this->adminRepo->listRegistrations($filters);

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return Response::html('Export error', 500);
        }

        // UTF-8 BOM zodat Excel accenten correct opent
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [
            'ID',
            $this->app->i18n->t('admin.col_business'),
            $this->app->i18n->t('auth.email'),
            $this->app->i18n->t('admin.col_sector'),
            $this->app->i18n->t('admin.col_locale'),
            $this->app->i18n->t('admin.col_status'),
            $this->app->i18n->t('admin.label_founding'),
            $this->app->i18n->t('admin.label_demo'),
            $this->app->i18n->t('admin.col_orders'),
            $this->app->i18n->t('admin.col_revenue'),
            $this->app->i18n->t('admin.col_customers'),
            $this->app->i18n->t('admin.col_products'),
            $this->app->i18n->t('admin.col_created'),
            $this->app->i18n->t('admin.col_last_login'),
            $this->app->i18n->t('admin.col_last_backup'),
            $this->app->i18n->t('admin.label_notes'),
        ], ';', '"', '');

        foreach ($rows as $row) {
            $u = $row['user'];
            fputcsv($stream, [
                $u->id,
                $this->csvSafe($u->businessName),
                $this->csvSafe($u->email),
                $this->csvSafe($this->app->i18n->t('auth.sector_' . $u->sector)),
                strtoupper($u->locale),
                $u->isActive ? $this->app->i18n->t('admin.status_active') : $this->app->i18n->t('admin.status_blocked'),
                $u->isFoundingUser ? 'Ja' : 'Nee',
                $u->hasDemoData ? 'Ja' : 'Nee',
                $row['order_count'],
                number_format($row['total_revenue'], 2, ',', ''),
                $row['customer_count'],
                $row['product_count'],
                $u->createdAt,
                $u->lastLoginAt ?? '',
                $u->lastBackupAt ?? '',
                $this->csvSafe($u->adminNotes),
            ], ';', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $filename = 'xorder-inschrijvingen-' . date('Y-m-d') . '.csv';
        return Response::download($csv, $filename, 'text/csv; charset=UTF-8');
    }

    private function requireAdmin(Request $request): ?Response
    {
        if (!$this->adminAuth->isAuthenticated()) {
            return Response::redirect($request->url('/admin/login'));
        }

        return null;
    }

    /**
     * @return array{q: string, sector: string, status: string, locale: string, founding: string, demo: string, sort: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'sector' => trim((string) $request->query('sector', '')),
            'status' => trim((string) $request->query('status', '')),
            'locale' => trim((string) $request->query('locale', '')),
            'founding' => trim((string) $request->query('founding', '')),
            'demo' => trim((string) $request->query('demo', '')),
            'sort' => trim((string) $request->query('sort', 'newest')),
        ];
    }

    private function safeAdminRedirect(string $path): string
    {
        if (str_starts_with($path, '/admin') && !str_starts_with($path, '//')) {
            return $path;
        }

        return '/admin';
    }

    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
