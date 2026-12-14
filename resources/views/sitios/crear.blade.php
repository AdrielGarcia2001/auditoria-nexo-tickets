@extends('layouts.app')

@section('title', 'Crear sitio')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('sitios.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a sitios</a>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white mt-1">Crear sitio</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">El sitio queda registrado en la provincia elegida.</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        @if ($provincias === [])
            <p role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-900/20 dark:text-amber-300">
                No tenés provincias asignadas para crear sitios. Contactá al administrador.
            </p>
        @endif

        <form method="POST" action="{{ route('sitios.store') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nombre" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre del sitio</label>
                    <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('nombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="provincia_codigo" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Provincia</label>
                    <select id="provincia_codigo" name="provincia_codigo" required
                            class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @foreach ($provincias as $codigo => $nombreProvincia)
                            <option value="{{ $codigo }}" @selected(old('provincia_codigo') === $codigo)>{{ $nombreProvincia }}</option>
                        @endforeach
                    </select>
                    @error('provincia_codigo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="calle" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Calle (opcional)</label>
                    <input id="calle" type="text" name="calle" value="{{ old('calle') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('calle') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="lat" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Latitud (opcional)</label>
                    <input id="lat" type="text" inputmode="decimal" name="lat" value="{{ old('lat') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('lat') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="lng" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Longitud (opcional)</label>
                    <input id="lng" type="text" inputmode="decimal" name="lng" value="{{ old('lng') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('lng') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="notas" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Notas (opcional)</label>
                    <textarea id="notas" name="notas" rows="3"
                              class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ old('notas') }}</textarea>
                    @error('notas') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-slate-200 dark:border-white/10 flex justify-end">
                <button type="submit" class="btn-primary" @disabled($provincias === [])>
                    Crear sitio
                </button>
            </div>
        </form>
    </div>
@endsection
