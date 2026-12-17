@extends('layouts.app')

@section('title', 'Panel Principal — ' . config('app.name'))

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Hola, {{ $user->name }}</h1>
            <p class="text-sm text-slate-600 mt-1">
                Rol actual: <span class="font-medium text-slate-900">{{ $user->role->label() }}</span>.
                Estos son los módulos habilitados para tu cuenta.
            </p>
        </div>

        @if($user->isAdmin())
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Gestionar usuarios y módulos
            </a>
        @endif
    </div>

    @if($enabledModules->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-900">
            <h2 class="font-semibold">Aún no tienes módulos habilitados</h2>
            <p class="text-sm mt-1">Solicita a un administrador que active los módulos correspondientes a tu perfil.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($enabledModules as $module)
                <a href="{{ route('modules.' . $module->key->value) }}"
                   class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-slate-400 transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                            Activo
                        </span>
                        <span class="text-xs font-mono text-slate-400">{{ $module->key->value }}</span>
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 group-hover:text-indigo-600">{{ $module->name }}</h2>
                    <p class="text-sm text-slate-600 mt-2">{{ $module->description }}</p>
                </a>
            @endforeach
        </div>
    @endif
@endsection
