@extends('layouts.app')

@section('title', 'Editar Bloque de Estudio — ' . config('app.name'))

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('modules.study_planner') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver al planificador</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Editar: {{ $schedule->subject }}</h1>
        </div>

        <form method="POST" action="{{ route('study-planner.update', $schedule) }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="subject" class="block text-sm font-medium text-slate-700 mb-1">Materia / Área</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject', $schedule->subject) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="topic" class="block text-sm font-medium text-slate-700 mb-1">Tema específico</label>
                    <input id="topic" name="topic" type="text" value="{{ old('topic', $schedule->topic) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 pb-2">
                        <input type="hidden" name="is_recurring" value="0">
                        <input type="checkbox" name="is_recurring" value="1"
                               @checked(old('is_recurring', $schedule->is_recurring ? '1' : '0') == '1')
                               class="rounded border-slate-300">
                        <span>Repetir cada semana</span>
                    </label>
                </div>

                <div>
                    <label for="study_date" class="block text-sm font-medium text-slate-700 mb-1">Fecha (si es puntual)</label>
                    <input id="study_date" name="study_date" type="date"
                           value="{{ old('study_date', $schedule->study_date?->toDateString()) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="day_of_week" class="block text-sm font-medium text-slate-700 mb-1">Día (si es recurrente)</label>
                    <select id="day_of_week" name="day_of_week" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Seleccionar día</option>
                        @foreach($dayNames as $dayNum => $dayLabel)
                            <option value="{{ $dayNum }}" @selected((int) old('day_of_week', $schedule->day_of_week) === $dayNum)>{{ $dayLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">Hora inicio</label>
                    <input id="start_time" name="start_time" type="time"
                           value="{{ old('start_time', substr((string) $schedule->start_time, 0, 5)) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">Hora fin</label>
                    <input id="end_time" name="end_time" type="time"
                           value="{{ old('end_time', substr((string) $schedule->end_time, 0, 5)) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="color" class="block text-sm font-medium text-slate-700 mb-1">Color identificador</label>
                    <input id="color" name="color" type="color" value="{{ old('color', $schedule->color) }}"
                           class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1">
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notas</label>
                <textarea id="notes" name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $schedule->notes) }}</textarea>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Asociar tareas a este bloque</p>
                @php $selectedTasks = array_map('intval', (array) old('tasks', $linkedTaskIds)); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach($tasks as $taskOption)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="tasks[]" value="{{ $taskOption->id }}"
                                   @checked(in_array($taskOption->id, $selectedTasks, true))
                                   class="rounded border-slate-300">
                            <span class="truncate">{{ $taskOption->title }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('modules.study_planner') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
