<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class RoleManager
{
    public function __construct(
        private AuditLogger $audit,
        private PermissionRegistrar $permissions,
    ) {}

    /**
     * @param  list<string>  $permissionNames
     */
    public function create(string $name, ?string $description, array $permissionNames): Role
    {
        $role = DB::transaction(function () use ($name, $description, $permissionNames): Role {
            $role = new Role;
            $role->name = $name;
            $role->guard_name = 'web';
            $role->key = $this->uniqueKey(Str::slug($name));
            $role->description = $description;
            $role->is_system = false;
            $role->save();

            $permissions = $this->sorted($permissionNames);
            $role->syncPermissions($permissions);

            $this->audit->log('role.created', $role, null, [
                'name' => $role->name,
                'key' => $role->key,
                'description' => $role->description,
                'permissions' => $permissions,
            ]);

            return $role;
        });

        $this->permissions->forgetCachedPermissions();

        return $role;
    }

    /**
     * @param  list<string>  $permissionNames
     */
    public function update(Role $role, string $name, ?string $description, array $permissionNames): Role
    {
        $role = DB::transaction(function () use ($role, $name, $description, $permissionNames): Role {
            $this->guardSystemRole($role, 'The Super Admin role cannot be edited.');

            $beforeName = $role->name;
            $beforeDescription = $role->description;
            $beforePermissions = $this->sorted($role->permissions->pluck('name'));
            $afterPermissions = $this->sorted($permissionNames);

            $role->name = $name;
            $role->description = $description;
            $role->save();

            if ($beforePermissions !== $afterPermissions) {
                $role->syncPermissions($afterPermissions);

                $this->audit->log('role.permissions_updated', $role, [
                    'permissions' => $beforePermissions,
                ], [
                    'permissions' => $afterPermissions,
                ]);
            }

            if ($beforeName !== $role->name) {
                $this->audit->log('role.renamed', $role, [
                    'name' => $beforeName,
                ], [
                    'name' => $role->name,
                ]);
            }

            if ($beforeDescription !== $role->description) {
                $this->audit->log('role.updated', $role, [
                    'description' => $beforeDescription,
                ], [
                    'description' => $role->description,
                ]);
            }

            return $role->refresh();
        });

        $this->permissions->forgetCachedPermissions();

        return $role;
    }

    public function delete(Role $role): void
    {
        DB::transaction(function () use ($role): void {
            $this->guardSystemRole($role, 'The Super Admin role cannot be deleted.');

            $this->audit->log('role.deleted', $role, [
                'name' => $role->name,
                'key' => $role->key,
                'description' => $role->description,
                'permissions' => $this->sorted($role->permissions->pluck('name')),
            ], null);

            $role->delete();
        });

        $this->permissions->forgetCachedPermissions();
    }

    private function guardSystemRole(Role $role, string $message): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => $message,
            ]);
        }
    }

    private function uniqueKey(string $base): string
    {
        $base = $base !== '' ? $base : 'role';
        $key = $base;
        $suffix = 2;

        while (Role::query()->where('key', $key)->exists()) {
            $key = $base.'-'.$suffix;
            $suffix++;
        }

        return $key;
    }

    /**
     * @param  iterable<mixed>  $permissions
     * @return list<string>
     */
    private function sorted(iterable $permissions): array
    {
        $names = [];

        foreach ($permissions as $permission) {
            if (is_string($permission) && $permission !== '') {
                $names[$permission] = $permission;
            }
        }

        $names = array_values($names);
        sort($names);

        return $names;
    }
}
