<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

readonly class TaskQueryService
{
    /**
     * @return Builder<Task>
     */
    public function visibleTo(User $user): Builder
    {
        $query = Task::query()->with(['workGroup', 'creator', 'completedBy', 'assignees']);

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('created_by', $user->id)
                ->orWhereHas('assignees', fn (Builder $sub) => $sub->where('users.id', $user->id))
                ->orWhereHas('workGroup.members', fn (Builder $sub) => $sub->where('users.id', $user->id));
        });
    }

    /**
     * @param  array{search?: string, work_group_id?: int|null, priority?: string|null, scope?: string|null}  $filters
     * @return array<string, Collection<int, Task>>
     */
    public function kanbanColumnsFor(User $user, array $filters = []): array
    {
        $query = $this->visibleTo($user);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['work_group_id'])) {
            $query->where('work_group_id', (int) $filters['work_group_id']);
        } elseif (($filters['scope'] ?? null) === 'individual') {
            $query->whereNull('work_group_id');
        } elseif (($filters['scope'] ?? null) === 'group') {
            $query->whereNotNull('work_group_id');
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        $tasks = $query
            ->orderBy('position')
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('created_at')
            ->get();

        $columns = [];
        foreach (TaskStatus::cases() as $status) {
            $columns[$status->value] = $tasks->where('status', $status)->values();
        }

        return $columns;
    }

    /**
     * @return Collection<int, WorkGroup>
     */
    public function availableWorkGroupsFor(User $user): Collection
    {
        $query = WorkGroup::query()->where('is_active', true)->orderBy('name');

        if (! $user->isAdmin()) {
            $query->where(function (Builder $q) use ($user): void {
                $q->where('created_by', $user->id)
                    ->orWhereHas('members', fn (Builder $sub) => $sub->where('users.id', $user->id));
            });
        }

        return $query->get();
    }
}
