<?php

namespace App\Modules\Finanzas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finanzas\Gateways\GatewayException;
use App\Modules\Finanzas\Models\MetodoPago;
use App\Modules\Finanzas\Models\Pago;
use App\Modules\Finanzas\Services\PagoOnlineService;
use App\Modules\Finanzas\Services\PagoService;
use App\Modules\Ventas\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Exception;
use InvalidArgumentException;

class PagoController extends Controller
{
    protected PagoService $pagoService;
    protected PagoOnlineService $pagoOnlineService;

    public function __construct(PagoService $pagoService, PagoOnlineService $pagoOnlineService)
    {
        $this->pagoService = $pagoService;
        $this->pagoOnlineService = $pagoOnlineService;
    }

    public function index(Request $request)
    {
        $filtros = [
            'estado' => $request->query('estado', 'TODOS'),
            'id_cotizacion' => $request->query('id_cotizacion'),
            'fecha_desde' => $request->query('fecha_desde'),
            'fecha_hasta' => $request->query('fecha_hasta'),
        ];

        $pagos = $this->pagoService->listar($filtros);
        // PASARELA_ONLINE solo lo registra la pasarela (checkout/webhook), nunca a mano.
        $metodos = MetodoPago::where('activo', true)
            ->where('nombre', '!=', config('services.pasarela.metodo_pago'))
            ->get();
        $puedeRegistrar = in_array(Auth::user()->rol?->nombre, ['GERENTE', 'COUNTER'], true);
        $seleccion = (int) $request->query('registrar', 0);
        $cotizaciones = collect();

        if ($puedeRegistrar) {
            $cotizacionesPagables = Cotizacion::with('cliente.persona')
                ->where(fn ($q) => $q->where('estado', 'ACEPTADA')
                    ->orWhereHas('reserva', fn ($q) => $q->where('estado', 'CONFIRMADA')))
                ->withSum(['pagos as validado' => fn ($q) => $q->where('estado', 'VALIDADO')],
                    DB::raw('monto_base - monto_base_devuelto'))
                ->withSum(['pagos as comprometido' => fn ($q) => $q->whereIn('estado', ['VALIDADO', 'PENDIENTE_VALIDACION'])],
                    DB::raw('monto_base - monto_base_devuelto'));

            $cotizaciones = (clone $cotizacionesPagables)->latest('id_cotizacion')->limit(50)->get();
            if ($seleccion && !$cotizaciones->contains('id_cotizacion', $seleccion)) {
                $cotizacion = $cotizacionesPagables->find($seleccion);
                if ($cotizacion) {
                    $cotizaciones->prepend($cotizacion);
                }
            }
        }

        $abrirRegistro = $puedeRegistrar && ($seleccion || $request->old('id_cotizacion'));

        return view('pagos.index', compact(
            'pagos', 'metodos', 'cotizaciones', 'filtros', 'puedeRegistrar', 'seleccion', 'abrirRegistro'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cotizacion' => 'required|integer|exists:cotizacion,id_cotizacion',
            'id_metodo_pago' => [
                'required',
                'integer',
                Rule::exists('metodo_pago', 'id_metodo_pago')
                    ->where('activo', true)
                    ->whereNot('nombre', config('services.pasarela.metodo_pago')),
            ],
            'monto_base' => 'required|numeric|min:0.01',
            'numero_operacion' => 'nullable|string|max:100',
            'comprobante' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'observacion' => 'nullable|string|max:500',
        ]);

        try {
            $comprobanteFile = $request->file('comprobante');
            $pago = $this->pagoService->registrar($validated, $comprobanteFile, Auth::id());

            return redirect()->route('pagos.index')
                ->with('success', "Pago registrado. Monto base: {$pago->moneda} {$pago->monto_base}. Total: {$pago->moneda} {$pago->monto_total_pagado}.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function validar($id, Request $request)
    {
        $rol = Auth::user()->rol->nombre ?? '';
        if (!in_array($rol, ['GERENTE', 'CONTABILIDAD'], true)) {
            abort(403, 'Solo Contabilidad y Gerencia pueden validar pagos.');
        }

        try {
            $this->pagoService->validar((int) $id, Auth::id(), $request->input('observacion'));
            return redirect()->route('pagos.index')->with('success', "Pago ID #{$id} validado correctamente.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rechazar($id, Request $request)
    {
        $rol = Auth::user()->rol->nombre ?? '';
        if (!in_array($rol, ['GERENTE', 'CONTABILIDAD'], true)) {
            abort(403, 'Solo Contabilidad y Gerencia pueden rechazar pagos.');
        }

        $request->validate([
            'motivo' => 'required|string|min:3|max:500',
        ]);

        try {
            $this->pagoService->rechazar((int) $id, $request->input('motivo'), Auth::id());
            return redirect()->route('pagos.index')->with('warning', "Pago ID #{$id} ha sido rechazado.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Devolución total o parcial de un pago online a través de la pasarela (GERENTE / CONTABILIDAD).
     */
    public function devolver($id, Request $request)
    {
        $validated = $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'motivo' => 'required|string|min:3|max:500',
        ]);

        try {
            $devolucion = $this->pagoOnlineService->devolver(
                (int) $id,
                (float) $validated['monto'],
                $validated['motivo'],
                Auth::id()
            );

            return redirect()->route('pagos.index')->with('success',
                'Devolución de S/ ' . number_format((float) $devolucion->monto, 2)
                . " registrada en la pasarela (operación {$devolucion->numero_operacion}). "
                . 'El cliente la verá en su estado de cuenta según los plazos de su banco.');
        } catch (GatewayException $e) {
            return back()->with('error', 'La pasarela no respondió; no se realizó ninguna devolución. Inténtalo más tarde.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function comprobante($id)
    {
        $pago = Pago::findOrFail($id);
        $comprobante = DB::table('pago_comprobante')->where('id_pago', $pago->id_pago)
            ->selectRaw("mime, encode(contenido, 'base64') as contenido")->first();

        if ($comprobante) {
            return response(base64_decode($comprobante->contenido), 200, [
                'Content-Type' => $comprobante->mime,
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $disk = Storage::disk('local')->exists($pago->ruta_comprobante ?? '') ? 'local' : 'public';
        if (!$pago->ruta_comprobante || !Storage::disk($disk)->exists($pago->ruta_comprobante)) {
            abort(404, 'Comprobante no encontrado.');
        }

        return Storage::disk($disk)->response($pago->ruta_comprobante);
    }
}
