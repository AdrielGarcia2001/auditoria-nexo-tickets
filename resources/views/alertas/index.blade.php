@extends('layouts.app')

@section('title', 'Alertas SLA')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Alertas SLA</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Tickets por vencer (24h) y vencidos, generados por el scheduler.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('alertas.index', ['tipo' => '']) }}"
               class="rounded-xl px-3 py-2 text-sm font-semibold ring-1 {{ $tipo === '' ? 'bg-cy-500 text-white ring-cy-500 shadow-lg shadow-cy-500/20' : 'bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-white' }}">
                Todas
            </a>
            <a href="{{ route('alertas.index', ['tipo' => 'por_vencer']) }}"
               class="rounded-xl px-3 py-2 text-sm font-semibold ring-1 {{ $tipo === 'por_vencer' ? 'bg-amber-500 text-white ring-amber-500 shadow-lg shadow-amber-500/20' : 'bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 text-amber-600 dark:text-amber-300 hover:bg-amber-500/10 hover:text-amber-200' }}">
                ⏳ Por vencer ({{ $totales['por_vencer'] }})
            </a>
            <a href="{{ route('alertas.index', ['tipo' => 'vencido']) }}"
               class="rounded-xl px-3 py-2 text-sm font-semibold ring-1 {{ $tipo === 'vencido' ? 'bg-red-500 text-white ring-red-500 shadow-lg shadow-red-500/20' : 'bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 text-red-600 dark:text-red-300 hover:bg-red-500/10 hover:text-red-200' }}">
                ⚠️ Vencidos ({{ $totales['vencido'] }})
            </a>
            <form method="POST" action="{{ route('alertas.leer-todas') }}" onsubmit="return confirm('¿Marcar todas las notificaciones como leídas?')">
                @csrf
                <button class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors">
                    Marcar todas leídas
                </button>
            </form>
        </div>
    </div>

    @if (session('exito'))
        <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">
            ✅ {{ session('exito') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Tipo</th>
                        <th class="px-4 py-3">Ticket</th>
                        <th class="px-4 py-3">Mensaje</th>
                        <th class="px-4 py-3">Creada</th>
                        <th class="px-4 py-3">Leída</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($alertas as $alerta)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors {{ $alerta->leida_at ? 'opacity-60' : '' }}">
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($alerta->tipo === \App\Models\AlertaSla::TIPO_VENCIDO)
                                    <span class="rounded-full bg-red-500/10 px-2 py-0.5 text-xs font-semibold text-red-600 dark:text-red-400 ring-1 ring-red-500/20">vencido</span>
                                @else
                                    <span class="rounded-full bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/20">por vencer</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-700 dark:text-slate-200">
                                @if ($alerta->ticket)
                                    <a href="{{ route('tickets.show', $alerta->ticket) }}" class="hover:text-cyan-600 dark:hover:text-cy-400 hover:underline transition-colors">
                                        #{{ $alerta->ticket->numero_orden }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $alerta->mensaje }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                {{ $alerta->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                {{ $alerta->leida_at?->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @if (! $alerta->leida_at)
                                    <form method="POST" action="{{ route('alertas.leer', $alerta) }}">
                                        @csrf
                                        <button class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors">
                                            Marcar leída
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                                No hay alertas. 🎉
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 dark:border-white/10 px-4 py-3">{{ $alertas->links() }}</div>
    </div>
@endsection
