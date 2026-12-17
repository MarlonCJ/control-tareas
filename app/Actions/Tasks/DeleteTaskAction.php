<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Models\Task;

readonly class DeleteTaskAction
{
    public function execute(Task $task): void
    {
        $task->delete();
    }
}
