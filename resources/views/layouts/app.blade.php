<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <script>(function(){try{if(localStorage.getItem('nexo-theme')!=='light'){document.documentElement.classList.add('dark');}}catch(e){document.documentElement.classList.add('dark');}})();</script>
    @auth
        {{-- Contexto offline (C9): propietario y vigencia maxima de la autorizacion offline.
             Vigencia: 24 horas desde este render online (revalidacion al sincronizar). --}}
        <script>
            window.__nexoUserId = {{ auth()->id() }};
            window.__nexoOfflineValidUntil = @json(now()->addHours(24)->toIso8601String());
        </script>
    @endauth
    <link rel="icon" type="image/svg+xml" href="/images/sigo-nexo-mark.svg">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>@yield('title', 'Auditoría de Tickets') · Nexo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-cy-500 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white dark:focus:bg-cy-400 dark:focus:text-night-900">Saltar al contenido</a>
    <div class="min-h-full flex flex-col"
         x-data="{
            sidebarOpen: false,
            sidebarCollapsed: false,
            esDesktop: false,
            init() {
                this.esDesktop = window.innerWidth >= 1024;
                this.$watch('sidebarOpen', v => {
                    document.body.style.overflow = (v && window.innerWidth < 1024) ? 'hidden' : '';
                    if (v) this.$nextTick(() => this.$refs.botonCerrarMenu?.focus());
                });
                window.addEventListener('resize', () => {
                    this.esDesktop = window.innerWidth >= 1024;
                    if (this.esDesktop) { this.sidebarOpen = false; document.body.style.overflow = ''; }
                });
            },
            alternarMenu() {
                if (this.esDesktop) { this.sidebarCollapsed = !this.sidebarCollapsed; }
                else { this.sidebarOpen = !this.sidebarOpen; }
            },
            cerrarMenu() {
                this.sidebarOpen = false;
                document.body.style.overflow = '';
                this.$refs.botonMenu?.focus();
            }
         }"
         @keydown.escape.window="sidebarOpen && cerrarMenu()"
         :class="sidebarCollapsed ? 'sidebar-collapsed' : ''">
        {{-- barra superior --}}
        <header class="sticky top-0 z-40 bg-white/95 dark:bg-night-800/95 backdrop-blur border-b border-slate-200 dark:border-white/10">
            <div class="flex h-14 w-full items-center justify-between gap-3 px-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                    <button type="button"
                            x-ref="botonMenu"
                            @click="alternarMenu()"
                            :aria-expanded="esDesktop ? !sidebarCollapsed : sidebarOpen"
                            aria-controls="menu-lateral"
                            :title="esDesktop ? (sidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral') : 'Abrir o cerrar menú lateral'"
                            :aria-label="esDesktop ? (sidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral') : (sidebarOpen ? 'Cerrar menú lateral' : 'Abrir menú lateral')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2 py-2 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 active:scale-95 transition">
                        <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <span class="hidden text-sm font-semibold min-[420px]:inline">Menú</span>
                    </button>
                    <a href="{{ route('landing') }}" class="flex shrink-0 items-center" title="SIGO-NEXO">
                        <img src="{{ asset('images/logo-sigo-nexo.png') }}" alt="SIGO-NEXO" class="h-11 w-auto object-contain dark:[filter:drop-shadow(0_0_3px_rgba(255,255,255,0.9))_drop-shadow(0_0_8px_rgba(255,255,255,0.45))]">
                    </a>
                </div>

                <div class="flex min-w-0 items-center gap-2 sm:gap-3 text-sm">
                    <form method="GET" action="{{ route('tickets.index') }}" class="hidden md:block" role="search">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                            </svg>
                            <input id="buscador-superior" type="search" name="busqueda" value="{{ request('busqueda') }}"
                                   placeholder="Buscar tickets, clientes, equipos…"
                                   aria-label="Buscar tickets"
                                   class="w-40 lg:w-64 rounded-full border border-slate-200 bg-slate-100 py-1.5 pl-9 pr-3 text-sm text-slate-900 placeholder-slate-600 transition-colors focus:border-cy-600 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cy-600 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder-slate-300 dark:focus:border-cy-400 dark:focus:bg-white/10 dark:focus:ring-cy-400">
                        </div>
                    </form>

                    @if (auth()->user()?->puedeGestionar())
                        <a href="{{ route('tickets.crear') }}"
                           class="hidden md:inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-cy-500 dark:bg-cy-400 px-3.5 py-1.5 text-xs font-semibold text-white dark:text-night-900 hover:bg-cy-700 dark:hover:bg-cy-300 active:scale-95 transition">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                            <span>Nuevo ticket</span>
                        </a>
                    @endif

                    <button type="button"
                            onclick="nexoToggleTheme()"
                            class="icon-btn"
                            title="Cambiar tema"
                            aria-label="Cambiar tema">
                        <span class="dark:hidden" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </span>
                        <span class="hidden dark:inline" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                        </span>
                    </button>

                    @php($dropdownNotifs = auth()->user() ? auth()->user()->notifications()->latest()->take(10)->get() : collect())
                    @php($dropdownUnread = auth()->user() ? auth()->user()->unreadNotifications()->count() : 0)
                    <div class="relative" x-data="{ notifOpen: false }" @click.away="notifOpen = false">
                        <button type="button" @click="notifOpen = !notifOpen"
                                class="icon-btn relative"
                                aria-label="Notificaciones" :aria-expanded="notifOpen">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 0 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                        </svg>
                            <span id="notif-badge" class="absolute top-0.5 right-0.5 min-w-5 h-5 rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:bg-red-500 dark:ring-night-800 {{ $dropdownUnread > 0 ? '' : 'hidden' }}">{{ $dropdownUnread }}</span>
                        </button>
                        <div x-show="notifOpen"
                             x-cloak
                             class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] origin-top-right rounded-xl border border-slate-200 bg-white p-1 shadow-xl dark:border-white/10 dark:bg-night-800 z-50"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-out duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95">
                            <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10">
                                <h3 class="text-xs font-semibold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Notificaciones</h3>
                                <p id="notif-count" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $dropdownUnread }} sin leer</p>
                            </div>
                            <div class="max-h-72 overflow-y-auto py-2 space-y-1">
                                @forelse ($dropdownNotifs as $n)
                                    @php($nd = $n->data ?? [])
                                    <div class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 transition-colors @unless ($n->read_at) ring-1 ring-amber-300 dark:ring-amber-500/30 @endunless">
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="flex-1 min-w-0">
                                                @if (!empty($nd['ticket_id']))
                                                    <a href="{{ route('tickets.show', $nd['ticket_id']) }}" class="text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-cy-500 dark:hover:text-cy-400 truncate block">
                                                        Ticket #{{ $nd['numero_orden'] ?? $nd['ticket_id'] }}@if (!empty($nd['resultado'])) · {{ $nd['resultado'] }} @endif
                                                    </a>
                                                @else
                                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate">Notificación</p>
                                                @endif
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2">{{ $nd['resumen'] ?? '' }}</p>
                                            </div>
                                            <span class="text-[11px] whitespace-nowrap text-slate-500 dark:text-slate-400">{{ $n->created_at?->format('d/m/Y H:i') }}</span>
                                        </div>
                                        @unless ($n->read_at)
                                            <form method="POST" action="{{ route('notificaciones.leer', $n->id) }}" class="mt-1">
                                                @csrf
                                                <button type="submit" class="text-[11px] font-semibold text-cy-500 dark:text-cy-400 hover:underline">Marcar como leída</button>
                                            </form>
                                        @endunless
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-center">
                                        <p class="text-xs text-slate-500 dark:text-slate-400 italic">Sin notificaciones</p>
                                    </div>
                                @endforelse
                                <div class="pt-2 border-t border-slate-200 dark:border-white/10">
                                    @if ($dropdownUnread > 0)
                                        <form method="POST" action="{{ route('notificaciones.leer-todas') }}" class="px-1 pb-1">
                                            @csrf
                                            <button type="submit" class="block w-full text-left px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5">
                                                Marcar todas como leídas
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('notificaciones.index') }}"
                                       class="block px-3 py-2 rounded-lg text-sm font-medium text-cy-500 dark:text-cy-400 hover:bg-slate-100 dark:hover:bg-white/5">
                                        Ver todas las notificaciones →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative" x-data="{ profileOpen: false }" @click.away="profileOpen = false">
                        @auth
                            <button type="button"
                                    @click="profileOpen = !profileOpen"
                                    :aria-expanded="profileOpen"
                                    aria-label="Menú de usuario"
                                    class="flex items-center gap-2 rounded-full bg-slate-200 dark:bg-night-700 pl-1 pr-2 py-1 text-xs text-slate-900 dark:text-white hover:bg-slate-300 dark:hover:bg-white/10 active:scale-95 transition">
                                <img src="{{ auth()->user()->avatar ?? '/images/default-avatar.svg' }}"
                                     alt=""
                                     class="h-7 w-7 rounded-full border border-slate-300 dark:border-white/20">
                                <span class="hidden sm:inline truncate max-w-[120px] font-medium">{{ auth()->user()->name }}</span>
                                <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="profileOpen"
                                 x-cloak
                                 class="absolute right-0 mt-2 w-52 origin-top-right rounded-xl border border-slate-200 bg-white py-2 shadow-xl dark:border-white/10 dark:bg-night-800 z-50"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-out duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95">
                                <div class="px-4 py-2 border-b border-slate-200 dark:border-white/10">
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 capitalize">{{ auth()->user()->role }}</p>
                                </div>
                                <a href="{{ route('perfil.index') }}"
                                   class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white transition-colors">
                                    Mi perfil
                                </a>
                                <form id="form-logout" method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button type="button"
                                            @click="document.getElementById('form-logout').submit()"
                                            class="w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-white/5 hover:text-red-700 dark:hover:text-red-300 transition-colors">
                                        Cerrar sesión
                                    </button>
                                </form>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <div class="flex w-full flex-1">
            {{-- menu lateral --}}
            <aside id="menu-lateral"
                   aria-label="Menú principal"
                   class="fixed top-14 bottom-0 left-0 z-40 w-64 shrink-0 overflow-y-auto border-r border-slate-200 dark:border-white/10 bg-white dark:bg-night-800 shadow-2xl lg:static lg:top-auto lg:bottom-auto lg:shadow-none"
                   :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   x-cloak>
                <div class="flex h-full flex-col px-2 py-3"
                     @click="if ($event.target.closest('a')) sidebarOpen = false">
                    {{-- Marca del drawer: solo <lg (en escritorio la marca vive en el header) --}}
                    <div class="mb-2 flex items-center gap-2 border-b border-slate-200 px-2 pb-3 dark:border-white/10 lg:hidden">
                        <img src="/images/sigo-nexo-mark.svg" alt="" class="h-8 w-8 shrink-0 dark:hidden">
                        <img src="/images/sigo-nexo-mark-light.svg" alt="" class="hidden h-8 w-8 shrink-0 dark:block">
                        <span class="sidebar-brand-text min-w-0 flex-1">
                            <span class="block font-display text-sm font-bold leading-tight text-slate-900 dark:text-white">SIGO-NEXO</span>
                            <span class="block truncate text-[11px] text-slate-500 dark:text-slate-400">Auditoría de tickets</span>
                        </span>
                        <button type="button" x-ref="botonCerrarMenu" @click="cerrarMenu()" aria-label="Cerrar menú" class="icon-btn shrink-0 lg:hidden">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    @include('partials.nav')
                </div>
            </aside>

            {{-- overlay mobile --}}
            <div x-show="sidebarOpen"
                 x-cloak
                 @click="cerrarMenu()"
                 class="fixed inset-0 bg-black/50 z-30 lg:hidden backdrop-blur-sm"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-out duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"></div>

            {{-- contenido --}}
            <main id="contenido" class="min-w-0 flex-1 px-3 py-4 sm:px-6 sm:py-6">
                @if (session('exito'))
                    <div x-data="{ aviso: true }" x-show="aviso" role="status" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-500/20 dark:border-emerald-500/30 dark:bg-emerald-900/20 dark:text-emerald-300">
                        <span>{{ session('exito') }}</span>
                        <button type="button" @click="aviso = false" aria-label="Descartar aviso" class="shrink-0 rounded p-0.5 hover:bg-emerald-200/70 dark:hover:bg-emerald-500/20">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif
                @if (session('advertencia'))
                    <div x-data="{ aviso: true }" x-show="aviso" role="alert" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-500/20 dark:border-amber-500/30 dark:bg-amber-900/20 dark:text-amber-300">
                        <span>{{ session('advertencia') }}</span>
                        <button type="button" @click="aviso = false" aria-label="Descartar aviso" class="shrink-0 rounded p-0.5 hover:bg-amber-200/70 dark:hover:bg-amber-500/20">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div x-data="{ aviso: true }" x-show="aviso" role="alert" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-500/20 dark:border-red-500/30 dark:bg-red-900/20 dark:text-red-300">
                        <span>{{ session('error') }}</span>
                        <button type="button" @click="aviso = false" aria-label="Descartar aviso" class="shrink-0 rounded p-0.5 hover:bg-red-200/70 dark:hover:bg-red-500/20">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        <footer class="border-t border-slate-200 dark:border-white/10 bg-white dark:bg-night-800 px-4 py-3 text-center text-xs text-slate-500 dark:text-slate-400">
            Nexo Obras y Servicios · Sistema de auditoría de tickets y cuadrilla técnica
        </footer>
    </div>

    {{-- Toast de notificacion en vivo (Reverb) --}}
    <div id="notif-toast" class="fixed bottom-4 right-4 z-[1200] hidden w-80 max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl dark:border-white/10 dark:bg-night-800">
        <div class="flex items-start justify-between gap-2">
            <p class="text-sm font-semibold text-slate-900 dark:text-white">Nueva notificación</p>
            <button type="button" onclick="document.getElementById('notif-toast').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 dark:hover:text-white" aria-label="Cerrar aviso">✕</button>
        </div>
        <p data-resumen class="mt-1 line-clamp-2 text-xs text-slate-500 dark:text-slate-400"></p>
        <a data-link href="{{ route('notificaciones.index') }}" class="mt-2 inline-block text-xs font-semibold text-cy-600 underline dark:text-cy-400">Ver notificación</a>
    </div>

    @livewireScripts
    @stack('scripts')
    <script>
        window.nexoToggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('nexo-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        };

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch((e) => console.warn('SW no registrado', e));
            });
        }

        // Notificaciones en vivo: Echo se crea en el bundle Vite (modulo deferred),
        // por eso la suscripcion espera DOMContentLoaded (para entonces ya existe).
        window.__notifUserId = {{ auth()->id() ?? 'null' }};
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Echo || !window.__notifUserId) return;
            try {
                window.Echo.private('App.Models.User.' + window.__notifUserId).notification((n) => {
                    const unread = (n && typeof n.unread === 'number') ? n.unread : null;
                    const badge = document.getElementById('notif-badge');
                    if (badge && unread !== null) {
                        badge.textContent = unread;
                        badge.classList.toggle('hidden', unread === 0);
                    }
                    const countEl = document.getElementById('notif-count');
                    if (countEl && unread !== null) countEl.textContent = unread + ' sin leer';
                    const toast = document.getElementById('notif-toast');
                    if (toast) {
                        const resumen = toast.querySelector('[data-resumen]');
                        if (resumen) resumen.textContent = n.resumen || 'Tenés una notificación nueva.';
                        const link = toast.querySelector('[data-link]');
                        if (link) link.href = n.ticket_id ? '/tickets/' + n.ticket_id : '/notificaciones';
                        toast.classList.remove('hidden');
                        setTimeout(() => toast.classList.add('hidden'), 8000);
                    }
                });
            } catch (e) { /* sin tiempo real: la campana se actualiza al navegar */ }
        });

        const formLogout = document.getElementById('form-logout');
        formLogout?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                if (window.nexoOffline?.cerrarSesionLocal) {
                    await window.nexoOffline.cerrarSesionLocal();
                }
            } catch (err) {
                console.warn('No se pudo purgar la cola offline al cerrar sesion', err);
            }
            formLogout.submit();
        });
    </script>
</body>
</html>
