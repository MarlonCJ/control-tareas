@extends('layouts.app')

@section('title', 'Administración de Usuarios — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Usuarios y Módulos</h1>
            <p class="text-sm text-slate-600 mt-1">Administra cuentas, roles y permisos modulares por usuario.</p>
        </div>

        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            + Nuevo usuario
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 flex gap-2 max-w-md">
        <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por nombre o correo..."
               class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
        <button type="submit"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
            Buscar
        </button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3">Usuario</th>
                    <th class="px-5 py-3">Rol / Estado</th>
                    <th class="px-5 py-3">Módulos habilitados</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                    @php
                        $enabledIds = $user->modules->filter(fn ($m) => (bool) $m->pivot->enabled)->pluck('id')->all();
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-4 align-top">
                            <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $user->email }}</p>
                        </td>
                        <td class="px-5 py-4 align-top">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->isAdmin() ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $user->role->label() }}
                                </span>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $user->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4 align-top">
                            @if($user->isAdmin())
                                <span class="text-xs text-indigo-700 font-medium">Acceso total (Administrador)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.modules.sync', $user) }}" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    @method('PATCH')
                                    @foreach($modules as $module)
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="checkbox" name="modules[]" value="{{ $module->id }}"
                                                   @checked(in_array($module->id, $enabledIds, true))
                                                   class="rounded border-slate-300">
                                            <span>{{ $module->name }}</span>
                                        </label>
                                    @endforeach
                                    <button type="submit"
                                            class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-700 cursor-pointer">
                                        Guardar
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.users.edit', $user) }}"
                                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Editar
                                </a>

                                @can('delete', $user)
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                          onsubmit="return confirm('¿Deseas eliminar a este usuario?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            Eliminar
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-slate-500">No se encontraron usuarios.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $users->links() }}
    </div>
@endsection
