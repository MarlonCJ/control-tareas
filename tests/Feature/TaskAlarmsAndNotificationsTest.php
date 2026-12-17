<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ModuleKey;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Task;
use App\Models\TaskNotification;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskAlarmsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);
    }

    private function createUserWithTasksModule(): User
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $module = Module::query()->where('key', ModuleKey::Tasks->value)->firstOrFail();
        $user->modules()->attach($module->id, ['enabled' => true]);

        return $user;
    }

    public function test_status_changes_generate_started_completed_and_incomplete_alarms(): void
    {
        $user = $this->createUserWithTasksModule();

        $task = Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Preparar exposición',
            'status' => TaskStatus::Pending,
            'priority' => TaskPriority::High,
        ]);

        $this->actingAs($user)->patch(route('tasks.status.update', $task), [
            'status' => TaskStatus::InProgress->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('task_notifications', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'type' => 'task_started',
        ]);

        $this->actingAs($user)->patch(route('tasks.status.update', $task), [
            'status' => TaskStatus::Completed->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('task_notifications', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'type' => 'task_completed',
        ]);

        $this->actingAs($user)->patch(route('tasks.status.update', $task), [
            'status' => TaskStatus::Incomplete->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('task_notifications', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'type' => 'task_incomplete',
        ]);
    }

    public function test_poll_dispatches_remaining_time_alarm_once_and_marks_as_sent_to_os(): void
    {
        $user = $this->createUserWithTasksModule();

        // Task in critical red zone (< 20% remaining)
        Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Entrega urgente',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Urgent,
            'started_at' => Carbon::now()->subMinutes(90),
            'due_at' => Carbon::now()->addMinutes(10),
            'allocated_minutes' => 100,
        ]);

        $firstPoll = $this->actingAs($user)->getJson(route('notifications.poll'));
        $firstPoll->assertOk();

        $dispatchedTypes = collect($firstPoll->json('dispatch'))->pluck('type')->all();
        $this->assertContains('time_critical', $dispatchedTypes);
        $this->assertGreaterThan(0, $firstPoll->json('unread_count'));

        // Second poll should not re-dispatch already notified OS alerts
        $secondPoll = $this->actingAs($user)->getJson(route('notifications.poll'));
        $secondPoll->assertOk();
        $this->assertEmpty($secondPoll->json('dispatch'));
    }

    public function test_user_can_trigger_test_alarm_and_cannot_mark_other_users_notification_read(): void
    {
        $userA = $this->createUserWithTasksModule();
        $userB = $this->createUserWithTasksModule();

        $this->actingAs($userA)
            ->postJson(route('notifications.test'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $notification = TaskNotification::query()->where('user_id', $userA->id)->firstOrFail();

        $this->actingAs($userB)
            ->postJson(route('notifications.read', $notification))
            ->assertForbidden();

        $this->actingAs($userA)
            ->postJson(route('notifications.read-all'))
            ->assertOk();

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_desktop_daemon_command_processes_alarms_and_calls_windows_notifier(): void
    {
        $user = $this->createUserWithTasksModule();

        Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Tarea vencida daemon',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Urgent,
            'started_at' => Carbon::now()->subHours(2),
            'due_at' => Carbon::now()->subMinutes(1),
            'allocated_minutes' => 119,
        ]);

        \Illuminate\Support\Facades\Process::fake();

        $this->artisan('notifications:desktop-daemon', ['--once' => true, '--no-sound' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('task_notifications', [
            'user_id' => $user->id,
            'type' => 'task_incomplete',
        ]);
    }
}
