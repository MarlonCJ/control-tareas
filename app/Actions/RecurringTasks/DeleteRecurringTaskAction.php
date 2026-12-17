<?php

declare(strict_types=1);

namespace App\Actions\RecurringTasks;

use App\Models\RecurringTask;

readonly class DeleteRecurringTaskAction
{
    public function execute(RecurringTask $recurringTask): void
    {
        $recurringTask->delete();
    }
}
