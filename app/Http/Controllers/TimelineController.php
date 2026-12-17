<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RecurringTaskCalendarService;
use App\Services\TaskTrafficLightService;
use App\Services\TimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TimelineController extends Controller
{
    public function __construct(
        private readonly TimelineService $timelineService,
        private readonly TaskTrafficLightService $trafficLightService,
        private readonly RecurringTaskCalendarService $recurringService,
    ) {}

    public function index(Request $request): View
    {
        $this->recurringService->generateDueInstances();
        $this->trafficLightService->syncScheduledStatuses();

        /** @var User $user */
        $user = $request->user();

        $mode = $request->string('mode')->value() === 'week' ? 'week' : 'day';
        $dateParam = trim((string) $request->string('date'));

        try {
            $referenceDate = $dateParam !== '' ? Carbon::parse($dateParam) : Carbon::today();
        } catch (\Throwable) {
            $referenceDate = Carbon::today();
        }

        $timeline = $this->timelineService->buildFor($user, $mode, $referenceDate);

        $prevDate = $mode === 'week'
            ? $referenceDate->copy()->subWeek()->toDateString()
            : $referenceDate->copy()->subDay()->toDateString();

        $nextDate = $mode === 'week'
            ? $referenceDate->copy()->addWeek()->toDateString()
            : $referenceDate->copy()->addDay()->toDateString();

        return view('timeline.index', [
            'timeline' => $timeline,
            'mode' => $mode,
            'referenceDate' => $referenceDate,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
        ]);
    }
}
