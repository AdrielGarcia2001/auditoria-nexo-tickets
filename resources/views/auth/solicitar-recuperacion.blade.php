<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>Recuperar contraseña · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-900 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-white">
            <div class="text-4xl">🔑</div>
            <h1 class="mt-2 text-xl font-semibold">Recuperar contraseña</h1>
            <p class="text-sm text-slate-400">Ingresa tu correo para recibir el enlace de restablecimiento.</p>
        </div>

        <form method="POST" action="{{ route('password.solicitar') }}" class="space-y-4 rounded-xl bg-white p-6 shadow-xl">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                Enviar enlace de recuperación
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            ¿No tienes cuenta? Contacta al administrador del sistema.
        </p>
        <p class="mt-2 text-center text-xs text-slate-500">
            <a href="{{ route('login') }}" class="hover:underline">¿Ya tienes tu contraseña? Iniciar sesión</a>
        </p>
    </div>
</body>
</html>
