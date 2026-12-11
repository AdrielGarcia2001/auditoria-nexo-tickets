@extends('layouts.app')

@section('title', 'Auditorías de trabajos')

@section('content')
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-slate-900">🔎 Auditorías de trabajos</h1>
        <p class="text-sm text-slate-500">Verificaciones registradas por el perfil Auditor. Son inmutables: una nueva revisión genera un registro nuevo.</p>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wide text-slate-400">
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Ticket</th>
                    <th class="px-4 py-3">Auditor</th>
                    <th class="px-4 py-3">Resultado</th>
                    <th class="px-4 py-3">Observaciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($auditorias as $auditoria)
                    <tr class="border-b border-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $auditoria->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('tickets.show', $auditoria->ticket) }}" class="font-mono font-semibold text-slate-800 hover:underline">#{{ $auditoria->ticket?->numero_orden }}</a>
                            <span class="block text-xs text-slate-400">{{ $auditoria->ticket?->texto_breve }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $auditoria->auditor?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $auditoria->esConforme() ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-amber-100 text-amber-800 ring-amber-200' }}">{{ $auditoria->resultadoLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $auditoria->observaciones ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Sin auditorías registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $auditorias->links() }}</div>
@endsection
