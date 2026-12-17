@extends('layouts.app')

@section('title', 'Línea Temporal y Disponibilidad — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Línea Temporal y Disponibilidad</h1>
            <p class="text-sm text-slate-600 mt-1">Cruce de horarios de estudio, tareas programadas, semáforo en vivo y tiempo libre disponible (06:00–23:00).</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg border border-slate-300 bg-white p-1">
                <a href="{{ route('modules.timeline', ['mode' => 'day', 'date' => $referenceDate->toDateString()]) }}"
                   class="px-3 py-1 rounded-md text-xs font-semibold {{ $mode === 'day' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Diaria
                </a>
                <a href="{{ route('modules.timeline', ['mode' => 'week', 'date' => $referenceDate->toDateString()]) }}"
                   class="px-3 py-1 rounded-md text-xs font-semibold {{ $mode === 'week' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Semanal
                </a>
            </div>

            <a href="{{ route('modules.timeline', ['mode' => $mode, 'date' => $prevDate]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                &larr; Anterior
            </a>
            <a href="{{ route('modules.timeline', ['mode' => $mode, 'date' => now()->toDateString()]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                Hoy
            </a>
            <a href="{{ route('modules.timeline', ['mode' => $mode, 'date' => $nextDate]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                Siguiente &rarr;
            </a>
        </div>
    </div>

    @php
        $formatMinutes = static function (int $mins): string {
            $h = intdiv($mins, 60);
            $m = $mins % 60;
            return $h > 0 ? "{$h}h {$m}m" : "{$m}m";
        };
    @endphp

    <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tiempo ocupado</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $formatMinutes($timeline['total_busy_minutes']) }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Tiempo libre disponible</p>
            <p class="text-2xl font-bold text-emerald-900 mt-1">{{ $formatMinutes($timeline['total_free_minutes']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Semáforo de tareas</p>
            <div class="mt-2 flex flex-wrap gap-2 text-xs font-medium">
                <span class="rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5">&gt;50% Verde</span>
                <span class="rounded-full bg-amber-100 text-amber-800 px-2 py-0.5">20–50% Naranja</span>
                <span class="rounded-full bg-rose-100 text-rose-800 px-2 py-0.5">&lt;20% Rojo</span>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @foreach($timeline['days'] as $day)
            <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 capitalize">
                            {{ $day['date']->translatedFormat('l, d \d\e F \d\e Y') }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            Ocupado: {{ $formatMinutes($day['busy_minutes']) }} ({{ $day['occupancy_percent'] }}%) &middot;
                            Libre disponible: <strong class="text-emerald-700">{{ $formatMinutes($day['free_minutes']) }}</strong>
                        </p>
                    </div>
                    <div class="w-full sm:w-48 h-2.5 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $day['occupancy_percent'] }}%"></div>
                    </div>
                </div>

                <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bloques ocupados</h3>

                        @forelse($day['blocks'] as $block)
                            @if($block['type'] === 'study')
                                <div class="rounded-xl border border-slate-200 p-4 flex items-start justify-between gap-3"
                                     style="border-left: 4px solid {{ $block['color'] }}">
                                    <div>
                                        <span class="inline-flex rounded-full bg-blue-50 text-blue-700 px-2 py-0.5 text-[11px] font-semibold">
                                            Estudio
                                        </span>
                                        <p class="font-semibold text-slate-900 mt-1">{{ $block['title'] }}</p>
                                        @if($block['subtitle'])
                                            <p class="text-xs text-slate-500">{{ $block['subtitle'] }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-xs font-mono font-semibold text-slate-800">{{ $block['start'] }} – {{ $block['end'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $block['duration_minutes'] }} min</p>
                                    </div>
                                </div>
                            @else
                                @php $taskObj = $block['task']; @endphp
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <span class="inline-flex rounded-full bg-indigo-50 text-indigo-700 px-2 py-0.5 text-[11px] font-semibold">
                                                Tarea ({{ $taskObj->status->label() }})
                                            </span>
                                            <a href="{{ route('tasks.show', $taskObj) }}" class="block font-semibold text-slate-900 hover:text-indigo-600 mt-1">
                                                {{ $block['title'] }}
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $block['subtitle'] }}</p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <p class="text-xs font-mono font-semibold text-slate-800">{{ $block['start'] }} – {{ $block['end'] }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $block['duration_minutes'] }} min</p>
                                        </div>
                                    </div>

                                    <x-traffic-light-badge :task="$taskObj" :traffic="$block['traffic']" />
                                </div>
                            @endif
                        @empty
                            <p class="text-sm text-slate-400">No hay bloques de estudio ni tareas programadas para este día.</p>
                        @endforelse
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Franjas libres disponibles</h3>
                        @forelse($day['free_slots'] as $slot)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="font-mono font-semibold text-emerald-900">{{ $slot['start'] }} – {{ $slot['end'] }}</span>
                                <span class="text-emerald-700 font-medium">{{ $formatMinutes($slot['minutes']) }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Sin franjas libres mayores a 15 minutos.</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @endforeach
    </div>
@endsection
