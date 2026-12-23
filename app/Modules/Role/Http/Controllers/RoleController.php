<?php

declare(strict_types=1);

namespace App\Modules\Role\Http\Controllers;

use App\Core\Database\SortRequest;
use App\Core\Http\Controllers\Controller;
use App\Core\Permission\Role;
use App\Modules\Role\Exceptions\RoleNotEditable;
use App\Modules\Role\Http\Requests\StoreRoleRequest;
use App\Modules\Role\Http\Requests\UpdateRoleRequest;
use App\Modules\Role\Http\Resources\RoleResource;
use App\Modules\Role\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sort = SortRequest::fromRequest($request);

        $roles = $this->roles->paginate([
            'search' => $request->string('search')->toString() ?: null,
        ], $perPage, $sort);

        return Inertia::render('role/index', [
            'roles' => RoleResource::collection($roles),
            'filters' => [
                ...$request->only('search'),
                'per_page' => $perPage,
                ...$sort->toFilters(RoleService::SORTABLE),
            ],
        ]);
    }

    /**
     * The role builder. The matrix of every module's permissions is what
     * makes a new role possible without a deploy.
     */
    public function create(): Response
    {
        return Inertia::render('role/create', [
            'matrix' => $this->roles->permissionMatrix(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        try {
            $this->roles->create($request->validated(), $request->user());
        } catch (RoleNotEditable $e) {
            throw $e->toValidationException();
        }

        return to_route('roles.index')->with('status', 'Role created.');
    }

    public function edit(Role $role): Response
    {
        return Inertia::render('role/edit', [
            'role' => new RoleResource($role->load('permissions:id,name')),
            'matrix' => $this->roles->permissionMatrix(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        try {
            $this->roles->update($role, $request->validated(), $request->user());
        } catch (RoleNotEditable $e) {
            throw $e->toValidationException();
        }

        return to_route('roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        try {
            $this->roles->delete($role);
        } catch (RoleNotEditable $e) {
            throw $e->toValidationException();
        }

        return to_route('roles.index')->with('status', 'Role deleted.');
    }

    /**
     * The permission matrix on its own, for anything that needs it outside
     * the builder pages.
     */
    public function matrix(Request $request): JsonResponse
    {
        return response()->json([
            'matrix' => $this->roles->permissionMatrix(),
        ]);
    }
}
