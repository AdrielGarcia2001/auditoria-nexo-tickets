@extends('layouts.app')

@section('title', 'Sitio '.$sitio->nombre)

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('sitios.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a sitios</a>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ $sitio->nombre }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $sitio->calle }} · {{ $sitio->provincia_nombre }}</p>
        </div>
    </div>

    @if (session('exito'))
        <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">
            ✅ {{ session('exito') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- tecnicos fijos --}}
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Técnicos fijos del sitio</h2>
            <form method="POST" action="{{ route('sitios.tecnicos', $sitio) }}" class="mt-3 space-y-2">
                @csrf
                @foreach ($tecnicosDisponibles as $tecnico)
                    <label class="flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 px-3 py-2 text-sm border border-slate-200 dark:border-white/5 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                        <input type="checkbox" name="tecnicos[]" value="{{ $tecnico->id }}"
                               {{ $sitio->tecnicos->contains($tecnico) ? 'checked' : '' }}
                               class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                        {{ $tecnico->name }} <span class="text-xs text-slate-500">({{ $tecnico->area }})</span>
                    </label>
                @endforeach
                <button class="mt-2 inline-flex items-center gap-2 rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Guardar técnicos
                </button>
            </form>
        </div>

        {{-- contrato SLA --}}
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">⏱️ Contrato SLA del sitio</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Marcá las prioridades que tienen SLA en este sitio. Las marcadas usan sus horas (24h, 48h, 72h…);
                las desmarcadas <strong class="text-slate-900 dark:text-white">no tienen vencimiento</strong>. Si no hay contrato activo, se usa el default del sistema.
            </p>

            <form method="POST" action="{{ route('sitios.contrato', $sitio) }}" class="mt-3 space-y-3">
                @csrf
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre del contrato</label>
                    <input type="text" name="nombre" value="{{ $sitio->contratoSla?->nombre ?? 'SLA '.$sitio->nombre }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Descripción</label>
                    <textarea name="descripcion" rows="2" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ $sitio->contratoSla?->descripcion }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach (array_keys(\App\Models\Ticket::PRIORIDAD_HORAS) as $p)
                        @php
                            $marcada = $sitio->contratoSla && array_key_exists($p, (array) $sitio->contratoSla->horas_por_prioridad);
                            $horasDefault = \App\Models\Ticket::PRIORIDAD_HORAS[$p];
                        @endphp
                        <label class="flex items-center gap-3 rounded-xl border px-3 py-2.5 cursor-pointer transition-colors
                                    {{ $marcada ? 'border-cy-500 bg-cy-500/10' : 'border-slate-200 dark:border-white/10 bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10' }}">
                            <input type="checkbox" name="horas[{{ $p }}]" value="{{ $horasDefault }}" {{ $marcada ? 'checked' : '' }}
                                   class="h-4 w-4 rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                            <span class="flex-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ $p }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $marcada ? 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-white dark:bg-slate-700 text-slate-500 dark:text-slate-400' }}">
                                {{ $marcada ? $horasDefault.'h' : 'sin SLA' }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="activo" value="1" {{ ($sitio->contratoSla?->activo ?? true) ? 'checked' : '' }}
                           class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                    Contrato activo
                </label>
                <div>
                    <button class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">Guardar contrato</button>
                </div>
            </form>
        </div>
    </div>

    {{-- tickets del sitio --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="border-b border-slate-200 dark:border-white/10 px-5 py-4">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Tickets del sitio</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                    <tr><th class="px-4 py-3">Orden</th><th class="px-4 py-3">Asunto</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($sitio->tickets as $ticket)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            <td class="px-4 py-3 font-mono text-slate-600 dark:text-slate-300">{{ $ticket->numero_orden }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $ticket->texto_breve }}</td>
                            <td class="px-4 py-3">@include('partials.badge-estado', ['estado' => $ticket->estado_workflow])</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('tickets.show', $ticket) }}" class="text-xs font-semibold text-cyan-600 dark:text-cy-400 hover:underline transition-colors">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sin tickets.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
