@extends('layouts.app')

@section('title', 'Tablero de Tareas — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tablero Kanban de Tareas</h1>
            <p class="text-sm text-slate-600 mt-1">Arrastra tarjetas o cambia su estado para registrar avances y trazabilidad.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tasks.traceability') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Ver trazabilidad
            </a>
            <a href="{{ route('tasks.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                + Nueva tarea
            </a>
        </div>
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

                            @if($task->workGroup || $task->recurring_task_id)
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    @if($task->recurring_task_id)
                                        <span class="inline-flex items-center rounded-md bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-700">
                                            Recurrente
                                        </span>
                                    @endif
                                    @if($task->workGroup)
                                        <a href="{{ route('work-groups.show', $task->workGroup) }}"
                                           class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                            Grupo: {{ $task->workGroup->name }}
                                        </a>
                                    @endif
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
                            @elseif($task->status === \App\Enums\TaskStatus::Incomplete)
                                <div class="mt-3 rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-2 text-xs text-rose-900">
                                    <p class="font-semibold">Cerrada incompleta</p>
                                    @if($task->closed_incomplete_at)
                                        <p class="text-[11px] text-rose-700">{{ $task->closed_incomplete_at->format('d/m/Y H:i') }}</p>
                                    @endif
                                    @can('updateStatus', $task)
                                        <form method="POST" action="{{ route('tasks.reactivate', $task) }}" class="mt-2">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-md bg-amber-500 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-600 transition cursor-pointer">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                                </svg>
                                                Reactivar tarea
                                            </button>
                                        </form>
                                    @endcan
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

                            <div class="mt-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('tasks.show', $task) }}"
                                       class="font-medium text-slate-600 hover:text-slate-900">
                                        Ver
                                    </a>
                                    @can('update', $task)
                                        <a href="{{ route('tasks.edit', $task) }}"
                                           class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:text-indigo-800">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                            </svg>
                                            Personalizar
                                        </a>
                                    @endcan
                                </div>

                                @can('delete', $task)
                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                                          onsubmit="return confirm('¿Deseas eliminar esta tarea?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                            Eliminar
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </article>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Sin tareas en esta columna.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
@endsection
