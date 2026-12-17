<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RecurringTaskCalendarService;
use Illuminate\Console\Command;

class GenerateRecurringTasksCommand extends Command
{
    protected $signature = 'tasks:generate-recurring';

    protected $description = 'Genera en el tablero Kanban las tareas recurrentes programadas para la fecha actual.';

    public function handle(RecurringTaskCalendarService $calendarService): int
    {
        $count = $calendarService->generateDueInstances();

        $this->info("Tareas recurrentes generadas para hoy: {$count}");

        return self::SUCCESS;
    }
}
