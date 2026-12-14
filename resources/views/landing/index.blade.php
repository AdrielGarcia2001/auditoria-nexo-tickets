@extends('layouts.landing')

@section('title', 'SIGO-NEXO · Auditoría de tickets y control de cuadrillas')

@push('head')
<style>
    .sn :focus-visible { outline: 3px solid #0e7490; outline-offset: 2px; }
    .dark .sn :focus-visible { outline-color: #22d3ee; }
    @keyframes sello { 0% { opacity: 0; transform: rotate(-14deg) scale(1.6); } 100% { opacity: 1; transform: rotate(-8deg) scale(1); } }
    .sello-in { animation: sello .45s cubic-bezier(.2,.9,.3,1) both; }
    @media (prefers-reduced-motion: reduce) { .sello-in { animation: none; } }
</style>
@endpush

@section('content')
<div class="sn overflow-x-clip bg-slate-50 font-sans text-slate-800 dark:bg-night-900 dark:text-slate-200">

{{-- ===== Encabezado ===== --}}
<header class="sticky top-0 z-50 border-b border-slate-200 bg-white/92 backdrop-blur dark:border-white/10 dark:bg-night-900/92" x-data="{ menuAbierto: false, init() { const reset = () => { if (window.innerWidth >= 1024) this.menuAbierto = false; }; window.addEventListener('resize', reset); reset(); } }" @keydown.escape.window="menuAbierto = false">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <a href="#inicio" class="flex items-center gap-2.5" aria-label="SIGO-NEXO, ir al inicio">
            <img src="/images/sigo-nexo-mark.svg" alt="" class="h-9 w-9 dark:hidden">
            <img src="/images/sigo-nexo-mark-light.svg" alt="" class="hidden h-9 w-9 dark:block">
            <span class="font-display text-lg font-extrabold tracking-tight text-brand-700 dark:text-white">SIGO<span class="text-cy-500 dark:text-cy-400">-NEXO</span></span>
        </a>
        <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 dark:text-slate-300 lg:flex" aria-label="Principal">
            <a href="#flujo" class="transition-colors hover:text-brand-700 dark:hover:text-white">Cómo funciona</a>
            <a href="#campo" class="transition-colors hover:text-brand-700 dark:hover:text-white">En campo</a>
            <a href="#roles" class="transition-colors hover:text-brand-700 dark:hover:text-white">Qué hace cada rol</a>
            <a href="#capacidades" class="transition-colors hover:text-brand-700 dark:hover:text-white">Capacidades</a>
        </nav>
        <div class="flex items-center gap-1.5 sm:gap-2">
            <button type="button" onclick="nexoToggleTheme()" class="icon-btn" title="Cambiar tema" aria-label="Cambiar tema">
                <span class="dark:hidden" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
                <span class="hidden dark:inline" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </span>
            </button>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary hidden sm:inline-flex">Ir al panel</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary hidden sm:inline-flex">Iniciar sesión</a>
            @endauth
            <button type="button"
                    class="icon-btn lg:hidden"
                    @click="menuAbierto = !menuAbierto"
                    :aria-expanded="menuAbierto"
                    aria-controls="menu-movil"
                    :aria-label="menuAbierto ? 'Cerrar menú' : 'Abrir menú'">
                <span x-show="!menuAbierto" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </span>
                <span x-show="menuAbierto" x-cloak aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </span>
            </button>
        </div>
    </div>
    {{-- Menú móvil --}}
    <div id="menu-movil" x-show="menuAbierto" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-out duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="border-t border-slate-200 bg-white dark:border-white/10 dark:bg-night-900 lg:hidden">
        <nav class="mx-auto max-w-7xl space-y-1 px-4 py-4 sm:px-6" aria-label="Principal (móvil)">
            <a href="#flujo" @click="menuAbierto = false" class="block rounded-xl px-4 py-3 text-base font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">Cómo funciona</a>
            <a href="#campo" @click="menuAbierto = false" class="block rounded-xl px-4 py-3 text-base font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">En campo</a>
            <a href="#roles" @click="menuAbierto = false" class="block rounded-xl px-4 py-3 text-base font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">Qué hace cada rol</a>
            <a href="#capacidades" @click="menuAbierto = false" class="block rounded-xl px-4 py-3 text-base font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5">Capacidades</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary mt-3 w-full">Ir al panel</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary mt-3 w-full">Iniciar sesión</a>
            @endauth
        </nav>
    </div>
</header>

{{-- ===== Hero ===== --}}
<section id="inicio" class="bg-blueprint relative overflow-hidden">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-16 lg:px-8 lg:py-20">
        <div class="min-w-0">
            <p class="eyebrow">Sistema Integrado de Gestión Operativa</p>
            <h1 class="mt-4 font-display text-4xl font-extrabold leading-[1.05] tracking-tight text-brand-700 dark:text-white sm:text-5xl lg:text-6xl">
                Cada ticket se cierra con su evidencia.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                SIGO-NEXO ordena los tickets, controla el SLA de cada sitio y muestra dónde está cada cuadrilla.
                El técnico carga fotos con ubicación desde el celular, aunque no tenga señal. El supervisor y el administrador revisan y cierran con sello de auditoría.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary px-6 py-3 text-base">Abrir mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary px-6 py-3 text-base">Ingresar al sistema</a>
                @endauth
                <a href="#flujo" class="btn-secondary px-6 py-3 text-base">Ver cómo funciona</a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                @foreach (['Check-in GPS en el sitio', 'SLA según cada contrato', 'Trabajo sin conexión', 'Cierre con sello de auditoría'] as $tick)
                    <li class="flex min-w-0 items-center gap-2">
                        <svg class="h-4 w-4 shrink-0 text-cy-500 dark:text-cy-400" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        {{ $tick }}
                    </li>
                @endforeach
            </ul>
            <p class="mt-6 text-sm text-slate-500 dark:text-slate-400">Para empresas de servicios técnicos y obras que trabajan con cuadrillas en campo.</p>
        </div>

        {{-- Orden de servicio interactiva (ilustración del flujo real) --}}
        <div x-data="ordenServicio()" x-init="iniciar()" class="relative min-w-0" @mouseenter="pausa = true" @mouseleave="pausa = false" @focusin="pausa = true" @focusout="pausa = false">
            <div class="relative overflow-hidden rounded-3xl border border-brand-600/30 bg-brand-800 p-5 text-white shadow-2xl shadow-brand-900/25 dark:border-white/10 dark:bg-night-800 dark:shadow-black/40 sm:p-6">
                <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-cy-400 to-transparent" aria-hidden="true"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-sky-200 dark:text-slate-400">Orden de servicio · ejemplo ilustrativo</p>
                        <h2 class="mt-0.5 font-display text-xl font-bold">#TK-8492 Fibra troncal, Nodo Norte 04</h2>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold"
                          :class="etapa === 3 ? 'bg-emerald-400 text-emerald-950' : 'bg-white/15 text-white'"
                          x-text="etapas[etapa].estado"></span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-xl bg-white/10 p-3">
                        <p class="text-sky-200 dark:text-slate-400">Cuadrilla</p>
                        <p class="mt-0.5 font-semibold" x-text="etapas[etapa].cuadrilla"></p>
                    </div>
                    <div class="rounded-xl bg-white/10 p-3">
                        <p class="text-sky-200 dark:text-slate-400">Tiempo de SLA</p>
                        <p class="mt-0.5 font-semibold tabular-nums" :class="etapa === 3 ? 'text-emerald-300' : ''" x-text="etapa === 3 ? 'Cumplido a tiempo' : sla"></p>
                    </div>
                </div>

                <ol class="mt-5 space-y-2" aria-label="Protocolo de auditoría">
                    <template x-for="(item, i) in protocolo" :key="item">
                        <li class="flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm transition-colors"
                            :class="i < validados ? 'border-emerald-400/40 bg-emerald-400/10' : 'border-white/15 text-sky-100 dark:text-slate-300'">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                  :class="i < validados ? 'bg-emerald-400 text-emerald-950' : 'border border-white/30'"
                                  x-text="i < validados ? '✓' : ''"></span>
                            <span x-text="item"></span>
                        </li>
                    </template>
                </ol>

                <div class="relative mt-5 min-h-[4.5rem] rounded-xl border border-dashed border-white/25 p-3 text-sm">
                    <p class="text-sky-100 dark:text-slate-300" x-show="etapa < 3" x-text="etapas[etapa].nota"></p>
                    <div x-show="etapa === 3" x-cloak class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-emerald-300">Auditoría aprobada</p>
                            <p class="text-xs text-sky-200 dark:text-slate-400">Historial sellado. Ya no se puede modificar.</p>
                        </div>
                        <span x-show="etapa === 3" class="sello-in shrink-0 rounded border-2 border-seal-500 px-2 py-1 text-xs font-extrabold tracking-wide text-seal-500">SELLO · AUDITORÍA</span>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2" aria-label="Etapas del ticket">
                    <template x-for="(e, i) in etapas" :key="e.titulo">
                        <button type="button" :aria-pressed="etapa === i" @click="irA(i)"
                                class="flex-1 rounded-lg px-2 py-2 text-xs font-semibold transition active:scale-95"
                                :class="etapa === i ? 'bg-white text-brand-700 dark:bg-cy-400 dark:text-night-900' : 'bg-white/10 text-sky-100 hover:bg-white/20 dark:text-slate-300'"
                                x-text="e.titulo"></button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Cómo funciona ===== --}}
<section id="flujo" class="scroll-mt-20 border-y border-slate-200 bg-white py-16 dark:border-white/10 dark:bg-night-800 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="eyebrow">Cómo funciona</p>
        <h2 class="mt-3 max-w-2xl font-display text-3xl font-extrabold tracking-tight text-brand-700 dark:text-white sm:text-4xl">Del aviso al cierre, sin planillas sueltas ni fotos por WhatsApp</h2>
        <ol class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['M5 13l4 4L19 7', 'Se crea el ticket', 'El supervisor lo carga a mano o importa el Excel. Si volvés a subir el mismo archivo, solo entran los tickets nuevos o modificados.'],
                ['M12 21s-6.5-5.1-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.9 12 21 12 21z', 'Se despacha la cuadrilla', 'Asigna solo técnicos de su zona. El SLA se calcula con el contrato de cada sitio.'],
                ['M4 8h3l2-2.5h6L15 8h5a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 20 20H4a1.5 1.5 0 0 1-1.5-1.5v-9A1.5 1.5 0 0 1 4 8z', 'Se ejecuta en campo', 'El técnico hace check-in GPS, saca fotos con ubicación y registra los materiales usados. Sin señal, guarda y sincroniza después.'],
                ['M9 12.75 11.25 15 15 9.75m-3.75 6.75a8.25 8.25 0 1 1 8.25-8.25 8.25 8.25 0 0 1-8.25 8.25z', 'Se audita y se cierra', 'El supervisor resuelve, el administrador cierra con sello. El historial queda registrado.'],
            ] as $i => [$icono, $titulo, $texto])
                <li class="card-panel group p-6 transition-transform duration-200 hover:-translate-y-0.5">
                    <div class="flex items-center justify-between">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                @if ($i === 1)
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}"/><circle cx="12" cy="10.5" r="2.3"/>
                                @elseif ($i === 2)
                                    <path stroke-linejoin="round" d="{{ $icono }}"/><circle cx="12" cy="13.5" r="3.5"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}"/>
                                @endif
                            </svg>
                        </span>
                        <span class="font-display text-3xl font-extrabold text-slate-200 dark:text-white/15" aria-hidden="true">{{ $i + 1 }}</span>
                    </div>
                    <h3 class="mt-4 font-display text-lg font-bold text-brand-700 dark:text-white">{{ $titulo }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $texto }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ===== En campo ===== --}}
<section id="campo" class="scroll-mt-20 py-16 sm:py-20">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
        <div class="relative order-2 min-w-0 lg:order-1">
            <div class="overflow-hidden rounded-3xl border border-slate-200 shadow-xl dark:border-white/10">
                <img src="/images/landing-campo.jpg" alt="Técnico en una escalera trabajando sobre un poste con cables de fibra óptica" class="aspect-[4/3] w-full object-cover" loading="lazy">
            </div>
            <div class="absolute -bottom-5 left-5 hidden items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-lg dark:border-white/10 dark:bg-night-800 sm:flex">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M12 21s-6.5-5.1-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.9 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.3"/></svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900 dark:text-white">Check-in con GPS</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Entrada y salida registradas en el sitio</p>
                </div>
            </div>
        </div>
        <div class="order-1 min-w-0 lg:order-2">
            <p class="eyebrow">En campo</p>
            <h2 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-brand-700 dark:text-white sm:text-4xl">La evidencia se carga donde pasa el trabajo</h2>
            <p class="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                El técnico trabaja desde el celular, como una app instalada. Cada foto guarda su ubicación, los materiales quedan asentados en el ticket y el supervisor ve la cuadrilla en el mapa, en vivo.
            </p>
            <ul class="mt-7 space-y-4">
                @foreach ([
                    ['Marcar entrada y salida', 'El check-in y el check-out guardan la posición exacta del técnico en el sitio.'],
                    ['Fotos de antes y después', 'Con dirección y GPS, comprimidas y guardadas en el Drive de la empresa.'],
                    ['Sin señal, no se detiene', 'La tarea queda guardada en el equipo y se sincroniza sola cuando vuelve la conexión.'],
                ] as [$titulo, $texto])
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </span>
                        <span><strong class="text-slate-800 dark:text-slate-100">{{ $titulo }}.</strong> <span class="text-slate-600 dark:text-slate-300">{{ $texto }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

{{-- ===== Por rol ===== --}}
<section id="roles" class="scroll-mt-20 border-y border-slate-200 bg-white py-16 dark:border-white/10 dark:bg-night-800 sm:py-20" x-data="rolesTabs()">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="eyebrow">Roles</p>
        <h2 class="mt-3 max-w-2xl font-display text-3xl font-extrabold tracking-tight text-brand-700 dark:text-white sm:text-4xl">Cada persona ve solo lo que necesita para trabajar</h2>
        <div class="mt-10 grid gap-6 lg:grid-cols-[18rem_1fr] lg:gap-8">
            <div class="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0" role="tablist" aria-label="Roles del sistema">
                @foreach (['Técnico en campo', 'Supervisor', 'Administrador', 'Auditor'] as $i => $nombre)
                    <button type="button" id="tab-rol-{{ $i }}" role="tab"
                            :aria-selected="rol === {{ $i }}" :aria-controls="'panel-rol-{{ $i }}'" :tabindex="rol === {{ $i }} ? 0 : -1"
                            @click="seleccionar({{ $i }})"
                            @keydown.arrow-right.prevent="mover(1)" @keydown.arrow-left.prevent="mover(-1)"
                            class="whitespace-nowrap rounded-xl border px-5 py-3 text-left text-sm font-semibold transition active:scale-[0.98] lg:whitespace-normal"
                            :class="rol === {{ $i }} ? 'border-brand-700 bg-brand-700 text-white dark:border-cy-400 dark:bg-cy-400 dark:text-night-900' : 'border-slate-300 bg-white text-slate-700 hover:border-brand-700 dark:border-white/15 dark:bg-white/5 dark:text-slate-200 dark:hover:border-cy-400'">{{ $nombre }}</button>
                @endforeach
            </div>
            <div class="card-panel p-6 sm:p-8">
                @foreach ([
                    ['Trabaja desde el celular, como una app instalada', ['Ve únicamente los tickets que le asignaron', 'Marca entrada y salida del sitio con su ubicación', 'Sube fotos de antes y después con dirección y GPS', 'Anota los materiales que usó del inventario', 'Funciona sin conexión y sincroniza al volver la señal']],
                    ['Arma el día de su cuadrilla y revisa el trabajo', ['Crea tickets a mano o importa el Excel de la operación', 'Asigna técnicos de sus zonas', 'Sigue a la cuadrilla en el mapa en vivo y ve los km recorridos', 'Revisa fotos y materiales, y marca el ticket como resuelto', 'Controla el gasto mensual por material']],
                    ['Cierra, controla y configura', ['Cierra los tickets con sello de auditoría', 'Recibe alertas cuando un ticket está por vencer el SLA', 'Define el contrato de SLA de cada sitio', 'Da de alta usuarios y asigna zonas a supervisores', 'Mira el panel de control con porcentajes de cumplimiento']],
                ] as $i => [$titulo, $items])
                    <div id="panel-rol-{{ $i }}" role="tabpanel" aria-labelledby="tab-rol-{{ $i }}" x-show="rol === {{ $i }}" @if($i) x-cloak @endif>
                        <h3 class="font-display text-2xl font-bold text-brand-700 dark:text-white">{{ $titulo }}</h3>
                        <ul class="mt-5 space-y-3">
                            @foreach ($items as $item)
                                <li class="flex gap-3 text-slate-700 dark:text-slate-200">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300" aria-hidden="true">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                    </span>{{ $item }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach

                {{-- Auditor: panel propio (descripcion, funciones verificadas y restricciones) --}}
                <div id="panel-rol-3" role="tabpanel" aria-labelledby="tab-rol-3" x-show="rol === 3" x-cloak>
                    <h3 class="font-display text-2xl font-bold text-brand-700 dark:text-white">Auditor</h3>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">Perfil destinado a la supervisión y fiscalización de la información y las operaciones registradas en SIGO-NEXO.</p>

                    <p class="mt-6 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Funciones principales</p>
                    <ul class="mt-3 space-y-3">
                        @foreach ([
                            'Consultar tickets y su información detallada',
                            'Revisar documentación fotográfica asociada a los tickets',
                            'Consultar el historial de cambios y trazabilidad',
                            'Consultar técnicos y participantes relacionados con cada ticket',
                            'Registrar auditorías y observaciones',
                            'Consultar los registros de auditoría realizados',
                        ] as $item)
                            <li class="flex gap-3 text-slate-700 dark:text-slate-200">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300" aria-hidden="true">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                </span>{{ $item }}
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-6 border-t border-slate-200 pt-5 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:border-white/10 dark:text-slate-500">Restricciones</p>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ([
                            'No puede modificar tickets',
                            'No puede asignar ni cambiar técnicos',
                            'No puede cerrar ni reabrir tickets',
                            'No puede importar ni exportar Excel',
                            'No administra usuarios ni permisos',
                        ] as $item)
                            <li class="flex gap-3 text-slate-600 dark:text-slate-300">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-50 text-xs font-bold text-red-600 dark:bg-red-400/10 dark:text-red-300" aria-hidden="true">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>{{ $item }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Capacidades ===== --}}
<section id="capacidades" class="scroll-mt-20 py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="eyebrow">Capacidades</p>
        <h2 class="mt-3 max-w-2xl font-display text-3xl font-extrabold tracking-tight text-brand-700 dark:text-white sm:text-4xl">Lo que el sistema resuelve por vos</h2>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['M12 16V4m0 0L8 8m4-4 4 4', 'Importación de Excel sin duplicados', 'Detecta archivos ya cargados y solo incorpora lo nuevo o lo que cambió.'],
                ['M12 7.5V12l3 2', 'SLA según el contrato de cada sitio', 'El vencimiento se calcula solo y el sistema avisa antes de que se cumpla.'],
                ['M12 21s-6.5-5.1-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.9 12 21 12 21z', 'Mapa en vivo y recorrido', 'Posición de cada técnico en tiempo real y kilómetros recorridos por jornada.'],
                ['M4 8h3l2-2.5h6L15 8h5a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 20 20H4a1.5 1.5 0 0 1-1.5-1.5v-9A1.5 1.5 0 0 1 4 8z', 'Evidencia con ubicación', 'Fotos comprimidas con dirección y GPS, guardadas en Google Drive.'],
                ['M21 7.5v9a2.25 2.25 0 0 1-2.25 2.25h-13.5A2.25 2.25 0 0 1 3 16.5v-9A2.25 2.25 0 0 1 5.25 5.25h13.5A2.25 2.25 0 0 1 21 7.5z', 'Inventario y gasto por mes', 'Cada ticket descuenta los materiales usados y el gasto se ve por mes y por material.'],
                ['M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2zm10-10V7a4 4 0 0 0-8 0v4h8z', 'Historial que no se edita', 'Quién hizo qué y cuándo queda registrado hasta el cierre con sello.'],
            ] as [$icono, $titulo, $texto])
                <div class="card-panel p-6 transition-transform duration-200 hover:-translate-y-0.5">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}"/>
                            @if ($loop->index === 2 || $loop->index === 3)
                                <circle cx="12" cy="{{ $loop->index === 2 ? '10.5' : '13.5' }}" r="{{ $loop->index === 2 ? '2.3' : '3.5' }}"/>
                            @endif
                        </svg>
                    </span>
                    <h3 class="mt-4 font-display text-lg font-bold text-brand-700 dark:text-white">{{ $titulo }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $texto }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Cierre ===== --}}
<section class="px-4 pb-16 sm:px-6 sm:pb-20 lg:px-8">
    <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-brand-800 px-6 py-14 text-center text-white shadow-2xl dark:bg-night-800 sm:px-12">
        <div class="bg-blueprint pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="relative">
            <h2 class="mx-auto max-w-2xl font-display text-3xl font-extrabold tracking-tight sm:text-4xl">El trabajo de campo, cerrado con evidencia</h2>
            <p class="mx-auto mt-4 max-w-xl text-sky-100 dark:text-slate-300">Tickets ordenados, cuadrillas ubicadas y cada cierre respaldado por fotos, GPS y un historial que no se edita.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary px-6 py-3 text-base">Ir a mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary px-6 py-3 text-base">Ingresar al sistema</a>
                @endauth
                <a href="#flujo" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/30 px-6 py-3 text-base font-semibold text-white transition hover:bg-white/10 active:scale-95">Ver cómo funciona</a>
            </div>
        </div>
    </div>
</section>

{{-- ===== Pie ===== --}}
<footer class="border-t border-slate-200 bg-white py-10 dark:border-white/10 dark:bg-night-950">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 text-center sm:px-6 lg:flex-row lg:text-left lg:px-8">
        <div class="flex items-center gap-4">
            <img src="/images/sigo-nexo-logo.svg" alt="SIGO-NEXO · Sistema Integrado de Gestión Operativa" class="h-11 w-auto dark:hidden">
            <img src="/images/sigo-nexo-logo-dark.svg" alt="SIGO-NEXO · Sistema Integrado de Gestión Operativa" class="hidden h-11 w-auto dark:block">
        </div>
        <nav class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-medium text-slate-600 dark:text-slate-300" aria-label="Pie de página">
            <a href="#flujo" class="hover:text-brand-700 dark:hover:text-white">Cómo funciona</a>
            <a href="#campo" class="hover:text-brand-700 dark:hover:text-white">En campo</a>
            <a href="#roles" class="hover:text-brand-700 dark:hover:text-white">Roles</a>
            <a href="#capacidades" class="hover:text-brand-700 dark:hover:text-white">Capacidades</a>
            <a href="{{ route('login') }}" class="hover:text-brand-700 dark:hover:text-white">Iniciar sesión</a>
        </nav>
    </div>
    <div class="mx-auto mt-8 flex max-w-7xl flex-col items-center justify-between gap-2 border-t border-slate-200 px-4 pt-6 text-xs text-slate-500 dark:border-white/10 dark:text-slate-400 sm:flex-row sm:px-6 lg:px-8">
        <p>© {{ date('Y') }} Nexo Obras y Servicios</p>
        <p>Fotografía: Domalchuk · CC BY 4.0 (Wikimedia Commons)</p>
    </div>
</footer>
</div>
@endsection

@push('scripts')
<script>
function ordenServicio() {
    return {
        etapa: 0, pausa: false, timer: null, restante: 24 * 3600,
        etapas: [
            { titulo: 'Ticket', estado: 'Abierto', cuadrilla: 'Sin asignar', nota: 'Ticket creado. El SLA de 24 h ya está corriendo.' },
            { titulo: 'Despacho', estado: 'En ruta', cuadrilla: 'Alfa-07, en ruta', nota: 'La cuadrilla sale hacia el sitio. El supervisor la ve en el mapa.' },
            { titulo: 'Campo', estado: 'En sitio', cuadrilla: 'Alfa-07, en sitio', nota: 'El técnico completa el protocolo y sube la evidencia.' },
            { titulo: 'Cierre', estado: 'Auditado', cuadrilla: 'Alfa-07, finalizó', nota: '' },
        ],
        protocolo: ['Check-in GPS en el sitio', 'Fotos de antes y después', 'Medición de potencia óptica', 'Firma y sello de cierre'],
        get validados() { return this.etapa === 0 ? 0 : (this.etapa === 1 ? 1 : (this.etapa === 2 ? 3 : 4)); },
        get sla() {
            const r = this.restante, p = n => String(n).padStart(2, '0');
            return `${p(Math.floor(r / 3600))}:${p(Math.floor(r % 3600 / 60))}:${p(r % 60)}`;
        },
        iniciar() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.timer = setInterval(() => {
                if (this.pausa) return;
                this.restante = Math.max(0, this.restante - 1500);
                if (this.restante < 600) this.restante = 24 * 3600;
            }, 1000);
            setInterval(() => { if (!this.pausa) this.etapa = (this.etapa + 1) % 4; }, 3200);
        },
        irA(i) { this.etapa = i; },
    };
}

function rolesTabs() {
    return {
        rol: 0,
        seleccionar(i) { this.rol = i; },
        mover(dir) {
            const total = 4;
            this.rol = (this.rol + dir + total) % total;
            this.$nextTick(() => document.getElementById('tab-rol-' + this.rol)?.focus());
        },
    };
}
</script>
@endpush
