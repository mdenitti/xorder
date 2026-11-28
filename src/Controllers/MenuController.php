<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\MenuRepository;
use App\Services\AuthService;

/**
 * Feestelijke menukaart: titel, items uit het assortiment of eigen gerechten, per gang, afdrukbaar.
 */
final class MenuController extends BaseController
{
    private MenuRepository $menu;

    public function __construct(App $app, AuthService $auth, MenuRepository $menu)
    {
        parent::__construct($app, $auth);
        $this->menu = $menu;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $t = $this->app->i18n;
        $items = $this->menu->items($user->id);
        $byCourse = array_fill_keys(MenuRepository::COURSES, []);
        foreach ($items as $item) {
            $byCourse[in_array($item['course'], MenuRepository::COURSES, true) ? $item['course'] : 'main'][] = $item;
        }
        $byCourse = array_filter($byCourse, static fn (array $list): bool => $list !== []);

        $card = $this->menu->card($user->id) ?? ['title' => $t->t('menu.default_title'), 'subtitle' => ''];

        $html = $this->app->view->render('app/menu', [
            'pageTitle' => $t->t('menu.title'),
            'user' => $user,
            'card' => $card,
            'items' => $items,
            'byCourse' => $byCourse,
            'notOnCard' => $this->menu->availableProducts($user->id),
            'hasProducts' => $this->menu->countActiveProducts($user->id) > 0,
            'pageStyles' => ['menu.css'],
            'pageScripts' => ['menu.js'],
        ]);

        return Response::html($html);
    }

    public function action(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/menu')) !== null) {
            return $csrfError;
        }

        $t = fn (string $key, array $params = []): string => $this->app->i18n->t($key, $params);
        $back = function (string $type, string $message) use ($request): Response {
            $this->app->session->flash($type, $message);

            return Response::redirect($request->url('/app/menu'));
        };
        $text = static fn (string $field, int $max): string => mb_substr(trim((string) $request->post($field, '')), 0, $max);
        $id = static function (string $field) use ($request): int {
            $value = (string) $request->post($field, '');

            return ctype_digit($value) ? (int) $value : 0;
        };

        switch ((string) $request->post('action', '')) {
            case 'settings':
                $title = $text('title', 120);
                if ($title === '') {
                    return $back('error', $t('menu.err_title'));
                }
                $this->menu->saveCard($user->id, $title, $text('subtitle', 200));

                return $back('success', $t('menu.ok_settings'));

            case 'take_over':
                $added = $this->menu->takeOverAll($user->id);
                if ($added === 0) {
                    return $back('success', $t('menu.ok_all_present'));
                }

                return $back('success', $added === 1 ? $t('menu.ok_taken_one') : $t('menu.ok_taken_many', ['n' => $added]));

            case 'add_product':
                $result = $this->menu->addFromProduct($user->id, $id('product_id'));
                if ($result === 'not_found') {
                    return $back('error', $t('menu.err_choose_product'));
                }
                if ($result === 'duplicate') {
                    return $back('error', $t('menu.err_duplicate'));
                }

                return $back('success', $t('menu.ok_added'));

            case 'add_custom':
            case 'update':
                $name = $text('name', 160);
                $price = MenuRepository::parsePrice((string) $request->post('price', ''));
                $course = (string) $request->post('course', '');
                if ($name === '') {
                    return $back('error', $t('menu.err_name'));
                }
                if ($price === null) {
                    return $back('error', $t('menu.err_price'));
                }
                if (!in_array($course, MenuRepository::COURSES, true)) {
                    return $back('error', $t('menu.err_course'));
                }
                $data = ['name' => $name, 'description' => $text('description', 300), 'price' => $price, 'course' => $course];

                if ((string) $request->post('action', '') === 'add_custom') {
                    $this->menu->addCustom($user->id, $data);

                    return $back('success', $t('menu.ok_custom'));
                }
                if (!$this->menu->updateItem($id('item_id'), $user->id, $data)) {
                    return $back('error', $t('menu.err_not_on_card'));
                }

                return $back('success', $t('menu.ok_updated'));

            case 'move_up':
            case 'move_down':
                $up = (string) $request->post('action', '') === 'move_up';
                $result = $this->menu->move($id('item_id'), $user->id, $up ? 'up' : 'down');
                if ($result === 'not_found') {
                    return $back('error', $t('menu.err_not_on_card'));
                }
                if ($result === 'edge') {
                    return $back('success', $t($up ? 'menu.ok_already_top' : 'menu.ok_already_bottom'));
                }

                return $back('success', $t('menu.ok_moved'));

            case 'delete':
                if (!$this->menu->deleteItem($id('item_id'), $user->id)) {
                    return $back('error', $t('menu.err_not_on_card'));
                }

                return $back('success', $t('menu.ok_deleted'));
        }

        return $back('error', $t('menu.err_unknown'));
    }
}
