<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php $sys = app(\App\Services\SystemSettingsService::class)->current(); @endphp
    <title>Iniciar sesión — {{ $sys->app_name }}</title>
    <style>
        :root {
            --app-primary: {{ $sys->primary_color }};
            --app-accent: {{ $sys->accent_color }};
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="mb-6 flex items-center gap-3">
            @if($sys->logo_path)
                <img src="{{ asset('storage/' . $sys->logo_path) }}" alt="{{ $sys->app_name }}"
                     class="h-11 w-11 rounded-xl object-contain border border-slate-200 p-1">
            @endif
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $sys->app_name }}</h1>
                <p class="text-sm text-slate-600 mt-0.5">{{ $sys->app_tagline ?: 'Inicia sesión para acceder a tus módulos habilitados.' }}</p>
            </div>
        </div>

        @if($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                <span>Recordar sesión</span>
            </label>

            <button type="submit"
                    class="w-full rounded-lg px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 transition cursor-pointer"
                    style="background-color: var(--app-primary)">
                Ingresar
            </button>
        </form>
    </div>
</body>
</html>
