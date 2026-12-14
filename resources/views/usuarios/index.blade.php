@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Usuarios</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">El administrador crea cada cuenta con contraseña aleatoria; el usuario la cambia al primer ingreso.</p>
        </div>
        <a href="{{ route('usuarios.crear') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Crear usuario
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Usuario</th>
                        <th class="px-4 py-3">Perfil</th>
                        <th class="px-4 py-3">Cuenta</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($usuarios as $cuenta)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $cuenta->name }}</div>
                                <div class="text-xs text-slate-500">{{ $cuenta->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $cuenta->perfilLabel() }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($cuenta->activo)
                                    <span class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20">activa</span>
                                @else
                                    <span class="rounded-full bg-slate-500/10 px-2 py-0.5 text-xs font-semibold text-slate-500 dark:text-slate-400 ring-1 ring-slate-500/20">inactiva</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($cuenta->isSupervisor())
                                        <a href="{{ route('usuarios.zonas', $cuenta) }}" class="rounded-lg bg-blue-500/10 px-3 py-1.5 text-xs font-semibold text-blue-600 dark:text-blue-400 ring-1 ring-blue-500/20 hover:bg-blue-500/20 transition-colors">
                                            🗺️ Zonas y técnicos
                                        </a>
                                    @endif
                                    @if ($cuenta->id !== auth()->id())
                                        <form method="POST" action="{{ route('usuarios.alternar', $cuenta) }}">
                                            @csrf
                                            <button class="rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 transition-colors
                                                         {{ $cuenta->activo ? 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 ring-slate-200 dark:ring-white/10 hover:bg-slate-200 dark:hover:bg-white/10' : 'bg-slate-200 dark:bg-night-700 text-slate-900 dark:text-white ring-night-700 hover:bg-slate-300 dark:hover:bg-night-600' }}">
                                                {{ $cuenta->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">tu cuenta</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-slate-500">No hay cuentas todavía. 📭</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
