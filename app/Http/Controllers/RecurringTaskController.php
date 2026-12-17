<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecurringTasks\CreateRecurringTaskAction;
use App\Actions\RecurringTasks\DeleteRecurringTaskAction;
use App\Actions\RecurringTasks\UpdateRecurringTaskAction;
use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use App\Http\Requests\RecurringTasks\StoreRecurringTaskRequest;
use App\Http\Requests\RecurringTasks\UpdateRecurringTaskRequest;
use App\Models\RecurringTask;
use App\Models\User;
use App\Services\RecurringTaskCalendarService;
use App\Services\TaskQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecurringTaskController extends Controller
{
    public function __construct(
        private readonly RecurringTaskCalendarService $calendarService,
        private readonly TaskQueryService $taskQueryService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RecurringTask::class);

        /** @var User $user */
        $user = $request->user();

        $monthParam = trim((string) $request->string('month'));
        try {
            $currentMonth = $monthParam !== ''
                ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
                : Carbon::today()->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = Carbon::today()->startOfMonth();
        }

        $recurringTasks = $this->calendarService
            ->visibleTo($user)
            ->orderByDesc('is_active')
            ->orderBy('scheduled_time')
            ->get();

        $calendar = $this->calendarService->buildMonthlyGrid($recurringTasks, $currentMonth);

        return view('recurring-tasks.index', [
            'recurringTasks' => $recurringTasks,
            'calendar' => $calendar,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'dayNames' => StudyScheduleController::dayNames(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', RecurringTask::class);

        /** @var User $user */
        $user = $request->user();

        return view('recurring-tasks.create', [
            'frequencies' => RecurrenceFrequency::cases(),
            'priorities' => TaskPriority::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'dayNames' => StudyScheduleController::dayNames(),
        ]);
    }

    public function store(StoreRecurringTaskRequest $request, CreateRecurringTaskAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $assigneeIds */
        $assigneeIds = array_map('intval', (array) $request->input('assignees', []));

        $recurringTask = $action->execute($request->validated(), $assigneeIds, $actor);

        return redirect()
            ->route('modules.recurring_tasks')
            ->with('status', "Tarea recurrente \"{$recurringTask->title}\" programada correctamente.");
    }

    public function edit(Request $request, RecurringTask $recurringTask): View
    {
        Gate::authorize('update', $recurringTask);

        /** @var User $user */
        $user = $request->user();
        $recurringTask->load('assignees');

        return view('recurring-tasks.edit', [
            'recurringTask' => $recurringTask,
            'frequencies' => RecurrenceFrequency::cases(),
            'priorities' => TaskPriority::cases(),
            'workGroups' => $this->taskQueryService->availableWorkGroupsFor($user),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'assignedUserIds' => $recurringTask->assignees->pluck('id')->all(),
            'dayNames' => StudyScheduleController::dayNames(),
        ]);
    }

    public function update(
        UpdateRecurringTaskRequest $request,
        RecurringTask $recurringTask,
        UpdateRecurringTaskAction $action,
    ): RedirectResponse {
        /** @var list<int> $assigneeIds */
        $assigneeIds = array_map('intval', (array) $request->input('assignees', []));

        $action->execute($recurringTask, $request->validated(), $assigneeIds);

        return redirect()
            ->route('modules.recurring_tasks')
            ->with('status', "Tarea recurrente \"{$recurringTask->title}\" actualizada correctamente.");
    }

    public function generateToday(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', RecurringTask::class);

        $generated = $this->calendarService->generateDueInstances();

        return redirect()
            ->route('modules.recurring_tasks')
            ->with('status', $generated > 0
                ? "Se generaron {$generated} tarea(s) programadas para hoy en el tablero Kanban."
                : 'No había tareas recurrentes pendientes por generar para hoy.');
    }

    public function destroy(RecurringTask $recurringTask, DeleteRecurringTaskAction $action): RedirectResponse
    {
        Gate::authorize('delete', $recurringTask);

        $title = $recurringTask->title;
        $action->execute($recurringTask);

        return redirect()
            ->route('modules.recurring_tasks')
            ->with('status', "Tarea recurrente \"{$title}\" eliminada correctamente.");
    }
}
