<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TaskNotification;
use App\Models\User;
use App\Services\TaskAlarmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    public function __construct(
        private readonly TaskAlarmService $alarmService,
    ) {}

    public function poll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->alarmService->scanAndCreateAlarmsFor($user);

        $toDispatch = TaskNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('notified_os_at')
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        if ($toDispatch->isNotEmpty()) {
            TaskNotification::query()
                ->whereIn('id', $toDispatch->pluck('id'))
                ->update(['notified_os_at' => Carbon::now()]);
        }

        $recent = TaskNotification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        $unreadCount = TaskNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'dispatch' => $toDispatch->map(fn (TaskNotification $n): array => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'action_url' => $n->action_url,
            ])->values(),
            'recent' => $recent->map(fn (TaskNotification $n): array => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'action_url' => $n->action_url,
                'read' => $n->read_at !== null,
                'time_ago' => $n->created_at?->diffForHumans(),
            ])->values(),
        ]);
    }

    public function markRead(Request $request, TaskNotification $notification): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => Carbon::now()]);
        }

        return response()->json(['ok' => true]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        TaskNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now()]);

        return response()->json(['ok' => true]);
    }

    public function sendTest(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notification = TaskNotification::query()->create([
            'user_id' => $user->id,
            'task_id' => null,
            'event_key' => 'test:'.Carbon::now()->format('YmdHisu'),
            'type' => 'task_started',
            'title' => 'Alarma de prueba — '.config('app.name', 'Control Tareas'),
            'body' => 'Las notificaciones de escritorio y alarmas de tareas están activas correctamente.',
            'action_url' => route('dashboard'),
        ]);

        return response()->json([
            'ok' => true,
            'notification' => [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'body' => $notification->body,
                'action_url' => $notification->action_url,
            ],
        ]);
    }
}
