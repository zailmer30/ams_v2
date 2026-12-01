import assert from 'node:assert/strict';
import { can } from '../../resources/js/lib/can.ts';
import {
    navigation,
    visibleNavigation,
} from '../../resources/js/lib/navigation.ts';

const allow = (permissions: readonly string[]) => (permission: string) =>
    can(permissions, permission);

function titles(permissions: readonly string[]): string[] {
    return visibleNavigation(navigation, allow(permissions)).flatMap((group) =>
        group.items.map((item) => item.title),
    );
}

assert.equal(can(['intakes.view', 'intakes.export'], 'intakes.export'), true);
assert.equal(can(['intakes.view'], 'intakes.export'), false);
assert.equal(can(['intakes'], 'intakes.view'), false);
assert.equal(can([], 'dashboard.view'), false);
assert.equal(can(['Social Welfare Officer'], 'dashboard.view'), false);
assert.equal(can(['dashboard.view'], 'Super Admin'), false);

assert.deepEqual(visibleNavigation(navigation, allow([])), []);
assert.deepEqual(titles(['dashboard.view']), ['Dashboard']);
assert.deepEqual(titles(['queue.serve']), ['Counter']);
assert.deepEqual(titles(['queue.view']), ['Counter', 'Queue display']);

for (const permission of [
    'queue_services.manage',
    'counters.manage',
    'queue_media.manage',
    'devices.manage',
]) {
    assert.deepEqual(titles([permission]), ['Services']);
}

assert.deepEqual(titles(['settings.manage']), ['Settings']);
assert.equal(titles(['settings.view']).includes('Settings'), false);
assert.deepEqual(titles(['users.view', 'roles.view', 'audit.view']), [
    'Users',
    'Roles & Permissions',
    'Audit log',
]);

const reportsOnly = visibleNavigation(navigation, allow(['reports.view']));

assert.deepEqual(
    reportsOnly.map((group) => group.label),
    ['Workspace'],
);
assert.equal(
    reportsOnly.some((group) => group.label === 'Records'),
    false,
);
