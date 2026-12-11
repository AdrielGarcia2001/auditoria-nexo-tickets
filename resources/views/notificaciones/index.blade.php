@extends('layouts.app')

@section('title', 'Notificaciones')

@section('content')
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-slate-900">🔔 Notificaciones</h1>
        <p class="text-sm text-slate-500">Observaciones de auditoría dirigidas a vos. Decidir qué hacer con el ticket queda en tus manos: la notificación no modifica el ticket.</p>
    </div>

    <div class="space-y-3">
        @forelse ($notificaciones as $notificacion)
            @php($d = $notificacion->data)
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 {{ $notificacion->read_at ? 'ring-slate-200' : 'ring-amber-300' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold text-slate-800">
                        @if (!empty($d['ticket_id']))
                            <a href="{{ route('tickets.show', $d['ticket_id']) }}" class="hover:underline">Ticket #{{ $d['numero_orden'] ?? $d['ticket_id'] }}</a>
                        @endif
                        · {{ $d['resultado'] ?? '' }}
                    </p>
                    <span class="text-xs text-slate-400">{{ !empty($d['fecha']) ? \Illuminate\Support\Carbon::parse($d['fecha'])->format('d/m/Y H:i') : '' }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-600">{{ $d['resumen'] ?? '' }}</p>
                <p class="mt-1 text-xs text-slate-400">Auditor: {{ $d['auditor_nombre'] ?? '—' }}</p>
                @unless ($notificacion->read_at)
                    <form method="POST" action="{{ route('notificaciones.leer', $notificacion->id) }}" class="mt-2">
                        @csrf
                        <button class="rounded-lg bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Marcar como leída</button>
                    </form>
                @endunless
            </div>
        @empty
            <div class="rounded-xl bg-white p-6 text-center text-slate-400 shadow-sm ring-1 ring-slate-200">Sin notificaciones.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notificaciones->links() }}</div>
@endsection
