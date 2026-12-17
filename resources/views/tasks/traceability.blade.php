@extends('layouts.app')

@section('title', 'Trazabilidad de Tareas — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Trazabilidad de Tareas</h1>
            <p class="text-sm text-slate-600 mt-1">Historial completo de tareas finalizadas, pendientes, en proceso y no completadas, con autoría y tiempos exactos.</p>
        </div>

        <a href="{{ route('modules.tasks') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            &larr; Volver al Tablero Kanban
        </a>
    </div>

    @php
        $completionRate = $summary['total'] > 0
            ? round(($summary['completed'] / $summary['total']) * 100)
            : 0;
    @endphp

    {{-- Tarjetas resumen KPI --}}
    <div class="mb-6 grid grid-cols-2 lg:grid-cols-6 gap-4">
        <a href="{{ route('tasks.traceability') }}"
           class="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-400 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total'] }}</p>
        </a>
        <a href="{{ route('tasks.traceability', ['status' => 'pending']) }}"
           class="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-400 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pendientes</p>
            <p class="text-2xl font-bold text-slate-700 mt-1">{{ $summary['pending'] }}</p>
        </a>
        <a href="{{ route('tasks.traceability', ['status' => 'in_progress']) }}"
           class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4 hover:border-blue-400 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-700">En proceso</p>
            <p class="text-2xl font-bold text-blue-900 mt-1">{{ $summary['in_progress'] }}</p>
        </a>
        <a href="{{ route('tasks.traceability', ['status' => 'completed']) }}"
           class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 hover:border-emerald-400 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Finalizadas</p>
            <p class="text-2xl font-bold text-emerald-900 mt-1">{{ $summary['completed'] }}</p>
        </a>
        <a href="{{ route('tasks.traceability', ['status' => 'incomplete']) }}"
           class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 hover:border-rose-400 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">No completadas</p>
            <p class="text-2xl font-bold text-rose-900 mt-1">{{ $summary['incomplete'] }}</p>
        </a>
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Cumplimiento</p>
            <p class="text-2xl font-bold text-indigo-900 mt-1">{{ $completionRate }}%</p>
        </div>
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('tasks.traceability') }}"
          class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 rounded-2xl border border-slate-200 bg-white p-4">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Buscar tarea..."
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm">

        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>

        <select name="origin" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todo origen</option>
            <option value="recurring" @selected($filters['origin'] === 'recurring')>Solo recurrentes</option>
            <option value="manual" @selected($filters['origin'] === 'manual')>Solo manuales</option>
        </select>

        <select name="work_group_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todos los grupos</option>
            @foreach($workGroups as $group)
                <option value="{{ $group->id }}" @selected((int) $filters['work_group_id'] === $group->id)>
                    {{ $group->name }}
                </option>
            @endforeach
        </select>

        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" title="Desde"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm">

        <div class="flex gap-2">
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" title="Hasta"
                   class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
            <button type="submit"
                    class="rounded-lg px-3 py-2 text-xs font-semibold text-white cursor-pointer shrink-0"
                    style="background-color: var(--app-primary)">
                Filtrar
            </button>
        </div>
    </form>

    {{-- Tabla de Trazabilidad --}}
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3">Tarea / Origen</th>
                    <th class="px-5 py-3">Estado</th>
                    <th class="px-5 py-3">Responsables</th>
                    <th class="px-5 py-3">Programación</th>
                    <th class="px-5 py-3">Auditoría / Cierre</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($tasks as $task)
                    @php
                        $statusStyle = match ($task->status) {
                            \App\Enums\TaskStatus::Pending => 'bg-slate-100 text-slate-700',
                            \App\Enums\TaskStatus::InProgress => 'bg-blue-100 text-blue-800',
                            \App\Enums\TaskStatus::Completed => 'bg-emerald-100 text-emerald-800',
                            \App\Enums\TaskStatus::Incomplete => 'bg-rose-100 text-rose-800',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-4 align-top">
                            <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                {{ $task->title }}
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                @if($task->recurring_task_id)
                                    <span class="rounded-md bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-700">
                                        Recurrente
                                    </span>
                                @endif
                                @if($task->workGroup)
                                    <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                        Grupo: {{ $task->workGroup->name }}
                                    </span>
                                @else
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        Individual
                                    </span>
                                @endif
                            </div>
                        </td>

                        <td class="px-5 py-4 align-top whitespace-nowrap">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusStyle }}">
                                {{ $task->status->label() }}
                            </span>
                            <p class="text-[11px] text-slate-400 mt-1">Prioridad: {{ $task->priority->label() }}</p>
                        </td>

                        <td class="px-5 py-4 align-top text-xs text-slate-600">
                            <p><span class="text-slate-400">Creada por:</span> <strong class="text-slate-800">{{ $task->creator->name }}</strong></p>
                            @if($task->assignees->isNotEmpty())
                                <p class="mt-1"><span class="text-slate-400">Asignados:</span> {{ $task->assignees->pluck('name')->implode(', ') }}</p>
                            @endif
                        </td>

                        <td class="px-5 py-4 align-top text-xs text-slate-600 whitespace-nowrap">
                            <p><span class="text-slate-400">Inicio:</span> {{ $task->started_at?->format('d/m/Y H:i') ?? '—' }}</p>
                            <p class="mt-0.5"><span class="text-slate-400">Límite:</span> {{ $task->due_at?->format('d/m/Y H:i') ?? '—' }}</p>
                            @if($task->allocated_minutes)
                                <p class="mt-0.5"><span class="text-slate-400">Estimado:</span> {{ $task->allocated_minutes }} min</p>
                            @endif
                        </td>

                        <td class="px-5 py-4 align-top text-xs">
                            @if($task->status === \App\Enums\TaskStatus::Completed)
                                <p class="font-semibold text-emerald-700">
                                    Completada por: {{ $task->completedBy?->name ?? 'Sistema' }}
                                </p>
                                <p class="text-emerald-600 mt-0.5">{{ $task->completed_at?->format('d/m/Y H:i:s') ?? '—' }}</p>
                            @elseif($task->status === \App\Enums\TaskStatus::Incomplete)
                                <p class="font-semibold text-rose-700">Cerrada sin terminar</p>
                                <p class="text-rose-600 mt-0.5">{{ $task->closed_incomplete_at?->format('d/m/Y H:i:s') ?? '—' }}</p>
                            @else
                                <p class="text-slate-500">En curso / abierta</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Actualizada: {{ $task->updated_at?->format('d/m/Y H:i') }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">No se encontraron tareas con los filtros aplicados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $tasks->links() }}
    </div>
@endsection
