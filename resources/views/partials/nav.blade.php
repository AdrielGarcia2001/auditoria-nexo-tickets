@php($u = auth()->user())

<nav class="space-y-1 text-sm">
    <a href="{{ route('dashboard') }}"
       class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('dashboard') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
        📊 Dashboard
    </a>

    <a href="{{ route('tickets.index') }}"
       class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('tickets.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
        🎫 Tickets
    </a>

    <a href="{{ route('mapa.index') }}"
       class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('mapa.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
        🗺️ Mapa en vivo
    </a>

    @if ($u && ($u->isAuditor() || $u->isAdmin()))
        <a href="{{ route('auditorias.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('auditorias.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            🔎 Auditorías
        </a>
    @endif

    @if ($u && $u->isSupervisor())
        <a href="{{ route('notificaciones.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('notificaciones.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            🔔 Notificaciones @if ($u->unreadNotifications()->count()) <span class="ml-1 rounded-full bg-amber-100 px-1.5 text-xs font-semibold text-amber-800">{{ $u->unreadNotifications()->count() }}</span> @endif
        </a>
    @endif

    @if ($u && $u->puedeGestionar())
        <div class="pt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Gestión</div>

        <a href="{{ route('importar.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('importar.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            📥 Importar Excel
        </a>

        <a href="{{ route('sitios.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('sitios.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            🏢 Sitios
        </a>

        <a href="{{ route('gastos.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('gastos.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            💰 Control de gasto
        </a>
    @endif

    <div class="pt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Cuenta</div>

    <a href="{{ route('perfil.index') }}"
       class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('perfil.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
        👤 Mi perfil
    </a>

    @if ($u && $u->isAdmin())
        <div class="pt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Administración</div>

        <a href="{{ route('control.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('control.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            🎛️ Panel de control
        </a>

        <a href="{{ route('usuarios.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('usuarios.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            👥 Usuarios
        </a>

        <a href="{{ route('alertas.index') }}"
           class="block rounded-md px-3 py-2 font-medium {{ request()->routeIs('alertas.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
            ⏰ Alertas SLA
        </a>
    @endif
</nav>
