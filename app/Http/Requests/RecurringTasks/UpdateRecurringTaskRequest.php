<?php

declare(strict_types=1);

namespace App\Http\Requests\RecurringTasks;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use App\Models\RecurringTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecurringTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var RecurringTask|null $recurringTask */
        $recurringTask = $this->route('recurringTask');

        return $recurringTask !== null && ($this->user()?->can('update', $recurringTask) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'work_group_id' => ['nullable', 'integer', Rule::exists('work_groups', 'id')->whereNull('deleted_at')],
            'priority' => ['required', 'string', Rule::in(TaskPriority::values())],
            'frequency' => ['required', 'string', Rule::in(RecurrenceFrequency::values())],
            'interval_every' => ['required', 'integer', 'min:1', 'max:365'],
            'days_of_week' => ['required_if:frequency,weekly', 'nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'day_of_month' => ['required_if:frequency,monthly', 'nullable', 'integer', 'between:1,31'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'allocated_minutes' => ['nullable', 'integer', 'min:1', 'max:43200'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
        ];
    }
}
