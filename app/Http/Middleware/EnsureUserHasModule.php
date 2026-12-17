<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ModuleKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasModule
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $module = ModuleKey::tryFrom($moduleKey);

        if ($module === null) {
            abort(403, 'Módulo no reconocido.');
        }

        if (! $user->hasModule($module)) {
            abort(403, 'No tienes habilitado el módulo: '.$module->label().'.');
        }

        return $next($request);
    }
}
