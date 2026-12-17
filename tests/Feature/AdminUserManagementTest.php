<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ModuleKey;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_user_with_selected_modules(): void
    {
        $tasksModule = Module::query()->where('key', ModuleKey::Tasks->value)->firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Ana Estudiante',
            'email' => 'ana@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => UserRole::User->value,
            'is_active' => '1',
            'modules' => [$tasksModule->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertTrue($created->hasModule(ModuleKey::Tasks));
        $this->assertFalse($created->hasModule(ModuleKey::WorkGroups));
    }

    public function test_admin_can_sync_user_modules_dynamically(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $studyModule = Module::query()->where('key', ModuleKey::StudyPlanner->value)->firstOrFail();
        $groupsModule = Module::query()->where('key', ModuleKey::WorkGroups->value)->firstOrFail();

        $response = $this->actingAs($this->admin)->patch(route('admin.users.modules.sync', $user), [
            'modules' => [$studyModule->id, $groupsModule->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertTrue($user->hasModule(ModuleKey::StudyPlanner));
        $this->assertTrue($user->hasModule(ModuleKey::WorkGroups));
        $this->assertFalse($user->hasModule(ModuleKey::Tasks));
    }

    public function test_admin_cannot_delete_own_account_but_can_soft_delete_others(): void
    {
        $otherUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $otherUser))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $otherUser->id]);
    }
}
