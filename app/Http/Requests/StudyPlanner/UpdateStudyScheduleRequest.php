<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlanner;

use App\Models\StudySchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StudySchedule|null $schedule */
        $schedule = $this->route('studySchedule');

        return $schedule !== null && ($this->user()?->can('update', $schedule) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:120'],
            'topic' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_recurring' => ['sometimes', 'boolean'],
            'study_date' => ['required_unless:is_recurring,1', 'nullable', 'date'],
            'day_of_week' => ['required_if:is_recurring,1', 'nullable', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tasks' => ['nullable', 'array'],
            'tasks.*' => ['integer', Rule::exists('tasks', 'id')->whereNull('deleted_at')],
        ];
    }
}
