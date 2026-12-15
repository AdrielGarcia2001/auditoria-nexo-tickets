@extends('layouts.app')

@section('title', 'Mapa en vivo')

@section('content')
    @php($esTecnico = auth()->user()?->isTecnico())
    @php($esAuditor = auth()->user()?->isAuditor())

    @if ($esTecnico)
        {{-- ===== Vista de campo (Tecnico) ===== --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Mapa en vivo</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Tu posición se transmite automáticamente mientras la pantalla esté abierta.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button id="btn-checkin" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500 transition-colors active:scale-95">Check-in</button>
                <button id="btn-checkout" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 transition-colors active:scale-95">Check-out</button>
                <button id="btn-tracking" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white dark:text-night-900 hover:bg-cy-400 transition-colors active:scale-95">Enviar posición</button>
            </div>
        </div>

        <div class="mapa-wrap relative">
            <div id="mapa" class="h-[62vh] w-full rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg"></div>
            <div class="absolute right-3 top-3 z-[1000] flex flex-col gap-2">
                <button type="button" class="btn-fullscreen flex h-9 w-9 items-center justify-center rounded-lg bg-white/95 text-slate-700 shadow ring-1 ring-slate-200 transition hover:bg-white dark:bg-night-800/95 dark:text-slate-200 dark:ring-white/15" title="Pantalla completa" aria-label="Pantalla completa">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/><path d="M8 21H5a2 2 0 0 1-2-2v-3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                </button>
            </div>
        </div>

        <div id="estado-gps" class="mt-3 text-sm text-slate-500 dark:text-slate-400">Esperando ubicación…</div>
        <div id="pendientes-sync" class="mt-1 hidden text-sm font-medium text-amber-600 dark:text-amber-400"></div>

        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-lg mt-4">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Km recorridos (hoy)</h2>
            <div id="km-info" class="mt-2 text-sm text-slate-500 dark:text-slate-400">—</div>
        </div>
    @else
        {{-- ===== Tablero de despacho (Admin / Supervisor / Auditor) ===== --}}
        <div class="mb-4 flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Mapa en vivo</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Seguimiento de cuadrillas en tiempo real.</p>
                </div>
                @unless ($esAuditor)
                    <button id="btn-asignar" type="button" class="btn-primary">Asignar ticket</button>
                @endunless
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="sr-only" for="filtro-fecha">Fecha</label>
                <input id="filtro-fecha" type="date" value="{{ now()->toDateString() }}"
                       class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                <button id="btn-hoy" type="button" class="btn-secondary">Hoy</button>
                <button id="btn-todas" type="button" class="btn-secondary" title="Mostrar todas las giras activas, sin filtro de fecha">Todas</button>
                <label class="sr-only" for="filtro-estado">Estado de la cuadrilla</label>
                <select id="filtro-estado" class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                    <option value="">Todos los estados</option>
                    <option value="Disponible">Disponible</option>
                    <option value="En traslado">En traslado</option>
                    <option value="En sitio">En sitio</option>
                    <option value="Sin conexión">Sin conexión</option>
                </select>
                <label class="sr-only" for="filtro-area">Área de la cuadrilla</label>
                <select id="filtro-area" class="rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                    <option value="">Cuadrilla técnica y Limpieza</option>
                    <option value="mantenimiento">Cuadrilla técnica</option>
                    <option value="limpieza">Limpieza</option>
                </select>
            </div>
        </div>

        <div class="grid gap-4 lg:h-[calc(100vh-12.5rem)] lg:grid-cols-[320px_minmax(0,1fr)_300px]">
            {{-- Detalle de gira --}}
            <aside class="order-3 overflow-y-auto rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-lg lg:order-1" aria-label="Detalle de la gira">
                <h2 class="font-display text-base font-semibold text-slate-900 dark:text-white">Detalle de gira</h2>
                <div id="panel-gira" class="mt-3">
                    <p class="text-sm text-slate-500 dark:text-slate-400">Seleccioná una cuadrilla para ver su gira.</p>
                </div>
            </aside>

            {{-- Mapa --}}
            <div class="mapa-wrap relative order-1 min-h-[52vh] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg dark:border-white/10 dark:bg-night-800 lg:order-2 lg:min-h-0">
                <div id="mapa" class="absolute inset-0"></div>
                <div class="absolute right-3 top-3 z-[1000] flex flex-col gap-2">
                    <button type="button" class="btn-fullscreen flex h-9 w-9 items-center justify-center rounded-lg bg-white/95 text-slate-700 shadow ring-1 ring-slate-200 transition hover:bg-white dark:bg-night-800/95 dark:text-slate-200 dark:ring-white/15" title="Pantalla completa" aria-label="Pantalla completa">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/><path d="M8 21H5a2 2 0 0 1-2-2v-3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                    </button>
                    <button type="button" id="btn-centrar" class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/95 text-slate-700 shadow ring-1 ring-slate-200 transition hover:bg-white dark:bg-night-800/95 dark:text-slate-200 dark:ring-white/15" title="Centrar en la cuadrilla seleccionada" aria-label="Centrar mapa">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/></svg>
                    </button>
                </div>
            </div>

            {{-- Cuadrillas --}}
            <aside class="order-2 overflow-y-auto rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-lg lg:order-3" aria-label="Cuadrillas">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-base font-semibold text-slate-900 dark:text-white">Cuadrillas</h2>
                    <span id="contador-cuadrillas" class="text-xs text-slate-500 dark:text-slate-400"></span>
                </div>
                <label class="sr-only" for="filtro-busqueda">Buscar cuadrilla, ticket, calle o MDA</label>
                <input id="filtro-busqueda" type="search" placeholder="Buscar cuadrilla, ticket, calle o MDA…"
                       class="mt-3 w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white placeholder-slate-500 focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                <ul id="lista-cuadrillas" class="mt-3 space-y-2">
                    <li class="text-sm text-slate-500 dark:text-slate-400">Cargando…</li>
                </ul>
            </aside>
        </div>

        <div id="estado-realtime" class="mt-3 text-sm text-slate-500 dark:text-slate-400">Conectando con el seguimiento en vivo…</div>

        {{-- Modal: asignar ticket a una cuadrilla (sin salir del mapa) --}}
        <div id="modal-asignar" class="fixed inset-0 z-[1100] hidden items-center justify-center bg-black/50 p-4">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-night-800">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
                    <h2 class="font-display text-lg font-bold text-slate-900 dark:text-white">Asignar ticket</h2>
                    <button type="button" id="btn-cerrar-modal-asignar" class="text-slate-500 transition hover:text-slate-900 dark:hover:text-white" aria-label="Cerrar">✕</button>
                </div>
                <div class="space-y-4 overflow-y-auto px-6 py-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300" for="asignar-buscar">Buscar ticket</label>
                        <input id="asignar-buscar" type="search" placeholder="N° de orden, MDA, calle o texto…" class="w-full rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-900 focus:border-cy-600 focus:outline-none focus:ring-1 focus:ring-cy-400 dark:bg-white/5 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300" for="asignar-ticket">Ticket</label>
                        <select id="asignar-ticket" class="w-full rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-900 focus:border-cy-600 focus:outline-none focus:ring-1 focus:ring-cy-400 dark:bg-white/5 dark:text-white"></select>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Cuadrilla técnica</h3>
                        <div id="asignar-tecnicos-cuadrilla" class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2"></div>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Limpieza</h3>
                        <div id="asignar-tecnicos-limpieza" class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2"></div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Máximo 2 técnicos por ticket, según el área del ticket.</p>
                    <p id="asignar-error" class="hidden rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600 ring-1 ring-red-500/20 dark:text-red-300"></p>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-6 py-4 dark:border-white/10">
                    <button type="button" id="btn-cancelar-asignar" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10">Cancelar</button>
                    <button type="button" id="btn-guardar-asignar" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 transition hover:bg-cy-400 active:scale-95">Guardar asignación</button>
                </div>
            </div>
        </div>
    @endif

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <style>
            .mapa-wrap:fullscreen { height: 100% !important; }
            .mapa-wrap:fullscreen #mapa { height: 100% !important; }
        </style>
    @endpush

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            (function () {
                const esTecnico = {{ $esTecnico ? 'true' : 'false' }};
                const map = L.map('mapa').setView([-26.18, -58.17], 12); // Formosa
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(map);

                const colorPorTipo = (tipo) => tipo === 'check_in' ? '#10b981' : (tipo === 'check_out' ? '#ef4444' : '#22d3ee');
                const colorPorEstado = (estado) => ({
                    'Disponible': '#94a3b8', 'En traslado': '#22d3ee', 'En sitio': '#10b981', 'Sin conexión': '#ef4444',
                }[estado] || '#94a3b8');
                const iconoPunto = (color) => L.divIcon({
                    className: '',
                    html: `<div style="background:${color};width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 4px rgba(0,0,0,.4)"></div>`,
                    iconSize: [14, 14], iconAnchor: [7, 7],
                });
                const iconoNumero = (n) => L.divIcon({
                    className: '',
                    html: `<div style="background:#0b2f6b;color:#fff;width:22px;height:22px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700">${n}</div>`,
                    iconSize: [22, 22], iconAnchor: [11, 11],
                });
                const fmtHora = (iso) => iso ? new Date(iso).toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit' }) : '—';
                const fmtFechaHora = (iso) => iso ? new Date(iso).toLocaleString('es-AR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—';
                const fmtMinutos = (m) => m === null || m === undefined ? '—' : `${Math.floor(m / 60)} h ${String(m % 60).padStart(2, '0')} min`;
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

                // Marcadores simples de posiciones (vista Tecnico y capa de cuadrillas del tablero)
                const markers = {};
                function ponerMarcador(p) {
                    const key = p.user_id;
                    if (markers[key]) {
                        markers[key].setLatLng([p.lat, p.lng]);
                        markers[key].setIcon(iconoPunto(colorPorTipo(p.tipo)));
                        markers[key].bindPopup(`<b>${esc(p.nombre)}</b><br>${esc(p.tipo)} · ${esc(p.registrado_at ?? '')}`);
                    } else {
                        markers[key] = L.marker([p.lat, p.lng], { icon: iconoPunto(colorPorTipo(p.tipo)) })
                            .addTo(map)
                            .bindPopup(`<b>${esc(p.nombre)}</b><br>${esc(p.tipo)} · ${esc(p.registrado_at ?? '')}`);
                    }
                }

                // ===== Tablero de despacho (no-Tecnico) =====
                let datos = { cuadrillas: [] };
                let seleccionId = null;
                let capaCuadrillas = null;
                let capaParadas = null;
                let lineaPlanificada = null;
                let lineaReal = null;
                let lineaRealPolyline = null;
                let marcadoresPorConductor = {};
                let mapaEncuadrado = false;
                const ultimaPosPorUsuario = {};
                let timerRefetch = null;

                function cuadrillaVisible(c) {
                    const estado = document.getElementById('filtro-estado')?.value || '';
                    if (estado && c.estado !== estado) return false;
                    const q = (document.getElementById('filtro-busqueda')?.value || '').trim().toLowerCase();
                    if (!q) return true;
                    const textos = [c.conductor?.nombre, c.acompanante?.nombre, ...c.paradas.flatMap((p) => [p.numero_orden, p.mda, p.calle])];
                    return textos.some((t) => String(t ?? '').toLowerCase().includes(q));
                }

                function renderCuadrillas() {
                    const ul = document.getElementById('lista-cuadrillas');
                    if (!ul) return;
                    const visibles = datos.cuadrillas.filter(cuadrillaVisible);
                    document.getElementById('contador-cuadrillas').textContent = `${visibles.length} cuadrilla(s)`;
                    if (!visibles.length) {
                        ul.innerHTML = '<li class="text-sm text-slate-500 dark:text-slate-400">Sin cuadrillas para los filtros elegidos.</li>';
                        return;
                    }
                    ul.innerHTML = visibles.map((c) => `
                        <li><button type="button" data-cuadrilla="${esc(c.id)}" aria-pressed="${c.id === seleccionId}"
                            class="w-full rounded-xl border px-3 py-2.5 text-left transition active:scale-[0.98] ${c.id === seleccionId ? 'border-cy-500 bg-cy-500/10 dark:bg-cy-400/10' : 'border-slate-200 dark:border-white/10 hover:bg-slate-100 dark:hover:bg-white/5'}">
                            <span class="flex items-center gap-2">
                                <span style="background:${colorPorEstado(c.estado)}" class="h-2.5 w-2.5 shrink-0 rounded-full"></span>
                                <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-800 dark:text-slate-100">${esc(c.conductor.nombre)}</span>
                                <span class="shrink-0 text-xs text-slate-500 dark:text-slate-400">${esc(c.estado)}</span>
                            </span>
                            <span class="mt-1 block truncate pl-[1.125rem] text-xs text-slate-500 dark:text-slate-400">
                                ${c.acompanante ? esc(c.acompanante.nombre) + ' · ' : ''}${c.paradas.length} ticket(s) · última sync ${fmtFechaHora(c.ultima_sincronizacion)}
                            </span>
                        </button></li>`).join('');
                    ul.querySelectorAll('[data-cuadrilla]').forEach((btn) => {
                        btn.addEventListener('click', () => seleccionar(btn.dataset.cuadrilla, true));
                    });
                }

                function renderDetalle() {
                    const panel = document.getElementById('panel-gira');
                    if (!panel) return;
                    const c = datos.cuadrillas.find((x) => x.id === seleccionId);
                    if (!c) {
                        panel.innerHTML = '<p class="text-sm text-slate-500 dark:text-slate-400">Seleccioná una cuadrilla para ver su gira.</p>';
                        return;
                    }
                    const partida = c.paradas.find((p) => p.calle);
                    panel.innerHTML = `
                        <button type="button" id="btn-asignar-cuadrilla" class="mb-3 w-full rounded-xl bg-cy-500/10 px-3 py-2 text-sm font-semibold text-cyan-700 ring-1 ring-cy-500/20 transition hover:bg-cy-500/20 dark:text-cy-400">+ Asignar ticket a esta cuadrilla</button>
                        <dl class="space-y-1.5 text-sm">
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Conductor</dt><dd class="font-medium text-slate-800 dark:text-slate-100">${esc(c.conductor.nombre)}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Acompañante</dt><dd class="font-medium text-slate-800 dark:text-slate-100">${esc(c.acompanante?.nombre ?? '—')}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Estado</dt><dd><span class="rounded-full px-2 py-0.5 text-xs font-semibold text-white" style="background:${colorPorEstado(c.estado)}">${esc(c.estado)}</span></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Tiempo total</dt><dd class="tabular-nums text-slate-700 dark:text-slate-200">${fmtMinutos(c.minutos)}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Km recorridos</dt><dd class="tabular-nums text-slate-700 dark:text-slate-200">${c.km} km</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Punto de partida</dt><dd class="text-right text-slate-700 dark:text-slate-200">${esc(partida?.calle ?? '—')}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Última sincronización</dt><dd class="text-slate-700 dark:text-slate-200">${fmtFechaHora(c.ultima_sincronizacion)}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500 dark:text-slate-400">Posición actual</dt><dd class="tabular-nums text-slate-700 dark:text-slate-200">${c.posicion_actual ? Number(c.posicion_actual.lat).toFixed(5) + ', ' + Number(c.posicion_actual.lng).toFixed(5) : '—'}</dd></div>
                        </dl>
                        <h3 class="mt-4 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Timeline de paradas</h3>
                        <ol class="mt-2 space-y-2">
                            ${c.paradas.map((p, i) => `
                            <li class="flex gap-3 rounded-xl border border-slate-200 px-3 py-2 dark:border-white/10">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white dark:bg-cy-400 dark:text-night-900">${i + 1}</span>
                                <span class="min-w-0 flex-1 text-sm">
                                    <span class="block font-semibold text-slate-800 dark:text-slate-100">#${esc(p.numero_orden)} ${p.mda ? '· MDA ' + esc(p.mda) : ''}</span>
                                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">${esc(p.calle ?? '')} · ${esc(p.estado)}</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Est. ${fmtFechaHora(p.hora_estimada)} · Real ${fmtFechaHora(p.hora_real)}</span>
                                    <button type="button" data-reasignar-ticket="${esc(p.ticket_id)}" class="mt-1 text-xs font-semibold text-cyan-700 underline dark:text-cy-400">Reasignar</button>
                                    <button type="button" data-quitar-ticket="${esc(p.ticket_id)}" class="ml-2 mt-1 text-xs font-semibold text-red-600 underline dark:text-red-400">Quitar</button>
                                </span>
                            </li>`).join('')}
                        </ol>`;
                }

                function renderMapa(encuadrar = false) {
                    [capaCuadrillas, capaParadas, lineaPlanificada, lineaReal].forEach((capa) => capa && map.removeLayer(capa));
                    capaCuadrillas = L.layerGroup().addTo(map);
                    capaParadas = L.layerGroup().addTo(map);
                    lineaPlanificada = L.layerGroup().addTo(map);
                    lineaReal = L.layerGroup().addTo(map);
                    marcadoresPorConductor = {};
                    lineaRealPolyline = null;

                    datos.cuadrillas.filter(cuadrillaVisible).forEach((c) => {
                        if (!c.posicion_actual) return;
                        const m = L.marker([c.posicion_actual.lat, c.posicion_actual.lng], { icon: iconoPunto(colorPorEstado(c.estado)) })
                            .bindTooltip(`<b>${esc(c.conductor.nombre)}</b>${c.acompanante ? ' + ' + esc(c.acompanante.nombre) : ''}<br>${esc(c.estado)} · ${esc(fmtFechaHora(c.ultima_sincronizacion))}`, { direction: 'top' })
                            .addTo(capaCuadrillas);
                        marcadoresPorConductor[c.conductor.id] = m;
                        m.on('click', () => seleccionar(c.id, true));
                    });

                    const sel = datos.cuadrillas.find((x) => x.id === seleccionId);
                    if (!sel) return;
                    if (sel.ruta_planificada.length > 1) {
                        L.polyline(sel.ruta_planificada, { color: '#64748b', weight: 2, dashArray: '6 8', opacity: 0.8 }).addTo(lineaPlanificada);
                    }
                    if (sel.ruta_real.length > 1) {
                        lineaRealPolyline = L.polyline(sel.ruta_real, { color: '#06b6d4', weight: 3, opacity: 0.9 }).addTo(lineaReal);
                    }
                    const puntos = [];
                    sel.paradas.forEach((p, i) => {
                        const destino = sel.ruta_planificada[i];
                        if (!destino) return;
                        puntos.push(destino);
                        L.marker(destino, { icon: iconoNumero(i + 1) })
                            .bindPopup(`<b>#${esc(p.numero_orden)}</b><br>${esc(p.mda ?? '')} ${esc(p.calle ?? '')}<br>${esc(p.estado)}`)
                            .addTo(capaParadas);
                    });
                    const focos = [...puntos];
                    if (sel.posicion_actual) focos.push([sel.posicion_actual.lat, sel.posicion_actual.lng]);
                    // El encuadre es solo a pedido (primera seleccion o boton centrar):
                    // los refrescos periodicos/en vivo nunca mueven la camara.
                    if (encuadrar && focos.length) {
                        mapaEncuadrado = true;
                        map.fitBounds(L.latLngBounds(focos).pad(0.15), { animate: true });
                    }
                }

                function seleccionar(id, centrar) {
                    seleccionId = id;
                    renderCuadrillas();
                    renderDetalle();
                    renderMapa(centrar);
                }

                function fetchDatos() {
                    const fechaEl = document.getElementById('filtro-fecha');
                    const area = document.getElementById('filtro-area')?.value || '';
                    const params = new URLSearchParams();
                    // Siempre mandar fecha (incluso vacia): vacia = todas las giras
                    // activas; omitirla haria que el servidor vuelva a "hoy".
                    params.set('fecha', fechaEl?.value ?? '');
                    if (area) params.set('area', area);
                    return fetch('/mapa/datos?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                        .then((r) => r.json())
                        .then((data) => {
                            datos = data;
                            if (!datos.cuadrillas.some((c) => c.id === seleccionId)) {
                                seleccionId = datos.cuadrillas[0]?.id ?? null;
                            }
                            renderCuadrillas();
                            renderDetalle();
                            renderMapa(!mapaEncuadrado);
                        })
                        .catch(() => {});
                }

                // ===== Tiempo real (Reverb) con dedupe por timestamp =====
                function alRecibirPosicion(e) {
                    const ts = e.registrado_at || '';
                    if (ts && ultimaPosPorUsuario[e.user_id] && ts <= ultimaPosPorUsuario[e.user_id]) return;
                    if (ts) ultimaPosPorUsuario[e.user_id] = ts;
                    if (esTecnico) {
                        ponerMarcador(e);
                        return;
                    }
                    // Tablero: actualizacion incremental sin redibujar ni recentrar —
                    // mover el marcador, extender la linea azul y refrescar el detalle.
                    const c = datos.cuadrillas.find((x) => x.conductor?.id === e.user_id);
                    if (c && e.lat != null) {
                        c.posicion_actual = { lat: e.lat, lng: e.lng, tipo: e.tipo };
                        c.ultima_sincronizacion = e.registrado_at;
                        const mk = marcadoresPorConductor[e.user_id];
                        if (mk) mk.setLatLng([e.lat, e.lng]);
                        if (seleccionId === c.id) {
                            c.ruta_real.push([e.lat, e.lng]);
                            lineaRealPolyline?.addLatLng([e.lat, e.lng]);
                            renderDetalle();
                        }
                    }
                    clearTimeout(timerRefetch);
                    timerRefetch = setTimeout(fetchDatos, 600);
                }

                function suscribirMapa(canal) {
                    if (!window.Echo) return;
                    try {
                        window.Echo.private(canal).listen('.posicion.nueva', alRecibirPosicion);
                    } catch (err) { /* el polling de respaldo sigue activo */ }
                }

                function estadoConexion(texto) {
                    const el = document.getElementById('estado-realtime');
                    if (el) el.textContent = texto;
                }

                function iniciarTiempoReal() {
                    // Echo vive en el bundle Vite (modulo deferred): este script inline
                    // corre antes en el parseo; sin esperar DOMContentLoaded, window.Echo
                    // todavia no existe, nunca suscribe y el aviso queda en "no disponible".
                    if (!window.Echo) {
                        if (!esTecnico) estadoConexion('Tiempo real no disponible: se actualiza cada 30 segundos.');
                        return;
                    }
                    @if (auth()->user()?->isAdmin())
                        suscribirMapa('mapa.vivo.admin');
                    @elseif (auth()->user()?->isSupervisor())
                        suscribirMapa('mapa.vivo.supervisor.{{ auth()->id() }}');
                        suscribirMapa('mapa.vivo.user.{{ auth()->id() }}');
                    @elseif (auth()->user()?->isAuditor())
                        suscribirMapa('mapa.vivo.auditor');
                    @elseif (auth()->user()?->isTecnico())
                        suscribirMapa('mapa.vivo.user.{{ auth()->id() }}');
                    @endif
                    try {
                        const pusher = window.Echo.connector?.pusher;
                        // state_change con payload: el evento 'connected' puntual se pierde
                        // si la conexion ya estaba establecida al suscribirse.
                        pusher?.connection.bind('state_change', (s) => estadoConexion(
                            s.current === 'connected'
                                ? 'En vivo: las posiciones se actualizan automáticamente.'
                                : 'Tiempo real no disponible: se actualiza cada 30 segundos.'));
                        if (pusher?.connection?.state === 'connected') estadoConexion('En vivo: las posiciones se actualizan automáticamente.');
                    } catch (err) { /* sin estado de conexion */ }
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', iniciarTiempoReal);
                } else {
                    iniciarTiempoReal();
                }

                // ===== Pantalla completa y centrado (sin plugins) =====
                document.querySelectorAll('.btn-fullscreen').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const wrap = btn.closest('.mapa-wrap');
                        if (!wrap) return;
                        if (document.fullscreenElement) { document.exitFullscreen().catch(() => {}); }
                        else { wrap.requestFullscreen?.().catch(() => {}); }
                    });
                });
                document.addEventListener('fullscreenchange', () => setTimeout(() => map.invalidateSize(), 60));
                document.getElementById('btn-centrar')?.addEventListener('click', () => renderMapa(true));

                // ===== Modal Asignar ticket (misma vista, sin recargar) =====
                let modalTickets = [];
                let asignarDesdeCuadrilla = false;
                const modalAsignar = document.getElementById('modal-asignar');

                function asignarError(msg) {
                    const el = document.getElementById('asignar-error');
                    if (!el) return;
                    el.textContent = msg || '';
                    el.classList.toggle('hidden', !msg);
                }
                function tecnicosSeleccionadosModal() {
                    return [...document.querySelectorAll('#modal-asignar input[type="checkbox"]:checked')].map((i) => Number(i.value));
                }
                function pintarOpcionesTickets(buscar) {
                    const sel = document.getElementById('asignar-ticket');
                    const q = (buscar || '').trim().toLowerCase();
                    const lista = modalTickets.filter((t) => !q || [t.numero_orden, t.mda, t.calle, t.texto_breve].some((v) => String(v ?? '').toLowerCase().includes(q)));
                    sel.innerHTML = lista.length
                        ? lista.map((t) => `<option value="${t.id}">#${esc(t.numero_orden)}${t.mda ? ' · MDA ' + esc(t.mda) : ''} — ${esc(t.texto_breve ?? '')}</option>`).join('')
                        : '<option value="">Sin tickets para este filtro</option>';
                }
                function pintarTecnicosModal(grupos, preseleccionados) {
                    const renderGrupo = (contenedorId, lista) => {
                        const cont = document.getElementById(contenedorId);
                        if (!cont) return;
                        cont.innerHTML = lista.length ? lista.map((t) => `
                            <label class="flex items-center gap-2 rounded-xl bg-slate-100 px-2 py-1.5 text-sm dark:bg-white/5">
                                <input type="checkbox" value="${t.id}" ${preseleccionados.includes(t.id) ? 'checked' : ''} class="rounded border-slate-500 text-cyan-600 focus:ring-cy-400">
                                <span class="text-slate-700 dark:text-slate-200">${esc(t.name)}</span>
                            </label>`).join('') : '<p class="text-sm text-slate-500">Sin técnicos habilitados.</p>';
                    };
                    renderGrupo('asignar-tecnicos-cuadrilla', grupos.cuadrilla || []);
                    renderGrupo('asignar-tecnicos-limpieza', grupos.limpieza || []);
                }
                async function abrirModalAsignar(ticketId = null, tecnicosPre = [], desdeCuadrilla = false) {
                    if (!modalAsignar) return;
                    asignarDesdeCuadrilla = desdeCuadrilla;
                    asignarError('');
                    modalAsignar.classList.remove('hidden');
                    modalAsignar.classList.add('flex');
                    const fecha = document.getElementById('filtro-fecha')?.value || '';
                    try {
                        const r = await fetch('/mapa/tickets-disponibles?fecha=' + encodeURIComponent(fecha), { headers: { 'Accept': 'application/json' } });
                        const data = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(data.message || 'No se pudieron cargar los tickets.');
                        modalTickets = data.tickets || [];
                        pintarTecnicosModal(data.tecnicos || {}, tecnicosPre);
                        pintarOpcionesTickets('');
                        if (ticketId) {
                            document.getElementById('asignar-ticket').value = String(ticketId);
                            if (!tecnicosPre.length) {
                                const t = modalTickets.find((x) => String(x.id) === String(ticketId));
                                document.querySelectorAll('#modal-asignar input[type="checkbox"]').forEach((cb) => {
                                    cb.checked = (t?.tecnicos_ids || []).map(Number).includes(Number(cb.value));
                                });
                            }
                        }
                    } catch (e) {
                        asignarError(e.message || 'No se pudieron cargar los tickets.');
                    }
                }
                function cerrarModalAsignar() {
                    modalAsignar?.classList.add('hidden');
                    modalAsignar?.classList.remove('flex');
                }
                document.getElementById('btn-asignar')?.addEventListener('click', () => abrirModalAsignar());
                document.getElementById('btn-cerrar-modal-asignar')?.addEventListener('click', cerrarModalAsignar);
                document.getElementById('btn-cancelar-asignar')?.addEventListener('click', cerrarModalAsignar);
                modalAsignar?.addEventListener('click', (e) => { if (e.target === modalAsignar) cerrarModalAsignar(); });
                // La busqueda va al servidor: buscar por numero debe encontrar
                // tickets de cualquier fecha/estado dentro del alcance del rol.
                let timerBuscarTicket = null;
                document.getElementById('asignar-buscar')?.addEventListener('input', (e) => {
                    clearTimeout(timerBuscarTicket);
                    timerBuscarTicket = setTimeout(async () => {
                        const fecha = document.getElementById('filtro-fecha')?.value || '';
                        const params = new URLSearchParams();
                        if (fecha) params.set('fecha', fecha);
                        const q = e.target.value.trim();
                        if (q) params.set('buscar', q);
                        try {
                            const r = await fetch('/mapa/tickets-disponibles?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                            const data = await r.json().catch(() => ({}));
                            if (!r.ok) throw new Error(data.message || 'No se pudieron buscar tickets.');
                            modalTickets = data.tickets || [];
                            pintarOpcionesTickets('');
                        } catch (err) {
                            asignarError(err.message || 'No se pudieron buscar tickets.');
                        }
                    }, 300);
                });
                modalAsignar?.addEventListener('change', (e) => {
                    if (e.target.type === 'checkbox' && tecnicosSeleccionadosModal().length > 2) {
                        e.target.checked = false;
                        asignarError('Máximo 2 técnicos por ticket.');
                    }
                });
                document.getElementById('panel-gira')?.addEventListener('click', async (e) => {
                    const btnQuitar = e.target.closest('[data-quitar-ticket]');
                    if (btnQuitar) {
                        if (!btnQuitar.dataset.confirmado) {
                            btnQuitar.dataset.confirmado = '1';
                            btnQuitar.textContent = '¿Confirmar?';
                            setTimeout(() => {
                                if (btnQuitar.isConnected) { delete btnQuitar.dataset.confirmado; btnQuitar.textContent = 'Quitar'; }
                            }, 3000);
                            return;
                        }
                        try {
                            const r = await fetch('/mapa/desasignar', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                                body: JSON.stringify({ ticket_id: Number(btnQuitar.dataset.quitarTicket), fecha: document.getElementById('filtro-fecha')?.value ?? '' }),
                            });
                            const data = await r.json().catch(() => ({}));
                            if (!r.ok) throw new Error(data.message || 'No se pudo quitar la parada.');
                            datos = data.datos;
                            const fFechaQ = document.getElementById('filtro-fecha');
                            if (fFechaQ) fFechaQ.value = datos.fecha ?? '';
                            if (!datos.cuadrillas.some((c) => c.id === seleccionId)) seleccionId = datos.cuadrillas[0]?.id ?? null;
                            renderCuadrillas();
                            renderDetalle();
                            renderMapa(false);
                            estadoConexion('Parada quitada.');
                        } catch (err) {
                            estadoConexion(err.message || 'No se pudo quitar la parada.');
                        }
                        return;
                    }
                    const btnCuadrilla = e.target.closest('#btn-asignar-cuadrilla');
                    if (btnCuadrilla) {
                        const c = datos.cuadrillas.find((x) => x.id === seleccionId);
                        abrirModalAsignar(null, [c?.conductor?.id, c?.acompanante?.id].filter(Boolean), true);
                        return;
                    }
                    const btnReasignar = e.target.closest('[data-reasignar-ticket]');
                    if (btnReasignar) {
                        const c = datos.cuadrillas.find((x) => x.id === seleccionId);
                        abrirModalAsignar(Number(btnReasignar.dataset.reasignarTicket), [c?.conductor?.id, c?.acompanante?.id].filter(Boolean), true);
                    }
                });
                document.getElementById('btn-guardar-asignar')?.addEventListener('click', async () => {
                    const ticketId = Number(document.getElementById('asignar-ticket')?.value || 0);
                    const ids = tecnicosSeleccionadosModal();
                    if (!ticketId) { asignarError('Elegí un ticket.'); return; }
                    if (!ids.length) { asignarError('Elegí al menos un técnico.'); return; }
                    asignarError('');
                    const btn = document.getElementById('btn-guardar-asignar');
                    btn.disabled = true;
                    try {
                        const r = await fetch('/mapa/asignar', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                            body: JSON.stringify({ ticket_id: ticketId, tecnico_ids: ids, fecha: asignarDesdeCuadrilla ? '' : (document.getElementById('filtro-fecha')?.value ?? '') }),
                        });
                        const data = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(data.message || 'No se pudo asignar.');
                        if (data.datos) {
                            datos = data.datos;
                            // La respuesta trae la fecha del ticket: ajustar los filtros
                            // de la vista a ella y seleccionar su cuadrilla al instante.
                            const fFecha = document.getElementById('filtro-fecha');
                            if (fFecha) fFecha.value = datos.fecha ?? ''; // null = modo Todas
                            const fEstado = document.getElementById('filtro-estado');
                            if (fEstado) fEstado.value = '';
                            const fBusqueda = document.getElementById('filtro-busqueda');
                            if (fBusqueda) fBusqueda.value = '';
                            const conTicket = datos.cuadrillas.find((c) => (c.paradas || []).some((p) => p.ticket_id === data.ticket_id));
                            if (conTicket) seleccionId = conTicket.id;
                            else if (!datos.cuadrillas.some((c) => c.id === seleccionId)) seleccionId = datos.cuadrillas[0]?.id ?? null;
                            renderCuadrillas();
                            renderDetalle();
                            renderMapa(!!conTicket);
                        }
                        cerrarModalAsignar();
                        estadoConexion('Asignación guardada.');
                    } catch (e) {
                        asignarError(e.message || 'No se pudo asignar.');
                    } finally {
                        btn.disabled = false;
                    }
                });

                // ===== Carga inicial, filtros y polling de respaldo =====
                if (!esTecnico) {
                    fetchDatos();
                    document.getElementById('btn-hoy')?.addEventListener('click', () => {
                        const f = document.getElementById('filtro-fecha');
                        f.value = new Date().toLocaleDateString('en-CA'); // hora local, no UTC
                        fetchDatos();
                    });
                    document.getElementById('btn-todas')?.addEventListener('click', () => {
                        const f = document.getElementById('filtro-fecha');
                        if (f) f.value = ''; // fecha vacia = todas las giras activas
                        mapaEncuadrado = false; // reencuadrar mostrando el conjunto
                        fetchDatos();
                    });
                    ['filtro-fecha', 'filtro-area'].forEach((id) => document.getElementById(id)?.addEventListener('change', fetchDatos));
                    ['filtro-estado', 'filtro-busqueda'].forEach((id) => document.getElementById(id)?.addEventListener('input', () => { renderCuadrillas(); renderMapa(); }));
                    setInterval(() => { if (!document.hidden) fetchDatos(); }, 30000);
                } else {
                    fetch('/gps/posiciones', { headers: { 'Accept': 'application/json' } })
                        .then((r) => r.json()).then((data) => data.forEach(ponerMarcador)).catch(() => {});
                }

                // ===== Envio de posicion (campo Tecnico): watchPosition con throttle =====
                const estadoGps = document.getElementById('estado-gps');
                let ultimaEmision = null; // {at, lat, lng}

                function distanciaM(a, b) {
                    const R = 6371000;
                    const dLat = (b[0] - a[0]) * Math.PI / 180;
                    const dLng = (b[1] - a[1]) * Math.PI / 180;
                    const h = Math.sin(dLat / 2) ** 2 + Math.cos(a[0] * Math.PI / 180) * Math.cos(b[0] * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
                    return 2 * R * Math.asin(Math.sqrt(h));
                }

                async function enviarConCoords(tipo, url, coords, capturadoAt) {
                    const body = {
                        lat: coords.latitude, lng: coords.longitude,
                        precision_m: coords.accuracy,
                        velocidad_kmh: coords.speed ? coords.speed * 3.6 : null,
                        capturado_at: capturadoAt || null,
                    };
                    const opciones = {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        body: JSON.stringify(body),
                    };
                    if (window.nexoOffline && !navigator.onLine) {
                        await window.nexoOffline.fetchConFallbackOffline(url, opciones, tipo + ' GPS');
                        if (estadoGps) estadoGps.textContent = `${tipo} guardado offline (se sincronizará al volver la señal)`;
                        return;
                    }
                    const resp = await fetch(url, opciones);
                    const json = await resp.json().catch(() => ({}));
                    if (!resp.ok) throw new Error(json.message || 'Error al enviar la posición');
                    ultimaEmision = { at: Date.now(), lat: coords.latitude, lng: coords.longitude };
                    if (estadoGps) estadoGps.textContent = `${tipo} registrado (${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)})`;
                    if (esTecnico) cargarKm();
                }

                async function enviar(tipo, url) {
                    if (estadoGps) estadoGps.textContent = 'Obteniendo ubicación…';
                    try {
                        const pos = await new Promise((resolve, reject) => {
                            if (!navigator.geolocation) { reject(new Error('Geolocalización no soportada')); return; }
                            navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                        });
                        await enviarConCoords(tipo, url, pos.coords, new Date(pos.timestamp).toISOString());
                    } catch (e) {
                        if (estadoGps) estadoGps.textContent = 'No se pudo enviar: ' + (e.message || e);
                    }
                }

                if (esTecnico) {
                    document.getElementById('btn-checkin')?.addEventListener('click', () => enviar('Check-in', '/gps/check-in'));
                    document.getElementById('btn-checkout')?.addEventListener('click', () => enviar('Check-out', '/gps/check-out'));
                    document.getElementById('btn-tracking')?.addEventListener('click', () => enviar('Posición', '/gps/tracking'));

                    let watchId = null;
                    function iniciarWatch() {
                        if (watchId !== null || !navigator.geolocation) return;
                        watchId = navigator.geolocation.watchPosition((pos) => {
                            const ahora = Date.now();
                            const coords = pos.coords;
                            if (ultimaEmision) {
                                const movio = distanciaM([ultimaEmision.lat, ultimaEmision.lng], [coords.latitude, coords.longitude]) >= 25;
                                const pasoTiempo = ahora - ultimaEmision.at >= 60000;
                                if (!movio && !pasoTiempo) return; // throttle: ahorra bateria y red
                            }
                            enviarConCoords('tracking', '/gps/tracking', coords, new Date(pos.timestamp).toISOString()).catch(() => {});
                        }, () => {}, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
                    }
                    function detenerWatch() {
                        if (watchId !== null && navigator.geolocation) navigator.geolocation.clearWatch(watchId);
                        watchId = null;
                    }
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) detenerWatch(); else iniciarWatch();
                    });
                    iniciarWatch();
                }

                const userId = {{ auth()->id() }};
                async function cargarKm() {
                    const el = document.getElementById('km-info');
                    if (!el) return;
                    try {
                        const hoy = new Date().toLocaleDateString('en-CA'); // hora local (el servidor no usa UTC)
                        const r = await fetch(`/gps/km/${userId}?desde=${hoy}&hasta=${hoy}`, { headers: { 'Accept': 'application/json' } });
                        const j = await r.json();
                        el.textContent = `${j.nombre}: ${j.km} km recorridos hoy.`;
                    } catch (e) {
                        el.textContent = 'No se pudo calcular.';
                    }
                }
                if (esTecnico) cargarKm();
            })();
        </script>
    @endpush
@endsection
