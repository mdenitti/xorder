<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

/**
 * Interactieve 3D-kaasplank (Three.js, lokaal meegeleverd).
 */
final class CheeseBoardController extends BaseController
{
    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $t = fn (string $key): string => $this->app->i18n->t($key);
        $labels = [
            'statusIdle' => $t('cheese.status_idle'),
            'statusManual' => $t('cheese.status_manual'),
            'statusPaused' => $t('cheese.status_paused'),
            'idleOn' => $t('cheese.idle_on'),
            'idleOff' => $t('cheese.idle_off'),
            'toastHole' => $t('cheese.toast_hole'),
            'toastNoHole' => $t('cheese.toast_no_hole'),
            'subEmmentaler' => $t('cheese.sub_emmentaler'),
            'subMaasdammer' => $t('cheese.sub_maasdammer'),
            'subOld' => $t('cheese.sub_old'),
            'subBlue' => $t('cheese.sub_blue'),
            'subBrie' => $t('cheese.sub_brie'),
            'subEdam' => $t('cheese.sub_edam'),
        ];

        $html = $this->app->view->render('app/cheese-board', [
            'pageTitle' => $t('cheese.title'),
            'user' => $user,
            'labels' => $labels,
            'pageStyles' => ['cheese-board.css'],
            'pageScripts' => [['src' => 'cheese-board.js', 'module' => true]],
        ]);

        return Response::html($html);
    }
}
