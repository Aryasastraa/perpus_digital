<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Core\Database\SortRequest;
use App\Core\Http\Controllers\Controller;
use App\Core\Permission\Role;
use App\Models\User;
use App\Modules\User\Http\Requests\AssignRolesRequest;
use App\Modules\User\Http\Requests\StoreUserRequest;
use App\Modules\User\Http\Requests\UpdateUserRequest;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request): Response
    {
        // Capped so a crafted per_page cannot ask for every row at once.
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sort = SortRequest::fromRequest($request);

        $users = $this->users->paginate([
            'search' => $request->string('search')->toString() ?: null,
            'role' => $request->string('role')->toString() ?: null,
        ], $perPage, $sort);

        return Inertia::render('user/index', [
            'users' => UserResource::collection($users),
            'filters' => [
                ...$request->only('search', 'role'),
                'per_page' => $perPage,
                // Echoed back from the allowlist, not the raw input, so the
                // header only ever shows a sort that was actually applied.
                ...$sort->toFilters(UserService::SORTABLE),
            ],
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),

            // Flashed by `store()` for one request only: the password the
            // system picked, shown once so the admin can hand it over.
            'generated' => $request->session()->get('generated_password'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('user/create', [
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /*
         * ⚠️ Picked here rather than left to the service's fallback, because
         * the admin has to *see* it. The service used to generate one and drop
         * it, which left an account nobody could sign in to — there is no
         * reset-by-email to recover from that.
         *
         * No symbols: it is read out or typed from a chat message, and it only
         * has to survive until the first sign-in forces a change.
         */
        $generated = empty($data['password']) ? Str::password(12, symbols: false) : null;

        $user = $this->users->create(
            [...$data, 'password' => $generated ?? $data['password']],
            $request->user(),
        );

        return to_route('users.index')
            ->with('status', 'User created.')
            ->with('generated_password', $generated === null ? null : [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $generated,
            ]);
    }

    public function show(User $user): Response
    {
        return Inertia::render('user/show', [
            'user' => new UserResource($user->load('roles:id,name')),
        ]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('user/edit', [
            'user' => new UserResource($user->load('roles:id,name')),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated(), $request->user());

        return to_route('users.index')->with('status', 'User updated.');
    }

    /**
     * Roles are changed through their own endpoint, behind their own
     * permission — see the User module's abilities().
     */
    public function assignRoles(AssignRolesRequest $request, User $user): RedirectResponse
    {
        $this->users->assignRoles($user, $request->validated()['roles'], $request->user());

        return back()->with('status', 'Roles updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        // Deleting your own account would leave you signed in as a row that
        // no longer exists, and could remove the last super admin.
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $this->users->delete($user);

        return to_route('users.index')->with('status', 'User deleted.');
    }
}
