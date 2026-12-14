@extends('layouts.app')

@section('title', 'Auditorías de trabajos')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Auditorías de trabajos</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Verificaciones registradas por el perfil Auditor. Son inmutables: una nueva revisión genera un registro nuevo.</p>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-200 dark:border-white/10 text-left text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Ticket</th>
                    <th class="px-4 py-3">Auditor</th>
                    <th class="px-4 py-3">Resultado</th>
                    <th class="px-4 py-3">Observaciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                @forelse ($auditorias as $auditoria)
                    <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $auditoria->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('tickets.show', $auditoria->ticket) }}" class="font-mono font-semibold text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 hover:underline transition-colors">#{{ $auditoria->ticket?->numero_orden }}</a>
                            <span class="block text-xs text-slate-500">{{ $auditoria->ticket?->texto_breve }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $auditoria->auditor?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $auditoria->esConforme() ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-emerald-500/20' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 ring-amber-500/20' }}">{{ $auditoria->resultadoLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $auditoria->observaciones ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-slate-500">Sin auditorías registradas. 📭</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $auditorias->links() }}</div>
@endsection
