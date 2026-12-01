<?php

namespace App\Http\Controllers;

use App\Authorization\PermissionCatalog;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Services\RoleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(private RoleManager $roles) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount(['users as user_count' => fn ($query) => $query->whereNull('deactivated_at')])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $selected = $roles->firstWhere('id', $request->integer('role')) ?? $roles->first();

        return Inertia::render('roles/index', [
            'roles' => $roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'key' => $role->key,
                'name' => $role->name,
                'description' => $role->description,
                'user_count' => is_numeric($role->user_count) ? (int) $role->user_count : 0,
                'system' => $role->is_system,
            ])->values(),
            'selectedRoleId' => $selected?->id,
            'modules' => PermissionCatalog::modules(),
            'actions' => PermissionCatalog::actions(),
            'granted' => $this->granted($selected),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create(
            $request->string('name')->toString(),
            $this->nullableString($request->input('description')),
            $this->stringList($request->validated('permissions', [])),
        );

        return redirect()
            ->route('roles.index', ['role' => $role->id])
            ->with('success', 'Role created.');
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update(
            $role,
            $request->string('name')->toString(),
            $this->nullableString($request->input('description')),
            $this->stringList($request->validated('permissions', [])),
        );

        return redirect()
            ->route('roles.index', ['role' => $role->id])
            ->with('success', 'Role saved.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        $this->roles->delete($role);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role deleted.');
    }

    /**
     * @return list<string>
     */
    private function granted(?Role $role): array
    {
        if ($role === null) {
            return [];
        }

        if ($role->is_system) {
            return PermissionCatalog::names();
        }

        return $this->stringList($role->permissions->pluck('name'));
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $values): array
    {
        if (! is_array($values) && ! $values instanceof \Traversable) {
            return [];
        }

        $names = [];

        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $names[] = $value;
            }
        }

        return $names;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
