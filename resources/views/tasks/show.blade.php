@extends('layouts.app')

@section('title', $task->title . ' — ' . config('app.name'))

@section('content')
    <div class="max-w-4xl">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('modules.tasks') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver al tablero</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $task->title }}</h1>
            </div>

            <div class="flex items-center gap-2">
                @can('update', $task)
                    <a href="{{ route('tasks.edit', $task) }}"
                       class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Personalizar tarea
                    </a>
                @endcan
                @can('delete', $task)
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                          onsubmit="return confirm('¿Deseas eliminar esta tarea?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                            Eliminar
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500 mb-3">Descripción</h2>
                    <p class="text-sm text-slate-700 whitespace-pre-line">
                        {{ $task->description ?: 'Sin descripción registrada.' }}
                    </p>
                </div>

                @if($task->status === \App\Enums\TaskStatus::Completed && $task->completedBy)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-950">
                        <h2 class="text-sm font-semibold">Trazabilidad de finalización</h2>
                        <p class="text-sm mt-1">
                            Completada por <span class="font-bold">{{ $task->completedBy->name }}</span>
                            ({{ $task->completedBy->email }})
                            @if($task->completed_at)
                                el <span class="font-semibold">{{ $task->completed_at->format('d/m/Y H:i:s') }}</span>.
                            @endif
                        </p>
                    </div>
                @elseif($task->status === \App\Enums\TaskStatus::Incomplete)
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-950">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold">Tarea no completada</h2>
                                <p class="text-sm mt-1">
                                    Marcada como incompleta
                                    @if($task->closed_incomplete_at)
                                        el <span class="font-semibold">{{ $task->closed_incomplete_at->format('d/m/Y H:i:s') }}</span>.
                                    @endif
                                </p>
                            </div>
                        </div>

                        @can('updateStatus', $task)
                            <form method="POST" action="{{ route('tasks.reactivate', $task) }}" class="mt-4 pt-4 border-t border-rose-200/80 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                @csrf
                                <div>
                                    <label for="reactivate_minutes" class="block text-xs font-medium text-rose-900 mb-1">Nuevo tiempo (min)</label>
                                    <input id="reactivate_minutes" name="allocated_minutes" type="number" min="1" max="43200"
                                           value="{{ $task->allocated_minutes ?: 30 }}"
                                           class="w-full rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-sm text-slate-900">
                                </div>
                                <div>
                                    <label for="reactivate_status" class="block text-xs font-medium text-rose-900 mb-1">Reactivar como</label>
                                    <select id="reactivate_status" name="target_status"
                                            class="w-full rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-sm text-slate-900">
                                        <option value="in_progress">En proceso (iniciar ahora)</option>
                                        <option value="pending">Pendiente</option>
                                    </select>
                                </div>
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600 transition cursor-pointer">
                                    Reactivar tarea
                                </button>
                            </form>
                        @endcan
                    </div>
                @endif
            </div>

            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3 text-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Estado actual</h2>

                    @if(isset($traffic))
                        <x-traffic-light-badge :task="$task" :traffic="$traffic" />
                    @endif

                    <form method="POST" action="{{ route('tasks.status.update', $task) }}" class="flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected($task->status === $status)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">
                            Aplicar
                        </button>
                    </form>

                    <dl class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Prioridad</dt>
                            <dd class="font-medium text-slate-900">{{ $task->priority->label() }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Tipo</dt>
                            <dd class="font-medium text-slate-900">
                                @if($task->workGroup)
                                    <a href="{{ route('work-groups.show', $task->workGroup) }}" class="text-indigo-600 hover:underline">
                                        Grupo: {{ $task->workGroup->name }}
                                    </a>
                                @else
                                    Individual
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Creada por</dt>
                            <dd class="font-medium text-slate-900">{{ $task->creator->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Duración estimada</dt>
                            <dd class="font-medium text-slate-900">{{ $task->allocated_minutes ? $task->allocated_minutes . ' min' : 'No definida' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Inicio</dt>
                            <dd class="font-medium text-slate-900">{{ $task->started_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Límite</dt>
                            <dd class="font-medium text-slate-900">{{ $task->due_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Asignados</h2>
                    @if($task->assignees->isEmpty())
                        <p class="text-xs text-slate-500">Sin usuarios asignados específicamente.</p>
                    @else
                        <ul class="space-y-2 text-sm">
                            @foreach($task->assignees as $assignee)
                                <li class="flex items-center justify-between">
                                    <span class="font-medium text-slate-800">{{ $assignee->name }}</span>
                                    <span class="text-xs text-slate-400">{{ $assignee->email }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>
        </div>
    </div>
@endsection
