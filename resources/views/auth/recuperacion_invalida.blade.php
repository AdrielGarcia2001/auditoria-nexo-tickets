<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>Enlace no válido · SIGO-NEXO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-900 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-white">
            <div class="text-4xl">⚠️</div>
            <h1 class="mt-2 text-xl font-semibold">Enlace no válido</h1>
            <p class="text-sm text-slate-400">{{ $motivo }}</p>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-xl">
            <p class="text-sm text-slate-600">
                Si necesitas una nueva recuperación, solicita un enlace nuevamente.
            </p>
        </div>

        <p class="mt-4 text-center text-xs text-slate-500">
            <a href="{{ route('password.solicitar.mostrar') }}" class="hover:underline">Solicitar nueva recuperación</a>
        </p>
        <p class="mt-2 text-center text-xs text-slate-500">
            <a href="{{ route('login') }}" class="hover:underline">¿Ya tienes cuenta? Iniciar sesión</a>
        </p>
    </div>
</body>
</html>
