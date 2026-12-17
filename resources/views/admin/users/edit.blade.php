@extends('layouts.app')

@section('title', 'Editar Usuario — ' . config('app.name'))

@section('content')
    <div class="max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver al listado</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Editar: {{ $targetUser->name }}</h1>
        </div>

        <form method="POST" action="{{ route('admin.users.update', $targetUser) }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nombre completo</label>
                <input id="name" name="name" type="text" value="{{ old('name', $targetUser->name) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email', $targetUser->email) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Nueva contraseña (opcional)</label>
                    <input id="password" name="password" type="password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmar contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Rol</label>
                    <select id="role" name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $targetUser->role->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $targetUser->is_active ? '1' : '0') == '1') class="rounded border-slate-300">
                        <span>Cuenta activa</span>
                    </label>
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Módulos habilitados</p>
                @php
                    $selectedModules = array_map('intval', (array) old('modules', $enabledModuleIds));
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($modules as $module)
                        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="modules[]" value="{{ $module->id }}"
                                   @checked(in_array($module->id, $selectedModules, true))
                                   class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">{{ $module->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $module->description }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
