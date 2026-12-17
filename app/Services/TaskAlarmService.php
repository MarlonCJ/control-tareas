<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Enums\TimeTrafficLight;
use App\Models\Task;
use App\Models\TaskNotification;
use App\Models\User;
use Illuminate\Support\Carbon;

readonly class TaskAlarmService
{
    public function __construct(
        private TaskQueryService $taskQueryService,
        private TaskTrafficLightService $trafficLightService,
    ) {}

    public function notifyStatusChange(Task $task, TaskStatus $newStatus, ?User $actor = null): void
    {
        $recipients = $this->resolveRecipients($task);
        if ($recipients === []) {
            return;
        }

        $taskUrl = route('tasks.show', $task);
        $stamp = Carbon::now()->format('YmdHis');

        [$type, $title, $body, $eventKey] = match ($newStatus) {
            TaskStatus::InProgress => [
                'task_started',
                'Inicia tarea: '.$task->title,
                $task->due_at
                    ? 'La tarea está en proceso. Tiempo límite: '.$task->due_at->format('d/m/Y H:i').'.'
                    : 'La tarea ha pasado a estado En proceso.',
                "task:{$task->id}:started:{$stamp}",
            ],
            TaskStatus::Completed => [
                'task_completed',
                'Tarea completada: '.$task->title,
                $actor !== null
                    ? "Completada por {$actor->name}."
                    : 'La tarea ha sido marcada como completada.',
                "task:{$task->id}:completed:{$stamp}",
            ],
            TaskStatus::Incomplete => [
                'task_incomplete',
                'Tiempo finalizado — Tarea NO terminada: '.$task->title,
                'El tiempo asignado finalizó y la tarea no se completó. Estado actual: No completada.',
                "task:{$task->id}:incomplete:{$stamp}",
            ],
            TaskStatus::Pending => [null, null, null, null],
        };

        if ($type === null || $title === null || $body === null || $eventKey === null) {
            return;
        }

        foreach ($recipients as $userId) {
            $this->createIfMissing($userId, $task->id, $eventKey, $type, $title, $body, $taskUrl);
        }
    }

    public function scanAndCreateAlarmsFor(User $user, ?Carbon $now = null): void
    {
        $now ??= Carbon::now();

        // Generate recurring tasks due today and sync scheduled state transitions
        app(RecurringTaskCalendarService::class)->generateDueInstances($now);
        $this->trafficLightService->syncScheduledStatuses($now);

        $activeTasks = $this->taskQueryService
            ->visibleTo($user)
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->get();

        foreach ($activeTasks as $task) {
            $taskUrl = route('tasks.show', $task);

            // 1. Scheduled start alarm
            if ($task->started_at !== null && $task->started_at->lessThanOrEqualTo($now)) {
                $startKey = "task:{$task->id}:scheduled_start:".$task->started_at->format('YmdHi');
                $this->createIfMissing(
                    $user->id,
                    $task->id,
                    $startKey,
                    'task_started',
                    'Inicia tarea: '.$task->title,
                    $task->due_at
                        ? 'Hora programada alcanzada. Límite: '.$task->due_at->format('H:i').'.'
                        : 'Es hora de iniciar esta tarea programada.',
                    $taskUrl,
                );
            }

            // 2. Remaining time alarms (Orange <= 50%, Red < 20%)
            $eval = $this->trafficLightService->evaluate($task, $now);
            if (! $eval['has_timer'] || $eval['light'] === null || $eval['remaining_seconds'] === null) {
                continue;
            }

            $remainingText = $this->formatRemaining($eval['remaining_seconds']);
            $dueTag = $eval['end_iso'] ?? 'nodue';

            if ($eval['light'] === TimeTrafficLight::Orange) {
                $this->createIfMissing(
                    $user->id,
                    $task->id,
                    "task:{$task->id}:orange:".md5($dueTag),
                    'time_warning',
                    'Estado NARANJA (Atención): '.$task->title,
                    "La tarea entró en estado naranja. Quedan {$remainingText} ({$eval['percent_remaining']}%) para finalizar.",
                    $taskUrl,
                );
            } elseif ($eval['light'] === TimeTrafficLight::Red) {
                $this->createIfMissing(
                    $user->id,
                    $task->id,
                    "task:{$task->id}:red:".md5($dueTag),
                    'time_critical',
                    'Estado ROJO (Crítico): '.$task->title,
                    "La tarea entró en estado rojo. ¡Quedan solo {$remainingText} ({$eval['percent_remaining']}%) antes de finalizar el tiempo!",
                    $taskUrl,
                );
            }
        }
    }

    public function notifyRecurringTaskCreated(Task $task): void
    {
        $recipients = $this->resolveRecipients($task);
        if ($recipients === []) {
            return;
        }

        $taskUrl = route('tasks.show', $task);
        $eventKey = "task:{$task->id}:recurring_scheduled";
        $body = $task->started_at !== null
            ? 'Tarea programada creada para hoy a las '.$task->started_at->format('H:i').'. Estado: '.$task->status->label().'.'
            : 'Se ha generado una tarea programada para hoy. Estado: '.$task->status->label().'.';

        foreach ($recipients as $userId) {
            $this->createIfMissing(
                $userId,
                $task->id,
                $eventKey,
                'task_started',
                'Inicio de tarea programada: '.$task->title,
                $body,
                $taskUrl,
            );
        }
    }

    /**
     * @return list<int>
     */
    private function resolveRecipients(Task $task): array
    {
        $ids = [$task->created_by];

        $task->loadMissing(['assignees', 'workGroup.members']);

        foreach ($task->assignees as $assignee) {
            $ids[] = $assignee->id;
        }

        if ($task->workGroup !== null) {
            foreach ($task->workGroup->members as $member) {
                $ids[] = $member->id;
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function createIfMissing(
        int $userId,
        ?int $taskId,
        string $eventKey,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl,
    ): void {
        TaskNotification::query()->firstOrCreate(
            [
                'user_id' => $userId,
                'event_key' => $eventKey,
            ],
            [
                'task_id' => $taskId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'action_url' => $actionUrl,
            ],
        );
    }

    private function formatRemaining(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} seg";
        }

        $minutes = (int) ceil($seconds / 60);
        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;

        if ($hours > 0) {
            return $remMinutes > 0 ? "{$hours}h {$remMinutes}m" : "{$hours}h";
        }

        return "{$minutes} min";
    }
}
