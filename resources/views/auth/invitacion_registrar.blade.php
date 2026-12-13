<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>Establecer contraseña · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-900 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-white">
            <div class="text-4xl">🔐</div>
            <h1 class="mt-2 text-xl font-semibold">Establecer contraseña</h1>
            <p class="text-sm text-slate-400">Defina su contraseña para activar su cuenta en SIGO-NEXO.</p>
        </div>

        <form method="POST" action="{{ route('invitacion.canjar', $token) }}" class="space-y-4 rounded-xl bg-white p-6 shadow-xl">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ $email }}" readonly
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                <p class="mt-1 text-xs text-slate-400">Cuenta de {{ $nombre }}</p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Nueva contraseña</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Repetir nueva contraseña</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                @error('password_confirmation')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 text-xs text-slate-500">
                La invitación vence el {{ $expira_en->format('d/m/Y H:i') }}.
            </div>

            <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                Activar cuenta
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            ¿No recibió la invitación? Contacte al administrador del sistema.
        </p>
        <p class="mt-2 text-center text-xs text-slate-500">
            <a href="{{ route('login') }}" class="hover:underline">¿Ya tiene cuenta? Iniciar sesión</a>
        </p>
    </div>
</body>
</html>
