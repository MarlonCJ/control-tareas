<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('tasks:expire-overdue')->everyMinute()->withoutOverlapping();
Schedule::command('tasks:generate-recurring')->hourly()->withoutOverlapping();
