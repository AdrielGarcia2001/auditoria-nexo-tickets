<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    <title>Recuperar contraseña · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <div class="min-h-full flex items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <div class="text-4xl">🔑</div>
                <h1 class="mt-2 text-xl font-bold text-slate-900 dark:text-white">Recuperar contraseña</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Ingresá tu correo para recibir el enlace de restablecimiento.</p>
            </div>

            <form method="POST" action="{{ route('password.solicitar') }}" class="space-y-4 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-2xl">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors placeholder-slate-500">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-all active:scale-95">
                    Enviar enlace de recuperación
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-500">
                ¿No tienes cuenta? Contacta al administrador del sistema.
            </p>
            <p class="mt-2 text-center text-xs text-slate-500">
                <a href="{{ route('login') }}" class="text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 underline">¿Ya tienes tu contraseña? Iniciar sesión</a>
            </p>
        </div>
    </div>
</body>
</html>