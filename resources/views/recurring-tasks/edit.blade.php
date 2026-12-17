@extends('layouts.app')

@section('title', 'Personalizar Tarea Recurrente — ' . config('app.name'))

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('modules.recurring_tasks') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver al calendario</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Personalizar: {{ $recurringTask->title }}</h1>
        </div>

        <form method="POST" action="{{ route('recurring-tasks.update', $recurringTask) }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Título de la tarea</label>
                <input id="title" name="title" type="text" value="{{ old('title', $recurringTask->title) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Descripción</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $recurringTask->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="frequency" class="block text-sm font-medium text-slate-700 mb-1">Frecuencia</label>
                    <select id="frequency" name="frequency" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($frequencies as $freq)
                            <option value="{{ $freq->value }}" @selected(old('frequency', $recurringTask->frequency->value) === $freq->value)>
                                {{ $freq->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="interval_every" class="block text-sm font-medium text-slate-700 mb-1">Repetir cada</label>
                    <input id="interval_every" name="interval_every" type="number" min="1" max="365"
                           value="{{ old('interval_every', $recurringTask->interval_every) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="day_of_month" class="block text-sm font-medium text-slate-700 mb-1">Día del mes (si es Mensual)</label>
                    <input id="day_of_month" name="day_of_month" type="number" min="1" max="31"
                           value="{{ old('day_of_month', $recurringTask->day_of_month) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Días de la semana (si es Semanal)</p>
                @php $selectedDays = array_map('intval', (array) old('days_of_week', $recurringTask->days_of_week ?? [])); @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($dayNames as $num => $label)
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="days_of_week[]" value="{{ $num }}"
                                   @checked(in_array($num, $selectedDays, true))
                                   class="rounded border-slate-300">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-slate-700 mb-1">Fecha de inicio</label>
                    <input id="start_date" name="start_date" type="date"
                           value="{{ old('start_date', $recurringTask->start_date->toDateString()) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1">Fecha fin (opcional)</label>
                    <input id="end_date" name="end_date" type="date"
                           value="{{ old('end_date', $recurringTask->end_date?->toDateString()) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="scheduled_time" class="block text-sm font-medium text-slate-700 mb-1">Hora programada</label>
                    <input id="scheduled_time" name="scheduled_time" type="time"
                           value="{{ old('scheduled_time', substr((string) $recurringTask->scheduled_time, 0, 5)) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label for="work_group_id" class="block text-sm font-medium text-slate-700 mb-1">Grupo</label>
                    <select id="work_group_id" name="work_group_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Individual</option>
                        @foreach($workGroups as $group)
                            <option value="{{ $group->id }}" @selected((int) old('work_group_id', $recurringTask->work_group_id) === $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="priority" class="block text-sm font-medium text-slate-700 mb-1">Prioridad</label>
                    <select id="priority" name="priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', $recurringTask->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="allocated_minutes" class="block text-sm font-medium text-slate-700 mb-1">Duración (min)</label>
                    <input id="allocated_minutes" name="allocated_minutes" type="number" min="1" max="43200"
                           value="{{ old('allocated_minutes', $recurringTask->allocated_minutes) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="color" class="block text-sm font-medium text-slate-700 mb-1">Color calendario</label>
                    <input id="color" name="color" type="color" value="{{ old('color', $recurringTask->color) }}"
                           class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1">
                </div>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           @checked(old('is_active', $recurringTask->is_active ? '1' : '0') == '1')
                           class="rounded border-slate-300">
                    <span>Programación activa</span>
                </label>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Asignar a usuarios</p>
                @php $selectedAssignees = array_map('intval', (array) old('assignees', $assignedUserIds)); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-44 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach($users as $userOption)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="assignees[]" value="{{ $userOption->id }}"
                                   @checked(in_array($userOption->id, $selectedAssignees, true))
                                   class="rounded border-slate-300">
                            <span>{{ $userOption->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('modules.recurring_tasks') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white cursor-pointer hover:opacity-90"
                        style="background-color: var(--app-primary)">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
