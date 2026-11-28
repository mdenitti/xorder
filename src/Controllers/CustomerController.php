<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Models\Customer;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Services\AuthService;

/**
 * Klantenbeheer: lijst, detail met bestelgeschiedenis, CRUD en de JSON-endpoints voor het bestelscherm.
 */
final class CustomerController extends BaseController
{
    private CustomerRepository $customers;
    private OrderRepository $orders;

    public function __construct(App $app, AuthService $auth, CustomerRepository $customers, OrderRepository $orders)
    {
        parent::__construct($app, $auth);
        $this->customers = $customers;
        $this->orders = $orders;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $search = trim((string) $request->query('q', ''));
        $html = $this->app->view->render('app/customers', [
            'pageTitle' => $this->app->i18n->t('customers.title'),
            'user' => $user,
            'rows' => $this->customers->listForUser($user->id, $search),
            'search' => $search,
            'pageStyles' => ['customers.css'],
        ]);

        return Response::html($html);
    }

    public function create(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        return $this->form($user, null);
    }

    public function store(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/customers/new')) !== null) {
            return $csrfError;
        }

        $data = $this->payload($request);
        $error = $this->validate($data);
        if ($error !== null) {
            $this->app->session->flash('error', $this->app->i18n->t($error));
            return Response::redirect($request->url('/app/customers/new'));
        }

        $id = $this->customers->create($user->id, $data);
        $this->app->session->flash('success', $this->app->i18n->t('customers.saved', ['name' => $data['name']]));

        return Response::redirect($request->url('/app/customers/' . $id));
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $customer = $this->customers->findForUser((int) ($params['id'] ?? 0), $user->id);
        if ($customer === null) {
            return $this->notFound($request);
        }

        $orders = $this->customers->ordersFor($customer->id, $user->id);
        $total = 0.0;
        foreach ($orders as $order) {
            if ($order->status !== 'cancelled') {
                $total += $order->totalAmount;
            }
        }

        $html = $this->app->view->render('app/customer-show', [
            'pageTitle' => $customer->name,
            'user' => $user,
            'customer' => $customer,
            'orders' => $orders,
            'totalAmount' => round($total, 2),
            'pageStyles' => ['customers.css'],
        ]);

        return Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $customer = $this->customers->findForUser((int) ($params['id'] ?? 0), $user->id);
        if ($customer === null) {
            return $this->notFound($request);
        }

        return $this->form($user, $customer);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $id = (int) ($params['id'] ?? 0);
        $editPath = '/app/customers/' . $id . '/edit';
        if (($csrfError = $this->verifyCsrf($request, $editPath)) !== null) {
            return $csrfError;
        }

        if ($this->customers->findForUser($id, $user->id) === null) {
            return $this->notFound($request);
        }

        $data = $this->payload($request);
        $error = $this->validate($data);
        if ($error !== null) {
            $this->app->session->flash('error', $this->app->i18n->t($error));
            return Response::redirect($request->url($editPath));
        }

        $this->customers->update($id, $user->id, $data);
        $this->app->session->flash('success', $this->app->i18n->t('customers.saved', ['name' => $data['name']]));

        return Response::redirect($request->url('/app/customers/' . $id));
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/customers')) !== null) {
            return $csrfError;
        }

        $id = (int) ($params['id'] ?? 0);
        if ($this->customers->findForUser($id, $user->id) !== null) {
            $this->customers->delete($id, $user->id);
            $this->app->session->flash('success', $this->app->i18n->t('customers.deleted'));
        }

        return Response::redirect($request->url('/app/customers'));
    }

    /** JSON voor het zoekveld in het bestelscherm. */
    public function search(Request $request): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return $this->json(['ok' => false, 'customers' => []], 401);
        }

        $found = $this->customers->search($user->id, (string) $request->query('q', ''), 10);

        return $this->json([
            'ok' => true,
            'customers' => array_map(static fn (Customer $c): array => self::toArray($c), $found),
        ]);
    }

    /** JSON: klant aanmaken vanuit de modal in het bestelscherm. */
    public function quick(Request $request): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return $this->json(['ok' => false, 'error' => 'auth'], 401);
        }

        $token = $request->post('_csrf');
        if (!$this->app->csrf->verify(is_string($token) ? $token : null)) {
            return $this->json(['ok' => false, 'error' => $this->app->i18n->t('error.csrf')], 403);
        }

        $data = $this->payload($request);
        $error = $this->validate($data);
        if ($error !== null) {
            return $this->json(['ok' => false, 'error' => $this->app->i18n->t($error)], 422);
        }

        $id = $this->customers->create($user->id, $data);
        $customer = $this->customers->findForUser($id, $user->id);

        return $this->json(['ok' => true, 'customer' => $customer !== null ? self::toArray($customer) : null]);
    }

    private function form(\App\Models\User $user, ?Customer $customer): Response
    {
        $t = $this->app->i18n;
        $html = $this->app->view->render('app/customer-form', [
            'pageTitle' => $customer === null ? $t->t('customers.new') : $t->t('customers.edit'),
            'user' => $user,
            'customer' => $customer,
            'pageStyles' => ['customers.css'],
        ]);

        return Response::html($html);
    }

    /**
     * @return array{name: string, phone: string, email: string, address: string, notes: string}
     */
    private function payload(Request $request): array
    {
        $field = static fn (string $key, int $max): string => mb_substr(trim((string) $request->post($key, '')), 0, $max);

        return [
            'name' => $field('name', 160),
            'phone' => $field('phone', 60),
            'email' => $field('email', 190),
            'address' => $field('address', 255),
            'notes' => $field('notes', 2000),
        ];
    }

    /**
     * @param array{name: string, phone: string, email: string, address: string, notes: string} $data
     * @return string|null vertaalsleutel van de fout, of null als alles klopt
     */
    private function validate(array $data): ?string
    {
        if ($data['name'] === '') {
            return 'customers.error_name';
        }
        if ($data['email'] !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'error.invalid_email';
        }

        return null;
    }

    /**
     * @return array{id: int, name: string, phone: string, email: string, address: string}
     */
    private static function toArray(Customer $c): array
    {
        return ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'address' => $c->address];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status = 200): Response
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        return new Response($encoded === false ? '{}' : $encoded, $status, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function notFound(Request $request): Response
    {
        $this->app->session->flash('error', $this->app->i18n->t('error.not_found'));

        return Response::redirect($request->url('/app/customers'));
    }
}
