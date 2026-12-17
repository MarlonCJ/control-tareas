<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $sys = app(\App\Services\SystemSettingsService::class)->current();
        $authUser = auth()->user();
        $navModules = $authUser ? app(\App\Services\ModuleAccessService::class)->getEnabledModulesFor($authUser) : collect();
    @endphp
    <title>@yield('title', $sys->app_name)</title>
    <style>
        :root {
            --app-primary: {{ $sys->primary_color }};
            --app-accent: {{ $sys->accent_color }};
            --app-sidebar-bg: {{ $sys->sidebar_bg_color }};
            --app-sidebar-text: {{ $sys->sidebar_text_color }};
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-app-shell>
    {{-- Overlay móvil --}}
    <div data-sidebar-overlay class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-[1px] hidden lg:hidden"></div>

    {{-- Menú Vertical Izquierdo Desplegable --}}
    <aside data-sidebar
           class="app-sidebar app-sidebar-desktop fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 flex flex-col border-r border-white/10 transition-all duration-200">
        {{-- Marca + Botón colapsar --}}
        <div class="h-16 px-4 flex items-center justify-between gap-2 border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                @if($sys->logo_path)
                    <img src="{{ asset('storage/' . $sys->logo_path) }}" alt="{{ $sys->app_name }}"
                         class="h-8 w-8 rounded-lg object-contain bg-white/10 p-1 shrink-0">
                @else
                    <span class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 text-white font-bold text-sm"
                          style="background-color: var(--app-accent)">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                @endif
                <div data-sidebar-label class="min-w-0">
                    <p class="font-bold text-sm truncate leading-tight">{{ $sys->app_name }}</p>
                    @if($sys->app_tagline)
                        <p class="text-[11px] opacity-65 truncate">{{ $sys->app_tagline }}</p>
                    @endif
                </div>
            </a>

            <button type="button" data-sidebar-collapse title="Contraer / desplegar menú"
                    class="hidden lg:inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-white/10 cursor-pointer shrink-0">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                </svg>
            </button>

            <button type="button" data-sidebar-close title="Cerrar menú"
                    class="lg:hidden inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-white/10 cursor-pointer shrink-0">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navegación principal --}}
        @if($authUser)
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                <a href="{{ route('dashboard') }}" title="Inicio"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'app-sidebar-link-active' : 'app-sidebar-link' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span data-sidebar-label class="truncate">Inicio</span>
                </a>

                @if($navModules->isNotEmpty())
                    <p data-sidebar-label class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider opacity-50">
                        Módulos
                    </p>
                @endif

                @foreach($navModules as $mod)
                    @php
                        $key = $mod->key->value;
                        $routeName = 'modules.' . $key;
                        $isActive = match ($key) {
                            'tasks' => request()->routeIs('modules.tasks', 'tasks.create', 'tasks.show', 'tasks.edit'),
                            'recurring_tasks' => request()->routeIs('modules.recurring_tasks', 'recurring-tasks.*'),
                            'work_groups' => request()->routeIs('modules.work_groups', 'work-groups.*'),
                            'study_planner' => request()->routeIs('modules.study_planner', 'study-planner.*'),
                            'timeline' => request()->routeIs('modules.timeline'),
                            default => request()->routeIs($routeName),
                        };
                    @endphp
                    <a href="{{ route($routeName) }}" title="{{ $mod->name }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $isActive ? 'app-sidebar-link-active' : 'app-sidebar-link' }}">
                        @if($key === 'tasks')
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                        @elseif($key === 'recurring_tasks')
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                        @elseif($key === 'study_planner')
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        @elseif($key === 'work_groups')
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        @endif
                        <span data-sidebar-label class="truncate">{{ $mod->name }}</span>
                    </a>

                    @if($key === 'tasks')
                        <a href="{{ route('tasks.traceability') }}" title="Trazabilidad de Tareas"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('tasks.traceability') ? 'app-sidebar-link-active' : 'app-sidebar-link' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                            </svg>
                            <span data-sidebar-label class="truncate">Trazabilidad</span>
                        </a>
                    @endif
                @endforeach

                <p data-sidebar-label class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider opacity-50">
                    Sistema
                </p>

                @if($authUser->isAdmin())
                    <a href="{{ route('admin.users.index') }}" title="Administración de usuarios"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.*') ? 'app-sidebar-link-active' : 'app-sidebar-link' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                        <span data-sidebar-label class="truncate">Administración</span>
                    </a>
                @endif

                <a href="{{ route('settings.index') }}" title="Configuración"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'app-sidebar-link-active' : 'app-sidebar-link' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span data-sidebar-label class="truncate">Configuración</span>
                </a>
            </nav>

            {{-- Pie de usuario + Cerrar sesión --}}
            <div class="p-3 border-t border-white/10">
                <a href="{{ route('settings.index') }}" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/10 transition mb-2">
                    @if($authUser->avatarUrl())
                        <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}"
                             class="h-9 w-9 rounded-full object-cover shrink-0 border border-white/20">
                    @else
                        <span class="h-9 w-9 rounded-full flex items-center justify-center text-xs font-bold text-white shrink-0"
                              style="background-color: var(--app-accent)">
                            {{ $authUser->initials() }}
                        </span>
                    @endif
                    <div data-sidebar-label class="min-w-0">
                        <p class="text-xs font-semibold truncate">{{ $authUser->name }}</p>
                        <p class="text-[11px] opacity-65 truncate">{{ $authUser->role->label() }}</p>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Cerrar sesión"
                            class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium app-sidebar-link cursor-pointer">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        <span data-sidebar-label>Cerrar sesión</span>
                    </button>
                </form>
            </div>
        @endif
    </aside>

    {{-- Contenedor Principal --}}
    <div class="app-main-wrapper lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
        {{-- Topbar compacta móvil + barra contextual --}}
        <header class="sticky top-0 z-20 h-14 bg-white/90 backdrop-blur-xs border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button type="button" data-sidebar-open title="Abrir menú"
                        class="lg:hidden inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <span class="text-sm font-semibold text-slate-700 lg:hidden">{{ $sys->app_name }}</span>
            </div>

            @if($authUser)
                <div class="flex items-center gap-3">
                    {{-- Centro de Alarmas y Notificaciones Windows --}}
                    <div class="relative"
                         data-alarm-center
                         data-poll-url="{{ route('notifications.poll') }}"
                         data-read-all-url="{{ route('notifications.read-all') }}"
                         data-test-url="{{ route('notifications.test') }}"
                         data-sw-url="{{ asset('sw.js') }}">
                        <button type="button" data-alarm-toggle title="Alarmas y notificaciones"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            <span data-alarm-badge
                                  class="hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-[10px] font-bold text-white flex items-center justify-center">
                                0
                            </span>
                        </button>

                        <div data-alarm-panel
                             class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-lg z-50 overflow-hidden">
                            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">Alarmas y Notificaciones</p>
                                    <p data-alarm-permission-status class="text-[11px] text-slate-500">Comprobando permisos...</p>
                                </div>
                                <button type="button" data-alarm-read-all class="text-xs font-medium text-indigo-600 hover:underline cursor-pointer">
                                    Marcar leídas
                                </button>
                            </div>

                            <div class="px-4 py-2.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-white">
                                <button type="button" data-alarm-enable-os
                                        class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                                    Activar alertas Windows
                                </button>

                                <div class="flex items-center gap-2">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                                        <input type="checkbox" data-alarm-sound-toggle class="rounded border-slate-300" checked>
                                        <span>Sonido</span>
                                    </label>
                                    <button type="button" data-alarm-test
                                            class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        Probar
                                    </button>
                                </div>
                            </div>

                            <div data-alarm-list class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                <p class="p-4 text-xs text-slate-400 text-center">Sin notificaciones recientes.</p>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('settings.index') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900 hidden sm:inline">
                        {{ $authUser->email }}
                    </a>
                </div>
            @endif
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-7">
            @if(session('status'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
