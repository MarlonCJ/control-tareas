<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateUserAction;
use App\Actions\Admin\DeleteUserAction;
use App\Actions\Admin\UpdateUserAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\SyncUserModulesRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Module;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly ModuleAccessService $moduleAccessService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->string('q'));

        $users = User::query()
            ->with(['modules' => fn ($query) => $query->orderBy('sort_order')])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('role')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $modules = Module::query()->orderBy('sort_order')->get();

        return view('admin.users.index', [
            'users' => $users,
            'modules' => $modules,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => UserRole::cases(),
            'modules' => Module::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUserAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $moduleIds */
        $moduleIds = array_map('intval', (array) $request->input('modules', []));

        $user = $action->execute($request->validated(), $moduleIds, $actor);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Usuario {$user->name} creado correctamente.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $enabledModuleIds = $user->modules()
            ->wherePivot('enabled', true)
            ->pluck('modules.id')
            ->all();

        return view('admin.users.edit', [
            'targetUser' => $user,
            'roles' => UserRole::cases(),
            'modules' => Module::query()->orderBy('sort_order')->get(),
            'enabledModuleIds' => $enabledModuleIds,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $moduleIds */
        $moduleIds = array_map('intval', (array) $request->input('modules', []));

        $action->execute($user, $request->validated(), $moduleIds, $actor);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Usuario {$user->name} actualizado correctamente.");
    }

    public function syncModules(SyncUserModulesRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $moduleIds */
        $moduleIds = array_map('intval', (array) $request->input('modules', []));

        $this->moduleAccessService->syncUserModules($user, $moduleIds, $actor);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Módulos de {$user->name} actualizados correctamente.");
    }

    public function destroy(Request $request, User $user, DeleteUserAction $action): RedirectResponse
    {
        Gate::authorize('delete', $user);

        /** @var User $actor */
        $actor = $request->user();
        $name = $user->name;

        $action->execute($user, $actor);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Usuario {$name} eliminado correctamente.");
    }
}
