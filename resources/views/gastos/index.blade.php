@extends('layouts.app')

@section('title', 'Control de gasto')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Control de gasto por mes</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Comparación de gastos de pedidos y total de material consumido por mes, en porcentajes.</p>
    </div>

    {{-- ALTA DE INSUMOS --}}
    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Nuevo insumo</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Cargá un insumo con su precio unitario para usarlo en los tickets.</p>

            @if ($errors->any())
                <div class="mt-3 rounded-lg bg-red-500/10 p-3 text-sm text-red-600 dark:text-red-300 ring-1 ring-red-500/20">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('gastos.insumos.store') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre del insumo</label>
                    <input type="text" name="nombre_articulo" value="{{ old('nombre_articulo') }}" required maxlength="150"
                           placeholder="Ej.: Focos LED 40W" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Código (opcional)</label>
                    <input type="text" name="codigo" value="{{ old('codigo') }}" maxlength="50"
                           placeholder="Ej.: FOC-40" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Precio unitario ($)</label>
                    <input type="number" name="precio_unitario" value="{{ old('precio_unitario') }}" required min="0" step="0.01"
                           placeholder="0.00" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Stock actual</label>
                    <input type="number" name="stock_actual" value="{{ old('stock_actual', 0) }}" min="0" step="1"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Stock mínimo</label>
                    <input type="number" name="stock_minimo" value="{{ old('stock_minimo', 0) }}" min="0" step="1"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
                <div class="sm:col-span-2">
                    <button class="w-full rounded-xl bg-cy-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">Cargar insumo</button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Insumos cargados</h2>
            <div class="mt-3 max-h-80 overflow-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr><th class="py-2 text-left">Insumo</th><th class="py-2 text-right">Precio</th><th class="py-2 text-right">Stock</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                        @forelse ($insumos as $insumo)
                            <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 font-medium text-slate-600 dark:text-slate-300">
                                    {{ $insumo->nombre_articulo }}
                                    @if ($insumo->codigo) <span class="text-xs text-slate-500">({{ $insumo->codigo }})</span> @endif
                                    @unless ($insumo->activo) <span class="text-xs text-red-600 dark:text-red-400">· inactivo</span> @endunless
                                </td>
                                <td class="py-2 text-right text-slate-600 dark:text-slate-300">$ {{ number_format($insumo->precio_unitario, 2, ',', '.') }}</td>
                                <td class="py-2 text-right text-slate-600 dark:text-slate-300">{{ $insumo->stock_actual }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-3 text-slate-500">Todavía no hay insumos cargados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- FILTRO DE MESES --}}
    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <form method="GET" action="{{ route('gastos.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[240px]">
                <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Meses a comparar</label>
                <div class="flex flex-wrap gap-2">
                    @forelse ($mesesDisponibles as $mes)
                        <label class="flex items-center gap-1.5 rounded-xl bg-slate-100 dark:bg-white/5 px-3 py-1.5 text-sm border border-slate-200 dark:border-white/5 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                            <input type="checkbox" name="meses[]" value="{{ $mes }}" {{ in_array($mes, $mesesSel) ? 'checked' : '' }} class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                            {{ \Carbon\Carbon::createFromFormat('Y-m', $mes)->translatedFormat('M Y') }}
                        </label>
                    @empty
                        <span class="text-sm text-slate-500">Todavía no hay consumo registrado.</span>
                    @endforelse
                </div>
            </div>
            <button class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">Comparar</button>
        </form>
    </div>

    {{-- SELECTOR DE TIPO DE GRAFICO --}}
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-4 shadow-lg">
        <div>
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Visualización</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Elegí el tipo de gráfico para ver la distribución del gasto.</p>
        </div>
        <div class="inline-flex rounded-lg bg-slate-200 dark:bg-white/10 p-1 ring-1 ring-slate-200 dark:ring-white/10">
            <button type="button" id="btn-torta" onclick="cambiarTipoGrafico('torta')"
                    class="rounded-md px-4 py-2 text-sm font-semibold transition bg-cy-500 text-white shadow-sm">🍩 Torta</button>
            <button type="button" id="btn-barra" onclick="cambiarTipoGrafico('barra')"
                    class="rounded-md px-4 py-2 text-sm font-semibold transition text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white">📊 Barras</button>
            <button type="button" id="btn-lineal" onclick="cambiarTipoGrafico('lineal')"
                    class="rounded-md px-4 py-2 text-sm font-semibold transition text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white">📈 Lineal</button>
        </div>
        <select id="tipo-grafico" class="hidden">
            <option value="torta">torta</option>
            <option value="barra">barra</option>
            <option value="lineal">lineal</option>
        </select>
    </div>

    {{-- RESUMEN --}}
    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <div class="text-sm text-slate-500 dark:text-slate-400">Gasto total del período</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">$ {{ number_format($gastoTotalGeneral, 2, ',', '.') }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <div class="text-sm text-slate-500 dark:text-slate-400">Meses comparados</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ count($mesesSel) }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <div class="text-sm text-slate-500 dark:text-slate-400">Material consumido</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format(array_sum(array_column($porMes, 'cantidad')), 0, ',', '.') }} unid.</div>
        </div>
    </div>

    {{-- GRAFICOS CHART.JS --}}
    <div id="grafico-chart" class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">🍩 Gasto por mes</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Distribución porcentual del gasto entre los meses comparados.</p>
            <div class="relative mt-3 h-64"><canvas id="chart-gasto-mes"></canvas></div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">🍩 Gasto por insumo</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Distribución porcentual del gasto entre los insumos.</p>
            <div class="relative mt-3 h-64"><canvas id="chart-gasto-insumo"></canvas></div>
        </div>
    </div>

    {{-- datos para Chart.js --}}
    <script id="datos-gastos" type="application/json">
        @json($dataGraficos)
    </script>

    {{-- GRAFICOS LINEALES (HTML puro) --}}
    <div id="grafico-lineal" style="display:none;">
        <div class="mt-5 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">📈 Gasto por mes (%)</h2>
            @if ($porMes)
                <div class="mt-4 space-y-3">
                    @foreach ($porMes as $mes => $datos)
                        @php($coloresMes = ['#22d3ee', '#06b6d4', '#2563eb', '#f472b6', '#f59e0b'])
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-600 dark:text-slate-300">{{ \Carbon\Carbon::createFromFormat('Y-m', $mes)->translatedFormat('F Y') }}</span>
                                <span class="text-slate-500">$ {{ number_format($datos['gasto'], 2, ',', '.') }} · {{ $datos['porcentaje'] }}%</span>
                            </div>
                            <div class="mt-1 w-full overflow-hidden" style="background-color: white/10; border-radius: 9999px; height: 12px;">
                                <div style="height: 100%; border-radius: 9999px; background-color: {{ $coloresMes[$loop->index % count($coloresMes)] }}; width: {{ $datos['porcentaje'] }}%;"></div>
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">{{ number_format($datos['cantidad'], 0, ',', '.') }} unidades de material</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-3 text-sm text-slate-500">No hay meses con consumo para comparar.</p>
            @endif
        </div>

        <div class="mt-5 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Gasto por insumo (%)</h2>
            @if ($porArticulo)
                <div class="mt-4 space-y-3">
                    @foreach ($porArticulo as $articulo)
                        @php($coloresInsumo = ['#22d3ee', '#16a34a', '#d97706', '#dc2626', '#7c3aed'])
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-600 dark:text-slate-300">{{ $articulo['nombre'] }}</span>
                                <span class="text-slate-500">{{ $articulo['porcentaje'] }}%</span>
                            </div>
                            <div class="mt-1 w-full overflow-hidden" style="background-color: white/10; border-radius: 9999px; height: 10px;">
                                <div style="height: 100%; border-radius: 9999px; background-color: {{ $coloresInsumo[$loop->index % count($coloresInsumo)] }}; width: {{ $articulo['porcentaje'] }}%;"></div>
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">{{ number_format($articulo['cantidad'], 0, ',', '.') }} unid. · $ {{ number_format($articulo['gasto'], 2, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-3 text-sm text-slate-500">Sin insumos consumidos en el período.</p>
            @endif
        </div>
    </div>

    {{-- COMPARATIVA TABLA (siempre visible) --}}
    <div class="mt-5 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-5 shadow-sm">
        <h2 class="font-display font-semibold text-slate-900 dark:text-white">Comparativa entre meses</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr><th class="py-2 text-left">Mes</th><th class="py-2 text-right">Gasto</th><th class="py-2 text-right">Material</th><th class="py-2 text-right">%</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($porMes as $mes => $datos)
                        <tr>
                            <td class="py-2 font-medium text-slate-600 dark:text-slate-300">{{ \Carbon\Carbon::createFromFormat('Y-m', $mes)->translatedFormat('M Y') }}</td>
                            <td class="py-2 text-right text-slate-600 dark:text-slate-300">$ {{ number_format($datos['gasto'], 2, ',', '.') }}</td>
                            <td class="py-2 text-right text-slate-600 dark:text-slate-300">{{ number_format($datos['cantidad'], 0, ',', '.') }}</td>
                            <td class="py-2 text-right text-slate-500">{{ $datos['porcentaje'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-slate-500">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
