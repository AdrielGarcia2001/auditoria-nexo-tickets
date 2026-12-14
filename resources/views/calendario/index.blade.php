@extends('layouts.app')

@section('title', 'Calendario operativo · SIGO-NEXO')

@section('content')
    <div
        x-data="{
            eventosPorFecha: @js($eventosPorFecha),
            dias: @js($dias),
            fechaSeleccionada: @js($fechaSeleccionada),
            categorias: { visita: true, sla: true, auditoria: true },
            estadoSeleccionado: '',
            prioridadSeleccionada: '',
            eventosVisibles(fecha) {
                return (this.eventosPorFecha[fecha] || []).filter(evento =>
                    this.categorias[evento.tipo]
                    && (!this.estadoSeleccionado || evento.estado === this.estadoSeleccionado)
                    && (!this.prioridadSeleccionada || evento.prioridad === this.prioridadSeleccionada)
                );
            },
            fechaLegible(fecha) {
                return new Intl.DateTimeFormat('es-AR', { day: 'numeric', month: 'long' })
                    .format(new Date(fecha + 'T12:00:00'));
            },
            get agendaDelDia() {
                return this.eventosVisibles(this.fechaSeleccionada);
            }
        }"
        class="mx-auto max-w-[1600px] space-y-5"
    >
        <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.16em] text-cy-500 dark:text-cy-400">
                    Planificación del equipo
                </p>
                <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white sm:text-3xl">
                    Calendario operativo
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Visitas, fechas SLA y auditorías en una agenda mensual.
                </p>
            </div>

            <nav class="flex items-center gap-2" aria-label="Cambiar mes">
                <a
                    href="{{ route('calendario.index', ['mes' => $mesAnterior]) }}"
                    aria-label="Mes anterior"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-cy-500 dark:border-white/10 dark:bg-night-800 dark:text-slate-300 dark:hover:bg-white/10"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                    </svg>
                </a>
                <h2 class="min-w-36 text-center font-display text-lg font-semibold capitalize text-slate-900 dark:text-white">
                    {{ $nombreMes }}
                </h2>
                <a
                    href="{{ route('calendario.index', ['mes' => $mesSiguiente]) }}"
                    aria-label="Mes siguiente"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-cy-500 dark:border-white/10 dark:bg-night-800 dark:text-slate-300 dark:hover:bg-white/10"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
                <a
                    href="{{ route('calendario.index', ['mes' => $mesActual]) }}"
                    class="ml-1 inline-flex h-10 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-cy-500 dark:border-white/10 dark:bg-night-800 dark:text-slate-200 dark:hover:bg-white/10"
                >
                    Hoy
                </a>
            </nav>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-night-800 sm:p-5" aria-label="Filtros del calendario">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap gap-2" aria-label="Filtrar por categoría">
                    <button
                        type="button"
                        @click="categorias.visita = !categorias.visita"
                        :aria-pressed="categorias.visita"
                        :class="categorias.visita ? 'border-cyan-500/40 bg-cyan-500/10 text-cyan-700 dark:text-cyan-300' : 'border-slate-200 text-slate-500 dark:border-white/10 dark:text-slate-400'"
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border px-3.5 text-sm font-medium transition hover:border-cyan-500/50 focus:outline-none focus:ring-2 focus:ring-cy-500"
                    >
                        <span class="h-2 w-2 rounded-full bg-cyan-500" aria-hidden="true"></span>
                        Visitas / Órdenes
                    </button>
                    <button
                        type="button"
                        @click="categorias.sla = !categorias.sla"
                        :aria-pressed="categorias.sla"
                        :class="categorias.sla ? 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-slate-200 text-slate-500 dark:border-white/10 dark:text-slate-400'"
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border px-3.5 text-sm font-medium transition hover:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-cy-500"
                    >
                        <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                        Vencimientos SLA
                    </button>
                    <button
                        type="button"
                        @click="categorias.auditoria = !categorias.auditoria"
                        :aria-pressed="categorias.auditoria"
                        :class="categorias.auditoria ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 text-slate-500 dark:border-white/10 dark:text-slate-400'"
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border px-3.5 text-sm font-medium transition hover:border-emerald-500/50 focus:outline-none focus:ring-2 focus:ring-cy-500"
                    >
                        <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        Auditorías
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:w-[420px]">
                    <label class="sr-only" for="filtro-estado">Filtrar por estado</label>
                    <select
                        id="filtro-estado"
                        x-model="estadoSeleccionado"
                        class="min-h-10 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-cy-500 focus:outline-none focus:ring-2 focus:ring-cy-500/20 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
                    >
                        <option value="">Todos los estados</option>
                        @foreach ($estados as $estado)
                            <option value="{{ $estado }}">{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="filtro-prioridad">Filtrar por prioridad</label>
                    <select
                        id="filtro-prioridad"
                        x-model="prioridadSeleccionada"
                        class="min-h-10 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-cy-500 focus:outline-none focus:ring-2 focus:ring-cy-500/20 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
                    >
                        <option value="">Todas las prioridades</option>
                        @foreach ($prioridades as $prioridad)
                            <option value="{{ $prioridad }}">{{ $prioridad }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,7fr)_minmax(19rem,3fr)]">
            <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-night-800" aria-label="Grilla mensual">
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/80 dark:border-white/10 dark:bg-white/[0.03]" role="row">
                    @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $diaSemana)
                        <div class="px-1 py-3 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 sm:px-2 sm:text-xs" role="columnheader">
                            {{ $diaSemana }}
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7" role="grid" aria-label="Días del mes">
                    <template x-for="dia in dias" :key="dia.fecha">
                        <button
                            type="button"
                            role="gridcell"
                            @click="fechaSeleccionada = dia.fecha"
                            :aria-pressed="fechaSeleccionada === dia.fecha"
                            :aria-label="fechaLegible(dia.fecha) + ', ' + eventosVisibles(dia.fecha).length + ' eventos'"
                            :class="{
                                'bg-cyan-50/80 ring-2 ring-inset ring-cy-500 dark:bg-cy-400/10': fechaSeleccionada === dia.fecha,
                                'bg-white hover:bg-slate-50 dark:bg-night-800 dark:hover:bg-white/[0.04]': dia.mes_actual && fechaSeleccionada !== dia.fecha,
                                'bg-slate-50/70 text-slate-400 hover:bg-slate-100 dark:bg-night-900/40 dark:text-slate-600 dark:hover:bg-white/[0.03]': !dia.mes_actual
                            }"
                            class="min-h-24 border-b border-r border-slate-200 p-1.5 text-left align-top transition focus:z-10 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-cy-500 sm:min-h-32 sm:p-2.5 dark:border-white/10"
                        >
                            <span class="flex items-center justify-between gap-1">
                                <span
                                    :class="dia.hoy ? 'bg-cy-500 text-white dark:bg-cy-400 dark:text-night-900' : 'text-slate-700 dark:text-slate-200'"
                                    class="inline-flex h-7 min-w-7 items-center justify-center rounded-full px-1 text-xs font-semibold"
                                    x-text="dia.numero"
                                ></span>
                                <span
                                    x-show="eventosVisibles(dia.fecha).length > 0"
                                    x-text="eventosVisibles(dia.fecha).length"
                                    class="text-[10px] font-semibold text-slate-400 dark:text-slate-500"
                                ></span>
                            </span>
                            <span class="mt-1.5 block space-y-1">
                                <template x-for="evento in eventosVisibles(dia.fecha).slice(0, 3)" :key="evento.id">
                                    <span
                                        :class="{
                                            'bg-cyan-500/10 text-cyan-800 dark:text-cyan-200': evento.tipo === 'visita',
                                            'bg-amber-500/10 text-amber-800 dark:text-amber-200': evento.tipo === 'sla',
                                            'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200': evento.tipo === 'auditoria'
                                        }"
                                        class="block truncate rounded-md px-1.5 py-1 text-[10px] font-medium leading-tight sm:text-[11px]"
                                        x-text="evento.codigo"
                                    ></span>
                                </template>
                                <span
                                    x-show="eventosVisibles(dia.fecha).length > 3"
                                    x-text="'+' + (eventosVisibles(dia.fecha).length - 3) + ' más'"
                                    class="block truncate px-1.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400"
                                ></span>
                            </span>
                        </button>
                    </template>
                </div>
            </section>

            <aside class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-night-800" aria-labelledby="agenda-titulo">
                <div class="border-b border-slate-200 p-4 dark:border-white/10 sm:p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">Agenda del día</p>
                    <h2 id="agenda-titulo" class="mt-1 font-display text-xl font-bold capitalize text-slate-900 dark:text-white" x-text="fechaLegible(fechaSeleccionada)">
                        {{ $fechaSeleccionadaLegible }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        <span x-text="agendaDelDia.length"></span>
                        <span x-text="agendaDelDia.length === 1 ? 'evento' : 'eventos'"></span>
                        para esta fecha
                    </p>
                </div>

                <div class="max-h-[70vh] space-y-3 overflow-y-auto p-3 sm:p-4" aria-live="polite">
                    <template x-if="agendaDelDia.length === 0">
                        <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center dark:border-white/15">
                            <span class="mx-auto inline-flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect x="3.5" y="5" width="17" height="16" rx="2"/><path stroke-linecap="round" d="M7.5 3v4M16.5 3v4M3.5 10h17"/>
                                </svg>
                            </span>
                            <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Sin eventos para este día</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Probá otra fecha o cambiá los filtros.</p>
                        </div>
                    </template>

                    <template x-for="evento in agendaDelDia" :key="evento.id">
                        <article
                            :class="{
                                'border-cyan-500/30': evento.tipo === 'visita',
                                'border-amber-500/30': evento.tipo === 'sla',
                                'border-emerald-500/30': evento.tipo === 'auditoria'
                            }"
                            class="rounded-xl border bg-slate-50 p-3.5 transition hover:-translate-y-0.5 hover:bg-slate-100 dark:bg-white/[0.03] dark:hover:bg-white/[0.06]"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span
                                    :class="{
                                        'bg-cyan-500/10 text-cyan-800 dark:text-cyan-200': evento.tipo === 'visita',
                                        'bg-amber-500/10 text-amber-800 dark:text-amber-200': evento.tipo === 'sla',
                                        'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200': evento.tipo === 'auditoria'
                                    }"
                                    class="inline-flex max-w-[70%] items-center truncate rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                    x-text="evento.tipo_label"
                                ></span>
                                <time class="shrink-0 text-xs font-semibold tabular-nums text-slate-500 dark:text-slate-400" x-text="evento.hora || 'Todo el día'"></time>
                            </div>

                            <a
                                :href="evento.url"
                                class="mt-3 block rounded-sm focus:outline-none focus:ring-2 focus:ring-cy-500"
                            >
                                <span class="block text-sm font-bold text-slate-900 hover:text-cy-700 dark:text-white dark:hover:text-cy-300" x-text="evento.codigo"></span>
                                <span class="mt-1 block text-sm leading-snug text-slate-700 dark:text-slate-300" x-text="evento.titulo"></span>
                            </a>

                            <dl class="mt-3 space-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <div class="flex gap-2">
                                    <dt class="w-16 shrink-0 font-medium">Sitio</dt>
                                    <dd class="min-w-0 truncate text-slate-700 dark:text-slate-300" x-text="evento.sitio"></dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-16 shrink-0 font-medium">Técnico</dt>
                                    <dd class="min-w-0 truncate text-slate-700 dark:text-slate-300" x-text="evento.tecnico"></dd>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 font-medium text-slate-700 dark:bg-white/10 dark:text-slate-300" x-text="evento.estado_label"></span>
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 font-medium text-slate-700 dark:bg-white/10 dark:text-slate-300" x-text="evento.prioridad"></span>
                                    <span
                                        x-show="evento.auditor"
                                        class="text-slate-500 dark:text-slate-400"
                                        x-text="'Auditor: ' + (evento.auditor || '')"
                                    ></span>
                                </div>
                            </dl>
                        </article>
                    </template>
                </div>
            </aside>
        </div>
    </div>
@endsection
