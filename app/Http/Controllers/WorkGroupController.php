<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\WorkGroups\CreateWorkGroupAction;
use App\Actions\WorkGroups\DeleteWorkGroupAction;
use App\Actions\WorkGroups\UpdateWorkGroupAction;
use App\Enums\WorkGroupRole;
use App\Http\Requests\WorkGroups\StoreWorkGroupRequest;
use App\Http\Requests\WorkGroups\UpdateWorkGroupRequest;
use App\Models\User;
use App\Models\WorkGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkGroupController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', WorkGroup::class);

        /** @var User $user */
        $user = $request->user();

        $query = WorkGroup::query()
            ->with(['creator', 'members'])
            ->withCount(['members', 'tasks']);

        if (! $user->isAdmin()) {
            $query->where(function ($q) use ($user): void {
                $q->where('created_by', $user->id)
                    ->orWhereHas('members', fn ($sub) => $sub->where('users.id', $user->id));
            });
        }

        $workGroups = $query->orderBy('name')->paginate(12);

        return view('work-groups.index', [
            'workGroups' => $workGroups,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', WorkGroup::class);

        return view('work-groups.create', [
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'groupRoles' => WorkGroupRole::cases(),
        ]);
    }

    public function store(StoreWorkGroupRequest $request, CreateWorkGroupAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $memberIds */
        $memberIds = array_map('intval', (array) $request->input('members', []));
        /** @var array<int|string, string> $memberRoles */
        $memberRoles = (array) $request->input('member_roles', []);

        $group = $action->execute($request->validated(), $memberIds, $memberRoles, $actor);

        return redirect()
            ->route('work-groups.show', $group)
            ->with('status', "Grupo de trabajo \"{$group->name}\" creado correctamente.");
    }

    public function show(WorkGroup $workGroup): View
    {
        Gate::authorize('view', $workGroup);

        $workGroup->load([
            'creator',
            'members' => fn ($q) => $q->orderBy('name'),
            'tasks' => fn ($q) => $q->with(['creator', 'completedBy', 'assignees'])->orderByDesc('updated_at'),
        ]);

        return view('work-groups.show', [
            'workGroup' => $workGroup,
        ]);
    }

    public function edit(WorkGroup $workGroup): View
    {
        Gate::authorize('update', $workGroup);

        $workGroup->load('members');
        $memberRoleMap = [];
        foreach ($workGroup->members as $member) {
            $memberRoleMap[$member->id] = (string) $member->pivot->role;
        }

        return view('work-groups.edit', [
            'workGroup' => $workGroup,
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'groupRoles' => WorkGroupRole::cases(),
            'memberRoleMap' => $memberRoleMap,
        ]);
    }

    public function update(UpdateWorkGroupRequest $request, WorkGroup $workGroup, UpdateWorkGroupAction $action): RedirectResponse
    {
        /** @var list<int> $memberIds */
        $memberIds = array_map('intval', (array) $request->input('members', []));
        /** @var array<int|string, string> $memberRoles */
        $memberRoles = (array) $request->input('member_roles', []);

        $action->execute($workGroup, $request->validated(), $memberIds, $memberRoles);

        return redirect()
            ->route('work-groups.show', $workGroup)
            ->with('status', "Grupo \"{$workGroup->name}\" actualizado correctamente.");
    }

    public function destroy(WorkGroup $workGroup, DeleteWorkGroupAction $action): RedirectResponse
    {
        Gate::authorize('delete', $workGroup);

        $name = $workGroup->name;
        $action->execute($workGroup);

        return redirect()
            ->route('modules.work_groups')
            ->with('status', "Grupo \"{$name}\" eliminado correctamente.");
    }
}
