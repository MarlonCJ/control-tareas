@extends('layouts.app')

@section('title', 'Configuración — ' . $systemSettings->app_name)

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Configuración</h1>
        <p class="text-sm text-slate-600 mt-1">Administra tu perfil, seguridad de la cuenta y la personalización visual del sistema.</p>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {{-- Perfil del usuario --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center gap-3 mb-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Perfil de Usuario</h2>
                    <p class="text-xs text-slate-500">Actualiza tu foto de perfil, nombre y correo electrónico.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4">
                    @if($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                             class="h-16 w-16 rounded-full object-cover border border-slate-200">
                    @else
                        <div class="h-16 w-16 rounded-full flex items-center justify-center text-lg font-bold text-white"
                             style="background-color: var(--app-accent)">
                            {{ $user->initials() }}
                        </div>
                    @endif

                    <div class="flex-1">
                        <label for="avatar" class="block text-sm font-medium text-slate-700 mb-1">Foto de perfil (JPG, PNG, WEBP máx. 2MB)</label>
                        <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                        @if($user->avatar_path)
                            <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-rose-600">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300">
                                <span>Eliminar foto actual</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="profile_name" class="block text-sm font-medium text-slate-700 mb-1">Nombre completo</label>
                    <input id="profile_name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="profile_email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
                    <input id="profile_email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-white cursor-pointer hover:opacity-90 transition"
                            style="background-color: var(--app-primary)">
                        Guardar perfil
                    </button>
                </div>
            </form>
        </section>

        {{-- Cambio de contraseña --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center gap-3 mb-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Seguridad y Contraseña</h2>
                    <p class="text-xs text-slate-500">Cambia tu contraseña verificando primero tu contraseña actual.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Contraseña actual</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">Nueva contraseña (mínimo 8 caracteres)</label>
                    <input id="new_password" name="password" type="password" required autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmar nueva contraseña</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-white cursor-pointer hover:opacity-90 transition"
                            style="background-color: var(--app-primary)">
                        Actualizar contraseña
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Personalización del Sistema (solo Administrador) --}}
    @if($user->isAdmin())
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.098 19.902a3.75 3.75 0 0 0 5.304 0l6.401-6.402M6.75 21A3.75 3.75 0 0 1 3 17.25V4.125C3 3.504 3.504 3 4.125 3h5.25c.621 0 1.125.504 1.125 1.125v4.072M6.75 21a3.75 3.75 0 0 0 3.75-3.75V8.197M6.75 21h13.125c.621 0 1.125-.504 1.125-1.125v-5.25c0-.621-.504-1.125-1.125-1.125h-4.072M10.5 8.197l2.88-2.88c.438-.439 1.15-.439 1.59 0l3.712 3.713c.44.44.44 1.152 0 1.59l-2.879 2.88M6.75 17.25h.008v.008H6.75v-.008Z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Personalización del Sistema</h2>
                        <p class="text-xs text-slate-500">Configura el nombre, subtítulo, logotipo y paleta de colores global del sistema.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.system.reset-colors') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Restablecer colores predeterminados
                    </button>
                </form>
            </div>

            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Temas rápidos (1 clic)</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-theme-preset='{"primary":"#0f172a","accent":"#4f46e5","sidebarBg":"#0f172a","sidebarText":"#e2e8f0"}'
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <span class="h-3 w-3 rounded-full bg-[#0f172a]"></span> Slate Corporativo
                    </button>
                    <button type="button" data-theme-preset='{"primary":"#1e3a8a","accent":"#2563eb","sidebarBg":"#172554","sidebarText":"#dbeafe"}'
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <span class="h-3 w-3 rounded-full bg-[#172554]"></span> Océano Azul
                    </button>
                    <button type="button" data-theme-preset='{"primary":"#064e3b","accent":"#059669","sidebarBg":"#022c22","sidebarText":"#d1fae5"}'
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <span class="h-3 w-3 rounded-full bg-[#022c22]"></span> Esmeralda Pro
                    </button>
                    <button type="button" data-theme-preset='{"primary":"#18181b","accent":"#7c3aed","sidebarBg":"#ffffff","sidebarText":"#334155"}'
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <span class="h-3 w-3 rounded-full bg-white border border-slate-400"></span> Claro Minimalista
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.system.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="app_name" class="block text-sm font-medium text-slate-700 mb-1">Nombre del sistema</label>
                        <input id="app_name" name="app_name" type="text" value="{{ old('app_name', $systemSettings->app_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label for="app_tagline" class="block text-sm font-medium text-slate-700 mb-1">Subtítulo / Descripción corta</label>
                        <input id="app_tagline" name="app_tagline" type="text" value="{{ old('app_tagline', $systemSettings->app_tagline) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label for="logo" class="block text-sm font-medium text-slate-700 mb-1">Logotipo del sistema (opcional, máx. 2MB)</label>
                    <div class="flex items-center gap-4">
                        @if($systemSettings->logo_path)
                            <img src="{{ asset('storage/' . $systemSettings->logo_path) }}" alt="Logo"
                                 class="h-12 w-12 rounded-lg object-contain border border-slate-200 bg-slate-50 p-1">
                        @endif
                        <div class="flex-1">
                            <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                            @if($systemSettings->logo_path)
                                <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-rose-600">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300">
                                    <span>Eliminar logotipo actual</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="primary_color" class="block text-xs font-medium text-slate-700 mb-1">Color principal</label>
                        <input id="primary_color" name="primary_color" type="color"
                               value="{{ old('primary_color', $systemSettings->primary_color) }}"
                               class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1 cursor-pointer">
                    </div>

                    <div>
                        <label for="accent_color" class="block text-xs font-medium text-slate-700 mb-1">Color de acento</label>
                        <input id="accent_color" name="accent_color" type="color"
                               value="{{ old('accent_color', $systemSettings->accent_color) }}"
                               class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1 cursor-pointer">
                    </div>

                    <div>
                        <label for="sidebar_bg_color" class="block text-xs font-medium text-slate-700 mb-1">Fondo menú lateral</label>
                        <input id="sidebar_bg_color" name="sidebar_bg_color" type="color"
                               value="{{ old('sidebar_bg_color', $systemSettings->sidebar_bg_color) }}"
                               class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1 cursor-pointer">
                    </div>

                    <div>
                        <label for="sidebar_text_color" class="block text-xs font-medium text-slate-700 mb-1">Texto menú lateral</label>
                        <input id="sidebar_text_color" name="sidebar_text_color" type="color"
                               value="{{ old('sidebar_text_color', $systemSettings->sidebar_text_color) }}"
                               class="h-10 w-full rounded-lg border border-slate-300 px-1 py-1 cursor-pointer">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="rounded-lg px-5 py-2 text-sm font-semibold text-white cursor-pointer hover:opacity-90 transition"
                            style="background-color: var(--app-accent)">
                        Guardar personalización del sistema
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Agente en segundo plano para Windows (1 clic, sin comandos) --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700 shrink-0">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-slate-900">Notificaciones en Segundo Plano (Windows)</h2>
                        @if(!empty($agentStatus['running']))
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                Activo en segundo plano
                            </span>
                        @elseif(!empty($agentStatus['installed']))
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                Instalado (detenido)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                                Desactivado
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 mt-1">
                        Activa este servicio con un solo clic para recibir alertas de inicio de tareas, estado naranja, estado rojo, tareas no terminadas y alarma sonora de 5 segundos directamente en Windows, incluso con el navegador cerrado.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('settings.desktop-agent.test') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Probar alarma (5 seg)
                    </button>
                </form>

                @if($user->isAdmin())
                    @if(!empty($agentStatus['running']))
                        <form method="POST" action="{{ route('settings.desktop-agent.uninstall') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Desactivar agente
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('settings.desktop-agent.install') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg px-4 py-2 text-xs font-semibold text-white hover:opacity-90 transition cursor-pointer"
                                    style="background-color: var(--app-primary)">
                                Activar en Windows
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </section>
@endsection
