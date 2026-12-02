<?php

namespace App\Modules\WhatsApp\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ventas\Services\ReservaVoucherService;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppContext;
use App\Modules\WhatsApp\Services\WhatsAppService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class WhatsAppActionController extends Controller
{
    public function publicPreview(Request $request, WhatsAppService $service, WhatsAppAudit $audit)
    {
        return $this->preview($request, $service, $audit, 'atencion');
    }

    public function publicAction(Request $request, WhatsAppService $service, WhatsAppAudit $audit)
    {
        return $this->action($request, $service, $audit, 'atencion');
    }

    public function balance(Request $request)
    {
        $data = $request->validate(['id_cotizacion' => 'required|integer|min:1', 'tipo' => 'required|in:pago_pendiente,regularizacion']);

        return redirect()->route('whatsapp.preview', [$data['tipo'], 'cotizacion', $data['id_cotizacion']]);
    }

    public function document(Request $request, int $id, WhatsAppContext $context, ReservaVoucherService $pdf)
    {
        abort_if(config('whatsapp.test_mode'), 403, 'No se descargan documentos reales en modo de pruebas.');
        $type = $request->user()->tieneRol('CLIENTE') ? 'voucher_cliente' : 'voucher';
        try {
            $reserva = $context->resolve($request->user(), $type, 'reserva', $id);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return $pdf->download($reserva)->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, WhatsAppService $service, WhatsAppAudit $audit, string $type, ?string $entity = null, ?int $id = null)
    {
        try {
            $preview = $service->prepare($request->user(), $type, $entity, $id);
            $audit->record($request->user(), 'GENERADO', $type, $entity, $id, $preview['phone']);

            return response()->view('whatsapp.preview', compact('preview'))->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
        } catch (InvalidArgumentException $e) {
            $audit->record($request->user(), 'FALLO_GENERACION', $type, $entity, $id);
            abort(422, $e->getMessage());
        }
    }

    public function action(Request $request, WhatsAppService $service, WhatsAppAudit $audit, string $type, ?string $entity = null, ?int $id = null)
    {
        $data = $request->validate(['accion' => 'required|in:copiar,abrir,conversacion', 'fingerprint' => 'required|string|size:64']);
        try {
            // Revalida permisos, estado y configuración en cada acción, sin confiar en el navegador.
            $preview = $service->prepare($request->user(), $type, $entity, $id);
            abort_unless(hash_equals($preview['fingerprint'], $data['fingerprint']), 409, 'Los datos cambiaron; vuelva a generar la vista previa.');
            $audit->record($request->user(), $data['accion'] === 'copiar' ? 'COPIADO' : 'REDIRECCION_SOLICITADA', $type, $entity, $id, $preview['phone']);
            if ($data['accion'] === 'copiar') {
                return response()->json(['registrado' => true]);
            }

            $url = $data['accion'] === 'conversacion' ? $preview['conversation_url'] : $preview['url'];

            return redirect()->away($url)->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
        } catch (InvalidArgumentException $e) {
            $audit->record($request->user(), 'FALLO_GENERACION', $type, $entity, $id);
            abort(422, $e->getMessage());
        }
    }
}
