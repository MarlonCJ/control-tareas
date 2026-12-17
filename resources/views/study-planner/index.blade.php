@extends('layouts.app')

@section('title', 'Planificador de Estudio — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Planificador de Estudio y Horarios</h1>
            <p class="text-sm text-slate-600 mt-1">Organiza tus bloques de estudio puntuales o recurrentes y vincula tareas específicas.</p>
        </div>

        <div class="flex items-center gap-2">
            @if(auth()->user()?->hasModule(\App\Enums\ModuleKey::Timeline))
                <a href="{{ route('modules.timeline') }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Ver Línea Temporal
                </a>
            @endif
            <a href="{{ route('study-planner.create') }}"
               class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                + Nuevo bloque de estudio
            </a>
        </div>
    </div>

    @if($schedules->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">
            Aún no has creado bloques de horario de estudio. Crea tu primer bloque para reflejarlo en la Línea Temporal.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($schedules as $schedule)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between"
                     style="border-top: 4px solid {{ $schedule->color }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">{{ $schedule->subject }}</h2>
                                @if($schedule->topic)
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $schedule->topic }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ $schedule->duration_minutes }} min
                            </span>
                        </div>

                        <div class="mt-3 text-xs text-slate-600 space-y-1">
                            <p>
                                @if($schedule->is_recurring)
                                    <span class="font-semibold text-indigo-700">Recurrente:</span>
                                    Todos los {{ $dayNames[$schedule->day_of_week] ?? 'días' }}
                                @else
                                    <span class="font-semibold text-slate-800">Fecha:</span>
                                    {{ $schedule->study_date?->format('d/m/Y') }}
                                @endif
                            </p>
                            <p>
                                <span class="font-semibold text-slate-800">Horario:</span>
                                {{ substr((string) $schedule->start_time, 0, 5) }} – {{ substr((string) $schedule->end_time, 0, 5) }}
                            </p>
                        </div>

                        @if($schedule->tasks->isNotEmpty())
                            <div class="mt-4 pt-3 border-t border-slate-100">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Tareas asociadas</p>
                                <ul class="space-y-1 text-xs text-slate-700">
                                    @foreach($schedule->tasks as $linkedTask)
                                        <li class="flex items-center justify-between gap-2">
                                            <span class="truncate">{{ $linkedTask->title }}</span>
                                            <span class="text-[11px] text-slate-400">{{ $linkedTask->status->label() }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                        <a href="{{ route('study-planner.edit', $schedule) }}"
                           class="text-xs font-medium text-slate-700 hover:text-slate-900">
                            Editar
                        </a>
                        <form method="POST" action="{{ route('study-planner.destroy', $schedule) }}"
                              onsubmit="return confirm('¿Eliminar este bloque de estudio?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $schedules->links() }}
        </div>
    @endif
@endsection
