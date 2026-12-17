@extends('layouts.app')

@section('title', 'Nueva Tarea — ' . config('app.name'))

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('modules.tasks') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver al tablero</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Crear nueva tarea</h1>
        </div>

        <form method="POST" action="{{ route('tasks.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Título</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Descripción</label>
                <textarea id="description" name="description" rows="4"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="work_group_id" class="block text-sm font-medium text-slate-700 mb-1">Grupo de trabajo</label>
                    <select id="work_group_id" name="work_group_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Individual (sin grupo)</option>
                        @foreach($workGroups as $group)
                            <option value="{{ $group->id }}" @selected((int) old('work_group_id', $preselectedGroupId) === $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Estado inicial</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', 'pending') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="priority" class="block text-sm font-medium text-slate-700 mb-1">Prioridad</label>
                    <select id="priority" name="priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="allocated_minutes" class="block text-sm font-medium text-slate-700 mb-1">Duración estimada (min)</label>
                    <input id="allocated_minutes" name="allocated_minutes" type="number" min="1" max="43200" value="{{ old('allocated_minutes') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="started_at" class="block text-sm font-medium text-slate-700 mb-1">Inicio programado</label>
                    <input id="started_at" name="started_at" type="datetime-local" value="{{ old('started_at') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="due_at" class="block text-sm font-medium text-slate-700 mb-1">Fecha / hora límite</label>
                    <input id="due_at" name="due_at" type="datetime-local" value="{{ old('due_at') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Asignar a usuarios</p>
                @php $selectedAssignees = array_map('intval', (array) old('assignees', [auth()->id()])); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach($users as $userOption)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="assignees[]" value="{{ $userOption->id }}"
                                   @checked(in_array($userOption->id, $selectedAssignees, true))
                                   class="rounded border-slate-300">
                            <span>{{ $userOption->name }} <span class="text-xs text-slate-400">({{ $userOption->email }})</span></span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('modules.tasks') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Guardar tarea
                </button>
            </div>
        </form>
    </div>
@endsection
