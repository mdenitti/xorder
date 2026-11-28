<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ShoppingListRepository;
use App\Services\AuthService;

/**
 * Inkooplijst: wat moet er ingekocht worden. Items toevoegen, een eerdere bestelling opnieuw inkopen,
 * aantallen aanpassen, afvinken en verwijderen.
 */
final class ShoppingListController extends BaseController
{
    private ShoppingListRepository $list;
    private OrderRepository $orders;
    private ProductRepository $products;

    public function __construct(App $app, AuthService $auth, ShoppingListRepository $list, OrderRepository $orders, ProductRepository $products)
    {
        parent::__construct($app, $auth);
        $this->list = $list;
        $this->orders = $orders;
        $this->products = $products;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $month = (int) date('n');
        $season = match (true) {
            in_array($month, [12, 1, 2], true) => 'winter',
            in_array($month, [3, 4, 5], true) => 'spring',
            in_array($month, [6, 7, 8], true) => 'summer',
            default => 'autumn',
        };

        $prices = [];
        foreach ($this->products->activeForUser($user->id) as $product) {
            $prices[$product->name] = round($product->price, 2);
        }

        $html = $this->app->view->render('app/shopping-list', [
            'pageTitle' => $this->app->i18n->t('shopping.title'),
            'user' => $user,
            'items' => $this->list->items($user->id),
            'totals' => $this->list->totals($user->id),
            'recentOrders' => $this->orders->recentForUser($user->id, 8),
            'season' => $season,
            'seasonItems' => [1, 2],
            'productPrices' => $prices,
            'pageStyles' => ['shopping-list.css'],
            'pageScripts' => ['shopping-list.js'],
        ]);

        return Response::html($html);
    }

    public function action(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/shopping-list')) !== null) {
            return $csrfError;
        }

        $t = $this->app->i18n;
        $back = function (string $type, string $message) use ($request): Response {
            $this->app->session->flash($type, $message);

            return Response::redirect($request->url('/app/shopping-list'));
        };
        $number = static function (string $field) use ($request): float {
            return (float) str_replace(',', '.', trim((string) $request->post($field, '')));
        };
        $idRaw = (string) $request->post('id', '');
        $id = ctype_digit($idRaw) ? (int) $idRaw : 0;

        switch ((string) $request->post('action', '')) {
            case 'add':
                $name = (string) $request->post('product', '');
                if ($this->list->add($user->id, $name, $number('quantity'), $number('price')) === 0) {
                    return $back('error', $t->t('shopping.err_add'));
                }

                return $back('success', $t->t('shopping.ok_added'));

            case 'add_seasonal':
                $index = (string) $request->post('index', '');
                $season = (string) $request->post('season', '');
                if (!in_array($season, ['winter', 'spring', 'summer', 'autumn'], true) || !in_array($index, ['1', '2'], true)) {
                    return $back('error', $t->t('shopping.err_add'));
                }
                $name = $t->t('shopping.season.' . $season . '.' . $index);
                $price = 0.0;
                foreach ($this->products->activeForUser($user->id) as $product) {
                    if (mb_strtolower($product->name) === mb_strtolower($name)) {
                        $price = $product->price;
                        break;
                    }
                }
                $this->list->add($user->id, $name, 1.0, $price);

                return $back('success', $t->t('shopping.ok_added'));

            case 'reorder':
                $orderRaw = (string) $request->post('order_id', '');
                $added = ctype_digit($orderRaw) ? $this->list->addFromOrder($user->id, (int) $orderRaw) : 0;
                if ($added === 0) {
                    return $back('error', $t->t('shopping.err_reorder'));
                }

                return $back('success', $t->t('shopping.ok_reordered', ['n' => $added]));

            case 'set_quantity':
                if ($id < 1 || !$this->list->setQuantity($id, $user->id, $number('quantity'))) {
                    return $back('error', $t->t('shopping.err_quantity'));
                }

                return $back('success', $t->t('shopping.ok_quantity'));

            case 'toggle':
                $this->list->toggleBought($id, $user->id);

                return Response::redirect($request->url('/app/shopping-list'));

            case 'delete':
                $this->list->delete($id, $user->id);

                return $back('success', $t->t('shopping.ok_deleted'));

            case 'clear':
                $this->list->clear($user->id);

                return $back('success', $t->t('shopping.ok_cleared'));
        }

        return $back('error', $t->t('shopping.err_unknown'));
    }
}
