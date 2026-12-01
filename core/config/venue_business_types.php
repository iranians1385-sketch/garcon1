<?php

return [
    'option_key' => 'venue_business_type',
    'menu_v2_option_key' => 'menu_management_v2',

    /*
     | Owner menu UX modes (resolved at runtime from type + data shape):
     | - cafe / restaurant / cafe_restaurant → simple (hidden default counter) when eligible,
     |   otherwise legacy (flat multi-root menus stay untouched)
     | - food_court → counters UI (پیشخوان)
     | - unclassified → legacy (production-safe; order split unchanged)
     |
     | Only split_orders_by_counter changes checkout behavior.
     */
    'types' => [
        'cafe' => [
            'label' => 'کافه',
            'label_en' => 'Cafe',
            'split_orders_by_counter' => false,
        ],
        'restaurant' => [
            'label' => 'رستوران',
            'label_en' => 'Restaurant',
            'split_orders_by_counter' => false,
        ],
        'cafe_restaurant' => [
            'label' => 'کافه و رستوران',
            'label_en' => 'Cafe & Restaurant',
            'split_orders_by_counter' => false,
        ],
        'food_court' => [
            'label' => 'فودکورت',
            'label_en' => 'Food Court',
            'split_orders_by_counter' => true,
        ],
    ],

    'default_for_new_venues' => 'cafe',
];
