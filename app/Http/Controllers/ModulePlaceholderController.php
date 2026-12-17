<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ModuleKey;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(string $moduleKey): View
    {
        $module = ModuleKey::tryFrom($moduleKey);

        if ($module === null) {
            abort(404);
        }

        return view('modules.placeholder', [
            'module' => $module,
        ]);
    }
}
