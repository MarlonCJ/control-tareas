@extends('layouts.app')

@section('title', 'Tareas Recurrentes y Calendario — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tareas Recurrentes Programadas</h1>
            <p class="text-sm text-slate-600 mt-1">Visualiza tus tareas periódicas en el calendario mensual y genéralas automáticamente en el tablero Kanban.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('recurring-tasks.generate-today') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Generar hoy en Kanban
                </button>
            </form>
            <a href="{{ route('recurring-tasks.create') }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold text-white hover:opacity-90 transition"
               style="background-color: var(--app-primary)">
                + Nueva tarea recurrente
            </a>
        </div>
    </div>

    {{-- Calendario Mensual --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden mb-8">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-900 capitalize">
                {{ $calendar['month']->translatedFormat('F Y') }}
            </h2>

            <div class="flex items-center gap-2">
                <a href="{{ route('modules.recurring_tasks', ['month' => $prevMonth]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    &larr; Mes anterior
                </a>
                <a href="{{ route('modules.recurring_tasks') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    Hoy
                </a>
                <a href="{{ route('modules.recurring_tasks', ['month' => $nextMonth]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    Mes siguiente &rarr;
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <div class="min-w-[780px]">
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/70 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">
                    @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $dow)
                        <div class="py-2.5 border-r last:border-r-0 border-slate-200">{{ $dow }}</div>
                    @endforeach
                </div>

                <div class="divide-y divide-slate-200">
                    @foreach($calendar['weeks'] as $week)
                        <div class="grid grid-cols-7 divide-x divide-slate-200">
                            @foreach($week as $cell)
                                <div class="min-h-[7.5rem] p-2 {{ $cell['in_month'] ? 'bg-white' : 'bg-slate-50/60 text-slate-400' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $cell['is_today'] ? 'text-white' : ($cell['in_month'] ? 'text-slate-700' : 'text-slate-400') }}"
                                              @if($cell['is_today']) style="background-color: var(--app-accent)" @endif>
                                            {{ $cell['date']->day }}
                                        </span>
                                        @if(count($cell['events']) > 0)
                                            <span class="text-[10px] font-medium text-slate-400">{{ count($cell['events']) }}</span>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        @foreach($cell['events'] as $event)
                                            @php $rt = $event['task']; @endphp
                                            <a href="{{ route('recurring-tasks.edit', $rt) }}"
                                               title="{{ $rt->title }} ({{ $event['time'] }} — {{ $rt->frequency->label() }})"
                                               class="block truncate rounded-md px-1.5 py-1 text-[11px] font-medium text-white hover:opacity-90 transition"
                                               style="background-color: {{ $rt->color }}">
                                                <span class="font-mono opacity-90">{{ $event['time'] }}</span>
                                                {{ $rt->title }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Listado de programaciones recurrentes --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Programaciones configuradas ({{ $recurringTasks->count() }})</h2>
        </div>

        @if($recurringTasks->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                Aún no tienes tareas recurrentes programadas. Crea una para verla reflejada en el calendario.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($recurringTasks as $rt)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:bg-slate-50/70">
                        <div class="flex items-start gap-3">
                            <span class="mt-1 h-3.5 w-3.5 rounded-full shrink-0" style="background-color: {{ $rt->color }}"></span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-900">{{ $rt->title }}</h3>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $rt->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $rt->is_active ? 'Activa' : 'Pausada' }}
                                    </span>
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                        {{ $rt->frequency->label() }} (cada {{ $rt->interval_every }})
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600 mt-1">
                                    Hora: <strong>{{ substr((string) $rt->scheduled_time, 0, 5) }}</strong>
                                    &middot; Inicio: {{ $rt->start_date->format('d/m/Y') }}
                                    @if($rt->end_date)
                                        &middot; Fin: {{ $rt->end_date->format('d/m/Y') }}
                                    @endif
                                    @if($rt->frequency === \App\Enums\RecurrenceFrequency::Weekly && !empty($rt->days_of_week))
                                        &middot; Días:
                                        {{ collect($rt->days_of_week)->map(fn ($d) => $dayNames[(int) $d] ?? $d)->implode(', ') }}
                                    @elseif($rt->frequency === \App\Enums\RecurrenceFrequency::Monthly && $rt->day_of_month)
                                        &middot; Día {{ $rt->day_of_month }} de cada mes
                                    @endif
                                </p>

                                @if($rt->workGroup)
                                    <p class="text-xs text-indigo-600 mt-0.5">Grupo: {{ $rt->workGroup->name }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            @can('update', $rt)
                                <a href="{{ route('recurring-tasks.edit', $rt) }}"
                                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Personalizar
                                </a>
                            @endcan
                            @can('delete', $rt)
                                <form method="POST" action="{{ route('recurring-tasks.destroy', $rt) }}"
                                      onsubmit="return confirm('¿Deseas eliminar esta tarea recurrente?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        Eliminar
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
