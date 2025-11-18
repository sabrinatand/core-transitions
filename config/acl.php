<?php
return [
    'RequestAcl' => [
        'pages' => [
            // NEW: allow the actual Pages::home action (your "/" dashboard)
            'home' => ['public','admin','guardian','participant','supportworker'],
            'recentupdates' => ['guardian'],
            // Keep display-based views too (legacy/links still using /pages/display/...)
            'display' => [
                'home'                => ['public','admin','guardian','participant','supportworker'],
                'home_admins'         => ['admin'],
                'home_guardians'      => ['guardian'],
                'home_participants'   => ['participant'],
                'home_supportworkers' => ['supportworker'],
                'recent_updates'      => ['guardian'],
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
            'view'         => ['admin','supportworker'],
        ],

        // Menus → allowed roles (unchanged)
//        'photos' => [
//            'index' => ['admin','participant'],
//        ],
        'ndisgoals' => [
            'index' => ['admin','supportworker'],
            'add' => ['admin'],
            'edit' => ['admin'],
            'delete' => ['admin'],
            'toggleactive' => ['admin', 'supportworker'],
            'toggleDashboard' => ['admin','supportworker'],
            'view' => ['admin', 'supportworker','participant','guardian'],
            'archived' => ['admin', ],
            'archive'    => ['admin'],
            'unarchive'  => ['admin'],
            'complete'  => ['admin', 'supportworker'],
        ],
        'participantsupportworkers' => [
            'index' => ['admin'],
            'add' => ['admin'],
            'edit' => ['admin'],
            'delete' => ['admin'],
            'toggleactive' => ['admin'],
            'view' => ['admin', 'supportworker'],
            // Allow the AJAX endpoints to roles that can use add/edit
            'supportworkeroptions' => ['admin'],
            'participantoptions'   => ['admin'],

            // allow quick-connect & search from participant modal
            'addlink' => ['admin'],
            'unlink'  => ['admin'],

            'typeaheadsupportworkers'      => ['admin'],
            'typeahead-support-workers'    => ['admin'],
        ],



        'participants' => [
            'index' => ['admin','supportworker','guardian'],
            'add' => ['admin'],
            'edit' => ['admin'],
            'delete' => ['admin'],
            'toggleactive' => ['admin'],
            'view' => ['admin','guardian','supportworker'],
        ],
        'supportworkers' => [
            'index' => ['admin','supportworker'],
            'add' => ['admin','supportworker'],
            'edit' => ['admin','supportworker'],
            'delete' => ['admin','supportworker'],
            'toggleactive' => ['admin','supportworker'],
            'view' => ['admin','supportworker'],
        ],
//        'guardians' => [
//            'index' => ['admin','supportworker'],
//            'add' => ['admin','supportworker'],
//            'edit' => ['admin','supportworker'],
//            'delete' => ['admin','supportworker'],
//            'toggleactive' => ['admin','supportworker'],
//            'view' => ['admin','supportworker'],
//            'dashboard' => ['admin','supportworker'],
//        ],
        'guardiansparticipants' => [
            'index' => ['admin'],
            'add' => ['admin'],
            'edit' => ['admin'],
            'delete' => ['admin'],
            'toggleactive' => ['admin'],
            'view' => ['admin','supportworker'],

            // allow quick-connect & search from participant modal
            'addlink' => ['admin','supportworker'],
            'unlink'  => ['admin','supportworker'],

            // typeaheads used by the modal + index
            'typeaheadparticipants' => ['admin','supportworker'],
            'typeaheadguardians'    => ['admin','supportworker'],
        ],

//        'messages' => [
//            'index' => ['admin'.'supportworker', 'guardian'],
//            'add' => ['admin'.'supportworker', 'guardian'],
//            'edit' => ['admin'.'supportworker', 'guardian'],
//            'delete' => ['admin'.'supportworker', 'guardian'],
//            'toggleactive' => ['admin'.'supportworker', 'guardian'],
//            'view' => ['admin'.'supportworker', 'guardian'],
//
//        ],
        'activities' => [
            'index' => ['admin','supportworker','guardian','participant'],
            'add' => ['admin','supportworker'],
            'edit' => ['admin','supportworker'],
            'delete' => ['admin','supportworker'],
            'toggleactive' => ['admin','supportworker'],
            'view' => ['admin','supportworker','guardian','participant'],
//            'calendar' => ['supportworker'],
            'updatestatus' => ['admin','supportworker'],
            'listforgoal' => ['admin','supportworker','guardian','participant'],
            'complete'     => ['admin','supportworker'],
            'completecheck'=> ['admin','supportworker'],
            'addshiftnote'=> ['admin','supportworker'],
            'addShiftNote' => ['admin','supportworker'],
            'viewshiftnote' => ['admin','supportworker','guardian'],
        ],
        'progressupdates' => [
            'index' => ['admin','supportworker','guardian','participant'],
            'add' => ['admin','supportworker'],
            'edit' => ['admin','supportworker'],
            'delete' => ['admin','supportworker'],
            'toggleactive' => ['admin'],
            'view' => ['admin','supportworker','guardian','participant'],
        ],
//        'rewards' => [
//            'index' => ['participant'],
//        ],
//        'milestones' => [
//            'index' => ['admin','supportworker'],
//            'add' => ['admin','supportworker'],
//            'edit' => ['admin','supportworker'],
//            'delete' => ['admin','supportworker'],
//            'toggleactive' => ['admin','supportworker'],
//            'view' => ['admin','supportworker','guardian','participant'],
//        ],

        'newsevents' => [
            // Public/read pages
            'index' => ['public','admin','guardian','participant','supportworker'],
            'view'  => ['public','admin','guardian','participant','supportworker'],

            // Admin-only management UI
            'manage' => ['admin'],
            'add'    => ['admin'],
            'edit'   => ['admin'],
            'delete' => ['admin'],
        ],
        'contentblocks' => [
            // UI pages
            'index'   => ['admin'],      // list & manage blocks
            'edit'    => ['admin'],
            'restore' => ['admin'],


            'upload'  => ['admin'],
        ],
    ],
];
