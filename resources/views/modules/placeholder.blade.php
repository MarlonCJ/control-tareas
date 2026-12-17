@extends('layouts.app')

@section('title', $module->label() . ' — ' . config('app.name'))

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-8">
        <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
            Acceso autorizado ({{ $module->value }})
        </span>
        <h1 class="text-2xl font-bold text-slate-900 mt-4">{{ $module->label() }}</h1>
        <p class="text-sm text-slate-600 mt-2">{{ $module->description() }}</p>
        <p class="text-xs text-slate-500 mt-6">
            Módulo protegido por el middleware <code>EnsureUserHasModule</code>. Su funcionalidad completa se implementará en la siguiente fase.
        </p>
    </div>
@endsection
