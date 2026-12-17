<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ModuleKey;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Enums\WorkGroupRole;
use App\Models\Module;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkGroup;
use Database\Seeders\ModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkGroupsAndTasksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);
    }

    private function createUserWithModules(array $moduleKeys, UserRole $role = UserRole::User): User
    {
        $user = User::factory()->create([
            'role' => $role,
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

    public function test_user_can_create_work_group_and_outsider_cannot_view_it(): void
    {
        $leader = $this->createUserWithModules([ModuleKey::WorkGroups, ModuleKey::Tasks]);
        $member = $this->createUserWithModules([ModuleKey::WorkGroups, ModuleKey::Tasks]);
        $outsider = $this->createUserWithModules([ModuleKey::WorkGroups, ModuleKey::Tasks]);

        $response = $this->actingAs($leader)->post(route('work-groups.store'), [
            'name' => 'Equipo Ingeniería',
            'description' => 'Grupo de proyecto semestral',
            'is_active' => '1',
            'members' => [$leader->id, $member->id],
            'member_roles' => [
                $leader->id => WorkGroupRole::Leader->value,
                $member->id => WorkGroupRole::Member->value,
            ],
        ]);

        $group = WorkGroup::query()->where('name', 'Equipo Ingeniería')->firstOrFail();
        $response->assertRedirect(route('work-groups.show', $group));

        $this->actingAs($member)->get(route('work-groups.show', $group))->assertOk();
        $this->actingAs($outsider)->get(route('work-groups.show', $group))->assertForbidden();
    }

    public function test_group_task_tracks_exact_user_who_completed_it(): void
    {
        $leader = $this->createUserWithModules([ModuleKey::WorkGroups, ModuleKey::Tasks]);
        $member = $this->createUserWithModules([ModuleKey::WorkGroups, ModuleKey::Tasks]);
        $outsider = $this->createUserWithModules([ModuleKey::Tasks]);

        $group = WorkGroup::query()->create([
            'name' => 'Equipo Backend',
            'slug' => 'equipo-backend',
            'created_by' => $leader->id,
            'is_active' => true,
        ]);
        $group->members()->attach([
            $leader->id => ['role' => WorkGroupRole::Leader->value],
            $member->id => ['role' => WorkGroupRole::Member->value],
        ]);

        $createResponse = $this->actingAs($leader)->post(route('tasks.store'), [
            'title' => 'Diseñar API de reportes',
            'description' => 'Endpoints REST con paginación',
            'work_group_id' => $group->id,
            'status' => TaskStatus::Pending->value,
            'priority' => TaskPriority::High->value,
            'allocated_minutes' => 90,
            'assignees' => [$leader->id, $member->id],
        ]);

        $createResponse->assertRedirect(route('modules.tasks'));

        $task = Task::query()->where('title', 'Diseñar API de reportes')->firstOrFail();
        $this->assertEquals($leader->id, $task->created_by);
        $this->assertCount(2, $task->assignees);

        // Outsider cannot view or change status
        $this->actingAs($outsider)->get(route('tasks.show', $task))->assertForbidden();
        $this->actingAs($outsider)->patch(route('tasks.status.update', $task), [
            'status' => TaskStatus::Completed->value,
        ])->assertForbidden();

        // Group member marks task as completed
        $this->actingAs($member)->patchJson(route('tasks.status.update', $task), [
            'status' => TaskStatus::Completed->value,
        ])->assertOk()->assertJson([
            'status' => TaskStatus::Completed->value,
            'completed_by' => $member->name,
        ]);

        $task->refresh();
        $this->assertEquals(TaskStatus::Completed, $task->status);
        $this->assertEquals($member->id, $task->completed_by);
        $this->assertNotNull($task->completed_at);

        // Traceability visible on Kanban board and WorkGroup detail
        $this->actingAs($leader)
            ->get(route('modules.tasks'))
            ->assertOk()
            ->assertSee('Completada por: '.$member->name);

        $this->actingAs($leader)
            ->get(route('work-groups.show', $group))
            ->assertOk()
            ->assertSee('Completada por: '.$member->name);
    }

    public function test_marking_task_incomplete_records_closed_incomplete_timestamp_and_only_admin_can_delete(): void
    {
        $user = $this->createUserWithModules([ModuleKey::Tasks]);
        $admin = $this->createUserWithModules([ModuleKey::Tasks], UserRole::Admin);

        $task = Task::query()->create([
            'created_by' => $user->id,
            'title' => 'Ensayo de Arquitectura',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Medium,
            'allocated_minutes' => 45,
        ]);
        $task->assignees()->attach($user->id);

        // Regular user can customize/edit their task after creation
        $this->actingAs($user)
            ->put(route('tasks.update', $task), [
                'title' => 'Ensayo de Arquitectura v2',
                'description' => 'Actualizado tras revisión',
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::High->value,
                'allocated_minutes' => 60,
                'assignees' => [$user->id],
            ])
            ->assertRedirect(route('tasks.show', $task));

        $task->refresh();
        $this->assertEquals('Ensayo de Arquitectura v2', $task->title);

        $this->actingAs($user)
            ->patch(route('tasks.status.update', $task), [
                'status' => TaskStatus::Incomplete->value,
            ])
            ->assertRedirect();

        $task->refresh();
        $this->assertEquals(TaskStatus::Incomplete, $task->status);
        $this->assertNull($task->completed_by);
        $this->assertNull($task->completed_at);
        $this->assertNotNull($task->closed_incomplete_at);

        // Regular user CANNOT delete tasks
        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task))
            ->assertForbidden();

        $this->assertNotSoftDeleted('tasks', ['id' => $task->id]);

        // Admin CAN delete tasks
        $this->actingAs($admin)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('modules.tasks'));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_moving_and_reactivating_expired_incomplete_task_persists_on_kanban_board(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $task = Task::query()->create([
            'created_by' => $admin->id,
            'title' => 'Articulos Sterling & Asociados',
            'status' => TaskStatus::Incomplete,
            'priority' => TaskPriority::High,
            'allocated_minutes' => 30,
            'started_at' => now()->subHours(2),
            'due_at' => now()->subHour(),
            'closed_incomplete_at' => now()->subHour(),
        ]);

        // 1) Mover desde "No completada" a "En proceso" y recargar tablero Kanban
        $this->actingAs($admin)
            ->patch(route('tasks.status.update', $task), [
                'status' => TaskStatus::InProgress->value,
            ])
            ->assertRedirect();

        $this->actingAs($admin)->get(route('modules.tasks'))->assertOk();

        $task->refresh();
        $this->assertEquals(TaskStatus::InProgress, $task->status);
        $this->assertNull($task->closed_incomplete_at);
        $this->assertTrue($task->due_at !== null && $task->due_at->isFuture());

        // 2) Mover a "Pendiente" y confirmar que no se devuelve a "En proceso" ni "No completada"
        $this->actingAs($admin)
            ->patch(route('tasks.status.update', $task), [
                'status' => TaskStatus::Pending->value,
            ])
            ->assertRedirect();

        $this->actingAs($admin)->get(route('modules.tasks'))->assertOk();

        $task->refresh();
        $this->assertEquals(TaskStatus::Pending, $task->status);

        // 3) Marcar como incompleta nuevamente y usar la opción "Reactivar tarea"
        $task->update([
            'status' => TaskStatus::Incomplete,
            'started_at' => now()->subHours(3),
            'due_at' => now()->subHours(2),
            'closed_incomplete_at' => now()->subHours(2),
        ]);

        $this->actingAs($admin)
            ->post(route('tasks.reactivate', $task), [
                'allocated_minutes' => 45,
                'target_status' => TaskStatus::InProgress->value,
            ])
            ->assertRedirect();

        $this->actingAs($admin)->get(route('modules.tasks'))->assertOk();

        $task->refresh();
        $this->assertEquals(TaskStatus::InProgress, $task->status);
        $this->assertEquals(45, $task->allocated_minutes);
        $this->assertNull($task->closed_incomplete_at);
        $this->assertTrue($task->due_at !== null && $task->due_at->isFuture());
    }

    public function test_customizing_task_with_only_due_at_and_reactivating_status_applies_changes(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $task = Task::query()->create([
            'created_by' => $admin->id,
            'title' => 'Tarea vencida',
            'status' => TaskStatus::Incomplete,
            'priority' => TaskPriority::Medium,
            'allocated_minutes' => 30,
            'started_at' => now()->subHours(2),
            'closed_incomplete_at' => now()->subHour(),
        ]);

        $newDueAt = now()->addHours(2)->format('Y-m-d\TH:i');

        $this->actingAs($admin)
            ->put(route('tasks.update', $task), [
                'title' => 'Tarea personalizada',
                'description' => 'Nueva descripción aplicada',
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::Urgent->value,
                'allocated_minutes' => 90,
                'started_at' => '',
                'due_at' => $newDueAt,
                'assignees' => [$admin->id],
            ])
            ->assertRedirect(route('tasks.show', $task));

        $this->actingAs($admin)->get(route('modules.tasks'))->assertOk();

        $task->refresh();
        $this->assertEquals('Tarea personalizada', $task->title);
        $this->assertEquals(TaskStatus::InProgress, $task->status);
        $this->assertEquals(TaskPriority::Urgent, $task->priority);
        $this->assertEquals(90, $task->allocated_minutes);
        $this->assertNotNull($task->due_at);
        $this->assertNull($task->closed_incomplete_at);
    }
}
