@php($u = auth()->user())
@php($linkBase = 'nav-link flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm font-medium transition-colors duration-200')
@php($activo = 'border-cy-600/40 bg-cyan-50 text-cy-500 shadow-sm dark:border-cy-400/40 dark:bg-cy-400/10 dark:text-cy-300')
@php($inactivo = 'border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white')
@php($sinLeer = $u ? $u->unreadNotifications()->count() : 0)

<nav class="space-y-1 text-sm" aria-label="Secciones del sistema">
    {{-- Principal --}}
    <div class="nav-section-label px-3 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Principal</div>

    <a href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}"
       class="{{ $linkBase }} {{ request()->routeIs('dashboard') ? $activo : $inactivo }}">
        <span class="shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3.75" y="3.75" width="7" height="7" rx="1.5"/><rect x="13.25" y="3.75" width="7" height="7" rx="1.5"/><rect x="3.75" y="13.25" width="7" height="7" rx="1.5"/><rect x="13.25" y="13.25" width="7" height="7" rx="1.5"/></svg>
        </span>
        <span class="nav-label">Dashboard</span>
    </a>

    <a href="{{ route('tickets.index') }}" aria-current="{{ request()->routeIs('tickets.*') ? 'page' : 'false' }}"
       class="{{ $linkBase }} {{ request()->routeIs('tickets.*') ? $activo : $inactivo }}">
        <span class="shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><path stroke-linecap="round" stroke-dasharray="2.5 2.5" d="M15.5 6v12"/></svg>
        </span>
        <span class="nav-label">Tickets</span>
    </a>

    @if ($u && in_array($u->role, ['admin', 'supervisor', 'tecnico', 'auditor'], true))
        <a href="{{ route('calendario.index') }}" aria-current="{{ request()->routeIs('calendario.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('calendario.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path stroke-linecap="round" d="M7.5 3v4M16.5 3v4M3.5 10h17"/></svg>
            </span>
            <span class="nav-label">Calendario</span>
        </a>
    @endif

    <a href="{{ route('mapa.index') }}" aria-current="{{ request()->routeIs('mapa.*') ? 'page' : 'false' }}"
       class="{{ $linkBase }} {{ request()->routeIs('mapa.*') ? $activo : $inactivo }}">
        <span class="shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M12 21s-6.5-5.1-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.9 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.3"/></svg>
        </span>
        <span class="nav-label">Mapa en vivo</span>
    </a>

    @if ($u && ($u->isAuditor() || $u->isAdmin()))
        <a href="{{ route('auditorias.index') }}" aria-current="{{ request()->routeIs('auditorias.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('auditorias.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.8-3.8"/></svg>
            </span>
            <span class="nav-label">Auditorías</span>
        </a>
    @endif

    @if ($u && $u->isSupervisor())
        <a href="{{ route('notificaciones.index') }}" aria-current="{{ request()->routeIs('notificaciones.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('notificaciones.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 0 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
            </span>
            <span class="nav-label flex-1">Notificaciones</span>
            @if ($sinLeer)
                <span class="nav-badge inline-flex h-5 min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white dark:bg-red-500">{{ $sinLeer }}</span>
            @endif
        </a>
    @endif

    {{-- Gestión --}}
    @if ($u && $u->puedeGestionar())
        <div class="nav-section-label px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Gestión</div>

        <a href="{{ route('importar.index') }}" aria-current="{{ request()->routeIs('importar.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('importar.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v10m0 0 4-4m-4 4-4-4"/><path stroke-linecap="round" d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
            </span>
            <span class="nav-label">Importar Excel</span>
        </a>

        <a href="{{ route('sitios.index') }}" aria-current="{{ request()->routeIs('sitios.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('sitios.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1.5"/><path stroke-linecap="round" d="M9 21v-4h6v4M9 7.5h1.5m3 0H15M9 11h1.5m3 0H15"/></svg>
            </span>
            <span class="nav-label">Sitios</span>
        </a>

        <a href="{{ route('gastos.index') }}" aria-current="{{ request()->routeIs('gastos.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('gastos.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.8"/><path stroke-linecap="round" d="M6 9.5h.01M18 14.5h.01"/></svg>
            </span>
            <span class="nav-label">Control de gasto</span>
        </a>
    @endif

    {{-- Cuenta --}}
    <div class="nav-section-label px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Cuenta</div>

    <a href="{{ route('perfil.index') }}" aria-current="{{ request()->routeIs('perfil.*') ? 'page' : 'false' }}"
       class="{{ $linkBase }} {{ request()->routeIs('perfil.*') ? $activo : $inactivo }}">
        <span class="shrink-0" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path stroke-linecap="round" d="M5 19.5c1.4-2.8 3.9-4.2 7-4.2s5.6 1.4 7 4.2"/></svg>
        </span>
        <span class="nav-label">Mi perfil</span>
    </a>

    {{-- Administración --}}
    @if ($u && $u->isAdmin())
        <div class="nav-section-label px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Administración</div>

        <a href="{{ route('control.index') }}" aria-current="{{ request()->routeIs('control.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('control.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h8m4.5 0H20M4 12h3m4 0h9M4 17h10m4.5 0H20"/><circle cx="14.2" cy="7" r="2.1"/><circle cx="9" cy="12" r="2.1"/><circle cx="16.2" cy="17" r="2.1"/></svg>
            </span>
            <span class="nav-label">Panel de control</span>
        </a>

        <a href="{{ route('usuarios.index') }}" aria-current="{{ request()->routeIs('usuarios.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('usuarios.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="9" cy="8.5" r="3.2"/><path stroke-linecap="round" d="M3.5 19c1-2.4 3-3.7 5.5-3.7s4.5 1.3 5.5 3.7M15.6 5.7a3.2 3.2 0 0 1 0 5.8M17.7 15.7c1.3.6 2.2 1.7 2.7 3.3"/></svg>
            </span>
            <span class="nav-label">Usuarios</span>
        </a>

        <a href="{{ route('alertas.index') }}" aria-current="{{ request()->routeIs('alertas.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('alertas.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5V12l3 2"/></svg>
            </span>
            <span class="nav-label">Alertas SLA</span>
        </a>

        <a href="{{ route('admin.backups.index') }}" aria-current="{{ request()->routeIs('admin.backups.*') ? 'page' : 'false' }}"
           class="{{ $linkBase }} {{ request()->routeIs('admin.backups.*') ? $activo : $inactivo }}">
            <span class="shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.047A12.002 12.002 0 003 12c0 1.358.262 2.652.732 3.885L3 18h10l1-2m0 0 1-2 1-2M3 18h10"/></svg>
            </span>
            <span class="nav-label">Respaldo y sistema</span>
        </a>
    @endif
</nav>
