<?php

namespace App\Modules\Catalogo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\AvisoReprogramacion;
use App\Modules\Catalogo\Models\ReprogramacionSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Catalogo\Services\ReprogramacionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReprogramacionController extends Controller
{
    public function __construct(private ReprogramacionService $reprogramaciones)
    {
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'salida' => 'nullable|integer|min:1',
            'pendientes' => 'nullable|boolean',
        ]);

        $salida = isset($filtros['salida']) ? Salida::with('producto')->findOrFail($filtros['salida']) : null;
        $soloPendientes = $request->boolean('pendientes');
        $cambios = ReprogramacionSalida::with('salida.producto')
            ->withCount(['avisos', 'avisos as confirmados_count' => fn ($avisos) => $avisos->whereNotNull('confirmado_en')])
            ->when($salida, fn ($query) => $query->where('id_salida', $salida->id_salida))
            ->when($soloPendientes, fn ($query) => $query->enSeguimiento()->whereHas('avisos', fn ($avisos) => $avisos->pendiente()))
            ->latest('id_reprogramacion')
            ->paginate(15)
            ->withQueryString();

        return view('salidas.reprogramaciones.index', compact('salida', 'cambios', 'soloPendientes'));
    }

    public function show(ReprogramacionSalida $reprogramacion)
    {
        $reprogramacion->load('salida.producto');
        $enSeguimiento = ReprogramacionSalida::whereKey($reprogramacion->id_reprogramacion)->enSeguimiento()->exists();
        $avisos = $reprogramacion->avisos()
            ->with(['reserva.cotizacion.cliente.persona', 'usuarioConfirmacion'])
            ->orderBy('id_aviso')
            ->paginate(15);
        $activos = $enSeguimiento
            ? $reprogramacion->avisos()->whereKey($avisos->modelKeys())->reservaActiva()->pluck('id_aviso')
            : collect();
        $mensajes = $avisos->filter(fn ($aviso) => $activos->contains($aviso->id_aviso))
            ->mapWithKeys(fn ($aviso) => [$aviso->id_aviso => $this->reprogramaciones->prepararMensaje($reprogramacion, $aviso->reserva)]);

        return view('salidas.reprogramaciones.show', compact('reprogramacion', 'enSeguimiento', 'avisos', 'mensajes'));
    }

    public function avisos()
    {
        return response()->json(['pendientes' => $this->reprogramaciones->pendientes()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function confirmar(Request $request, AvisoReprogramacion $aviso)
    {
        $request->validate(['confirmado' => 'required|boolean']);
        $confirmado = $request->boolean('confirmado');

        try {
            $this->reprogramaciones->cambiarConfirmacion($aviso, $confirmado, $request->user()->id_usuario);

            return redirect()->route('reprogramaciones.show', $aviso->id_reprogramacion)
                ->with('success', $confirmado ? 'Confirmación registrada.' : 'Reserva marcada como pendiente.');
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('reprogramaciones.show', $aviso->id_reprogramacion)
                ->with('error', $exception->getMessage());
        }
    }
}
