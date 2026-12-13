@extends('layouts.app')

@section('title', 'Sitios')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">🏢 Sitios</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $sitios->total() }} sitios detectados en el Excel, con tickets y técnicos fijos.</p>
        </div>
        <form method="GET" action="{{ route('sitios.index') }}" class="flex gap-2">
            <input type="search" name="busqueda" value="{{ $busqueda }}" placeholder="🔍 Buscar sitio o calle…"
                   class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors placeholder-slate-500">
            <button class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">Buscar</button>
        </form>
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
                        <th class="px-4 py-3">Sitio</th>
                        <th class="px-4 py-3">Zona</th>
                        <th class="px-4 py-3">Provincia</th>
                        <th class="px-4 py-3">Tickets</th>
                        <th class="px-4 py-3">Técnicos fijos</th>
                        <th class="px-4 py-3">Contrato SLA</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($sitios as $sitio)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $sitio->nombre }}</div>
                                <div class="text-xs text-slate-500">{{ $sitio->calle }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                @if ($sitio->zona)
                                    <span class="rounded-full bg-slate-200 dark:bg-slate-700/50 px-2 py-0.5 text-xs font-medium text-slate-600 dark:text-slate-300 ring-1 ring-slate-500/20">
                                        {{ $sitio->zona->nombre }} ({{ $sitio->zona->codigo }})
                                    </span>
                                @else
                                    <span class="text-xs text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $sitio->provincia_nombre }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="rounded-full bg-cy-500/10 px-2 py-0.5 text-xs font-medium text-cyan-600 dark:text-cy-400 ring-1 ring-cy-500/20">{{ $sitio->tickets_count }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $sitio->tecnicos_count ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $sitio->contratoSla?->nombre ?? 'default' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('sitios.show', $sitio) }}" class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors">Abrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No hay sitios. 📭</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 dark:border-white/10 px-4 py-3">{{ $sitios->links() }}</div>
    </div>
@endsection