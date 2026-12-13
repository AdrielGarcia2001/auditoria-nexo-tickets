@php($u = auth()->user())

<nav class="space-y-1 text-sm">
    {{-- Principal --}}
    <div class="px-3 mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Principal</div>

    <a href="{{ route('dashboard') }}"
       x-data="{ active: window.location.pathname === '/' }"
       @click.window="active = window.location.pathname === '/'"
       class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
              @if (request()->routeIs('dashboard')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
              @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
        <span class="text-lg leading-none shrink-0">📊</span>
        <span class="text-sm font-medium">Dashboard</span>
    </a>

    <a href="{{ route('tickets.index') }}"
       class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
              @if (request()->routeIs('tickets.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
              @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
        <span class="text-lg leading-none shrink-0">🎫</span>
        <span class="text-sm font-medium">Tickets</span>
    </a>

    <a href="{{ route('mapa.index') }}"
       class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
              @if (request()->routeIs('mapa.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
              @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
        <span class="text-lg leading-none shrink-0">🗺️</span>
        <span class="text-sm font-medium">Mapa en vivo</span>
    </a>

    @if ($u && ($u->isAuditor() || $u->isAdmin()))
        <a href="{{ route('auditorias.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('auditorias.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">🔎</span>
            <span class="text-sm font-medium">Auditorías</span>
        </a>
    @endif

    @if ($u && $u->isSupervisor())
        <a href="{{ route('notificaciones.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('notificaciones.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">🔔</span>
            <span class="text-sm font-medium">Notificaciones
                @if ($u->unreadNotifications()->count())
                    <span class="ml-1 inline-flex items-center justify-center min-w-[18px] h-5 rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-1 ring-night-800">
                        {{ $u->unreadNotifications()->count() }}
                    </span>
                @endif
            </span>
        </a>
    @endif

    {{-- Gestión --}}
    @if ($u && $u->puedeGestionar())
        <div class="px-3 my-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Gestión</div>

        <a href="{{ route('importar.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('importar.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">📥</span>
            <span class="text-sm font-medium">Importar Excel</span>
        </a>

        <a href="{{ route('sitios.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('sitios.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">🏢</span>
            <span class="text-sm font-medium">Sitios</span>
        </a>

        <a href="{{ route('gastos.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('gastos.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">💰</span>
            <span class="text-sm font-medium">Control de gasto</span>
        </a>
    @endif

    {{-- Cuenta --}}
    <div class="px-3 my-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Cuenta</div>

    <a href="{{ route('perfil.index') }}"
       class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
              @if (request()->routeIs('perfil.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
              @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
        <span class="text-lg leading-none shrink-0">👤</span>
        <span class="text-sm font-medium">Mi perfil</span>
    </a>

    {{-- Administración --}}
    @if ($u && $u->isAdmin())
        <div class="px-3 my-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Administración</div>

        <a href="{{ route('control.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('control.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">🎛️</span>
            <span class="text-sm font-medium">Panel de control</span>
        </a>

        <a href="{{ route('usuarios.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('usuarios.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">👥</span>
            <span class="text-sm font-medium">Usuarios</span>
        </a>

        <a href="{{ route('alertas.index') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition-all duration-200
                  @if (request()->routeIs('alertas.*')) bg-cy-500/20 border border-cy-500/50 text-cyan-700 dark:text-cyan-300 shadow-lg shadow-cy-500/20
                  @else text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-700 dark:hover:text-slate-200 @endif">
            <span class="text-lg leading-none shrink-0">⏰</span>
            <span class="text-sm font-medium">Alertas SLA</span>
        </a>
    @endif
</nav>