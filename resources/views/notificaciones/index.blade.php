@extends('layouts.app')

@section('title', 'Notificaciones')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Notificaciones</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Observaciones de auditoría dirigidas a vos. Decidir qué hacer con el ticket queda en tus manos: la notificación no modifica el ticket.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Volver al dashboard
            </a>

            @php($noLeidas = $notificaciones->filter(fn ($n) => is_null($n->read_at))->count())
            @if ($noLeidas > 0)
                <form method="POST" action="{{ route('notificaciones.leer-todas') }}"
                      onsubmit="return confirm('¿Marcar todas las notificaciones como leídas?')">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-cy-500 px-3 py-2 text-xs font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Marcar todas como leídas
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($notificaciones as $notificacion)
            @php($d = $notificacion->data)
            <div class="rounded-xl p-4 shadow-sm border transition-all duration-200
                   @if ($notificacion->read_at)
                       bg-slate-100 dark:bg-white/5 border-slate-200 dark:border-white/10
                   @else
                       bg-slate-100 dark:bg-white/5 border-amber-500/30 ring-1 ring-amber-500/20
                   @endif
                   group">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex items-center gap-2">
                        @if (!empty($d['ticket_id']))
                            <a href="{{ route('tickets.show', $d['ticket_id']) }}"
                               class="flex items-center gap-1.5 text-sm font-medium text-slate-700 dark:text-slate-200 hover:text-cyan-600 dark:hover:text-cy-400 hover:underline transition-colors">
                                <svg class="h-4 w-4 text-slate-500 group-hover:text-cyan-600 dark:group-hover:text-cy-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Ticket #{{ $d['numero_orden'] ?? $d['ticket_id'] }}
                            </a>
                        @endif
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            {{ $d['resultado'] ?? '' }}
                        </span>
                    </div>
                    <span class="text-[10px] text-slate-500">
                        {{ !empty($d['fecha']) ? \Illuminate\Support\Carbon::parse($d['fecha'])->format('d/m/Y H:i') : '' }}
                    </span>
                </div>

                <p class="text-sm text-slate-600 dark:text-slate-300 mb-2">{{ $d['resumen'] ?? '' }}</p>

                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-500">Auditor: {{ $d['auditor_nombre'] ?? '—' }}</p>

                    @unless ($notificacion->read_at)
                        <form method="POST" action="{{ route('notificaciones.leer', $notificacion->id) }}" class="flex items-center gap-2">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors group">
                                Marcar como leída
                                <svg class="h-3 w-3 ml-1 text-slate-500 dark:text-slate-400 group-hover:text-cyan-600 dark:group-hover:text-cy-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </form>
                    @else
                        <span class="text-[10px] text-emerald-500 font-semibold">✓ Leída</span>
                    @endunless
                </div>
            </div>
        @empty
            <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-8 text-center">
                <div class="text-4xl mb-3">📭</div>
                <h3 class="text-sm font-semibold text-slate-600 dark:text-slate-300">Sin notificaciones</h3>
                <p class="text-xs text-slate-500 mt-1">No hay notificaciones pendientes en este momento.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $notificaciones->links() }}</div>
@endsection
