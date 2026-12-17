@extends('layouts.app')

@section('title', 'Grupos de Trabajo — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Grupos de Trabajo</h1>
            <p class="text-sm text-slate-600 mt-1">Organiza equipos colaborativos, asigna miembros y haz seguimiento de tareas grupales.</p>
        </div>

        <a href="{{ route('work-groups.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            + Nuevo grupo
        </a>
    </div>

    @if($workGroups->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">
            Aún no perteneces a ningún grupo de trabajo. Crea uno para comenzar.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($workGroups as $group)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 flex flex-col justify-between shadow-xs">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('work-groups.show', $group) }}" class="text-lg font-semibold text-slate-900 hover:text-indigo-600">
                                {{ $group->name }}
                            </a>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $group->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $group->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>

                        <p class="text-sm text-slate-600 mt-2 line-clamp-2">
                            {{ $group->description ?: 'Sin descripción.' }}
                        </p>

                        <div class="mt-4 flex items-center gap-4 text-xs text-slate-500">
                            <span><strong class="text-slate-800">{{ $group->members_count }}</strong> miembros</span>
                            <span><strong class="text-slate-800">{{ $group->tasks_count }}</strong> tareas</span>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('work-groups.show', $group) }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                            Ver detalle y tareas &rarr;
                        </a>
                        @can('update', $group)
                            <a href="{{ route('work-groups.edit', $group) }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">
                                Editar
                            </a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $workGroups->links() }}
        </div>
    @endif
@endsection
