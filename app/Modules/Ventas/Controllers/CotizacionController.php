<?php

namespace App\Modules\Ventas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Ventas\Models\Cotizacion;
use App\Modules\Ventas\Services\CotizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class CotizacionController extends Controller
{
    protected CotizacionService $cotizacionService;

    public function __construct(CotizacionService $cotizacionService)
    {
        $this->cotizacionService = $cotizacionService;
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d' . ($request->filled('desde') ? '|after_or_equal:desde' : ''),
        ]) + [
            'estado' => $request->query('estado', 'TODOS'),
            'termino' => $request->query('termino'),
        ];

        $cotizaciones = $this->cotizacionService->listar($filtros);
        return view('cotizaciones.index', compact('cotizaciones', 'filtros'));
    }

    public function create(Request $request)
    {
        $clientes = Cliente::with('persona')->where('activo', 1)->get();
        $productos = ProductoTuristico::where('activo', 1)->with('salidas', fn ($q) => $q->paraCotizar())->get();

        $itemsIniciales = old('items', []);
        if (empty($itemsIniciales) && $request->filled('tour_id')) {
            $itemsIniciales = [
                ['id_producto' => (int) $request->input('tour_id'), 'cantidad_pasajeros' => 1]
            ];
        }

        return view('cotizaciones.create', compact('clientes', 'productos', 'itemsIniciales'));
    }

    /**
     * CU15 – Editar cotización (solo VIGENTE).
     */
    public function edit(int $id)
    {
        $cotizacion = Cotizacion::with(['cliente.persona', 'detalles'])->findOrFail($id);
        if ($cotizacion->estado !== 'VIGENTE') {
            return redirect()->route('cotizaciones.index')->with('error', 'Solo se pueden editar cotizaciones VIGENTES.');
        }

        $clientes = collect();
        $productos = ProductoTuristico::where('activo', 1)->with('salidas', fn ($q) => $q->paraCotizar())->get();

        $itemsIniciales = $cotizacion->detalles->map(fn ($d) => [
            'id_producto' => $d->id_producto,
            'id_salida' => $d->id_salida,
            'cantidad_pasajeros' => $d->cantidad_pasajeros,
            'precio_unitario' => (float) $d->precio_unitario,
            'monto_adicional' => (float) $d->monto_adicional,
            'observacion' => $d->observacion,
        ])->values()->all();

        return view('cotizaciones.create', compact('cotizacion', 'clientes', 'productos', 'itemsIniciales'));
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'vigencia_hasta' => 'nullable|date',
            'observacion' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.id_producto' => 'required|integer|exists:producto_turistico,id_producto',
            'items.*.id_salida' => 'nullable|integer|exists:salida,id_salida',
            'items.*.cantidad_pasajeros' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'nullable|numeric|min:0',
            'items.*.monto_adicional' => 'nullable|numeric|min:0',
            'items.*.observacion' => 'nullable|string|max:255',
        ]);

        try {
            $cotizacion = $this->cotizacionService->editar(
                $id,
                ['vigencia_hasta' => $validated['vigencia_hasta'] ?? null, 'observacion' => $validated['observacion'] ?? null],
                array_values($validated['items']),
                Auth::id()
            );

            return redirect()->route('cotizaciones.index')
                ->with('success', "Cotización {$cotizacion->codigo} actualizada. Nuevo total: S/ {$cotizacion->total}.");
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cliente' => 'required|integer|exists:cliente,id_cliente',
            'vigencia_hasta' => 'nullable|date',
            'observacion' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.id_producto' => 'required|integer|exists:producto_turistico,id_producto',
            'items.*.id_salida' => 'nullable|integer|exists:salida,id_salida',
            'items.*.cantidad_pasajeros' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'nullable|numeric|min:0',
            'items.*.monto_adicional' => 'nullable|numeric|min:0',
            'items.*.observacion' => 'nullable|string|max:255',
        ]);

        try {
            $cotizacion = $this->cotizacionService->crear(
                [
                    'id_cliente' => $validated['id_cliente'],
                    'vigencia_hasta' => $validated['vigencia_hasta'] ?? null,
                    'observacion' => $validated['observacion'] ?? null,
                ],
                $validated['items'],
                Auth::id()
            );

            return redirect()->route('cotizaciones.index')
                ->with('success', "Cotización {$cotizacion->codigo} creada exitosamente por S/ {$cotizacion->total}.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, int $id)
    {
        $cotizacion = $this->cotizacionService->obtenerPorId((int) $id);
        if ($request->expectsJson()) {
            return response()->json($cotizacion);
        }

        return view('cotizaciones.show', compact('cotizacion'));
    }

    public function cambiarEstado($id, Request $request)
    {
        $request->validate([
            'estado' => 'required|in:VIGENTE,ACEPTADA,NO_ACEPTADA,CANCELADA',
            'motivo' => 'nullable|string|max:500',
        ]);

        try {
            $cotizacion = $this->cotizacionService->cambiarEstado(
                (int) $id,
                $request->input('estado'),
                Auth::id(),
                $request->input('motivo')
            );

            return redirect()->route('cotizaciones.index')
                ->with('success', "La cotización {$cotizacion->codigo} cambió a estado {$cotizacion->estado}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pdf($id)
    {
        $cotizacion = $this->cotizacionService->obtenerPorId((int) $id);

        $usuario = Auth::user();
        $esCliente = $usuario?->tieneRol('CLIENTE');
        if ($esCliente) {
            $cliente = $usuario->cliente;
            if (!$cliente || (int) $cotizacion->id_cliente !== (int) $cliente->id_cliente) {
                abort(403, 'No tiene permisos suficientes para acceder a esta cotización.');
            }
        }

        try {
            $pdf = $this->cotizacionService->generarPdf((int) $id);

            return $pdf->download("Cotizacion_{$cotizacion->codigo}.pdf");
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route($esCliente ? 'portal.cotizaciones' : 'cotizaciones.index')
                ->with('error', 'No se pudo generar el PDF.');
        }
    }
}
