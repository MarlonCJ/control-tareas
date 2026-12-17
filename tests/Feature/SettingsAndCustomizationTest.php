<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsAndCustomizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_email_and_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $avatar = UploadedFile::fake()->create('avatar.png', 100, 'image/png');

        $response = $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => 'Carlos Actualizado',
            'email' => 'carlos.nuevo@example.com',
            'avatar' => $avatar,
        ]);

        $response->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertEquals('Carlos Actualizado', $user->name);
        $this->assertEquals('carlos.nuevo@example.com', $user->email);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_user_can_update_password_only_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPassword123!',
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'WrongPassword!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }

    public function test_admin_can_customize_system_colors_and_branding_while_user_is_forbidden(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $regularUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $payload = [
            'app_name' => 'Mi Espacio Pro',
            'app_tagline' => 'Productividad total',
            'primary_color' => '#1e3a8a',
            'accent_color' => '#2563eb',
            'sidebar_bg_color' => '#172554',
            'sidebar_text_color' => '#dbeafe',
            'logo' => UploadedFile::fake()->create('logo.png', 80, 'image/png'),
        ];

        $this->actingAs($regularUser)
            ->put(route('settings.system.update'), $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('settings.system.update'), $payload)
            ->assertRedirect(route('settings.index'));

        $settings = SystemSetting::query()->firstOrFail();
        $this->assertEquals('Mi Espacio Pro', $settings->app_name);
        $this->assertEquals('#172554', $settings->sidebar_bg_color);
        $this->assertNotNull($settings->logo_path);
        Storage::disk('public')->assertExists($settings->logo_path);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mi Espacio Pro')
            ->assertSee('--app-sidebar-bg: #172554');
    }

    public function test_admin_can_toggle_windows_background_agent_from_ui_with_one_click(): void
    {
        \Illuminate\Support\Facades\Process::fake();

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $regularUser = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($regularUser)
            ->post(route('settings.desktop-agent.install'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('settings.desktop-agent.install'))
            ->assertRedirect(route('settings.index'));

        $this->actingAs($admin)
            ->post(route('settings.desktop-agent.uninstall'))
            ->assertRedirect(route('settings.index'));

        $this->actingAs($regularUser)
            ->post(route('settings.desktop-agent.test'))
            ->assertRedirect(route('settings.index'));

        if (PHP_OS_FAMILY === 'Windows') {
            \Illuminate\Support\Facades\Process::assertRan(function ($process): bool {
                return isset($process->environment['SystemRoot'])
                    && $process->environment['SystemRoot'] !== '';
            });
        }
    }
}
