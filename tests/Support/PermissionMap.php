<?php

/**
 * Source of truth for PermissionMatrixTest.
 *
 * This list must match Backend’s final seeder exactly. Adding a permission
 * without a routes[] entry must fail the completeness test. Do not check
 * role names here — only {module}.{action} permissions.
 *
 * Do not add users.manage, roles.manage, queue.call, or queue.manage.
 *
 * Paths and route names below are the intended v2 contract, not the old
 * Filament app. Device-facing TV/kiosk endpoints are not listed; they use
 * device tokens, not user permissions.
 */

return [
    'permissions' => [
        'dashboard.view',
        'users.view',
        'users.create',
        'users.edit',
        'users.delete',
        'roles.view',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'intakes.view',
        'intakes.create',
        'intakes.edit',
        'intakes.delete',
        'intakes.submit',
        'intakes.approve',
        'intakes.return',
        'intakes.release',
        'intakes.export',
        'fund_sources.view',
        'fund_sources.manage',
        'assistances.view',
        'assistances.manage',
        'payees.view',
        'payees.manage',
        'municipalities.view',
        'municipalities.manage',
        'reports.view',
        'reports.print',
        'queue.view',
        'queue.serve',
        'queue.issue',
        'queue_services.manage',
        'counters.manage',
        'devices.manage',
        'queue_media.manage',
        'settings.manage',
        'audit.view',
    ],

    /*
     * Each mapping is one HTTP call used for the generated allow + deny pair.
     * "permission" must be a value from "permissions" above.
     */
    'routes' => [
        [
            'permission' => 'dashboard.view',
            'method' => 'GET',
            'uri' => '/dashboard',
            'route' => 'dashboard',
        ],
        [
            'permission' => 'users.view',
            'method' => 'GET',
            'uri' => '/users',
            'route' => 'users.index',
        ],
        [
            'permission' => 'users.view',
            'method' => 'GET',
            'uri' => '/users/{user}',
            'route' => 'users.show',
            'needs' => 'user',
        ],
        [
            'permission' => 'users.create',
            'method' => 'GET',
            'uri' => '/users/create',
            'route' => 'users.create',
        ],
        [
            'permission' => 'users.create',
            'method' => 'POST',
            'uri' => '/users',
            'route' => 'users.store',
            'needs' => 'user-payload',
        ],
        [
            'permission' => 'users.edit',
            'method' => 'GET',
            'uri' => '/users/{user}/edit',
            'route' => 'users.edit',
            'needs' => 'user',
        ],
        [
            'permission' => 'users.edit',
            'method' => 'PUT',
            'uri' => '/users/{user}',
            'route' => 'users.update',
            'needs' => 'user',
        ],
        [
            'permission' => 'users.delete',
            'method' => 'POST',
            'uri' => '/users/{user}/deactivate',
            'route' => 'users.deactivate',
            'needs' => 'user',
        ],
        [
            'permission' => 'roles.view',
            'method' => 'GET',
            'uri' => '/roles',
            'route' => 'roles.index',
        ],
        [
            'permission' => 'roles.create',
            'method' => 'POST',
            'uri' => '/roles',
            'route' => 'roles.store',
            'needs' => 'role-payload',
        ],
        [
            'permission' => 'roles.edit',
            'method' => 'PUT',
            'uri' => '/roles/{role}',
            'route' => 'roles.update',
            'needs' => 'role',
        ],
        [
            'permission' => 'roles.delete',
            'method' => 'DELETE',
            'uri' => '/roles/{role}',
            'route' => 'roles.destroy',
            'needs' => 'role',
        ],
        [
            'permission' => 'intakes.view',
            'method' => 'GET',
            'uri' => '/intakes',
            'route' => 'intakes.index',
        ],
        [
            'permission' => 'intakes.view',
            'method' => 'GET',
            'uri' => '/intakes/{intake}',
            'route' => 'intakes.show',
            'needs' => 'intake',
        ],
        [
            'permission' => 'intakes.create',
            'method' => 'GET',
            'uri' => '/intakes/create',
            'route' => 'intakes.create',
        ],
        [
            'permission' => 'intakes.create',
            'method' => 'POST',
            'uri' => '/intakes',
            'route' => 'intakes.store',
            'needs' => 'intake-payload',
        ],
        [
            'permission' => 'intakes.edit',
            'method' => 'GET',
            'uri' => '/intakes/{intake}/edit',
            'route' => 'intakes.edit',
            'needs' => 'draft-intake',
        ],
        [
            'permission' => 'intakes.edit',
            'method' => 'PUT',
            'uri' => '/intakes/{intake}',
            'route' => 'intakes.update',
            'needs' => 'draft-intake',
        ],
        [
            'permission' => 'intakes.delete',
            'method' => 'DELETE',
            'uri' => '/intakes/{intake}',
            'route' => 'intakes.destroy',
            'needs' => 'draft-intake',
        ],
        [
            'permission' => 'intakes.submit',
            'method' => 'POST',
            'uri' => '/intakes/{intake}/submit',
            'route' => 'intakes.submit',
            'needs' => 'draft-intake',
        ],
        [
            'permission' => 'intakes.approve',
            'method' => 'POST',
            'uri' => '/intakes/{intake}/approve',
            'route' => 'intakes.approve',
            'needs' => 'for-review-intake',
        ],
        [
            'permission' => 'intakes.return',
            'method' => 'POST',
            'uri' => '/intakes/{intake}/return',
            'route' => 'intakes.return',
            'needs' => 'returnable-intake',
            'payload' => ['remark' => 'Incomplete supporting documents.'],
        ],
        [
            'permission' => 'intakes.release',
            'method' => 'POST',
            'uri' => '/intakes/{intake}/release',
            'route' => 'intakes.release',
            'needs' => 'approved-intake',
        ],
        [
            'permission' => 'intakes.export',
            'method' => 'POST',
            'uri' => '/intakes/export',
            'route' => 'intakes.export',
        ],
        [
            'permission' => 'fund_sources.view',
            'method' => 'GET',
            'uri' => '/fund-sources',
            'route' => 'fund-sources.index',
        ],
        [
            'permission' => 'fund_sources.manage',
            'method' => 'POST',
            'uri' => '/fund-sources',
            'route' => 'fund-sources.store',
            'needs' => 'fund-source-payload',
        ],
        [
            'permission' => 'assistances.view',
            'method' => 'GET',
            'uri' => '/assistances',
            'route' => 'assistances.index',
        ],
        [
            'permission' => 'assistances.manage',
            'method' => 'POST',
            'uri' => '/assistances',
            'route' => 'assistances.store',
            'needs' => 'assistance-payload',
        ],
        [
            'permission' => 'payees.view',
            'method' => 'GET',
            'uri' => '/payees',
            'route' => 'payees.index',
        ],
        [
            'permission' => 'payees.manage',
            'method' => 'POST',
            'uri' => '/payees',
            'route' => 'payees.store',
            'needs' => 'payee-payload',
        ],
        [
            'permission' => 'municipalities.view',
            'method' => 'GET',
            'uri' => '/municipalities',
            'route' => 'municipalities.index',
        ],
        [
            'permission' => 'municipalities.manage',
            'method' => 'POST',
            'uri' => '/municipalities',
            'route' => 'municipalities.store',
            'needs' => 'municipality-payload',
        ],
        [
            'permission' => 'reports.view',
            'method' => 'GET',
            'uri' => '/intakes/{intake}/reports/intake',
            'route' => 'intakes.reports.intake',
            'needs' => 'intake',
        ],
        [
            'permission' => 'reports.print',
            'method' => 'GET',
            'uri' => '/intakes/{intake}/reports/intake/print',
            'route' => 'intakes.reports.intake.print',
            'needs' => 'intake',
        ],
        [
            'permission' => 'reports.print',
            'method' => 'POST',
            'uri' => '/intakes/{intake}/reports/generate',
            'route' => 'intakes.reports.generate',
            'needs' => 'intake',
        ],
        [
            'permission' => 'queue.view',
            'method' => 'GET',
            'uri' => '/queue',
            'route' => 'queue.index',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/tickets/{ticket}/call',
            'route' => 'queue.tickets.call',
            'needs' => 'waiting-ticket',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/tickets/{ticket}/recall',
            'route' => 'queue.tickets.recall',
            'needs' => 'called-ticket',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/tickets/{ticket}/skip',
            'route' => 'queue.tickets.skip',
            'needs' => 'waiting-ticket',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/tickets/{ticket}/complete',
            'route' => 'queue.tickets.complete',
            'needs' => 'called-ticket',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/tickets/{ticket}/transfer',
            'route' => 'queue.tickets.transfer',
            'needs' => 'waiting-ticket',
        ],
        [
            'permission' => 'queue.serve',
            'method' => 'POST',
            'uri' => '/queue/counters/{counter}/pause',
            'route' => 'queue.counters.pause',
            'needs' => 'counter',
        ],
        [
            'permission' => 'queue.issue',
            'method' => 'POST',
            'uri' => '/queue/tickets',
            'route' => 'queue.tickets.store',
            'needs' => 'queue-issue-payload',
        ],
        [
            'permission' => 'queue_services.manage',
            'method' => 'GET',
            'uri' => '/queue/services',
            'route' => 'queue.services.index',
        ],
        [
            'permission' => 'counters.manage',
            'method' => 'GET',
            'uri' => '/counters',
            'route' => 'counters.index',
        ],
        [
            'permission' => 'devices.manage',
            'method' => 'GET',
            'uri' => '/devices',
            'route' => 'devices.index',
        ],
        [
            'permission' => 'queue_media.manage',
            'method' => 'GET',
            'uri' => '/queue-media',
            'route' => 'queue-media.index',
        ],
        [
            'permission' => 'queue_media.manage',
            'method' => 'GET',
            'uri' => '/devices/settings/announcements',
            'route' => 'devices.settings.announcements',
        ],
        [
            'permission' => 'settings.manage',
            'method' => 'GET',
            'uri' => '/settings',
            'route' => 'settings.edit',
        ],
        [
            'permission' => 'audit.view',
            'method' => 'GET',
            'uri' => '/audit-logs',
            'route' => 'audit-logs.index',
        ],
    ],

    /*
     * Old AMS unauthenticated report paths (routes/web.php). Every one of
     * these must require a login plus reports.view or reports.print in v2.
     */
    'legacy_report_paths' => [
        '/intake',
        '/guarantee',
        '/certificate',
        '/cash',
        '/obr',
        '/composite',
    ],
];
