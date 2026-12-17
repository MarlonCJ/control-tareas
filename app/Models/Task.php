<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'work_group_id',
        'recurring_task_id',
        'created_by',
        'completed_by',
        'title',
        'description',
        'status',
        'priority',
        'allocated_minutes',
        'started_at',
        'due_at',
        'completed_at',
        'closed_incomplete_at',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'allocated_minutes' => 'integer',
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'closed_incomplete_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<WorkGroup, $this>
     */
    public function workGroup(): BelongsTo
    {
        return $this->belongsTo(WorkGroup::class);
    }

    /**
     * @return BelongsTo<RecurringTask, $this>
     */
    public function recurringTask(): BelongsTo
    {
        return $this->belongsTo(RecurringTask::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_user')
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<StudySchedule, $this>
     */
    public function studySchedules(): BelongsToMany
    {
        return $this->belongsToMany(StudySchedule::class, 'study_schedule_task')
            ->withPivot(['planned_minutes'])
            ->withTimestamps();
    }
}
