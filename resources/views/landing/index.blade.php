@extends('layouts.landing')

@section('title', 'SIGO-NEXO · Auditoría de tickets y control de cuadrillas')

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .sn { font-family: 'Public Sans', ui-sans-serif, system-ui, sans-serif; }
    .sn-display { font-family: 'Bricolage Grotesque', 'Public Sans', ui-sans-serif, sans-serif; letter-spacing: -0.02em; }
    .sn :focus-visible { outline: 3px solid #f97316; outline-offset: 2px; }
    @keyframes sello { 0% { opacity: 0; transform: rotate(-14deg) scale(1.6); } 100% { opacity: 1; transform: rotate(-8deg) scale(1); } }
    .sello-in { animation: sello .45s cubic-bezier(.2,.9,.3,1) both; }
    @media (prefers-reduced-motion: reduce) { .sello-in { animation: none; } html { scroll-behavior: auto; } }
</style>
@endpush

@section('content')
<div class="sn bg-[#f3f6fb] text-slate-800">

{{-- ===== Encabezado ===== --}}
<header class="sticky top-0 z-50 border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="#inicio" class="flex items-center gap-2.5">
            <img src="/images/sigo-nexo-mark.svg" alt="" class="h-9 w-9">
            <span class="sn-display text-lg font-extrabold text-[#0b2f6b]">SIGO-NEXO</span>
        </a>
        <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex" aria-label="Principal">
            <a href="#flujo" class="hover:text-[#0b2f6b]">Cómo funciona</a>
            <a href="#roles" class="hover:text-[#0b2f6b]">Qué hace cada rol</a>
            <a href="#capacidades" class="hover:text-[#0b2f6b]">Capacidades</a>
        </nav>
        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-[#0b2f6b] px-4 py-2 text-sm font-semibold text-white hover:bg-[#123f8c]">Ir al panel</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg bg-[#f97316] px-4 py-2 text-sm font-semibold text-[#2a1200] hover:bg-[#fb8a3c]">Iniciar sesión</a>
            @endauth
        </div>
    </div>
</header>

{{-- ===== Hero ===== --}}
<section id="inicio" class="overflow-hidden">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-[1fr_1.05fr] lg:gap-16 lg:px-8 lg:py-24">
        <div>
            <h1 class="sn-display text-4xl font-extrabold leading-[1.05] text-[#0b2f6b] sm:text-5xl lg:text-6xl">
                Cada ticket se cierra con su evidencia.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">
                SIGO-NEXO ordena los tickets, controla el SLA de cada sitio y muestra dónde está cada cuadrilla.
                El técnico carga fotos con ubicación desde el celular, aunque no tenga señal. El supervisor y el administrador revisan y cierran con sello de auditoría.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-[#f97316] px-6 py-3 text-sm font-bold text-[#2a1200] shadow-lg shadow-orange-500/20 hover:bg-[#fb8a3c]">Abrir mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-[#f97316] px-6 py-3 text-sm font-bold text-[#2a1200] shadow-lg shadow-orange-500/20 hover:bg-[#fb8a3c]">Ingresar al sistema</a>
                @endauth
                <a href="#flujo" class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ver cómo funciona</a>
            </div>
            <p class="mt-6 text-sm text-slate-500">Para empresas de servicios técnicos y obras que trabajan con cuadrillas en campo.</p>
        </div>

        {{-- Orden de servicio interactiva --}}
        <div x-data="ordenServicio()" x-init="iniciar()" class="relative" @mouseenter="pausa = true" @mouseleave="pausa = false">
            <div class="rounded-2xl bg-[#0b2f6b] p-5 text-white shadow-2xl shadow-[#0b2f6b]/30 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-blue-200">Orden de servicio</p>
                        <h2 class="sn-display mt-0.5 text-xl font-bold">#TK-8492 Fibra troncal, Nodo Norte 04</h2>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold"
                          :class="etapa === 3 ? 'bg-emerald-400 text-emerald-950' : 'bg-white/15 text-white'"
                          x-text="etapas[etapa].estado"></span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-lg bg-white/10 p-3">
                        <p class="text-blue-200">Cuadrilla</p>
                        <p class="mt-0.5 font-semibold" x-text="etapas[etapa].cuadrilla"></p>
                    </div>
                    <div class="rounded-lg bg-white/10 p-3">
                        <p class="text-blue-200">Tiempo de SLA</p>
                        <p class="mt-0.5 font-semibold tabular-nums" :class="etapa === 3 ? 'text-emerald-300' : ''" x-text="etapa === 3 ? 'Cumplido a tiempo' : sla"></p>
                    </div>
                </div>

                <ol class="mt-5 space-y-2" aria-label="Protocolo de auditoría">
                    <template x-for="(item, i) in protocolo" :key="item">
                        <li class="flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm transition-colors"
                            :class="i < validados ? 'border-emerald-400/40 bg-emerald-400/10' : 'border-white/15 text-blue-100'">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                  :class="i < validados ? 'bg-emerald-400 text-emerald-950' : 'border border-white/30'"
                                  x-text="i < validados ? '✓' : ''"></span>
                            <span x-text="item"></span>
                        </li>
                    </template>
                </ol>

                <div class="relative mt-5 min-h-[4.5rem] rounded-lg border border-dashed border-white/25 p-3 text-sm">
                    <p class="text-blue-200" x-show="etapa < 3" x-text="etapas[etapa].nota"></p>
                    <div x-show="etapa === 3" x-cloak class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-emerald-300">Auditoría aprobada</p>
                            <p class="text-xs text-blue-200">Historial sellado. Ya no se puede modificar.</p>
                        </div>
                        <span x-show="etapa === 3" class="sello-in shrink-0 rounded border-2 border-[#f97316] px-2 py-1 text-xs font-extrabold text-[#f97316]">SELLO 8F9C2A</span>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2" role="tablist" aria-label="Etapas del ticket">
                    <template x-for="(e, i) in etapas" :key="e.titulo">
                        <button type="button" role="tab" :aria-selected="etapa === i" @click="irA(i)"
                                class="flex-1 rounded-md px-2 py-2 text-xs font-semibold transition"
                                :class="etapa === i ? 'bg-white text-[#0b2f6b]' : 'bg-white/10 text-blue-100 hover:bg-white/20'"
                                x-text="e.titulo"></button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== Cómo funciona (secuencia real: numerada) ===== --}}
<section id="flujo" class="border-y border-slate-200 bg-white py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="sn-display max-w-2xl text-3xl font-extrabold text-[#0b2f6b] sm:text-4xl">Del aviso al cierre, sin planillas sueltas ni fotos por WhatsApp</h2>
        <ol class="mt-12 grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 md:grid-cols-4">
            @foreach ([
                ['Se crea el ticket', 'El supervisor lo carga a mano o importa el Excel. Si volvés a subir el mismo archivo, solo entran los tickets nuevos o modificados.'],
                ['Se despacha la cuadrilla', 'Asigna solo técnicos de su zona. El SLA se calcula con el contrato de cada sitio.'],
                ['Se ejecuta en campo', 'El técnico hace check-in GPS, saca fotos con ubicación y registra los materiales usados. Sin señal, guarda y sincroniza después.'],
                ['Se audita y se cierra', 'El supervisor resuelve, el administrador cierra con sello. El historial queda registrado.'],
            ] as $i => [$titulo, $texto])
                <li class="bg-white p-6">
                    <span class="sn-display text-3xl font-extrabold text-[#f97316]">{{ $i + 1 }}</span>
                    <h3 class="sn-display mt-3 text-lg font-bold text-[#0b2f6b]">{{ $titulo }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $texto }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ===== Por rol ===== --}}
<section id="roles" class="py-20" x-data="{ rol: 0 }">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="sn-display max-w-2xl text-3xl font-extrabold text-[#0b2f6b] sm:text-4xl">Cada persona ve solo lo que necesita para trabajar</h2>
        <div class="mt-10 grid gap-8 lg:grid-cols-[18rem_1fr]">
            <div class="flex gap-2 overflow-x-auto lg:flex-col" role="tablist" aria-label="Roles">
                @foreach (['Técnico en campo', 'Supervisor', 'Administrador'] as $i => $nombre)
                    <button type="button" role="tab" :aria-selected="rol === {{ $i }}" @click="rol = {{ $i }}"
                            class="whitespace-nowrap rounded-xl border px-5 py-3 text-left text-sm font-semibold transition lg:whitespace-normal"
                            :class="rol === {{ $i }} ? 'border-[#0b2f6b] bg-[#0b2f6b] text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-[#0b2f6b]'">{{ $nombre }}</button>
                @endforeach
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                @foreach ([
                    ['Trabaja desde el celular, como una app instalada', ['Ve únicamente los tickets que le asignaron', 'Marca entrada y salida del sitio con su ubicación', 'Sube fotos de antes y después con dirección y GPS', 'Anota los materiales que usó del inventario', 'Funciona sin conexión y sincroniza al volver la señal']],
                    ['Arma el día de su cuadrilla y revisa el trabajo', ['Crea tickets a mano o importa el Excel de la operación', 'Asigna técnicos de sus zonas', 'Sigue a la cuadrilla en el mapa en vivo y ve los km recorridos', 'Revisa fotos y materiales, y marca el ticket como resuelto', 'Controla el gasto mensual por material']],
                    ['Cierra, controla y configura', ['Cierra los tickets con sello de auditoría', 'Recibe alertas cuando un ticket está por vencer el SLA', 'Define el contrato de SLA de cada sitio', 'Da de alta usuarios y asigna zonas a supervisores', 'Mira el panel de control con porcentajes de cumplimiento']],
                ] as $i => [$titulo, $items])
                    <div x-show="rol === {{ $i }}" @if($i) x-cloak @endif>
                        <h3 class="sn-display text-2xl font-bold text-[#0b2f6b]">{{ $titulo }}</h3>
                        <ul class="mt-5 space-y-3">
                            @foreach ($items as $item)
                                <li class="flex gap-3 text-slate-700"><span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">✓</span>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ===== Capacidades ===== --}}
<section id="capacidades" class="border-y border-slate-200 bg-white py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="sn-display max-w-2xl text-3xl font-extrabold text-[#0b2f6b] sm:text-4xl">Lo que el sistema resuelve por vos</h2>
        <dl class="mt-10 grid gap-x-12 md:grid-cols-2">
            @foreach ([
                ['Importación de Excel sin duplicados', 'Detecta archivos ya cargados y solo incorpora lo nuevo o lo que cambió.'],
                ['SLA según el contrato de cada sitio', 'El vencimiento se calcula solo y el sistema avisa antes de que se cumpla.'],
                ['Mapa en vivo y recorrido', 'Posición de cada técnico en tiempo real y kilómetros recorridos por jornada.'],
                ['Evidencia con ubicación', 'Fotos comprimidas con dirección y GPS, guardadas en Google Drive.'],
                ['Inventario y gasto por mes', 'Cada ticket descuenta los materiales usados y el gasto se ve por mes y por material.'],
                ['Historial que no se edita', 'Quién hizo qué y cuándo queda registrado hasta el cierre con sello.'],
            ] as [$titulo, $texto])
                <div class="border-t border-slate-200 py-5">
                    <dt class="sn-display text-lg font-bold text-[#0b2f6b]">{{ $titulo }}</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600">{{ $texto }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- ===== Pie ===== --}}
<footer class="bg-[#071a3a] py-10 text-blue-200">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-sm sm:flex-row sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white"><img src="/images/sigo-nexo-mark.svg" alt="" class="h-7 w-7"></span>
            <span><strong class="sn-display text-white">SIGO-NEXO</strong><br>Sistema Integrado de Gestión Operativa</span>
        </div>
        <p>© {{ date('Y') }} Nexo Obras y Servicios</p>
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
</script>
@endpush
