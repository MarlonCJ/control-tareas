<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecurringTask extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'created_by',
        'work_group_id',
        'title',
        'description',
        'priority',
        'frequency',
        'interval_every',
        'days_of_week',
        'day_of_month',
        'start_date',
        'end_date',
        'scheduled_time',
        'allocated_minutes',
        'color',
        'is_active',
        'last_generated_for_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'frequency' => RecurrenceFrequency::class,
            'interval_every' => 'integer',
            'days_of_week' => 'array',
            'day_of_month' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'allocated_minutes' => 'integer',
            'is_active' => 'boolean',
            'last_generated_for_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<WorkGroup, $this>
     */
    public function workGroup(): BelongsTo
    {
        return $this->belongsTo(WorkGroup::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'recurring_task_user')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function generatedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'recurring_task_id');
    }
}
