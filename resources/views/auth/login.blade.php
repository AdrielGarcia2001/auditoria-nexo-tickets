<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <link rel="manifest" href="/manifest.json">
    <title>Ingresar · Auditoría de Tickets Nexo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 dark:bg-slate-900 text-slate-800 dark:text-slate-100 antialiased">
    <div class="min-h-full flex items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="/images/sigo-nexo-mark.svg" alt="SIGO-NEXO" class="h-14 w-14">
                    <span class="text-2xl font-bold text-slate-900 dark:text-white">SIGO<span class="text-cyan-600 dark:text-cyan-400">-NEXO</span></span>
                </div>
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Cuadrilla técnica y control en tiempo real</p>
            </div>

            @if (session('exito'))
                <div class="mb-4 rounded-lg bg-emerald-900/20 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">
                    ✅ {{ session('exito') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 p-6 shadow-2xl">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cyan-500 focus:outline-none focus:ring-1 focus:ring-cyan-500 transition-colors placeholder-slate-500">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Contraseña</label>
                    <input id="password" type="password" name="password" required
                           class="w-full rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cyan-500 focus:outline-none focus:ring-1 focus:ring-cyan-500 transition-colors">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 dark:border-slate-600 text-cyan-500 focus:ring-cyan-500 bg-white dark:bg-slate-700">
                    Recordarme
                </label>

                <button class="w-full rounded-lg bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 hover:bg-cyan-400 focus:outline-none focus:ring-2 focus:ring-cyan-500/50 active:scale-[0.98] transition-all">
                    Iniciar sesión
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-slate-500">
                Si no tenés cuenta, contactá al administrador del sistema.
            </p>
            <p class="mt-2 text-center text-xs text-slate-500">
                <a href="{{ route('landing') }}" class="text-cyan-600 dark:text-cyan-400 hover:text-cyan-600 dark:hover:text-cyan-300 underline">← Volver al inicio</a>
            </p>
        </div>
    </div>
</body>
</html>