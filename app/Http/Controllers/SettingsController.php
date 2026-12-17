<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Settings\UpdatePasswordAction;
use App\Actions\Settings\UpdateProfileAction;
use App\Actions\Settings\UpdateSystemSettingsAction;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Http\Requests\Settings\UpdateSystemSettingsRequest;
use App\Models\User;
use App\Services\SystemSettingsService;
use App\Services\WindowsAgentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettingsService $settingsService,
        private readonly WindowsAgentManager $windowsAgentManager,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'systemSettings' => $this->settingsService->current(),
            'agentStatus' => $this->windowsAgentManager->status(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request, UpdateProfileAction $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->execute(
            $user,
            $request->validated(),
            $request->file('avatar'),
            $request->boolean('remove_avatar'),
        );

        return redirect()
            ->route('settings.index')
            ->with('status', 'Tu perfil y foto de usuario se actualizaron correctamente.');
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->execute($user, (string) $request->validated('password'));

        return redirect()
            ->route('settings.index')
            ->with('status', 'Tu contraseña se actualizó correctamente.');
    }

    public function updateSystem(UpdateSystemSettingsRequest $request, UpdateSystemSettingsAction $action): RedirectResponse
    {
        $action->execute(
            $request->validated(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        return redirect()
            ->route('settings.index')
            ->with('status', 'La personalización del sistema se guardó correctamente.');
    }

    public function resetSystemColors(Request $request, UpdateSystemSettingsAction $action): RedirectResponse
    {
        if (! ($request->user()?->isAdmin() ?? false)) {
            abort(403, 'Acceso restringido a administradores.');
        }

        $action->resetColors();

        return redirect()
            ->route('settings.index')
            ->with('status', 'Los colores del sistema se restablecieron a los valores predeterminados.');
    }

    public function installDesktopAgent(): RedirectResponse
    {
        $result = $this->windowsAgentManager->installAndStart();

        return $result['ok']
            ? redirect()->route('settings.index')->with('status', $result['message'])
            : redirect()->route('settings.index')->withErrors(['agent' => $result['message']]);
    }

    public function uninstallDesktopAgent(): RedirectResponse
    {
        $result = $this->windowsAgentManager->uninstallAndStop();

        return $result['ok']
            ? redirect()->route('settings.index')->with('status', $result['message'])
            : redirect()->route('settings.index')->withErrors(['agent' => $result['message']]);
    }

    public function testDesktopAgent(): RedirectResponse
    {
        $appName = $this->settingsService->current()->app_name;
        $ok = $this->windowsAgentManager->sendDesktopTest($appName);

        return $ok
            ? redirect()->route('settings.index')->with('status', 'Se envió la notificación de prueba con alarma de 5 segundos a Windows.')
            : redirect()->route('settings.index')->withErrors(['agent' => 'No se pudo enviar la notificación de escritorio en este sistema operativo.']);
    }
}
