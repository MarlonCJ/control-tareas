<?php

declare(strict_types=1);

namespace App\Actions\WorkGroups;

use App\Models\WorkGroup;

readonly class DeleteWorkGroupAction
{
    public function execute(WorkGroup $workGroup): void
    {
        $workGroup->delete();
    }
}
