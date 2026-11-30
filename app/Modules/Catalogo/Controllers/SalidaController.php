<?php

namespace App\Modules\Catalogo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Catalogo\Services\SalidaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalidaController extends Controller
{
    protected SalidaService $salidaService;

    public function __construct(SalidaService $salidaService)
    {
        $this->salidaService = $salidaService;
    }

    public function index(Request $request)
    {
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');
        $idProducto = $request->query('id_producto');
        $estado = $request->query('estado', 'TODOS');

        $salidas = $this->salidaService->listarSalidas($desde, $hasta, $idProducto, $estado);
        $productos = ProductoTuristico::where('activo', 1)->orderBy('nombre')->get();

        return view('salidas.index', compact('salidas', 'productos', 'desde', 'hasta', 'idProducto', 'estado'));
    }

    public function store(Request $request)
    {
        try {
            $this->salidaService->programarSalida($request->all(), Auth::id());
            return redirect()->route('salidas.index')->with('success', 'Salida programada correctamente.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Error al programar salida: ' . $e->getMessage());
        }
    }

    public function editar(Request $request, int $id)
    {
        try {
            $this->salidaService->editarSalida($id, $request->only(['fecha', 'hora', 'observacion']), Auth::id());

            return redirect()->route('salidas.index')->with('success', 'Salida actualizada y registrada en auditoría.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cambiarCapacidad(Request $request, int $id)
    {
        $datos = $request->validate([
            'nueva_capacidad' => 'required|integer|between:1,32767',
            'motivo' => 'required|string|max:500',
        ]);

        try {
            $this->salidaService->cambiarCapacidad($id, (int) $datos['nueva_capacidad'], $datos['motivo'], Auth::id());

            return redirect()->route('salidas.index')->with('success', 'Capacidad de salida actualizada y auditada.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error al cambiar capacidad: ' . $e->getMessage());
        }
    }

    public function cancelar(Request $request, int $id)
    {
        $datos = $request->validate(['motivo' => 'required|string|max:500']);

        try {
            $this->salidaService->cancelarSalida($id, $datos['motivo'], Auth::id());

            return redirect()->route('salidas.index')->with('success', 'Salida cancelada y cupos liberados.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error al cancelar salida: ' . $e->getMessage());
        }
    }
}
