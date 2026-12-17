<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ModuleKey;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\StudySchedule;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudyPlannerAndTimelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);
    }

    private function createUserWithModules(array $moduleKeys): User
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $moduleIds = Module::query()
            ->whereIn('key', array_map(fn (ModuleKey $k): string => $k->value, $moduleKeys))
            ->pluck('id');

        foreach ($moduleIds as $moduleId) {
            $user->modules()->attach($moduleId, ['enabled' => true]);
        }

        return $user;
    }

    public function test_user_can_create_study_schedule_linked_to_tasks_and_other_user_cannot_edit(): void
    {
        $owner = $this->createUserWithModules([ModuleKey::StudyPlanner, ModuleKey::Tasks]);
        $other = $this->createUserWithModules([ModuleKey::StudyPlanner]);

        $task = Task::query()->create([
            'created_by' => $owner->id,
            'title' => 'Resolver guía de SQL',
            'status' => TaskStatus::Pending,
            'priority' => TaskPriority::Medium,
        ]);

        $response = $this->actingAs($owner)->post(route('study-planner.store'), [
            'subject' => 'Bases de Datos',
            'topic' => 'Índices y normalización',
            'is_recurring' => '0',
            'study_date' => '2026-12-18',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'color' => '#3b82f6',
            'tasks' => [$task->id],
        ]);

        $response->assertRedirect(route('modules.study_planner'));

        $schedule = StudySchedule::query()->where('subject', 'Bases de Datos')->firstOrFail();
        $this->assertEquals(90, $schedule->duration_minutes);
        $this->assertTrue($schedule->tasks()->where('tasks.id', $task->id)->exists());

        $this->actingAs($other)
            ->get(route('study-planner.edit', $schedule))
            ->assertForbidden();
    }

    public function test_timeline_renders_daily_and_weekly_views_with_free_time_calculation(): void
    {
        $user = $this->createUserWithModules([ModuleKey::Timeline, ModuleKey::StudyPlanner, ModuleKey::Tasks]);

        StudySchedule::query()->create([
            'user_id' => $user->id,
            'subject' => 'Arquitectura de Software',
            'topic' => 'SOLID y Patrones',
            'study_date' => '2026-12-17',
            'day_of_week' => 4,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'duration_minutes' => 120,
            'color' => '#3b82f6',
            'is_recurring' => false,
        ]);

        Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Entregar informe final',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::High,
            'started_at' => Carbon::parse('2026-12-17 11:00:00'),
            'due_at' => Carbon::parse('2026-12-17 12:00:00'),
            'allocated_minutes' => 60,
        ]);

        $this->actingAs($user)
            ->get(route('modules.timeline', ['mode' => 'day', 'date' => '2026-12-17']))
            ->assertOk()
            ->assertSee('Arquitectura de Software')
            ->assertSee('Entregar informe final')
            ->assertSee('3h 0m');

        $this->actingAs($user)
            ->get(route('modules.timeline', ['mode' => 'week', 'date' => '2026-12-17']))
            ->assertOk()
            ->assertSee('Arquitectura de Software');
    }

    public function test_expire_overdue_command_marks_expired_tasks_as_incomplete(): void
    {
        $user = $this->createUserWithModules([ModuleKey::Tasks]);

        $overdueTask = Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Tarea vencida',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Urgent,
            'started_at' => Carbon::now()->subHours(2),
            'due_at' => Carbon::now()->subMinutes(5),
            'allocated_minutes' => 115,
        ]);

        $activeTask = Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Tarea vigente',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Medium,
            'started_at' => Carbon::now()->subMinutes(10),
            'due_at' => Carbon::now()->addHours(2),
            'allocated_minutes' => 130,
        ]);

        $this->artisan('tasks:expire-overdue')
            ->expectsOutput('Tareas vencidas marcadas como incompletas: 1')
            ->assertSuccessful();

        $overdueTask->refresh();
        $activeTask->refresh();

        $this->assertEquals(TaskStatus::Incomplete, $overdueTask->status);
        $this->assertNotNull($overdueTask->closed_incomplete_at);
        $this->assertEquals(TaskStatus::InProgress, $activeTask->status);
    }
}
