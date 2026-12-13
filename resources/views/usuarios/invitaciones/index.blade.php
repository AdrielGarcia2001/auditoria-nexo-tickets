@extends('layouts.app')

@section('title', 'Invitaciones')

@section('content')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Invitaciones</h1>
            <p class="text-sm text-slate-500">Gestione las invitaciones de usuario pendientes, enviadas, usadas, vencidas y revocadas.</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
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
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invitaciones as $invitacion)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $invitacion->usuario->name }}</div>
                                <div class="text-xs text-slate-400">{{ $invitacion->usuario->perfilLabel() }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $invitacion->email }}</td>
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
                                        'pendiente' => 'bg-amber-50 text-amber-700',
                                        'enviada' => 'bg-blue-50 text-blue-700',
                                        'usada' => 'bg-emerald-50 text-emerald-700',
                                        'vencida' => 'bg-red-50 text-red-700',
                                        'revocada' => 'bg-slate-50 text-slate-700',
                                        default => 'bg-slate-50 text-slate-700',
                                    };
                                @endphp
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $estadoClass }} ring-{{ str_replace('bg-', '', $estadoClass) }}-200">
                                    {{ $estadoLabel }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                {{ $invitacion->expira_en->format('d/m/Y H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $invitacion->reenvios }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                {{ $invitacion->generadoPor->name ?? 'Desconocido' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($invitacion->estado === 'pendiente' || $invitacion->estado === 'enviada')
                                        <form method="POST" action="{{ route('invitaciones.reenviar', $invitacion) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-blue-300 hover:bg-blue-50 disabled:opacity-50"
                                                    {{ $invitacion->estado === 'enviada' ? '' : 'disabled' }}>
                                                {{ $invitacion->estado === 'enviada' ? 'Reenviado' : 'Reenviar' }}
                                            </button>
                                        </form>
                                    @endif
                                    @if ($invitacion->estado === 'pendiente' || $invitacion->estado === 'enviada')
                                        <form method="POST" action="{{ route('invitaciones.revocar', $invitacion) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-300 hover:bg-red-50">
                                                Revocar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">No hay invitaciones todavía.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $invitaciones->links() }}
@endsection
