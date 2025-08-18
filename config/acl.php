<?php
return [
    'RequestAcl' => [
        'pages' => [
            'display' => [
                'home'                => ['public','admin','guardian','participant','supportworker'],
                'home_admins'         => ['admin'],
                'home_guardians'      => ['guardian'],
                'home_participants'   => ['participant'],
                'home_supportworkers' => ['supportworker'],
            ],
        ],

        'accounts' => [
            // auth actions everyone must be able to reach
            'login'          => ['public'],
            'logout'         => ['public','admin','guardian','participant','supportworker'],
            'forgotpassword' => ['public'],

            // admin-only management
            'index'        => ['admin'],
            'add'          => ['admin'],
            'edit'         => ['admin'],
            'delete'       => ['admin'],
            'toggleactive' => ['admin'],
            'view'         => ['admin'],
        ],

        // Menus → allowed roles
        'photos' => [
            'index' => ['admin','participant'],
        ],
        'ndisgoals' => [
            'index' => ['admin','participant','supportworker'],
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
