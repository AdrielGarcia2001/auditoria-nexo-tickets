<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <link rel="icon" type="image/svg+xml" href="/images/sigo-nexo-mark.svg">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Ingresar · Auditoría de Tickets Nexo</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 font-sans text-slate-800 antialiased dark:bg-night-900 dark:text-slate-100">
    <div class="grid min-h-full lg:grid-cols-2">

        {{-- Panel de marca (escritorio) --}}
        <aside class="bg-blueprint relative hidden overflow-hidden bg-brand-800 p-10 dark:bg-night-800 lg:flex lg:flex-col">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-cy-400 to-transparent" aria-hidden="true"></div>
            <img src="/images/sigo-nexo-logo-dark.svg" alt="SIGO-NEXO · Sistema Integrado de Gestión Operativa" class="w-72 max-w-full">
            <div class="my-auto max-w-lg py-16">
                <h1 class="font-display text-4xl font-extrabold leading-tight tracking-tight text-white xl:text-5xl">
                    Gestión operativa con evidencia en cada ticket.
                </h1>
                <p class="mt-5 text-lg leading-relaxed text-sky-100 dark:text-slate-300">
                    Las cuadrillas cargan el trabajo desde el celular, con GPS y fotos. La oficina sigue cada SLA y cierra con sello de auditoría.
                </p>
                <ul class="mt-8 space-y-4 text-sky-50 dark:text-slate-200">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cy-400/15 text-cy-300" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </span>
                        <span><strong>Check-in GPS</strong> y fotos de antes y después en cada sitio.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cy-400/15 text-cy-300" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </span>
                        <span><strong>SLA calculado</strong> según el contrato de cada sitio, con alertas de vencimiento.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cy-400/15 text-cy-300" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </span>
                        <span><strong>Cierre auditado:</strong> historial registrado, sin posibilidad de edición posterior.</span>
                    </li>
                </ul>
            </div>
            <p class="text-sm text-sky-200/80 dark:text-slate-400">Nexo Obras y Servicios</p>
        </aside>

        {{-- Formulario --}}
        <main class="relative flex items-center justify-center p-4 sm:p-8">
            <button type="button" onclick="nexoToggleTheme()" class="icon-btn absolute right-4 top-4" title="Cambiar tema" aria-label="Cambiar tema">
                <span class="dark:hidden" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
                <span class="hidden dark:inline" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </span>
            </button>

            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:hidden">
                    <div class="flex items-center justify-center gap-3">
                        <img src="/images/sigo-nexo-mark.svg" alt="" class="h-12 w-12 dark:hidden">
                        <img src="/images/sigo-nexo-mark-light.svg" alt="" class="hidden h-12 w-12 dark:block">
                        <span class="font-display text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">SIGO<span class="text-cy-500 dark:text-cy-400">-NEXO</span></span>
                    </div>
                    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Cuadrilla técnica y control en tiempo real</p>
                </div>

                @if (session('exito'))
                    <div role="status" class="mb-4 flex items-start gap-3 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-900/20 dark:text-emerald-300">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        <span>{{ session('exito') }}</span>
                    </div>
                @endif

                <div class="mb-6 hidden lg:block">
                    <h1 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Iniciar sesión</h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ingresá con tu correo para continuar.</p>
                </div>

                <form method="POST" action="{{ route('login.post') }}" class="card-panel space-y-5 p-6 shadow-xl sm:p-8">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Correo electrónico</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               class="input-field">
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ show: false }">
                        <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Contraseña</label>
                        <div class="relative">
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                   :type="show ? 'text' : 'password'"
                                   class="input-field pr-12">
                            <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 focus:outline-none transition-colors" aria-label="Mostrar contraseña">
                                <span x-show="!show" class="inline">
                                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </span>
                                <span x-show="show" class="inline">
                                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path><path d="M5 5l14 14" stroke-linecap="round"></path></svg>
                                </span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 bg-white text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700">
                            Recordarme
                        </label>
                        <a href="{{ route('password.request') }}" class="shrink-0 text-sm font-semibold text-cy-500 hover:underline dark:text-cy-400">¿Olvidaste tu contraseña?</a>
                    </div>

                    <button type="submit" class="btn-primary w-full py-3 text-base">
                        Iniciar sesión
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-slate-500 dark:text-slate-400">
                    Si no tenés cuenta, contactá al administrador del sistema.
                </p>
                <p class="mt-2 text-center text-sm">
                    <a href="{{ route('landing') }}" class="font-medium text-cy-500 underline-offset-2 hover:underline dark:text-cy-400">← Volver al inicio</a>
                </p>
            </div>
        </main>
    </div>

    <script>
        window.nexoToggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('nexo-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        };
    </script>
</body>
</html>
