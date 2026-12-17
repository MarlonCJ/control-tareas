@extends('layouts.app')

@section('title', 'Nuevo Grupo — ' . config('app.name'))

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('modules.work_groups') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Volver a grupos</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Crear grupo de trabajo</h1>
        </div>

        <form method="POST" action="{{ route('work-groups.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nombre del grupo</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Descripción</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1') class="rounded border-slate-300">
                    <span>Grupo activo</span>
                </label>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-700 mb-2">Miembros del grupo</p>
                <p class="text-xs text-slate-500 mb-3">Tu cuenta se añadirá automáticamente como Líder del grupo.</p>
                @php $selectedMembers = array_map('intval', (array) old('members', [auth()->id()])); @endphp
                <div class="space-y-2 max-h-64 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach($users as $userOption)
                        <div class="flex items-center justify-between gap-3 py-1">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="members[]" value="{{ $userOption->id }}"
                                       @checked(in_array($userOption->id, $selectedMembers, true))
                                       class="rounded border-slate-300">
                                <span>{{ $userOption->name }} <span class="text-xs text-slate-400">({{ $userOption->email }})</span></span>
                            </label>
                            <select name="member_roles[{{ $userOption->id }}]" class="rounded-md border border-slate-300 px-2 py-1 text-xs">
                                @foreach($groupRoles as $gRole)
                                    <option value="{{ $gRole->value }}" @selected(old("member_roles.{$userOption->id}", $userOption->id === auth()->id() ? 'leader' : 'member') === $gRole->value)>
                                        {{ $gRole->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('modules.work_groups') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Crear grupo
                </button>
            </div>
        </form>
    </div>
@endsection
