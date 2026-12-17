<?php

declare(strict_types=1);

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Task|null $task */
        $task = $this->route('task');

        return $task !== null && ($this->user()?->can('update', $task) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $dueAtRules = ['nullable', 'date'];
        if ($this->filled('started_at')) {
            $dueAtRules[] = 'after_or_equal:started_at';
        }

        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'work_group_id' => ['nullable', 'integer', Rule::exists('work_groups', 'id')->whereNull('deleted_at')],
            'status' => ['required', 'string', Rule::in(TaskStatus::values())],
            'priority' => ['required', 'string', Rule::in(TaskPriority::values())],
            'allocated_minutes' => ['nullable', 'integer', 'min:1', 'max:43200'],
            'started_at' => ['nullable', 'date'],
            'due_at' => $dueAtRules,
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
        ];
    }
}
