<?php

namespace App\Modules\Catalogo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\ListaEsperaSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Catalogo\Services\ListaEsperaService;
use App\Modules\Clientes\Models\Cliente;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ListaEsperaController extends Controller
{
    public function __construct(private ListaEsperaService $listaEspera)
    {
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'salida' => 'nullable|integer|min:1',
            'disponibles' => 'nullable|boolean',
        ]);

        $idSalida = $filtros['salida'] ?? null;
        $salida = $idSalida ? Salida::with('producto')->findOrFail($idSalida) : null;
        $avisos = $this->listaEspera->avisos();
        $entradas = ListaEsperaSalida::with(['cliente.persona', 'salida.producto', 'cotizacion'])
            ->when($salida, fn ($query) => $query->where('id_salida', $salida->id_salida))
            ->when($request->boolean('disponibles'), fn ($query) => $query->whereKey($avisos->all()))
            ->orderByRaw('(retirado_en IS NOT NULL OR id_cotizacion IS NOT NULL)')
            ->orderBy('id_espera')
            ->paginate(15)
            ->withQueryString();

        $cuposLibres = $salida?->disponibilidad->disponibles;
        $clientes = $salida && !$request->boolean('disponibles') && $cuposLibres < $salida->capacidad
            && $this->listaEspera->admiteInscripciones($salida)
            ? Cliente::with('persona')->where('activo', true)->get()->sortBy(fn ($cliente) => $cliente->persona->nombreCompleto())
            : collect();

        return view('salidas.lista-espera', compact('salida', 'entradas', 'avisos', 'clientes', 'cuposLibres'));
    }

    public function avisos()
    {
        return response()->json(['salidas' => $this->listaEspera->avisos()->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Salida $salida)
    {
        $datos = $request->validate([
            'id_cliente' => 'required|integer|exists:cliente,id_cliente',
            'pasajeros' => 'required|integer|between:1,32767',
        ]);

        try {
            $this->listaEspera->inscribir($salida->id_salida, $datos['id_cliente'], $datos['pasajeros'], $request->user()->id_usuario);

            return redirect()->route('lista-espera.index', ['salida' => $salida->id_salida])
                ->with('success', 'Grupo inscrito en la lista de espera.');
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function retirar(Request $request, ListaEsperaSalida $espera)
    {
        try {
            $this->listaEspera->retirar($espera, $request->user()->id_usuario);

            return back()->with('success', 'Solicitud retirada de la lista de espera.');
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function cotizar(Request $request, ListaEsperaSalida $espera)
    {
        try {
            $cotizacion = $this->listaEspera->cotizar($espera, $request->user()->id_usuario);

            return redirect()->route('cotizaciones.show', $cotizacion)
                ->with('success', "Cotización {$cotizacion->codigo} creada desde la lista de espera.");
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
