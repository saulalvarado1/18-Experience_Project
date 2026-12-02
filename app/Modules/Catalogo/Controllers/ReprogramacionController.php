<?php

namespace App\Modules\Catalogo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Models\AvisoReprogramacion;
use App\Modules\Catalogo\Models\ReprogramacionSalida;
use App\Modules\Catalogo\Models\Salida;
use App\Modules\Catalogo\Services\ReprogramacionService;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReprogramacionController extends Controller
{
    public function __construct(private ReprogramacionService $reprogramaciones) {}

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

    public function show(Request $request, ReprogramacionSalida $reprogramacion, WhatsAppService $whatsapp)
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
            ->mapWithKeys(function ($aviso) use ($reprogramacion, $request, $whatsapp) {
                $message = $this->reprogramaciones->prepararMensaje($reprogramacion, $aviso->reserva);
                try {
                    $preview = $whatsapp->prepareOperational($request->user(), $aviso->reserva, $message['texto']);
                    $message = ['texto' => $preview['message'], 'whatsapp' => $preview,
                        'fingerprint' => $this->fingerprint($aviso, $preview, $request)];
                } catch (InvalidArgumentException) {
                    $message = ['texto' => config('whatsapp.test_mode') ? 'Aviso ficticio de reprogramación.' : $message['texto'], 'whatsapp' => null];
                }

                return [$aviso->id_aviso => $message];
            });

        return response()->view('salidas.reprogramaciones.show', compact('reprogramacion', 'enSeguimiento', 'avisos', 'mensajes'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function whatsapp(Request $request, AvisoReprogramacion $aviso, WhatsAppService $whatsapp, WhatsAppAudit $audit)
    {
        $data = $request->validate(['accion' => 'required|in:abrir,copiar,conversacion', 'fingerprint' => 'required|string|size:64', 'mensaje' => 'required|string|max:4000']);
        abort_unless(AvisoReprogramacion::whereKey($aviso->id_aviso)->reservaActiva()
            ->whereHas('reprogramacion', fn ($query) => $query->enSeguimiento())->exists(), 422);
        try {
            $default = $this->reprogramaciones->prepararMensaje($aviso->reprogramacion, $aviso->reserva);
            $baseline = $whatsapp->prepareOperational($request->user(), $aviso->reserva, $default['texto']);
            abort_unless(hash_equals($this->fingerprint($aviso, $baseline, $request), $data['fingerprint']), 409);
            $preview = $whatsapp->prepareOperational($request->user(), $aviso->reserva, $data['mensaje']);
            $audit->record($request->user(), $data['accion'] === 'copiar' ? 'COPIADO' : 'REDIRECCION_SOLICITADA', 'reprogramacion', 'aviso_reprogramacion', $aviso->id_aviso, $preview['phone']);
            if ($data['accion'] === 'copiar') {
                return response()->json(['registrado' => true]);
            }

            return redirect()->away($data['accion'] === 'conversacion' ? $preview['conversation_url'] : $preview['url'])
                ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
        } catch (InvalidArgumentException $exception) {
            $audit->record($request->user(), 'FALLO_GENERACION', 'reprogramacion', 'aviso_reprogramacion', $aviso->id_aviso);
            abort(422, $exception->getMessage());
        }
    }

    private function fingerprint(AvisoReprogramacion $aviso, array $preview, Request $request): string
    {
        return hash_hmac('sha256', implode('|', [$preview['fingerprint'], $aviso->id_aviso,
            $aviso->reprogramacion->horario_nuevo->toIso8601String(), $request->user()->id_usuario]), (string) config('app.key'));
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
