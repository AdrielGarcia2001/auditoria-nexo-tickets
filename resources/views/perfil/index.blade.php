@extends('layouts.app')

@section('title', 'Mi perfil')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Mi perfil</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Tus datos personales, contraseña y (si sos supervisor/admin) la conexión a Google Drive.
                </p>
            </div>
        </div>

        @if (session('exito'))
            <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">
                ✅ {{ session('exito') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-xl bg-red-500/10 border border-red-500/20 px-4 py-3 text-sm text-red-600 dark:text-red-300 ring-1 ring-red-500/20">
                ❌ {{ session('error') }}
            </div>
        @endif

        {{-- ============================================================
             DATOS PERSONALES
        ============================================================ --}}
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Datos personales</h2>

            <form method="POST" action="{{ route('perfil.actualizar') }}" class="mt-5 space-y-5">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre y apellido</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $usuario->name) }}" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $usuario->email) }}" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="telefono" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">
                        Teléfono <span class="text-slate-500">(opcional)</span>
                    </label>
                    <input id="telefono" type="tel" name="telefono" value="{{ old('telefono', $usuario->telefono) }}"
                           inputmode="tel"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('telefono')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-200 dark:border-white/10">
                    <p class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">Cambiar contraseña (opcional)</p>
                    <div class="space-y-3">
                        <div class="relative">
                            <label for="password_actual" class="mb-1.5 block text-xs font-medium text-slate-500 uppercase tracking-wider">Contraseña actual</label>
                            <input id="password_actual" type="password" name="password_actual"
                                   class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            <button type="button" onclick="togglePassword('password_actual')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                                <svg id="eye-password_actual" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                            @error('password_actual')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="relative">
                                <label for="password" class="mb-1.5 block text-xs font-medium text-slate-500 uppercase tracking-wider">Nueva contraseña</label>
                                <input id="password" type="password" name="password"
                                       class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                                <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                                    <svg id="eye-password" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                                @error('password')
                                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="relative">
                                <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-500 uppercase tracking-wider">Repetir nueva</label>
                                <input id="password_confirmation" type="password" name="password_confirmation"
                                       class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 pr-12 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                                <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full bg-slate-100/60 dark:bg-white/5 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Mostrar contraseña">
                                    <svg id="eye-password_confirmation" class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        💾 Guardar cambios
                    </button>
                </div>
            </form>
        </div>

        {{-- ============================================================
             GOOGLE DRIVE — solo admin/supervisor
        ============================================================ --}}
        @if ($usuario->puedeGestionar())
            <div class="mt-4 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">☁️ Google Drive</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Conectá tu cuenta de Google para que el sistema cree carpetas por ticket y suba las fotos antes/después.
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-3">
                    @if (!empty($usuario->getAttributes()['google_refresh_token'] ?? null))
                        <span class="rounded-full bg-emerald-500/10 px-3 py-1 text-sm font-semibold text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20">
                            ✅ Conectado
                        </span>
                    @else
                        <span class="rounded-full bg-slate-200 dark:bg-slate-700/50 px-3 py-1 text-sm font-semibold text-slate-500 dark:text-slate-400 ring-1 ring-slate-500/20">
                            ⚪ No conectado
                        </span>
                    @endif
                </div>

                {{-- form para pegar el token manualmente (alternativa al OAuth) --}}
                <form method="POST" action="{{ route('perfil.google.token') }}" class="mt-4 space-y-2">
                    @csrf
                    <label for="google_refresh_token" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">
                        Refresh token de Google
                    </label>
                    <textarea id="google_refresh_token" name="google_refresh_token" rows="3"
                              placeholder="Pegá acá el refresh_token (obtenido con php artisan google:auth o desde Google OAuth Playground)"
                              class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 font-mono text-xs text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ old('google_refresh_token') }}</textarea>
                    @error('google_refresh_token')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap gap-2">
                        <button class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                            💾 Guardar token
                        </button>
                        @if (!empty($usuario->getAttributes()['google_refresh_token'] ?? null))
                            <button type="button" onclick="document.getElementById('google_refresh_token').value='';"
                                    class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors">
                                Limpiar
                            </button>
                        @endif
                        <a href="{{ route('google.auth') }}"
                           class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-cyan-600 dark:text-cy-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-cyan-700 dark:hover:text-cyan-300 transition-colors">
                            O conectar con Google (OAuth)
                        </a>
                    </div>
                </form>

                @if (!empty($usuario->getAttributes()['google_refresh_token'] ?? null))
                    <form method="POST" action="{{ route('perfil.google.desconectar') }}" class="mt-2">
                        @csrf
                        <button class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-red-600 dark:text-red-400 hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-300 transition-colors">
                            Desconectar Google Drive
                        </button>
                    </form>
                @endif

                @if (! config('google.client_id') || ! config('google.client_secret'))
                    <p class="mt-3 text-xs text-amber-600 dark:text-amber-400">
                        ⚠️ Falta configurar <code class="text-amber-600 dark:text-amber-300">GOOGLE_CLIENT_ID</code> y <code class="text-amber-600 dark:text-amber-300">GOOGLE_CLIENT_SECRET</code> en el servidor.
                    </p>
                @endif
            </div>
        @endif
    </div>

    <script>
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
    </script>
@endsection
