@extends('layouts.app')

@section('title', 'Tablero de Tareas — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tablero Kanban de Tareas</h1>
            <p class="text-sm text-slate-600 mt-1">Arrastra tarjetas o cambia su estado para registrar avances y trazabilidad.</p>
        </div>

        <a href="{{ route('tasks.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            + Nueva tarea
        </a>
    </div>

    <form method="GET" action="{{ route('modules.tasks') }}" class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-white p-4 rounded-2xl border border-slate-200">
        <input type="search" name="q" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar tarea..."
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm">

        <select name="scope" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todas (Individuales y Grupales)</option>
            <option value="individual" @selected(($filters['scope'] ?? '') === 'individual')>Solo individuales</option>
            <option value="group" @selected(($filters['scope'] ?? '') === 'group')>Solo grupales</option>
        </select>

        <select name="work_group_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todos los grupos</option>
            @foreach($workGroups as $group)
                <option value="{{ $group->id }}" @selected((int) ($filters['work_group_id'] ?? 0) === $group->id)>
                    {{ $group->name }}
                </option>
            @endforeach
        </select>

        <select name="priority" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todas las prioridades</option>
            @foreach($priorities as $priority)
                <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>
                    {{ $priority->label() }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">
                Filtrar
            </button>
            <a href="{{ route('modules.tasks') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-100">
                Limpiar
            </a>
        </div>
    </form>

    @php
        $columnStyles = [
            'pending' => ['header' => 'bg-slate-100 text-slate-800 border-slate-200', 'dot' => 'bg-slate-500'],
            'in_progress' => ['header' => 'bg-blue-50 text-blue-900 border-blue-200', 'dot' => 'bg-blue-500'],
            'completed' => ['header' => 'bg-emerald-50 text-emerald-900 border-emerald-200', 'dot' => 'bg-emerald-500'],
            'incomplete' => ['header' => 'bg-rose-50 text-rose-900 border-rose-200', 'dot' => 'bg-rose-500'],
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5" data-kanban-board>
        @foreach($statuses as $status)
            @php
                $items = $columns[$status->value] ?? collect();
                $style = $columnStyles[$status->value];
            @endphp
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-slate-100/70 min-h-[26rem]"
                     data-kanban-column
                     data-status="{{ $status->value }}">
                <div class="flex items-center justify-between px-4 py-3 rounded-t-2xl border-b {{ $style['header'] }}">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full {{ $style['dot'] }}"></span>
                        <h2 class="text-sm font-semibold">{{ $status->label() }}</h2>
                    </div>
                    <span class="rounded-full bg-white/80 px-2 py-0.5 text-xs font-semibold">{{ $items->count() }}</span>
                </div>

                <div class="p-3 space-y-3 flex-1" data-kanban-list>
                    @forelse($items as $task)
                        <article draggable="true"
                                 data-kanban-card
                                 data-task-id="{{ $task->id }}"
                                 data-status-url="{{ route('tasks.status.update', $task) }}"
                                 class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs hover:border-slate-300 transition cursor-grab active:cursor-grabbing">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <a href="{{ route('tasks.show', $task) }}" class="text-sm font-semibold text-slate-900 hover:text-indigo-600 leading-snug">
                                    {{ $task->title }}
                                </a>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium bg-slate-100 text-slate-700">
                                    {{ $task->priority->label() }}
                                </span>
                            </div>

                            @if($task->workGroup)
                                <div class="mb-2">
                                    <a href="{{ route('work-groups.show', $task->workGroup) }}"
                                       class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                        Grupo: {{ $task->workGroup->name }}
                                    </a>
                                </div>
                            @endif

                            <div class="space-y-1 text-xs text-slate-600">
                                @if($task->due_at)
                                    <p>Límite: <span class="font-medium text-slate-800">{{ $task->due_at->format('d/m/Y H:i') }}</span></p>
                                @endif
                                @if($task->allocated_minutes)
                                    <p>Estimado: <span class="font-medium text-slate-800">{{ $task->allocated_minutes }} min</span></p>
                                @endif
                                @if($task->assignees->isNotEmpty())
                                    <p>Asignados: <span class="font-medium text-slate-800">{{ $task->assignees->pluck('name')->implode(', ') }}</span></p>
                                @endif
                            </div>

                            @if(isset($trafficLights[$task->id]))
                                <x-traffic-light-badge :task="$task" :traffic="$trafficLights[$task->id]" />
                            @endif

                            @if($task->status === \App\Enums\TaskStatus::Completed && $task->completedBy)
                                <div class="mt-3 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-2 text-xs text-emerald-900">
                                    <p class="font-semibold">Completada por: {{ $task->completedBy->name }}</p>
                                    @if($task->completed_at)
                                        <p class="text-[11px] text-emerald-700">{{ $task->completed_at->format('d/m/Y H:i') }}</p>
                                    @endif
                                </div>
                            @elseif($task->status === \App\Enums\TaskStatus::Incomplete && $task->closed_incomplete_at)
                                <div class="mt-3 rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-2 text-xs text-rose-900">
                                    <p class="font-semibold">Cerrada incompleta</p>
                                    <p class="text-[11px] text-rose-700">{{ $task->closed_incomplete_at->format('d/m/Y H:i') }}</p>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('tasks.status.update', $task) }}" class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="Cambiar estado"
                                        class="flex-1 rounded-md border border-slate-300 px-2 py-1 text-xs bg-white">
                                    @foreach($statuses as $option)
                                        <option value="{{ $option->value }}" @selected($task->status === $option)>
                                            {{ $option->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit"
                                        class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-700 cursor-pointer">
                                    Mover
                                </button>
                            </form>
                        </article>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Sin tareas en esta columna.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
@endsection
