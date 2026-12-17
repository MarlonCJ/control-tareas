<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\StudyPlanner\CreateStudyScheduleAction;
use App\Actions\StudyPlanner\DeleteStudyScheduleAction;
use App\Actions\StudyPlanner\UpdateStudyScheduleAction;
use App\Http\Requests\StudyPlanner\StoreStudyScheduleRequest;
use App\Http\Requests\StudyPlanner\UpdateStudyScheduleRequest;
use App\Models\StudySchedule;
use App\Models\User;
use App\Services\TaskQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudyScheduleController extends Controller
{
    public function __construct(
        private readonly TaskQueryService $taskQueryService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudySchedule::class);

        /** @var User $user */
        $user = $request->user();

        $schedules = StudySchedule::query()
            ->with('tasks')
            ->where('user_id', $user->id)
            ->orderByDesc('is_recurring')
            ->orderBy('day_of_week')
            ->orderBy('study_date')
            ->orderBy('start_time')
            ->paginate(15);

        return view('study-planner.index', [
            'schedules' => $schedules,
            'dayNames' => self::dayNames(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', StudySchedule::class);

        /** @var User $user */
        $user = $request->user();

        return view('study-planner.create', [
            'tasks' => $this->taskQueryService->visibleTo($user)->orderBy('title')->get(),
            'dayNames' => self::dayNames(),
        ]);
    }

    public function store(StoreStudyScheduleRequest $request, CreateStudyScheduleAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<int> $taskIds */
        $taskIds = array_map('intval', (array) $request->input('tasks', []));

        $schedule = $action->execute($request->validated(), $taskIds, $actor);

        return redirect()
            ->route('modules.study_planner')
            ->with('status', "Bloque de estudio \"{$schedule->subject}\" guardado correctamente.");
    }

    public function edit(Request $request, StudySchedule $studySchedule): View
    {
        Gate::authorize('update', $studySchedule);

        /** @var User $user */
        $user = $request->user();
        $studySchedule->load('tasks');

        return view('study-planner.edit', [
            'schedule' => $studySchedule,
            'tasks' => $this->taskQueryService->visibleTo($user)->orderBy('title')->get(),
            'linkedTaskIds' => $studySchedule->tasks->pluck('id')->all(),
            'dayNames' => self::dayNames(),
        ]);
    }

    public function update(
        UpdateStudyScheduleRequest $request,
        StudySchedule $studySchedule,
        UpdateStudyScheduleAction $action,
    ): RedirectResponse {
        /** @var list<int> $taskIds */
        $taskIds = array_map('intval', (array) $request->input('tasks', []));

        $action->execute($studySchedule, $request->validated(), $taskIds);

        return redirect()
            ->route('modules.study_planner')
            ->with('status', "Bloque de estudio \"{$studySchedule->subject}\" actualizado correctamente.");
    }

    public function destroy(StudySchedule $studySchedule, DeleteStudyScheduleAction $action): RedirectResponse
    {
        Gate::authorize('delete', $studySchedule);

        $subject = $studySchedule->subject;
        $action->execute($studySchedule);

        return redirect()
            ->route('modules.study_planner')
            ->with('status', "Bloque de estudio \"{$subject}\" eliminado correctamente.");
    }

    /**
     * @return array<int, string>
     */
    public static function dayNames(): array
    {
        return [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];
    }
}
