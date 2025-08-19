<?php
return [
    'RequestAcl' => [
        'pages' => [
            // NEW: allow the actual Pages::home action (your "/" dashboard)
            'home' => ['public','admin','guardian','participant','supportworker'],

            // Keep display-based views too (legacy/links still using /pages/display/...)
            'display' => [
                'home'                => ['public','admin','guardian','participant','supportworker'],
                'home_admins'         => ['admin'],
                'home_guardians'      => ['guardian'],
                'home_participants'   => ['participant'],
                'home_supportworkers' => ['supportworker'],
            ],
        ],

        'accounts' => [
            'login'          => ['public'],
            'logout'         => ['public','admin','guardian','participant','supportworker'],
            'forgotpassword' => ['public'],

            'index'        => ['admin'],
            'add'          => ['admin'],
            'edit'         => ['admin'],
            'delete'       => ['admin'],
            'toggleactive' => ['admin'],
            'view'         => ['admin'],
        ],

        // Menus → allowed roles (unchanged)
        'photos' => [
            'index' => ['admin','participant'],
        ],
        'ndisgoals' => [
            'index' => ['admin', 'supportworker'],
            'add' => ['admin', 'supportworker'],
            'edit' => ['admin', 'supportworker'],
            'delete' => ['admin', 'supportworker'],
            'toggleactive' => ['admin', 'supportworker'],
            'view' => ['admin', 'supportworker'],
        ],
        'participantsupportworkers' => [
            'index' => ['admin'],
        ],
        'participants' => [
            'index' => ['admin','guardian','supportworker'],
        ],
        'messages' => [
            'index' => ['guardian'],
        ],
        'activities' => [
            'index' => ['participant','supportworker'],
        ],
        'progressupdates' => [
            'index' => ['participant','supportworker'],
        ],
        'rewards' => [
            'index' => ['participant'],
        ],
        'milestones' => [
            'index' => ['supportworker'],
        ],
    ],
];
