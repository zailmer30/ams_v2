<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignUserRolesRequest;
use App\Http\Requests\IndexUsersRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private UserManager $users) {}

    public function index(IndexUsersRequest $request): Response
    {
        $filters = $request->filters();

        $users = $request
            ->constrain(User::query()->with('roles:id,name,is_system'))
            ->orderBy('name')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (User $user): array => $this->userPayload($user));

        return Inertia::render('users/index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => $this->roleOptions(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('users/create', [
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->users->create(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $this->integerList($request->validated('roles', [])),
        );

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'User created.');
    }

    public function edit(Request $request, User $user): Response
    {
        $this->authorize('update', $user);

        $user->load('roles:id,name,is_system');
        $actor = $request->user();

        return Inertia::render('users/edit', [
            'account' => $this->userPayload($user),
            'roles' => $this->roleOptions(),
            'locksSuperAdminRole' => $user->isLastActiveSuperAdmin(),
            'isSelf' => $actor instanceof User && $actor->is($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $password = $request->input('password');

        $this->users->update(
            $user,
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            is_string($password) ? $password : null,
        );

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'User saved.');
    }

    public function updateRoles(AssignUserRolesRequest $request, User $user): RedirectResponse
    {
        $this->users->syncRoles(
            $user,
            $this->integerList($request->validated('roles', [])),
        );

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Roles updated.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $this->users->deactivate($user, $actor);

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'User deactivated.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $this->users->reactivate($user, $actor);

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'User reactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        $assigned = [];

        foreach ($user->roles as $role) {
            if (! $role instanceof Role) {
                continue;
            }

            $assigned[] = [
                'id' => $role->id,
                'name' => $role->name,
                'system' => (bool) $role->is_system,
            ];
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'deactivated_at' => $user->deactivated_at?->toIso8601String(),
            'roles' => $assigned,
        ];
    }

    /**
     * @return list<array{id: int|string, name: string, key: string, system: bool, description: string|null}>
     */
    private function roleOptions(): array
    {
        $options = [];

        foreach (Role::query()->orderByDesc('is_system')->orderBy('name')->get() as $role) {
            $options[] = [
                'id' => $role->id,
                'name' => $role->name,
                'key' => $role->key,
                'system' => $role->is_system,
                'description' => $role->description,
            ];
        }

        return $options;
    }

    /**
     * @return list<int>
     */
    private function integerList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $ids = [];

        foreach ($values as $value) {
            if (is_int($value)) {
                $ids[] = $value;
            } elseif (is_string($value) && ctype_digit($value)) {
                $ids[] = (int) $value;
            }
        }

        return $ids;
    }
}
