<?php

declare(strict_types=1);

/*
 * Configuratie voor de interactieve rondleiding (Driver.js).
 * Gelezen door App\Services\OnboardingTourService en afgespeeld door
 * public/assets/js/onboarding-tour.js.
 *
 * Elk onderdeel is een scherm, herkend aan 'path' of 'path_pattern'.
 * Onderdelen met 'record_link' hebben geen vaste URL: de engine opent de eerste
 * link die met die selector overeenkomt op de vorige pagina, en slaat over als
 * er nog geen records zijn.
 *
 * Teksten staan als vertaalsleutels in lang/nl.php en lang/fr.php.
 * De afsluitzin ('closing_text_key') wordt server-side achteraan de laatste
 * stap van de gekozen tour geplakt.
 */

$anchor = static fn (string $anchor, string $titleKey, string $textKey, string $side): array => [
    'anchor' => $anchor,
    'title_key' => $titleKey,
    'text_key' => $textKey,
    'side' => $side,
];

return [
    'auto_advance_ms' => 8000,

    'closing_text_key' => 'tour.closing_text',

    'welcome' => [
        'merchant' => [
            'title_key' => 'tour.welcome.title',
            'text_key' => 'tour.welcome.text',
            'button_label_key' => 'tour.welcome.shortcut',
            'button_path' => '/app/orders/new',
        ],
    ],

    'tours' => [
        'merchant' => [
            [
                'key' => 'dashboard',
                'label_key' => 'nav.dashboard',
                'path' => '/app',
                'steps' => [
                    $anchor('dash-nav', 'tour.step.dash_nav.title', 'tour.step.dash_nav.text', 'bottom'),
                    $anchor('dash-more', 'tour.step.dash_more.title', 'tour.step.dash_more.text', 'bottom'),
                    $anchor('dash-actions', 'tour.step.dash_actions.title', 'tour.step.dash_actions.text', 'bottom'),
                    $anchor('dash-kpis', 'tour.step.dash_kpis.title', 'tour.step.dash_kpis.text', 'bottom'),
                    $anchor('dash-backup', 'tour.step.dash_backup.title', 'tour.step.dash_backup.text', 'top'),
                    $anchor('dash-upcoming', 'tour.step.dash_upcoming.title', 'tour.step.dash_upcoming.text', 'top'),
                    $anchor('dash-recent', 'tour.step.dash_recent.title', 'tour.step.dash_recent.text', 'top'),
                ],
            ],
            [
                'key' => 'orders',
                'label_key' => 'nav.orders',
                'path' => '/app/orders',
                'steps' => [
                    $anchor('orders-new', 'tour.step.orders_new.title', 'tour.step.orders_new.text', 'bottom'),
                    $anchor('orders-filters', 'tour.step.orders_filters.title', 'tour.step.orders_filters.text', 'bottom'),
                    $anchor('orders-table', 'tour.step.orders_table.title', 'tour.step.orders_table.text', 'top'),
                ],
            ],
            [
                'key' => 'order_edit',
                'label_key' => 'tour.part.order_edit',
                'path_pattern' => '#^/app/orders/\d+/edit$#',
                'record_link' => '[data-tour="order-edit-link"]',
                'steps' => [
                    $anchor('order-customer-picker', 'tour.step.order_picker.title', 'tour.step.order_picker.text', 'bottom'),
                    $anchor('order-pickup-fields', 'tour.step.order_pickup.title', 'tour.step.order_pickup.text', 'bottom'),
                    $anchor('order-items', 'tour.step.order_items.title', 'tour.step.order_items.text', 'top'),
                ],
            ],
            [
                'key' => 'customers',
                'label_key' => 'nav.customers',
                'path' => '/app/customers',
                'steps' => [
                    $anchor('customers-new', 'tour.step.customers_new.title', 'tour.step.customers_new.text', 'bottom'),
                    $anchor('customers-search', 'tour.step.customers_search.title', 'tour.step.customers_search.text', 'bottom'),
                    $anchor('customers-table', 'tour.step.customers_table.title', 'tour.step.customers_table.text', 'top'),
                ],
            ],
            [
                'key' => 'customer_show',
                'label_key' => 'tour.part.customer_show',
                'path_pattern' => '#^/app/customers/\d+$#',
                'record_link' => '[data-tour="customer-show-link"]',
                'steps' => [
                    $anchor('customer-stats', 'tour.step.customer_stats.title', 'tour.step.customer_stats.text', 'bottom'),
                    $anchor('customer-history', 'tour.step.customer_history.title', 'tour.step.customer_history.text', 'top'),
                ],
            ],
            [
                'key' => 'kitchen',
                'label_key' => 'nav.kitchen',
                'path' => '/app/kitchen',
                'steps' => [
                    $anchor('kitchen-filter', 'tour.step.kitchen_filter.title', 'tour.step.kitchen_filter.text', 'bottom'),
                    $anchor('kitchen-actions', 'tour.step.kitchen_actions.title', 'tour.step.kitchen_actions.text', 'bottom'),
                    $anchor('kitchen-list', 'tour.step.kitchen_list.title', 'tour.step.kitchen_list.text', 'top'),
                ],
            ],
            [
                'key' => 'products',
                'label_key' => 'nav.products',
                'path' => '/app/products',
                'steps' => [
                    $anchor('products-add', 'tour.step.products_add.title', 'tour.step.products_add.text', 'bottom'),
                    $anchor('products-table', 'tour.step.products_table.title', 'tour.step.products_table.text', 'top'),
                ],
            ],
            [
                'key' => 'settings',
                'label_key' => 'nav.settings',
                'path' => '/app/settings',
                'steps' => [
                    $anchor('settings-business', 'tour.step.settings_business.title', 'tour.step.settings_business.text', 'bottom'),
                    $anchor('settings-schedule', 'tour.step.settings_schedule.title', 'tour.step.settings_schedule.text', 'top'),
                ],
            ],
        ],
    ],
];
