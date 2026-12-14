<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <link rel="icon" type="image/svg+xml" href="/images/sigo-nexo-mark.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <title>Enlace no válido · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <button type="button" onclick="nexoToggleTheme()" class="icon-btn fixed right-4 top-4 z-50" title="Cambiar tema" aria-label="Cambiar tema">
        <span class="dark:hidden" aria-hidden="true"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></span>
        <span class="hidden dark:inline" aria-hidden="true"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg></span>
    </button>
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
                <a href="{{ route('login') }}" class="text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 underline">¿Ya tenés cuenta? Iniciar sesión</a>
            </p>
        </div>
    </div>
    <script>
        window.nexoToggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('nexo-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        };
    </script></body>
</html>