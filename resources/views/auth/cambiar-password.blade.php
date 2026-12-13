<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <link rel="manifest" href="/manifest.json">
    <title>Cambiar contraseña · Nexo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <div class="min-h-full flex items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <div class="text-4xl">🔐</div>
                <h1 class="mt-2 text-xl font-bold text-slate-900 dark:text-white">Cambiar contraseña</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Por seguridad, definí tu nueva contraseña.</p>
            </div>

            @if (session('error'))
                <div class="mb-4 rounded-xl bg-red-500/10 border border-red-500/20 px-4 py-3 text-sm text-red-600 dark:text-red-300 ring-1 ring-red-500/20">
                    ❌ {{ session('error') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.cambiar') }}" class="space-y-4 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-2xl">
                @csrf

                <div>
                    <label for="password_actual" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Contraseña actual</label>
                    <input id="password_actual" type="password" name="password_actual" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('password_actual')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nueva contraseña</label>
                    <input id="password" type="password" name="password" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Repetir nueva contraseña</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>

                <button class="w-full rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-all active:scale-95">
                    Cambiar contraseña
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-500">¿Problemas? Contactá al administrador del sistema.</p>
        </div>
    </div>
</body>
</html>