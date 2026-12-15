@extends('layouts.app')

@section('title', 'Respaldo y sistema · SIGO-NEXO')

@section('content')
    @php
        $esAdmin = $usuario?->isAdmin();
        $ultimoBackup = $stats['ultimo_backup'] ?? null;
        $tieneBackups = ($stats['cant_backups'] ?? 0) > 0;
        $estadoBanner = $tieneBackups
            ? ['texto' => 'Sistema respaldado', 'clase' => 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-900/20 dark:text-emerald-300', 'icono' => '✅']
            : ['texto' => 'Sin copias de seguridad', 'clase' => 'border-red-300 bg-red-50 text-red-800 dark:border-red-500/30 dark:bg-red-900/20 dark:text-red-300', 'icono' => '⚠️'];
        $frecuencia = $config['frecuencia'] ?? 'desactivado';
        $conservar = $config['conservar'] ?? 10;
    @endphp

    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Respaldo y sistema</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Copias de seguridad de la base de datos, restauración y reinicio controlado del sistema.
                </p>
            </div>
        </div>

        {{-- Banner de estado --}}
        <div class="mb-6 flex items-start gap-3 {{ $estadoBanner['clase'] }}">
            <span class="mt-0.5 shrink-0">{{ $estadoBanner['icono'] }}</span>
            <div>
                <p class="mb-0.5 font-semibold">{{ $estadoBanner['texto'] }}</p>
                @if ($tieneBackups)
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Última copia: {{ \Carbon\Carbon::parse($ultimoBackup)->format('d/m/Y H:i') }}
                    </p>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        No hay copias de seguridad guardadas. Crea una ahora.
                    </p>
                @endif
            </div>
        </div>

        {{-- Badges de estadísticas --}}
        <div class="mb-6 grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rounded-xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-semibold">Tamaño de datos</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['tamano_mb'] ?? 0, 2) }} MB</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-semibold">Tablas</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white">{{ $stats['num_tablas'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-semibold">Registros aproximados</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['total_registros'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-semibold">Copias guardadas</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white">{{ $stats['cant_backups'] ?? 0 }}</p>
            </div>
        </div>

        {{-- Pestañas con Alpine.js --}}
        <div x-data="{ tab: 'copias' }" class="space-y-4">
            <div class="flex gap-2 border-b border-slate-200 dark:border-white/10 pb-2">
                <button @click="tab = 'copias'"
                        :class="tab === 'copias' ? 'border-cy-500 text-cy-500' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="px-4 py-2 text-sm font-medium border-b-2 border-transparent transition-colors">
                    Copias de seguridad
                </button>
                <button @click="tab = 'restaurar'"
                        :class="tab === 'restaurar' ? 'border-cy-500 text-cy-500' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="px-4 py-2 text-sm font-medium border-b-2 border-transparent transition-colors">
                    Restaurar
                </button>
                <button @click="tab = 'reiniciar'"
                        :class="tab === 'reiniciar' ? 'border-cy-500 text-cy-500' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                        class="px-4 py-2 text-sm font-medium border-b-2 border-transparent transition-colors">
                    Reiniciar sistema
                </button>
            </div>

            {{-- PESTAÑA 1: COPIAS DE SEGURIDAD --}}
            <div x-show="tab === 'copias'" x-transition>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    {{-- Crear copia --}}
                    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg">
                        <h3 class="font-display font-semibold text-slate-900 dark:text-white mb-4">Crear copia de seguridad</h3>
                        <form method="POST" action="{{ route('admin.backups.crear') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="tipo" value="manual">
                            <div class="flex items-center gap-2">
                                <input id="comprimir" type="checkbox"
                                       name="comprimido" value="1"
                                       class="rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700">
                                <label for="comprimir" class="text-sm text-slate-600 dark:text-slate-300">Comprimir (.sql.gz)</label>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" name="descargar" value="1"
                                        class="flex-1 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-white/10">
                                    Crear y descargar
                                </button>
                                <button type="submit"
                                        class="flex-1 rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                                    Crear y guardar en servidor
                                </button>
                            </div>
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                El respaldo se almacenará de forma privada y segura en el servidor.
                            </p>
                        </form>
                    </div>

                    {{-- Respaldo automático --}}
                    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg">
                        <h3 class="font-display font-semibold text-slate-900 dark:text-white mb-4">Respaldo automático</h3>
                        <form method="POST" action="{{ route('admin.backups.configurar') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-2">Frecuencia</label>
                                <select name="frecuencia"
                                        class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                    <option value="desactivado" {{ $frecuencia === 'desactivado' ? 'selected' : '' }}>Desactivado</option>
                                    <option value="diario" {{ $frecuencia === 'diario' ? 'selected' : '' }}>Diario</option>
                                    <option value="semanal" {{ $frecuencia === 'semanal' ? 'selected' : '' }}>Semanal</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-2">Conservar (máx. copias automáticas)</label>
                                <input type="number" name="conservar" value="{{ $conservar }}" min="1" max="1000"
                                       class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                            </div>
                            <button type="submit"
                                    class="w-full rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                                Guardar configuración
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Tabla de copias guardadas --}}
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-display font-semibold text-slate-900 dark:text-white">Copias guardadas en el servidor</h3>
                        @if ($stats['cant_backups'] > 0)
                            <a href="#" class="text-xs text-cy-500 dark:text-cy-400 hover:underline">Seleccionar todo</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-white/10">
                                    <th class="pb-3 text-slate-500 dark:text-slate-400 font-semibold">Archivo</th>
                                    <th class="pb-3 text-slate-500 dark:text-slate-400 font-semibold">Tipo</th>
                                    <th class="pb-3 text-slate-500 dark:text-slate-400 font-semibold">Fecha</th>
                                    <th class="pb-3 text-slate-500 dark:text-slate-400 font-semibold text-right">Tamaño</th>
                                    <th class="pb-3 text-slate-500 dark:text-slate-400 font-semibold text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-white/10">
                                @if (empty($stats['archivos']))
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-500 dark:text-slate-400">
                                            No hay copias de seguridad guardadas.
                                        </td>
                                    </tr>
                                @else
                                    @foreach ($stats['archivos'] as $archivo)
                                        <tr class="group hover:bg-slate-50 dark:hover:bg-white/5">
                                            <td class="pb-3">
                                                <span class="font-medium text-slate-900 dark:text-white">{{ $archivo['nombre_archivo'] }}</span>
                                                @if ($archivo['comprimido'])
                                                    <span class="ml-2 text-xs bg-amber-100 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400 px-2 py-0.5 rounded">Comprimido</span>
                                                @endif
                                            </td>
                                            <td class="pb-3">
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium
                                                    {{ $archivo['tipo'] === 'automatico' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400' : ($archivo['tipo'] === 'pre-reinicio' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400' : 'bg-slate-100 text-slate-700 dark:bg-white/5 dark:text-slate-300') }}">
                                                    {{ ucfirst($archivo['tipo']) }}
                                                </span>
                                            </td>
                                            <td class="pb-3 text-slate-600 dark:text-slate-400">
                                                {{ \Carbon\Carbon::parse($archivo['creado_en'])->format('d/m/Y H:i') }}
                                            </td>
                                            <td class="pb-3 text-right text-slate-600 dark:text-slate-400">{{ $archivo['tamano_legible'] }}</td>
                                            <td class="pb-3 text-center">
                                                <form method="POST" action="{{ route('admin.backups.restaurar.servidor', $archivo['nombre_archivo']) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="text-cy-500 dark:text-cy-400 hover:underline text-xs" onclick="return confirm('¿Restaurar esta copia? Esta acción sobrescribirá la base de datos actual.')">
                                                        Restaurar
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.backups.eliminar', $archivo['nombre_archivo']) }}" class="inline ml-2">
                                                    @csrf
                                                    <button type="submit" class="text-red-500 dark:text-red-400 hover:underline text-xs" onclick="return confirm('¿Eliminar esta copia de seguridad?')">
                                                        Eliminar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 2: RESTAURAR --}}
            <div x-show="tab === 'restaurar'" x-transition x-cloak>
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h3 class="font-display font-semibold text-slate-900 dark:text-white mb-6">Restaurar copia de seguridad</h3>

                    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4 mb-6">
                        <p class="text-sm text-amber-800 dark:text-amber-300 font-semibold mb-2">⚠️ Advertencia</p>
                        <p class="text-sm text-amber-700 dark:text-amber-400">
                            Restaurar una copia sobrescribirá <strong>todos los datos actuales</strong> de la base de datos.
                            Esta acción no se puede deshacer. Asegúrate de tener una copia reciente antes de continuar.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {{-- Restaurar desde servidor --}}
                        <div>
                            <h4 class="font-semibold text-slate-900 dark:text-white mb-3">Desde copias guardadas en el servidor</h4>
                            @if (empty($stats['archivos']))
                                <p class="text-sm text-slate-500 dark:text-slate-400">No hay copias disponibles en el servidor.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($stats['archivos'] as $archivo)
                                        <form method="POST" action="{{ route('admin.backups.restaurar.servidor', $archivo['nombre_archivo']) }}" class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-3">
                                            @csrf
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <label class="flex items-center gap-2 cursor-pointer">
                                                        <input type="radio" name="archivo_seleccionado" value="{{ $archivo['nombre_archivo'] }}" class="rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700">
                                                        <span class="font-medium text-slate-900 dark:text-white">{{ $archivo['nombre_archivo'] }}</span>
                                                        <span class="ml-1 text-xs text-slate-500 dark:text-slate-400">{{ $archivo['tamano_legible'] }} · {{ \Carbon\Carbon::parse($archivo['creado_en'])->format('d/m/Y H:i') }}</span>
                                                    </label>
                                                </div>
                                                <button type="submit" class="text-cy-500 dark:text-cy-400 hover:underline text-xs font-medium" onclick="return confirm('¿Confirmas restaurar esta copia? Se perderán los datos actuales.')">
                                                    Restaurar
                                                </button>
                                            </div>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Subir archivo local --}}
                        <div>
                            <h4 class="font-semibold text-slate-900 dark:text-white mb-3">Subir archivo local</h4>
                            <form method="POST" action="{{ route('admin.backups.restaurar.subida') }}" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div>
                                    <label class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-2">Archivo .sql o .sql.gz</label>
                                    <input type="file" name="archivo" accept=".sql,.sql.gz,.gz"
                                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                </div>
                                <div>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="confirmar" value="CONFIRMO"
                                               class="rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700">
                                        <span class="text-sm text-slate-600 dark:text-slate-300">Confirmo que quiero restaurar este archivo y entiendo que se sobrescribirán los datos actuales.</span>
                                    </label>
                                </div>
                                <button type="submit"
                                        class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-500/20 hover:bg-red-500 transition-colors active:scale-95">
                                    Restaurar desde archivo subido
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 3: REINICIAR SISTEMA --}}
            <div x-show="tab === 'reiniciar'" x-transition x-cloak>
                {{-- Zona de peligro --}}
                <div class="rounded-2xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 p-6 mb-6">
                    <h3 class="font-display font-semibold text-red-800 dark:text-red-300 mb-2">🔴 Zona de peligro — Reiniciar sistema</h3>
                    <p class="text-sm text-red-700 dark:text-red-400 mb-2">
                        Antes de cualquier acción, el sistema <strong>genera automáticamente una copia de seguridad</strong>
                        preventiva (tipo <em>pre-reinicio</em>) para que puedas recuperar los datos si algo sale mal.
                    </p>
                    <p class="text-sm text-red-700 dark:text-red-400 mb-4">
                        Esta sección está destinada a administradores. Selecciona los módulos a reiniciar, escribe
                        <code class="font-mono text-red-600 dark:text-red-400">CONFIRMAR</code> y confirma.
                    </p>
                    <p class="text-xs text-red-500 dark:text-red-400 font-semibold">
                        ⚠️ Esta acción es irreversible. Siempre se conservan los usuarios administradores y la configuración base (sitios, zonas, clientes).
                    </p>
                </div>

                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg" x-data="{ confirmar: '', modulos: [] }">
                    <h4 class="font-display font-semibold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="text-amber-600">☑️</span> Seleccionar módulos a reiniciar
                    </h4>

                    <form method="POST" action="{{ route('admin.backups.reiniciar') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="modo" value="selectivo">

                        <div class="space-y-3">
                            {{-- Tickets y relaciones --}}
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 cursor-pointer hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                <input type="checkbox" name="modulos[]" value="tickets"
                                       x-model="modulos" :value="'tickets'"
                                       class="mt-1 rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700"
                                       {{ in_array('tickets', old('modulos', [])) ? 'checked' : '' }}
                                       x-init="if ({{ in_array('tickets', old('modulos', [])) ? 'true' : 'false' }}) modulos.push('tickets')">
                                <div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900 dark:text-white">Tickets y relaciones</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ \App\Models\Ticket::count() }} registros {{ \App\Models\ImportacionExcel::count() > 0 ? '· ' . \App\Models\ImportacionExcel::count() . ' importaciones' : '' }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Elimina tickets, importaciones de Excel, asignaciones, comentarios, fotos, historial, consumibles y auditorías de trabajos.
                                    </p>
                                </div>
                            </label>

                            {{-- Registros GPS --}}
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 cursor-pointer hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                <input type="checkbox" name="modulos[]" value="registros_gps"
                                       x-model="modulos" :value="'registros_gps'"
                                       class="mt-1 rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700"
                                       {{ in_array('registros_gps', old('modulos', [])) ? 'checked' : '' }}
                                       x-init="if ({{ in_array('registros_gps', old('modulos', [])) ? 'true' : 'false' }}) modulos.push('registros_gps')">
                                <div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900 dark:text-white">Registros GPS / Recorridos</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ \App\Models\RegistroGps::count() }} registros</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Elimina todos los registros de ubicación y tracking.
                                    </p>
                                </div>
                            </label>

                            {{-- Auditorías de usuarios --}}
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 cursor-pointer hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                <input type="checkbox" name="modulos[]" value="auditorias"
                                       x-model="modulos" :value="'auditorias'"
                                       class="mt-1 rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700"
                                       {{ in_array('auditorias', old('modulos', [])) ? 'checked' : '' }}
                                       x-init="if ({{ in_array('auditorias', old('modulos', [])) ? 'true' : 'false' }}) modulos.push('auditorias')">
                                <div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900 dark:text-white">Auditorías de usuarios</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ \App\Models\AuditoriaUsuario::count() }} registros</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Elimina el historial de cambios de ciclo de vida de cuentas de usuario.
                                    </p>
                                </div>
                            </label>

                            {{-- Gastos / consumibles --}}
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 cursor-pointer hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                <input type="checkbox" name="modulos[]" value="gastos"
                                       x-model="modulos" :value="'gastos'"
                                       class="mt-1 rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700"
                                       {{ in_array('gastos', old('modulos', [])) ? 'checked' : '' }}
                                       x-init="if ({{ in_array('gastos', old('modulos', [])) ? 'true' : 'false' }}) modulos.push('gastos')">
                                <div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900 dark:text-white">Gastos / Consumibles de ticket</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ \App\Models\ConsumibleTicket::count() }} registros</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Elimina los consumibles asociados a tickets.
                                    </p>
                                </div>
                            </label>

                            {{-- Alertas y notificaciones --}}
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 cursor-pointer hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                <input type="checkbox" name="modulos[]" value="alertas_notificaciones"
                                       x-model="modulos" :value="'alertas_notificaciones'"
                                       class="mt-1 rounded border-slate-300 text-cy-500 focus:ring-cy-500 dark:border-slate-600 dark:bg-slate-700"
                                       {{ in_array('alertas_notificaciones', old('modulos', [])) ? 'checked' : '' }}
                                       x-init="if ({{ in_array('alertas_notificaciones', old('modulos', [])) ? 'true' : 'false' }}) modulos.push('alertas_notificaciones')">
                                <div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900 dark:text-white">Alertas SLA y notificaciones</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ (\App\Models\AlertaSla::count() + \Illuminate\Support\Facades\DB::table('notifications')->count()) }} registros
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Elimina alertas de SLA y notificaciones del sistema.
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-200 dark:border-white/10">
                            <div class="flex items-start gap-3 mb-3">
                                <input type="text" name="confirmar" id="confirmar-reiniciar"
                                       x-model="confirmar"
                                       @input="confirmar = $event.target.value.trim().toUpperCase()"
                                       placeholder="Escribe CONFIRMAR"
                                       class="flex-1 rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white uppercase tracking-wider focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                            </div>
                            <p x-show="confirmar !== 'CONFIRMAR'" class="text-xs text-red-500 dark:text-red-400 mb-4">
                                Debes escribir exactamente <code class="font-mono">CONFIRMAR</code> para habilitar la acción.
                            </p>

                            <button type="submit"
                                    id="btn-reiniciar-modulos"
                                    :disabled="confirmar !== 'CONFIRMAR' || modulos.length === 0"
                                    class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-500/20 hover:bg-red-500 transition-colors active:scale-95 opacity-60 cursor-not-allowed">
                                Reiniciar módulos seleccionados
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Opciones rápidas --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
                    {{-- Opción rápida: Limpiar datos de movimiento --}}
                    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg">
                        <h4 class="font-display font-semibold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                            <span class="text-cy-500">🧹</span> Limpiar datos de movimiento (todos)
                        </h4>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">
                            Elimina tickets y relaciones, registros GPS, auditorías, gastos y notificaciones.
                            <strong>Conserva</strong> usuarios administradores, sitios, zonas, clientes y configuración base.
                        </p>
                        <form method="POST" action="{{ route('admin.backups.reiniciar') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="modo" value="limpiar">
                            <div>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="text" name="confirmar" placeholder="Escribe CONFIRMAR"
                                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white uppercase tracking-wider focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                </label>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-500/20 hover:bg-amber-500 transition-colors active:scale-95">
                                Limpiar todo el movimiento
                            </button>
                        </form>
                    </div>

                    {{-- Opción rápida: Nueva empresa --}}
                    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-lg">
                        <h4 class="font-display font-semibold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                            <span class="text-red-500">🏗️</span> Nueva empresa (reinicio total)
                        </h4>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">
                            Elimina además sitios, zonas, clientes, equipos y todos los usuarios excepto el administrador
                            autenticado actual.
                        </p>
                        <form method="POST" action="{{ route('admin.backups.reiniciar') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="modo" value="total">
                            <div>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="text" name="confirmar" placeholder="Escribe CONFIRMAR"
                                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white uppercase tracking-wider focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400">
                                </label>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-500/20 hover:bg-red-500 transition-colors active:scale-95">
                                Nueva empresa (reinicio total)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Mantener la pestaña activa si hay mensajes de sesión
    </script>
@endpush
