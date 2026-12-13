@extends('layouts.app')

@section('title', 'Nuevo ticket')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('tickets.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a tickets</a>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">📝 Nuevo ticket</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Registrá un ticket manualmente. Los campos marcados con * son obligatorios.</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <form method="POST" action="{{ route('tickets.crear.store') }}" class="space-y-6">
            @csrf

            <div class="flex items-center gap-2 mb-2">
                <div class="h-1 w-3 bg-cy-400 rounded-full"></div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">📋 Datos del ticket</h2>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="numero_orden" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">N° de orden <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input id="numero_orden" type="text" name="numero_orden" value="{{ old('numero_orden') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors placeholder-slate-500">
                    @error('numero_orden') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="clase_orden" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Clase de orden <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="clase_orden" name="clase_orden" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <option value="FSMA">FSMA (Correctivo)</option>
                        <option value="FSMC">FSMC (Preventivo)</option>
                    </select>
                    @error('clase_orden') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="fecha_entrada" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Fecha de entrada <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input id="fecha_entrada" type="date" name="fecha_entrada" value="{{ old('fecha_entrada') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('fecha_entrada') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="texto_breve" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Texto breve <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input id="texto_breve" type="text" name="texto_breve" value="{{ old('texto_breve') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('texto_breve') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ubicacion" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Ubicación <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input id="ubicacion" type="text" name="ubicacion" value="{{ old('ubicacion') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('ubicacion') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="prioridad" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Prioridad <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="prioridad" name="prioridad" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @foreach ($prioridades as $p)
                            <option value="{{ $p }}">{{ $p }}</option>
                        @endforeach
                    </select>
                    @error('prioridad') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="provincia_codigo" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Provincia <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="provincia_codigo" name="provincia_codigo" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <option value="A36">FORMOSA (A36)</option>
                        <option value="A32">CHACO (A32)</option>
                        <option value="A33">CORRIENTES (A33)</option>
                        <option value="A34">ENTRE RÍOS (A34)</option>
                        <option value="A35">MISIONES (A35)</option>
                    </select>
                    @error('provincia_codigo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="provincia_nombre" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre provincia <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input id="provincia_nombre" type="text" name="provincia_nombre" value="{{ old('provincia_nombre', 'FORMOSA') }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('provincia_nombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="descripcion" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="3" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ old('descripcion') }}</textarea>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-white/10">
                <div class="flex items-center gap-2 mb-2">
                    <div class="h-1 w-3 bg-cy-400 rounded-full"></div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">🔧 Datos adicionales (opcionales)</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['mda','MDA','text'], ['grupo_planificador','Grupo planificador','text'],
                        ['calle','Calle','text'], ['anio','Año','number'], ['area_empresa','Área de empresa','text'],
                        ['estatus','Estatus','text'], ['estado','Estado (Excel)','text'],
                        ['lo_resolvio','Lo resolvió','text'], ['fecha_resolucion','Fecha resolución','date'],
                    ] as [$campo, $etiqueta, $tipo])
                        <div>
                            <label for="{{ $campo }}" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">{{ $etiqueta }}</label>
                            <input id="{{ $campo }}" type="{{ $tipo }}" name="{{ $campo }}" value="{{ old($campo) }}"
                                   class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        </div>
                    @endforeach
                    <div>
                        <label for="sitio_id" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Sitio @if (auth()->user()?->isSupervisor()) <span class="text-red-600 dark:text-red-400">*</span> @endif</label>
                        <select id="sitio_id" name="sitio_id" @if (auth()->user()?->isSupervisor()) required @endif class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            @unless (auth()->user()?->isSupervisor())
                                <option value="">— sin sitio —</option>
                            @endunless
                            @foreach ($sitios as $sitio)
                                <option value="{{ $sitio->id }}" @selected((string) old('sitio_id') === (string) $sitio->id)>{{ $sitio->nombre }} ({{ $sitio->provincia_nombre }})</option>
                            @endforeach
                        </select>
                        @if (auth()->user()?->isSupervisor())
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sitio de tu zona (obligatorio).</p>
                        @endif
                        @error('sitio_id') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="comentarios" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Comentarios (resolución)</label>
                        <textarea id="comentarios" name="comentarios" rows="2" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ old('comentarios') }}</textarea>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="comentarios_extra" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Comentarios extra</label>
                        <textarea id="comentarios_extra" name="comentarios_extra" rows="2" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">{{ old('comentarios_extra') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-all active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-2m-2 0H7m2 0h2m2 0v-2m2 2h2m-2-2h2m-2-2v-2m-2 2H7m14 0h2m-2 0h-2m-2 0v-2m2 2h2m-2-2h2m-2-2v-2m-2 2h2m2 0v-2m0 0v2m0-2h-2m2 0h2m2-2v-2m0 2h2m-2-2v2m-2 2H7m14 0h2m-2 0h-2m-2 0v-2m2 2h2m-2-2h2m-2-2v-2m-2 2h2m2 0v-2m0 0v2m0-2h-2m2 0h2m2-2v-2m0 2h2m-2-2v2m-2 2H7m14 0h2m-2 0h-2m-2 0v-2m2 2h2m-2-2h2m-2-2v-2m-2 2h2m2 0v-2m0 0v2m0-2h-2m2 0h2m2-2v-2m0 2h2m-2-2v2m-2 2H7m14 0h2m-2 0h-2m-2 0v-2m2 2h2m-2-2h2m-2-2v-2m-2 2h2m2 0v-2m0 0v2m0-2h-2m2 0h2m2-2v-2m0 2h2m-2-2v2m-2 2H7"/>
                    </svg>
                    💾 Crear ticket
                </button>
            </div>
        </form>
    </div>
@endsection