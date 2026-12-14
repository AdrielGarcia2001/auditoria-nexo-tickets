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
    <link rel="manifest" href="/manifest.json">
    <title>Cambiar contraseña · Nexo</title>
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
                <div class="flex justify-center"><img src="/images/sigo-nexo-mark.svg" alt="" class="h-14 w-14 dark:hidden"><img src="/images/sigo-nexo-mark-light.svg" alt="" class="hidden h-14 w-14 dark:block"></div>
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

                <div class="relative">
                    <label for="password_actual" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Contraseña actual</label>
                    <input id="password_actual" type="password" name="password_actual" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    <button type="button" onclick="togglePassword('password_actual')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                        <svg id="eye-password_actual" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                    @error('password_actual')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="relative">
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nueva contraseña</label>
                    <input id="password" type="password" name="password" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                        <svg id="eye-password" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="relative">
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Repetir nueva contraseña</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                        <svg id="eye-password_confirmation" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                </div>

                <button class="w-full rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-all active:scale-95">
                    Cambiar contraseña
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-500">¿Problemas? Contactá al administrador del sistema.</p>
        </div>
    </div>
    <script>
        window.nexoToggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('nexo-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        };

        window.togglePassword = function (id) {
            var input = document.getElementById(id);
            var eye = document.getElementById('eye-' + id);
            if (!input || !eye) return;
            if (input.type === 'password') {
                input.type = 'text';
                eye.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.06M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-7 11a9 9 0 1 0 0-18 9 9 0 0 0 0 18z"/>';
            } else {
                input.type = 'password';
                eye.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        };
    </script></body>
</html>