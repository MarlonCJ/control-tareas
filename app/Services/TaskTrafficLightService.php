<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Tasks\ChangeTaskStatusAction;
use App\Enums\TaskStatus;
use App\Enums\TimeTrafficLight;
use App\Models\Task;
use Illuminate\Support\Carbon;

readonly class TaskTrafficLightService
{
    public function __construct(
        private ChangeTaskStatusAction $changeTaskStatusAction,
    ) {}

    /**
     * @return array{
     *     has_timer: bool,
     *     light: TimeTrafficLight|null,
     *     percent_remaining: float|null,
     *     remaining_seconds: int|null,
     *     total_seconds: int|null,
     *     start_iso: string|null,
     *     end_iso: string|null
     * }
     */
    public function evaluate(Task $task, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        if ($task->status->isTerminal()) {
            return [
                'has_timer' => false,
                'light' => null,
                'percent_remaining' => null,
                'remaining_seconds' => null,
                'total_seconds' => null,
                'start_iso' => null,
                'end_iso' => null,
            ];
        }

        [$start, $end] = $this->resolveWindow($task);

        if ($start === null || $end === null || $end->lessThanOrEqualTo($start)) {
            return [
                'has_timer' => false,
                'light' => null,
                'percent_remaining' => null,
                'remaining_seconds' => null,
                'total_seconds' => null,
                'start_iso' => null,
                'end_iso' => null,
            ];
        }

        $totalSeconds = (int) $start->diffInSeconds($end);
        $remainingSeconds = (int) $now->diffInSeconds($end, false);

        if ($remainingSeconds <= 0) {
            return [
                'has_timer' => true,
                'light' => TimeTrafficLight::Expired,
                'percent_remaining' => 0.0,
                'remaining_seconds' => 0,
                'total_seconds' => $totalSeconds,
                'start_iso' => $start->toIso8601String(),
                'end_iso' => $end->toIso8601String(),
            ];
        }

        $clampedRemaining = min($remainingSeconds, $totalSeconds);
        $percent = round(($clampedRemaining / $totalSeconds) * 100, 2);

        $greenMin = (float) config('control_tareas.traffic_light.green_min_percent', 50);
        $orangeMin = (float) config('control_tareas.traffic_light.orange_min_percent', 20);

        $light = match (true) {
            $percent > $greenMin => TimeTrafficLight::Green,
            $percent >= $orangeMin => TimeTrafficLight::Orange,
            default => TimeTrafficLight::Red,
        };

        return [
            'has_timer' => true,
            'light' => $light,
            'percent_remaining' => $percent,
            'remaining_seconds' => $remainingSeconds,
            'total_seconds' => $totalSeconds,
            'start_iso' => $start->toIso8601String(),
            'end_iso' => $end->toIso8601String(),
        ];
    }

    /**
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    public function resolveWindow(Task $task): array
    {
        if ($task->started_at !== null && $task->due_at !== null) {
            return [$task->started_at->copy(), $task->due_at->copy()];
        }

        if ($task->started_at !== null && $task->allocated_minutes !== null && $task->allocated_minutes > 0) {
            return [
                $task->started_at->copy(),
                $task->started_at->copy()->addMinutes($task->allocated_minutes),
            ];
        }

        if ($task->due_at !== null && $task->allocated_minutes !== null && $task->allocated_minutes > 0) {
            return [
                $task->due_at->copy()->subMinutes($task->allocated_minutes),
                $task->due_at->copy(),
            ];
        }

        return [null, null];
    }

    /**
     * @return array{started: int, expired: int}
     */
    public function syncScheduledStatuses(?Carbon $now = null): array
    {
        $now ??= Carbon::now();
        $startedCount = 0;

        // 1) Pasar automáticamente de pending -> in_progress cuando llega started_at y aún no venció
        $readyToStart = Task::query()
            ->where('status', TaskStatus::Pending->value)
            ->whereNotNull('started_at')
            ->where('started_at', '<=', $now)
            ->get();

        foreach ($readyToStart as $task) {
            [, $end] = $this->resolveWindow($task);
            if ($end !== null && $end->lessThanOrEqualTo($now)) {
                continue;
            }

            $this->changeTaskStatusAction->execute($task, TaskStatus::InProgress);
            $startedCount++;
        }

        // 2) Pasar automáticamente a incomplete cuando vence el tiempo
        $expiredCount = $this->expireOverdueTasks($now);

        return [
            'started' => $startedCount,
            'expired' => $expiredCount,
        ];
    }

    public function expireOverdueTasks(?Carbon $now = null): int
    {
        $now ??= Carbon::now();
        $expiredCount = 0;

        $candidates = Task::query()
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->where(function ($query) use ($now): void {
                $query->where('due_at', '<=', $now)
                    ->orWhere(function ($sub): void {
                        $sub->whereNotNull('started_at')
                            ->whereNotNull('allocated_minutes');
                    });
            })
            ->get();

        foreach ($candidates as $task) {
            [, $end] = $this->resolveWindow($task);
            if ($end !== null && $end->lessThanOrEqualTo($now)) {
                $this->changeTaskStatusAction->execute($task, TaskStatus::Incomplete);
                $expiredCount++;
            }
        }

        return $expiredCount;
    }
}
