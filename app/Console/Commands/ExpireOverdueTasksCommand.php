<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TaskTrafficLightService;
use Illuminate\Console\Command;

class ExpireOverdueTasksCommand extends Command
{
    protected $signature = 'tasks:expire-overdue';

    protected $description = 'Marca automáticamente como incompletas las tareas cuyo tiempo asignado venció sin finalizarse.';

    public function handle(TaskTrafficLightService $trafficLightService): int
    {
        $result = $trafficLightService->syncScheduledStatuses();

        $this->info("Tareas vencidas marcadas como incompletas: {$result['expired']}");

        return self::SUCCESS;
    }
}
