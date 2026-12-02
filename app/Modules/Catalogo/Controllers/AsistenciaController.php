<?php

namespace App\Modules\Catalogo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Catalogo\Services\AsistenciaService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AsistenciaController extends Controller
{
    public function __construct(private AsistenciaService $asistencia)
    {
    }

    public function show(Salida $salida)
    {
        $salida->load('producto');

        return view('salidas.asistencia', ['salida' => $salida] + $this->asistencia->consultar($salida));
    }

    public function marcar(Request $request, Salida $salida, int $detalle, int $persona)
    {
        $datos = $request->validate(['estado' => 'required|in:PRESENTE,AUSENTE,PENDIENTE']);
        $respuesta = redirect()->route('asistencia.show', $salida)->withFragment("pasajero-{$detalle}-{$persona}");

        try {
            $this->asistencia->marcar($salida, $detalle, $persona, $datos['estado'], $request->user()->id_usuario);

            return $respuesta->with('success', 'Asistencia actualizada.');
        } catch (InvalidArgumentException $exception) {
            return $respuesta->with('error', $exception->getMessage());
        }
    }

    public function cerrar(Request $request, Salida $salida)
    {
        try {
            $this->asistencia->cerrar($salida, $request->user()->id_usuario);

            return redirect()->route('asistencia.show', $salida)->with('success', 'Abordaje cerrado. El resumen quedó guardado.');
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('asistencia.show', $salida)->with('error', $exception->getMessage());
        }
    }
}
