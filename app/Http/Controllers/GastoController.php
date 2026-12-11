<?php

namespace App\Http\Controllers;

use App\Models\ArticuloInventario;
use App\Models\ConsumibleTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Panel de CONTROL DE GASTO por mes (insumos consumidos). Gráficos % + comparación. */
class GastoController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        Gate::authorize('viewAny', ConsumibleTicket::class);

        $formatoMes = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', consumido_at)"
            : "to_char(consumido_at, 'YYYY-MM')";

        $mesesDisponibles = ConsumibleTicket::porRol($usuario)
            ->select(DB::raw("$formatoMes as mes"))
            ->groupBy(DB::raw($formatoMes))
            ->orderByDesc('mes')
            ->pluck('mes')
            ->all();

        $mesesSel = $request->input('meses', []);
        if (! is_array($mesesSel) || empty($mesesSel)) {
            $mesesSel = array_slice($mesesDisponibles, 0, 3);
        }
        $mesesSel = array_values(array_intersect($mesesSel, $mesesDisponibles));

        $consumibles = ConsumibleTicket::porRol($usuario)
            ->with('articulo')
            ->when(! empty($mesesSel), function ($q) use ($mesesSel, $formatoMes) {
                $q->whereIn(DB::raw($formatoMes), $mesesSel);
            })
            ->get();

        $porMes = [];
        foreach ($mesesSel as $mes) {
            $filas = $consumibles->filter(fn ($c) => $c->consumido_at->format('Y-m') === $mes);
            $porMes[$mes] = [
                'gasto' => $filas->sum(fn ($c) => $c->gasto),
                'cantidad' => $filas->sum('cantidad_utilizada'),
                'registros' => $filas->count(),
            ];
        }

        $gastoTotalGeneral = $porMes ? array_sum(array_column($porMes, 'gasto')) : 0;

        foreach ($porMes as $mes => $datos) {
            $porMes[$mes]['porcentaje'] = $gastoTotalGeneral > 0
                ? round($datos['gasto'] / $gastoTotalGeneral * 100, 1)
                : 0;
        }

        $porArticulo = [];
        foreach ($consumibles as $c) {
            $id = $c->articulo_id;
            if (! isset($porArticulo[$id])) {
                $porArticulo[$id] = [
                    'nombre' => $c->articulo?->nombre_articulo ?? '—',
                    'cantidad' => 0,
                    'gasto' => 0,
                ];
            }
            $porArticulo[$id]['cantidad'] += $c->cantidad_utilizada;
            $porArticulo[$id]['gasto'] += $c->gasto;
        }
        foreach ($porArticulo as $id => $datos) {
            $porArticulo[$id]['porcentaje'] = $gastoTotalGeneral > 0
                ? round($datos['gasto'] / $gastoTotalGeneral * 100, 1)
                : 0;
        }
        usort($porArticulo, fn ($a, $b) => $b['gasto'] <=> $a['gasto']);

        $articulos = ArticuloInventario::where('activo', true)->orderBy('nombre_articulo')->get();
        $insumos = ArticuloInventario::orderBy('nombre_articulo')->get();

        $dataGraficos = [
            'meses' => [
                'etiquetas' => array_map(
                    fn ($mes) => \Carbon\Carbon::createFromFormat('Y-m', $mes)->translatedFormat('M Y'),
                    array_keys($porMes)
                ),
                'valores' => array_values(array_column($porMes, 'gasto')),
            ],
            'insumos' => [
                'etiquetas' => array_column($porArticulo, 'nombre'),
                'valores' => array_column($porArticulo, 'gasto'),
            ],
        ];

        return view('gastos.index', compact(
            'mesesDisponibles', 'mesesSel', 'porMes', 'gastoTotalGeneral',
            'porArticulo', 'articulos', 'insumos', 'dataGraficos'
        ));
    }

    /** Alta de insumos con precio (admin y supervisor). */
    public function storeArticulo(Request $request)
    {
        Gate::authorize('createArticulo', ArticuloInventario::class);

        $datos = $request->validate([
            'nombre_articulo' => ['required', 'string', 'max:150'],
            'codigo' => ['nullable', 'string', 'max:50', 'unique:articulos_inventario,codigo'],
            'precio_unitario' => ['required', 'numeric', 'min:0'],
            'stock_actual' => ['nullable', 'integer', 'min:0'],
            'stock_minimo' => ['nullable', 'integer', 'min:0'],
        ], [
            'nombre_articulo.required' => 'Ingresá el nombre del insumo.',
            'codigo.unique' => 'Ese código ya está en uso.',
            'precio_unitario.required' => 'Ingresá el precio unitario.',
            'precio_unitario.numeric' => 'El precio debe ser un número.',
            'precio_unitario.min' => 'El precio no puede ser negativo.',
            'stock_actual.min' => 'El stock no puede ser negativo.',
            'stock_minimo.min' => 'El stock mínimo no puede ser negativo.',
        ]);

        ArticuloInventario::create([
            'nombre_articulo' => $datos['nombre_articulo'],
            'codigo' => $datos['codigo'] !== '' ? $datos['codigo'] : null,
            'precio_unitario' => $datos['precio_unitario'],
            'stock_actual' => $datos['stock_actual'] ?? 0,
            'stock_minimo' => $datos['stock_minimo'] ?? 0,
            'activo' => true,
        ]);

        return back()->with('exito', "Insumo {$datos['nombre_articulo']} cargado al inventario.");
    }
}
