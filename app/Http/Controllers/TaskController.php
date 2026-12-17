<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tasks\ChangeTaskStatusAction;
use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\DeleteTaskAction;
use App\Actions\Tasks\ReactivateTaskAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Support\Carbon;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\RecurringTaskCalendarService;
use App\Services\TaskQueryService;
use App\Services\TaskTrafficLightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskQueryService $taskQueryService,
        private readonly TaskTrafficLightService $trafficLightService,
        private readonly RecurringTaskCalendarService $recurringService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $this->recurringService->generateDueInstances();
        $this->trafficLightService->syncScheduledStatuses();

        /** @var User $user */
        $user = $request->user();

        $filters = [
            'search' => trim((string) $request->string('q')),
            'work_group_id' => $request->filled('work_group_id') ? (int) $request->input('work_group_id') : null,
            'priority' => $request->filled('priority') ? (string) $request->input('priority') : null,
            'scope' => $request->filled('scope') ? (string) $request->input('scope') : null,
        ];

        $columns = $this->taskQueryService->kanbanColumnsFor($user, $filters);
        $trafficLights = [];
        foreach ($columns as $items) {
            foreach ($items as $task) {
                $trafficLights[$task->id] = $this->trafficLightService->evaluate($task);
            }
        }

        return view('tasks.index', [
            'columns' => $columns,
            'trafficLights' => $trafficLights,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'filters' => $filters,
        ]);
    }

    public function traceability(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $this->recurringService->generateDueInstances();
        $this->trafficLightService->syncScheduledStatuses();

        /** @var User $user */
        $user = $request->user();

        $statusFilter = trim((string) $request->string('status'));
        $originFilter = trim((string) $request->string('origin'));
        $workGroupId = $request->filled('work_group_id') ? (int) $request->input('work_group_id') : null;
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $search = trim((string) $request->string('q'));

        $baseQuery = $this->taskQueryService->visibleTo($user);

        // Summary counters over all visible tasks
        $summaryCounts = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', TaskStatus::Pending->value)->count(),
            'in_progress' => (clone $baseQuery)->where('status', TaskStatus::InProgress->value)->count(),
            'completed' => (clone $baseQuery)->where('status', TaskStatus::Completed->value)->count(),
            'incomplete' => (clone $baseQuery)->where('status', TaskStatus::Incomplete->value)->count(),
        ];

        $query = $this->taskQueryService
            ->visibleTo($user)
            ->with('recurringTask');

        if ($statusFilter !== '' && TaskStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($originFilter === 'recurring') {
            $query->whereNotNull('recurring_task_id');
        } elseif ($originFilter === 'manual') {
            $query->whereNull('recurring_task_id');
        }

        if ($workGroupId !== null) {
            $query->where('work_group_id', $workGroupId);
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tasks = $query
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('tasks.traceability', [
            'tasks' => $tasks,
            'summary' => $summaryCounts,
            'statuses' => TaskStatus::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'filters' => [
                'status' => $statusFilter,
                'origin' => $originFilter,
                'work_group_id' => $workGroupId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'q' => $search,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Task::class);

        /** @var User $user */
        $user = $request->user();

        return view('tasks.create', [
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'preselectedGroupId' => $request->filled('work_group_id') ? (int) $request->input('work_group_id') : null,
        ]);
    }

    public function store(StoreTaskRequest $request, CreateTaskAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $assigneeIds */
        $assigneeIds = array_map('intval', (array) $request->input('assignees', []));

        $task = $action->execute($request->validated(), $assigneeIds, $actor);

        return redirect()
            ->route('modules.tasks')
            ->with('status', "Tarea \"{$task->title}\" creada correctamente.");
    }

    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load(['workGroup', 'creator', 'completedBy', 'assignees']);

        return view('tasks.show', [
            'task' => $task,
            'traffic' => $this->trafficLightService->evaluate($task),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        /** @var User $user */
        $user = $request->user();
        $task->load('assignees');

        return view('tasks.edit', [
            'task' => $task,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'assignedUserIds' => $task->assignees->pluck('id')->all(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task, UpdateTaskAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $assigneeIds */
        $assigneeIds = array_map('intval', (array) $request->input('assignees', []));

        $action->execute($task, $request->validated(), $assigneeIds, $actor);

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', "Tarea \"{$task->title}\" actualizada correctamente.");
    }

    public function updateStatus(
        UpdateTaskStatusRequest $request,
        Task $task,
        ChangeTaskStatusAction $action,
    ): RedirectResponse|JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $newStatus = TaskStatus::from((string) $request->validated('status'));

        $updatedTask = $action->execute($task, $newStatus, $actor);
        $updatedTask->load('completedBy');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $updatedTask->id,
                'status' => $updatedTask->status->value,
                'status_label' => $updatedTask->status->label(),
                'completed_by' => $updatedTask->completedBy?->name,
                'completed_at' => $updatedTask->completed_at?->format('d/m/Y H:i'),
                'closed_incomplete_at' => $updatedTask->closed_incomplete_at?->format('d/m/Y H:i'),
            ]);
        }

        return back()->with('status', "Estado actualizado a \"{$updatedTask->status->label()}\".");
    }

    public function reactivate(
        Request $request,
        Task $task,
        ReactivateTaskAction $action,
    ): RedirectResponse {
        Gate::authorize('updateStatus', $task);

        $validated = $request->validate([
            'allocated_minutes' => ['nullable', 'integer', 'min:1', 'max:43200'],
            'due_at' => ['nullable', 'date'],
            'target_status' => ['nullable', 'string', 'in:pending,in_progress'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $allocatedMinutes = isset($validated['allocated_minutes']) && $validated['allocated_minutes'] !== null
            ? (int) $validated['allocated_minutes']
            : null;
        $dueAt = ! empty($validated['due_at']) ? Carbon::parse((string) $validated['due_at']) : null;
        $targetStatus = isset($validated['target_status'])
            ? TaskStatus::from((string) $validated['target_status'])
            : TaskStatus::InProgress;

        $reactivated = $action->execute($task, $actor, $allocatedMinutes, $dueAt, $targetStatus);

        return back()->with('status', "Tarea \"{$reactivated->title}\" reactivada en estado \"{$reactivated->status->label()}\".");
    }

    public function destroy(Task $task, DeleteTaskAction $action): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $title = $task->title;
        $action->execute($task);

        return redirect()
            ->route('modules.tasks')
            ->with('status', "Tarea \"{$title}\" eliminada correctamente.");
    }
}
