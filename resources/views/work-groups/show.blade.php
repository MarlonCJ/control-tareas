@extends('layouts.app')

@section('title', $workGroup->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('modules.work_groups') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver a grupos</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $workGroup->name }}</h1>
            <p class="text-sm text-slate-600 mt-1">{{ $workGroup->description ?: 'Sin descripción.' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()?->hasModule(\App\Enums\ModuleKey::Tasks))
                <a href="{{ route('tasks.create', ['work_group_id' => $workGroup->id]) }}"
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    + Nueva tarea grupal
                </a>
            @endif

            @can('update', $workGroup)
                <a href="{{ route('work-groups.edit', $workGroup) }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Editar grupo
                </a>
            @endcan

            @can('delete', $workGroup)
                <form method="POST" action="{{ route('work-groups.destroy', $workGroup) }}"
                      onsubmit="return confirm('¿Deseas eliminar este grupo?');">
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
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Tareas del grupo ({{ $workGroup->tasks->count() }})</h2>
                    @if(auth()->user()?->hasModule(\App\Enums\ModuleKey::Tasks))
                        <a href="{{ route('modules.tasks', ['work_group_id' => $workGroup->id]) }}" class="text-xs font-medium text-indigo-600 hover:underline">
                            Abrir en Kanban &rarr;
                        </a>
                    @endif
                </div>

                @if($workGroup->tasks->isEmpty())
                    <p class="p-6 text-sm text-slate-500">Este grupo aún no tiene tareas asignadas.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($workGroup->tasks as $task)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        @if(auth()->user()?->hasModule(\App\Enums\ModuleKey::Tasks))
                                            <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                                {{ $task->title }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $task->title }}</span>
                                        @endif
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                            {{ $task->status->label() }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-500 mt-1">
                                        Creada por {{ $task->creator->name }}
                                        @if($task->due_at)
                                            &middot; Límite: {{ $task->due_at->format('d/m/Y H:i') }}
                                        @endif
                                    </p>

                                    @if($task->status === \App\Enums\TaskStatus::Completed && $task->completedBy)
                                        <p class="text-xs font-semibold text-emerald-700 mt-1.5">
                                            Completada por: {{ $task->completedBy->name }}
                                            @if($task->completed_at)
                                                ({{ $task->completed_at->format('d/m/Y H:i') }})
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
                Miembros ({{ $workGroup->members->count() }})
            </h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach($workGroup->members as $member)
                    <li class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium text-slate-900">{{ $member->name }}</p>
                            <p class="text-xs text-slate-500">{{ $member->email }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $member->pivot->role === 'leader' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ \App\Enums\WorkGroupRole::tryFrom((string) $member->pivot->role)?->label() ?? $member->pivot->role }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
@endsection
