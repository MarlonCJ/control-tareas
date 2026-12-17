<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ModuleKey;
use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\RecurringTask;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTasksCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);
    }

    private function createUserWithRecurringModule(UserRole $role = UserRole::User): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);

        $module = Module::query()->where('key', ModuleKey::RecurringTasks->value)->firstOrFail();
        $user->modules()->attach($module->id, ['enabled' => true]);

        return $user;
    }

    public function test_user_can_schedule_weekly_recurring_task_and_see_it_in_calendar(): void
    {
        $user = $this->createUserWithRecurringModule();

        $response = $this->actingAs($user)->post(route('recurring-tasks.store'), [
            'title' => 'Revisión semanal de métricas',
            'description' => 'Revisar KPIs del equipo',
            'priority' => TaskPriority::High->value,
            'frequency' => RecurrenceFrequency::Weekly->value,
            'interval_every' => 1,
            'days_of_week' => [1, 4],
            'start_date' => '2026-12-01',
            'scheduled_time' => '09:30',
            'allocated_minutes' => 45,
            'color' => '#4f46e5',
            'is_active' => '1',
            'assignees' => [$user->id],
        ]);

        $response->assertRedirect(route('modules.recurring_tasks'));

        $this->actingAs($user)
            ->get(route('modules.recurring_tasks', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Revisión semanal de métricas')
            ->assertSee('09:30');
    }

    public function test_generate_recurring_command_creates_kanban_task_once_per_day(): void
    {
        $user = $this->createUserWithRecurringModule();
        $today = Carbon::today();

        $rt = RecurringTask::query()->create([
            'created_by' => $user->id,
            'title' => 'Standup diario',
            'priority' => TaskPriority::Medium,
            'frequency' => RecurrenceFrequency::Daily,
            'interval_every' => 1,
            'start_date' => $today->copy()->subDays(2)->toDateString(),
            'scheduled_time' => '08:30:00',
            'allocated_minutes' => 30,
            'color' => '#059669',
            'is_active' => true,
        ]);
        $rt->assignees()->attach($user->id);

        $this->artisan('tasks:generate-recurring')
            ->expectsOutput('Tareas recurrentes generadas para hoy: 1')
            ->assertSuccessful();

        $this->assertEquals(1, Task::query()->where('recurring_task_id', $rt->id)->count());

        // Second run on the same day must be idempotent (0 new duplicates)
        $this->artisan('tasks:generate-recurring')
            ->expectsOutput('Tareas recurrentes generadas para hoy: 0')
            ->assertSuccessful();

        $this->assertEquals(1, Task::query()->where('recurring_task_id', $rt->id)->count());
    }

    public function test_only_admin_can_delete_recurring_task(): void
    {
        $user = $this->createUserWithRecurringModule(UserRole::User);
        $admin = $this->createUserWithRecurringModule(UserRole::Admin);

        $rt = RecurringTask::query()->create([
            'created_by' => $user->id,
            'title' => 'Backup mensual',
            'priority' => TaskPriority::High,
            'frequency' => RecurrenceFrequency::Monthly,
            'interval_every' => 1,
            'day_of_month' => 15,
            'start_date' => '2026-12-01',
            'scheduled_time' => '18:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('recurring-tasks.destroy', $rt))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('recurring-tasks.destroy', $rt))
            ->assertRedirect(route('modules.recurring_tasks'));

        $this->assertSoftDeleted('recurring_tasks', ['id' => $rt->id]);
    }

    public function test_recurring_task_appears_automatically_in_tasks_and_transitions_status_with_traceability(): void
    {
        $user = $this->createUserWithRecurringModule();
        $tasksModule = Module::query()->where('key', ModuleKey::Tasks->value)->firstOrFail();
        $user->modules()->attach($tasksModule->id, ['enabled' => true]);

        $now = Carbon::now();
        $scheduledStart = $now->copy()->subMinutes(10);

        // Create a daily recurring task that started 10 minutes ago and lasts 60 minutes
        $this->actingAs($user)->post(route('recurring-tasks.store'), [
            'title' => 'Control operativo diario',
            'priority' => TaskPriority::High->value,
            'frequency' => RecurrenceFrequency::Daily->value,
            'interval_every' => 1,
            'start_date' => $now->toDateString(),
            'scheduled_time' => $scheduledStart->format('H:i'),
            'allocated_minutes' => 60,
            'color' => '#4f46e5',
            'is_active' => '1',
            'assignees' => [$user->id],
        ])->assertRedirect(route('modules.recurring_tasks'));

        // Opening Gestión de Tareas automatically transitions it to in_progress
        $this->actingAs($user)
            ->get(route('modules.tasks'))
            ->assertOk()
            ->assertSee('Control operativo diario')
            ->assertSee('Recurrente');

        $generatedTask = Task::query()->where('title', 'Control operativo diario')->firstOrFail();
        $this->assertEquals(\App\Enums\TaskStatus::InProgress, $generatedTask->status);

        // Traceability page displays it and supports filtering by status and origin
        $this->actingAs($user)
            ->get(route('tasks.traceability', ['origin' => 'recurring', 'status' => 'in_progress']))
            ->assertOk()
            ->assertSee('Control operativo diario')
            ->assertSee('Trazabilidad de Tareas');
    }
}
