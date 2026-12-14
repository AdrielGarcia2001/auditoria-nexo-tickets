@extends('layouts.app')

@section('title', 'Zonas y técnicos de '.$supervisor->name)

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('usuarios.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a usuarios</a>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white mt-1">Zonas y técnicos</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Configurá las zonas que gestiona y los técnicos que tiene a disposición <strong class="text-slate-900 dark:text-white">{{ $supervisor->name }}</strong>.</p>
        </div>
    </div>

    @if (session('exito'))
        <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">
            ✅ {{ session('exito') }}
        </div>
    @endif

    <form method="POST" action="{{ route('usuarios.zonas.store', $supervisor) }}" class="space-y-5">
        @csrf

        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Zonas a su cargo</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">El supervisor solo verá sitios y tickets de estas zonas.</p>
            <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($zonas as $zona)
                    <label class="flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 px-3 py-2.5 text-sm border border-slate-200 dark:border-white/5 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                        <input type="checkbox" name="zonas[]" value="{{ $zona->id }}" {{ in_array($zona->id, $zonasAsignadas) ? 'checked' : '' }} class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                        <span class="font-medium text-slate-700 dark:text-slate-200">{{ $zona->nombre }}</span>
                        <span class="text-xs text-slate-500">({{ $zona->codigo }})</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No hay zonas creadas todavía.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Técnicos a su disposición</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Solo podrá asignar tickets a estos técnicos.</p>
            <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($todosTecnicos as $tecnico)
                    <label class="flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 px-3 py-2.5 text-sm border border-slate-200 dark:border-white/5 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                        <input type="checkbox" name="tecnicos[]" value="{{ $tecnico->id }}" {{ in_array($tecnico->id, $tecnicosAsignados) ? 'checked' : '' }} class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                        <span class="font-medium text-slate-700 dark:text-slate-200">{{ $tecnico->name }}</span>
                        <span class="text-xs text-slate-500">({{ $tecnico->area ?? 'sin área' }})</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No hay técnicos activos.</p>
                @endforelse
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                💾 Guardar
            </button>
        </div>
    </form>
@endsection
