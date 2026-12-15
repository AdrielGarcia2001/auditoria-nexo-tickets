@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-500/20 dark:border-red-500/30 dark:bg-red-900/20 dark:text-red-300">
            @foreach ($errors->all() as $mensajeError)
                <p>{{ $mensajeError }}</p>
            @endforeach
        </div>
    @endif

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Usuarios</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Cada cuenta nace <strong>pendiente</strong>: el usuario acepta su invitación por correo, define su contraseña y recién ahí queda activa.</p>
            <p class="mt-1 text-sm">
                @if ($verBajas)
                    <a href="{{ route('usuarios.index') }}" class="font-semibold text-slate-600 underline hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Ocultar dados de baja</a>
                @elseif ($totalBajas > 0)
                    <a href="{{ route('usuarios.index', ['bajas' => 1]) }}" class="font-semibold text-slate-600 underline hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Mostrar dados de baja ({{ $totalBajas }})</a>
                @endif
            </p>
        </div>
        <a href="{{ route('usuarios.crear') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Crear usuario
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Usuario</th>
                        <th class="px-4 py-3">Perfil</th>
                        <th class="px-4 py-3">Cuenta</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($usuarios as $cuenta)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            @php
                                $invitacionReciente = $invitacionesPorUsuario->get($cuenta->id);
                                $invitacionLabel = null;
                                if ($invitacionReciente) {
                                    $invitacionLabel = match (true) {
                                        $invitacionReciente->estaVencida() && in_array($invitacionReciente->estado, ['pendiente', 'enviada', 'vencida'], true) => 'Expirada',
                                        $invitacionReciente->estado === 'pendiente' => 'Pendiente de envío',
                                        $invitacionReciente->estado === 'enviada' => 'Enviada',
                                        $invitacionReciente->estado === 'usada' => 'Usada',
                                        $invitacionReciente->estado === 'vencida' => 'Expirada',
                                        default => 'Revocada',
                                    };
                                }
                            @endphp
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $cuenta->name }}</div>
                                <div class="text-xs text-slate-500">{{ $cuenta->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $cuenta->perfilLabel() }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @switch ($cuenta->estado_cuenta)
                                    @case (\App\Models\User::ESTADO_ACTIVA)
                                        <span class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20">Activa</span>
                                        @break
                                    @case (\App\Models\User::ESTADO_PENDIENTE)
                                        <span class="rounded-full bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/20">Pendiente de activación</span>
                                        @break
                                    @case (\App\Models\User::ESTADO_DESACTIVADA_TEMPORAL)
                                        <span class="rounded-full bg-slate-500/10 px-2 py-0.5 text-xs font-semibold text-slate-500 dark:text-slate-400 ring-1 ring-slate-500/20">Desactivada temporalmente</span>
                                        @break
                                    @case (\App\Models\User::ESTADO_BAJA_DEFINITIVA)
                                        <span class="rounded-full bg-red-500/10 px-2 py-0.5 text-xs font-semibold text-red-600 dark:text-red-400 ring-1 ring-red-500/20">Baja definitiva</span>
                                        @break
                                    @default
                                        <span class="rounded-full bg-slate-500/10 px-2 py-0.5 text-xs font-semibold text-slate-500 dark:text-slate-400 ring-1 ring-slate-500/20">{{ $cuenta->activo ? 'Activa' : 'Inactiva' }}</span>
                                @endswitch
                                @if ($invitacionReciente)
                                    <div class="mt-1 text-[11px] leading-tight text-slate-400 dark:text-slate-500">
                                        Invitación: <span class="font-semibold">{{ $invitacionLabel }}</span>
                                        @if ($invitacionReciente->estado === 'pendiente')
                                            <span class="block">(el correo no pudo enviarse)</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-2" x-data="{ modal: null, entiendo: false }">
                                    @if ($cuenta->id === auth()->id())
                                        <span class="text-xs text-slate-500">tu cuenta</span>
                                    @else
                                        <a href="{{ route('usuarios.editar', $cuenta) }}" class="rounded-lg bg-slate-100 dark:bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                                            Editar
                                        </a>
                                        @if ($invitacionReciente && in_array($invitacionReciente->estado, ['pendiente', 'enviada', 'vencida'], true))
                                            <form method="POST" action="{{ route('usuarios.invitacion.reenviar', $cuenta) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-cyan-500/10 px-3 py-1.5 text-xs font-semibold text-cyan-700 dark:text-cy-400 ring-1 ring-cy-500/20 hover:bg-cy-500/20 transition-colors">Reenviar invitación</button>
                                            </form>
                                        @endif
                                        @if ($invitacionReciente && in_array($invitacionReciente->estado, ['pendiente', 'enviada'], true))
                                            <form method="POST" action="{{ route('usuarios.invitacion.revocar', $cuenta) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-slate-100 dark:bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">Revocar invitación</button>
                                            </form>
                                        @endif
                                        @if ($cuenta->isSupervisor())
                                            <a href="{{ route('usuarios.zonas', $cuenta) }}" class="rounded-lg bg-blue-500/10 px-3 py-1.5 text-xs font-semibold text-blue-600 dark:text-blue-400 ring-1 ring-blue-500/20 hover:bg-blue-500/20 transition-colors">
                                                🗺️ Zonas y técnicos
                                            </a>
                                        @endif

                                        @switch ($cuenta->estado_cuenta)
                                            @case (\App\Models\User::ESTADO_ACTIVA)
                                                <button type="button" @click="modal = 'desactivar'" class="rounded-lg bg-slate-100 dark:bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">Desactivar</button>
                                                <button type="button" @click="modal = 'baja'" class="rounded-lg bg-red-500/10 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 ring-1 ring-red-500/20 hover:bg-red-500/20 transition-colors">Baja definitiva</button>
                                                @break
                                            @case (\App\Models\User::ESTADO_DESACTIVADA_TEMPORAL)
                                                <form method="POST" action="{{ route('usuarios.reactivar', $cuenta) }}">
                                                    @csrf
                                                    <button class="rounded-lg bg-slate-200 dark:bg-night-700 px-3 py-1.5 text-xs font-semibold text-slate-900 dark:text-white ring-1 ring-slate-300 dark:ring-night-600 hover:bg-slate-300 dark:hover:bg-night-600 transition-colors">Reactivar</button>
                                                </form>
                                                <button type="button" @click="modal = 'baja'" class="rounded-lg bg-red-500/10 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 ring-1 ring-red-500/20 hover:bg-red-500/20 transition-colors">Baja definitiva</button>
                                                @break
                                            @case (\App\Models\User::ESTADO_BAJA_DEFINITIVA)
                                                <button type="button" @click="modal = 'reincorporar'" class="rounded-lg bg-slate-200 dark:bg-night-700 px-3 py-1.5 text-xs font-semibold text-slate-900 dark:text-white ring-1 ring-slate-300 dark:ring-night-600 hover:bg-slate-300 dark:hover:bg-night-600 transition-colors">Reincorporar</button>
                                                @break
                                            @default
                                                {{-- pendiente: se activa solo completando la invitacion --}}
                                                <button type="button" @click="modal = 'baja'" class="rounded-lg bg-red-500/10 px-3 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 ring-1 ring-red-500/20 hover:bg-red-500/20 transition-colors">Baja definitiva</button>
                                        @endswitch

                                        <button type="button" @click="modal = 'eliminar'" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-300/60 hover:bg-red-500/10 transition-colors">Eliminar</button>

                                        {{-- modal: desactivar temporalmente --}}
                                        <template x-if="modal === 'desactivar'">
                                            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modal = null">
                                                <form method="POST" action="{{ route('usuarios.desactivar', $cuenta) }}" class="w-full max-w-md max-h-[90vh] overflow-y-auto whitespace-normal break-words text-left rounded-2xl bg-white p-5 shadow-xl dark:bg-night-800">
                                                    @csrf
                                                    <h3 class="font-display text-lg font-bold text-slate-900 dark:text-white">Desactivar a {{ $cuenta->name }}</h3>
                                                    <p class="mt-1 whitespace-normal text-sm text-slate-500 dark:text-slate-400">No podrá ingresar y su sesión se cierra en el próximo uso. Podés reactivarlo cuando quieras.</p>
                                                    <label class="mb-1.5 mt-4 block whitespace-normal text-sm font-medium text-slate-600 dark:text-slate-300" for="motivo-desactivar-{{ $cuenta->id }}">Motivo</label>
                                                    <input id="motivo-desactivar-{{ $cuenta->id }}" type="text" name="motivo" required maxlength="255" placeholder="Ej.: licencia, vacaciones…" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                                    <div class="mt-5 flex justify-end gap-2">
                                                        <button type="button" @click="modal = null" class="rounded-lg bg-slate-100 dark:bg-white/5 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10">Cancelar</button>
                                                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900">Desactivar</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>

                                        {{-- modal: baja definitiva --}}
                                        <template x-if="modal === 'baja'">
                                            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modal = null">
                                                <form method="POST" action="{{ route('usuarios.baja', $cuenta) }}" class="w-full max-w-md max-h-[90vh] overflow-y-auto whitespace-normal break-words text-left rounded-2xl bg-white p-5 shadow-xl dark:bg-night-800">
                                                    @csrf
                                                    <h3 class="font-display text-lg font-bold text-slate-900 dark:text-white">Baja definitiva de {{ $cuenta->name }}</h3>
                                                    <p class="mt-1 whitespace-normal text-sm text-slate-500 dark:text-slate-400">La persona ya no pertenece a la organización: no podrá ingresar ni recibir nuevas asignaciones. <strong>Su historial (tickets, fotos, auditorías) se conserva.</strong></p>
                                                    <label class="mb-1.5 mt-4 block whitespace-normal text-sm font-medium text-slate-600 dark:text-slate-300" for="motivo-baja-{{ $cuenta->id }}">Motivo (obligatorio)</label>
                                                    <input id="motivo-baja-{{ $cuenta->id }}" type="text" name="motivo" required maxlength="255" placeholder="Ej.: dejó la empresa" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                                    <div class="mt-5 flex justify-end gap-2">
                                                        <button type="button" @click="modal = null" class="rounded-lg bg-slate-100 dark:bg-white/5 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10">Cancelar</button>
                                                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">Dar de baja</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>

                                        {{-- modal: reincorporar --}}
                                        <template x-if="modal === 'reincorporar'">
                                            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modal = null">
                                                <form method="POST" action="{{ route('usuarios.reincorporar', $cuenta) }}" class="w-full max-w-md max-h-[90vh] overflow-y-auto whitespace-normal break-words text-left rounded-2xl bg-white p-5 shadow-xl dark:bg-night-800">
                                                    @csrf
                                                    <h3 class="font-display text-lg font-bold text-slate-900 dark:text-white">Reincorporar a {{ $cuenta->name }}</h3>
                                                    <p class="mt-1 whitespace-normal text-sm text-slate-500 dark:text-slate-400">La cuenta vuelve a estar activa: podrá ingresar y recibir nuevas asignaciones. Su historial anterior se conserva tal cual. La operación queda auditada.</p>
                                                    <div class="mt-5 flex justify-end gap-2">
                                                        <button type="button" @click="modal = null" class="rounded-lg bg-slate-100 dark:bg-white/5 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10">Cancelar</button>
                                                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900">Reincorporar</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>

                                        {{-- modal: eliminar (solo sin historial; el servidor lo verifica) --}}
                                        <template x-if="modal === 'eliminar'">
                                            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modal = null">
                                                <form method="POST" action="{{ route('usuarios.eliminar', $cuenta) }}" class="w-full max-w-md max-h-[90vh] overflow-y-auto whitespace-normal break-words text-left rounded-2xl bg-white p-5 shadow-xl dark:bg-night-800">
                                                    @csrf
                                                    @method('DELETE')
                                                    <h3 class="font-display text-lg font-bold text-red-600 dark:text-red-400">Eliminar a {{ $cuenta->name }}</h3>
                                                    <p class="mt-1 whitespace-normal text-sm text-slate-500 dark:text-slate-400">Se elimina <strong>definitivamente</strong>, junto con sus invitaciones pendientes. Solo procede si la cuenta no tiene historial operativo: si lo tiene, el sistema lo bloquea y deberás usar Desactivar o Baja definitiva. Esta acción queda registrada en auditoría.</p>
                                                    <label class="mt-4 flex cursor-pointer items-start gap-2 whitespace-normal text-sm text-slate-600 dark:text-slate-300">
                                                        <input type="checkbox" x-model="entiendo" class="mt-0.5 rounded border-slate-300">
                                                        <span>Entiendo que es irreversible y que solo aplica a cuentas de prueba o cargadas por error.</span>
                                                    </label>
                                                    <div class="mt-5 flex justify-end gap-2">
                                                        <button type="button" @click="modal = null" class="rounded-lg bg-slate-100 dark:bg-white/5 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10">Cancelar</button>
                                                        <button type="submit" :disabled="!entiendo" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 disabled:cursor-not-allowed disabled:opacity-40">Eliminar definitivamente</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-slate-500">No hay cuentas todavía. 📭</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
