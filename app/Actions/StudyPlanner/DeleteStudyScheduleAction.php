<?php

declare(strict_types=1);

namespace App\Actions\StudyPlanner;

use App\Models\StudySchedule;

readonly class DeleteStudyScheduleAction
{
    public function execute(StudySchedule $studySchedule): void
    {
        $studySchedule->delete();
    }
}
