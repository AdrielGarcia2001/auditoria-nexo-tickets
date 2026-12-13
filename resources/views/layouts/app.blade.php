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
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <title>@yield('title', 'Auditoría de Tickets') · Nexo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="h-full bg-slate-100 dark:bg-night-900 text-slate-700 dark:text-slate-200 antialiased transition-colors duration-300">
    <div class="min-h-full flex flex-col" x-data="{ sidebarOpen: false }">
        {{-- barra superior --}}
        <header class="sticky top-0 z-40 bg-white/95 dark:bg-night-800/95 backdrop-blur border-b border-slate-200 dark:border-white/10 shadow">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 px-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button"
                            @click="sidebarOpen = !sidebarOpen"
                            class="rounded-md p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors lg:hidden"
                            aria-label="Abrir o cerrar menú">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <a href="{{ route('landing') }}" class="flex items-center gap-2 font-semibold tracking-tight whitespace-nowrap shrink-0" title="SIGO-NEXO">
                        <img src="/images/sigo-nexo-mark.svg" alt="SIGO-NEXO" class="h-7 w-7">
                        <span>SIGO<span class="text-cyan-600 dark:text-cy-400">-NEXO</span></span>
                        <span class="hidden text-slate-500 dark:text-slate-400 font-normal md:inline">· Auditoría de Tickets</span>
                    </a>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <form method="GET" action="{{ route('tickets.index') }}" class="hidden md:block" role="search">
                        <input type="search" name="busqueda" value="{{ request('busqueda') }}"
                               placeholder="Buscar tickets, clientes, equipos…"
                               aria-label="Buscar tickets"
                               class="rounded-full bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-1.5 text-sm text-slate-900 dark:text-white focus:border-cyan-500 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cyan-500 dark:focus:ring-cy-400 transition-all w-48 sm:w-64 placeholder-slate-400">
                    </form>

                    @if (auth()->user()?->puedeGestionar())
                        <a href="{{ route('tickets.crear') }}"
                           class="hidden md:inline-flex items-center gap-2 rounded-full bg-cyan-600 dark:bg-cy-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-cyan-500 dark:hover:bg-cy-400 transition-colors">
                            <span class="text-sm leading-none">+</span>
                            <span>Nuevo ticket</span>
                        </a>
                    @endif

                    <button type="button"
                            onclick="nexoToggleTheme()"
                            class="rounded-full p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors"
                            title="Cambiar tema"
                            aria-label="Cambiar tema">
                        <span class="dark:hidden" aria-hidden="true">🌙</span>
                        <span class="hidden dark:inline" aria-hidden="true">☀️</span>
                    </button>

                    @php($dropdownNotifs = auth()->user() ? auth()->user()->notifications()->latest()->take(10)->get() : collect())
                    @php($dropdownUnread = auth()->user() ? auth()->user()->unreadNotifications()->count() : 0)
                    <div class="relative" x-data="{ notifOpen: false }" @click.away="notifOpen = false">
                        <button type="button" @click="notifOpen = !notifOpen"
                                class="relative rounded-full p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors group"
                                aria-label="Notificaciones" :aria-expanded="notifOpen">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a-2 2 0 01-2 2 2 2 0 01-2-2v-1m6 0a-2 2 0 01-2-2 2 2 0 01-2-2v-1m4-1h.01M7 15a2 2 0 012-2h2.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01-.293.707V19a2 2 0 01-2 2h-2a2 2 0 01-2-2v-1z"/>
                        </svg>
                            @if ($dropdownUnread > 0)
                                <span class="absolute top-1 right-1 min-w-5 h-5 rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-night-800 transition-all">{{ $dropdownUnread }}</span>
                            @endif
                        </button>
                        <div x-show="notifOpen"
                             x-cloak
                             class="absolute right-0 mt-2 w-80 bg-slate-100 dark:bg-night-900 border border-slate-200 dark:border-white/10 rounded-xl shadow-2xl z-50 p-1"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-2 scale-95">
                            <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10">
                                <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Notificaciones</h3>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $dropdownUnread }} sin leer</p>
                            </div>
                            <div class="max-h-72 overflow-y-auto py-2 space-y-1">
                                @forelse ($dropdownNotifs as $n)
                                    @php($nd = $n->data ?? [])
                                    <div class="px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-white/5 transition-colors @unless ($n->read_at) ring-1 ring-amber-300 dark:ring-amber-500/30 @endunless">
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="flex-1 min-w-0">
                                                @if (!empty($nd['ticket_id']))
                                                    <a href="{{ route('tickets.show', $nd['ticket_id']) }}" class="text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-cyan-700 dark:hover:text-cy-400 truncate block">
                                                        Ticket #{{ $nd['numero_orden'] ?? $nd['ticket_id'] }}@if (!empty($nd['resultado'])) · {{ $nd['resultado'] }} @endif
                                                    </a>
                                                @else
                                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate">Notificación</p>
                                                @endif
                                                <p class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">{{ $nd['resumen'] ?? '' }}</p>
                                            </div>
                                            <span class="text-[10px] whitespace-nowrap text-slate-500">{{ $n->created_at?->format('d/m/Y H:i') }}</span>
                                        </div>
                                        @unless ($n->read_at)
                                            <form method="POST" action="{{ route('notificaciones.leer', $n->id) }}" class="mt-1">
                                                @csrf
                                                <button type="submit" class="text-[10px] font-semibold text-cyan-700 dark:text-cy-400 hover:underline">Marcar como leída</button>
                                            </form>
                                        @endunless
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-center">
                                        <p class="text-xs text-slate-500 italic">Sin notificaciones</p>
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
                                       class="block px-3 py-2 rounded-lg text-sm font-medium text-cyan-600 dark:text-cy-400 hover:bg-slate-100 dark:hover:bg-white/5">
                                        Ver todas las notificaciones →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative group" x-data="{ profileOpen: false }" @click.away="profileOpen = false">
                        @auth
                            <button type="button"
                                    @click="profileOpen = !profileOpen"
                                    class="flex items-center gap-2 rounded-full bg-slate-200 dark:bg-night-700 px-2 py-1 text-xs text-slate-900 dark:text-white hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                                <img src="{{ auth()->user()->avatar ?? '/images/default-avatar.svg' }}"
                                     alt="Avatar"
                                     class="h-7 w-7 rounded-full border border-slate-300 dark:border-white/20">
                                <span class="hidden sm:inline truncate max-w-[120px]">{{ auth()->user()->name }}</span>
                                <svg class="h-4 w-4 text-slate-500 dark:text-slate-400 group-hover:text-cyan-600 dark:group-hover:text-cy-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="profileOpen"
                                 x-cloak
                                 class="absolute right-0 mt-2 w-48 bg-slate-100 dark:bg-night-900 border border-slate-200 dark:border-white/10 rounded-xl shadow-2xl z-50 py-2"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-2 scale-95">
                                <div class="px-4 py-2 border-b border-slate-200 dark:border-white/10">
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ auth()->user()->name }}</p>
                                    <p class="text-[10px] text-slate-500 capitalize">{{ auth()->user()->role }}</p>
                                </div>
                                <a href="{{ route('perfil.index') }}"
                                   class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white transition-colors">
                                    Mi perfil
                                </a>
                                <form id="form-logout" method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button type="button"
                                            @click="document.getElementById('form-logout').submit()"
                                            class="w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-red-600 dark:hover:text-red-300 transition-colors">
                                        Cerrar sesión
                                    </button>
                                </form>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <div class="mx-auto flex w-full max-w-7xl flex-1 gap-0 px-0 sm:px-6">
            {{-- menu lateral --}}
            <aside id="menu-lateral"
                   class="fixed top-14 bottom-0 left-0 z-40 w-64 shrink-0 overflow-y-auto border-r border-slate-200 dark:border-white/10 bg-white dark:bg-night-800 transition-transform duration-300 lg:static lg:top-auto lg:bottom-auto lg:translate-x-0"
                   :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   x-cloak>
                <div class="flex flex-col h-full py-4 px-1">
                    <div class="flex items-center justify-end px-3 mb-2 lg:hidden">
                        <button type="button" @click="sidebarOpen = false" aria-label="Cerrar menú" class="p-1 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                 @click="sidebarOpen = false"
                 class="fixed inset-0 bg-black/50 z-30 lg:hidden backdrop-blur-sm transition-opacity duration-300"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"></div>

            {{-- contenido --}}
            <main class="min-w-0 flex-1 p-3 sm:p-6 lg:pl-0">
                @if (session('exito'))
                    <div class="mb-4 rounded-lg border border-emerald-300 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-500/20">
                        {{ session('exito') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-red-300 dark:border-red-500/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-300 ring-1 ring-red-500/20">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        <footer class="border-t border-slate-200 dark:border-white/10 bg-white dark:bg-night-800 py-3 text-center text-xs text-slate-500">
            Nexo Obras y Servicios · Sistema de auditoría de tickets y cuadrilla técnica
        </footer>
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