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

class AuthAndModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleSeeder::class);
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'password' => 'Secret123!',
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => 'Secret123!',
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Secret123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_access_only_enabled_modules(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $tasksModule = Module::query()->where('key', ModuleKey::Tasks->value)->firstOrFail();
        $timelineModule = Module::query()->where('key', ModuleKey::Timeline->value)->firstOrFail();

        $user->modules()->attach([
            $tasksModule->id => ['enabled' => true],
            $timelineModule->id => ['enabled' => false],
        ]);

        $this->actingAs($user)
            ->get(route('modules.tasks'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('modules.timeline'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('modules.study_planner'))
            ->assertForbidden();
    }

    public function test_admin_can_access_all_modules_and_admin_panel(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('modules.tasks'))->assertOk();
        $this->actingAs($admin)->get(route('modules.study_planner'))->assertOk();
        $this->actingAs($admin)->get(route('modules.work_groups'))->assertOk();
        $this->actingAs($admin)->get(route('modules.timeline'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    }

    public function test_regular_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }
}
