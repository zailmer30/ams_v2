<?php

namespace App\Authorization;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalog
{
    /**
     * Column order for the roles grid. Actions not listed here are appended.
     *
     * @var list<string>
     */
    private const ACTION_ORDER = [
        'view',
        'create',
        'edit',
        'delete',
        'submit',
        'approve',
        'return',
        'release',
        'export',
        'print',
        'manage',
        'serve',
        'issue',
    ];

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::modules() as $module) {
            foreach ($module['actions'] as $action) {
                $names[] = $module['key'].'.'.$action;
            }
        }

        return $names;
    }

    /**
     * @return list<array{key: string, label: string, actions: list<string>}>
     */
    public static function modules(): array
    {
        $modules = [];

        foreach (config('permissions.modules', []) as $key => $definition) {
            $modules[] = [
                'key' => (string) $key,
                'label' => (string) ($definition['label'] ?? $key),
                'actions' => array_values($definition['actions'] ?? []),
            ];
        }

        return $modules;
    }

    /**
     * @return list<string>
     */
    public static function actions(): array
    {
        $present = [];

        foreach (self::modules() as $module) {
            foreach ($module['actions'] as $action) {
                $present[$action] = true;
            }
        }

        $ordered = [];

        foreach (self::ACTION_ORDER as $action) {
            if (isset($present[$action])) {
                $ordered[] = $action;
                unset($present[$action]);
            }
        }

        foreach (array_keys($present) as $action) {
            $ordered[] = $action;
        }

        return $ordered;
    }

    public static function sync(): void
    {
        $names = self::names();

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Permission::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', $names)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
