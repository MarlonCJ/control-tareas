<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ModuleAccessService $moduleAccessService,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $enabledModules = $this->moduleAccessService->getEnabledModulesFor($user);

        return view('dashboard', [
            'user' => $user,
            'enabledModules' => $enabledModules,
        ]);
    }
}
