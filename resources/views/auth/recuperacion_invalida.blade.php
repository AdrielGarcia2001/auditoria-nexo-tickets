<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <title>Enlace no válido · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <div class="min-h-full flex items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <div class="text-4xl">⚠️</div>
                <h1 class="mt-2 text-xl font-bold text-slate-900 dark:text-white">Enlace no válido</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ $motivo }}</p>
            </div>

            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-2xl">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Si necesitás una nueva recuperación, solicitá un enlace nuevamente.
                </p>
            </div>

            <p class="mt-4 text-center text-xs text-slate-500">
                <a href="{{ route('password.solicitar.mostrar') }}" class="text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 underline">Solicitar nueva recuperación</a>
            </p>
            <p class="mt-2 text-center text-xs text-slate-500">
                <a href="{{ route('login') }}" class="text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 underline">¿Ya tienes cuenta? Iniciar sesión</a>
            </p>
        </div>
    </div>
</body>
</html>