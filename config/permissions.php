<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission catalog
    |--------------------------------------------------------------------------
    |
    | Every permission in the application is declared here as module => actions.
    | Permission names are "{module}.{action}". Add a module, or an action on
    | an existing module, and the seeder, the roles grid, and Super Admin stay
    | in sync. Do not register permissions anywhere else.
    |
    */

    'super_admin_role' => 'Super Admin',

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'modules' => [
        'dashboard' => [
            'label' => 'Dashboard',
            'actions' => ['view'],
        ],
        'intakes' => [
            'label' => 'General Intakes',
            'actions' => ['view', 'create', 'edit', 'delete', 'submit', 'approve', 'return', 'release', 'export'],
        ],
        'assistances' => [
            'label' => 'Assistances',
            'actions' => ['view', 'manage'],
        ],
        'payees' => [
            'label' => 'Payees',
            'actions' => ['view', 'manage'],
        ],
        'fund_sources' => [
            'label' => 'Fund Sources',
            'actions' => ['view', 'manage'],
        ],
        'municipalities' => [
            'label' => 'Municipalities',
            'actions' => ['view', 'manage'],
        ],
        'users' => [
            'label' => 'Users',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'roles' => [
            'label' => 'Roles',
            'actions' => ['view', 'create', 'edit', 'delete'],
        ],
        'settings' => [
            'label' => 'Settings',
            'actions' => ['manage'],
        ],
        'reports' => [
            'label' => 'Reports',
            'actions' => ['view', 'print'],
        ],
        'queue' => [
            'label' => 'Queue',
            'actions' => ['view', 'serve', 'issue'],
        ],
        'queue_services' => [
            'label' => 'Queue Services',
            'actions' => ['manage'],
        ],
        'counters' => [
            'label' => 'Counters',
            'actions' => ['manage'],
        ],
        'devices' => [
            'label' => 'Devices',
            'actions' => ['manage'],
        ],
        'queue_media' => [
            'label' => 'Queue Media',
            'actions' => ['manage'],
        ],
        'audit' => [
            'label' => 'Audit Log',
            'actions' => ['view'],
        ],
    ],

];
