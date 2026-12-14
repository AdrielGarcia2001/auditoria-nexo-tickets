@extends('layouts.app')

@section('title', 'Invitaciones')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">📨 Invitaciones</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Gestione las invitaciones de usuario pendientes, enviadas, usadas, vencidas y revocadas.</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Usuario</th>
                        <th class="px-4 py-3">Correo</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Vencimiento</th>
                        <th class="px-4 py-3">Reenvíos</th>
                        <th class="px-4 py-3">Generado por</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($invitaciones as $invitacion)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $invitacion->usuario->name }}</div>
                                <div class="text-xs text-slate-500">{{ $invitacion->usuario->perfilLabel() }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $invitacion->email }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @php
                                    $estadoLabel = match ($invitacion->estado) {
                                        'pendiente' => 'Pendiente de envío',
                                        'enviada' => 'Enviada',
                                        'usada' => 'Usada',
                                        'vencida' => 'Vencida',
                                        'revocada' => 'Revocada',
                                        default => $invitacion->estado,
                                    };
                                    $estadoClass = match ($invitacion->estado) {
                                        'pendiente' => 'bg-amber-500/10 text-amber-400 ring-amber-500/20',
                                        'enviada' => 'bg-blue-500/10 text-blue-400 ring-blue-500/20',
                                        'usada' => 'bg-emerald-500/10 text-emerald-400 ring-emerald-500/20',
                                        'vencida' => 'bg-red-500/10 text-red-400 ring-red-500/20',
                                        'revocada' => 'bg-slate-500/10 text-slate-400 ring-slate-500/20',
                                        default => 'bg-slate-500/10 text-slate-400 ring-slate-500/20',
                                    };
                                @endphp
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $estadoClass }}">
                                    {{ $estadoLabel }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ $invitacion->expira_en->format('d/m/Y H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $invitacion->reenvios }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ $invitacion->generadoPor->name ?? 'Desconocido' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($invitacion->estado === 'pendiente' || $invitacion->estado === 'enviada')
                                        <form method="POST" action="{{ route('invitaciones.reenviar', $invitacion) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-cyan-600 dark:text-cy-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-cyan-700 dark:hover:text-cyan-300 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                                    {{ $invitacion->estado === 'enviada' ? '' : 'disabled' }}>
                                                {{ $invitacion->estado === 'enviada' ? 'Reenviado' : 'Reenviar' }}
                                            </button>
                                        </form>
                                    @endif
                                    @if ($invitacion->estado === 'pendiente' || $invitacion->estado === 'enviada')
                                        <form method="POST" action="{{ route('invitaciones.revocar', $invitacion) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-300 transition-colors">
                                                Revocar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">No hay invitaciones todavía. 📭</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $invitaciones->links() }}
@endsection
