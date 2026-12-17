<?php

declare(strict_types=1);

namespace App\Actions\StudyPlanner;

use App\Models\StudySchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

readonly class UpdateStudyScheduleAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $taskIds
     */
    public function execute(StudySchedule $studySchedule, array $data, array $taskIds): StudySchedule
    {
        return DB::transaction(function () use ($studySchedule, $data, $taskIds): StudySchedule {
            $isRecurring = (bool) ($data['is_recurring'] ?? false);
            $start = Carbon::createFromFormat('H:i', (string) $data['start_time']);
            $end = Carbon::createFromFormat('H:i', (string) $data['end_time']);
            $durationMinutes = max(1, (int) $start->diffInMinutes($end));

            $studyDate = ! $isRecurring && ! empty($data['study_date'])
                ? Carbon::parse((string) $data['study_date'])
                : null;

            $dayOfWeek = $isRecurring
                ? (int) $data['day_of_week']
                : $studyDate?->dayOfWeekIso;

            $studySchedule->update([
                'subject' => (string) $data['subject'],
                'topic' => isset($data['topic']) && $data['topic'] !== '' ? (string) $data['topic'] : null,
                'notes' => isset($data['notes']) && $data['notes'] !== '' ? (string) $data['notes'] : null,
                'study_date' => $studyDate,
                'day_of_week' => $dayOfWeek,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'duration_minutes' => $durationMinutes,
                'color' => ! empty($data['color']) ? (string) $data['color'] : '#3b82f6',
                'is_recurring' => $isRecurring,
            ]);

            $studySchedule->tasks()->sync($taskIds);

            return $studySchedule->refresh();
        });
    }
}
