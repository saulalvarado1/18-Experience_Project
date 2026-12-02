<?php

namespace App\Modules\WhatsApp\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WhatsApp\Models\WhatsAppSetting;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppPhoneNormalizer;
use App\Modules\WhatsApp\Services\WhatsAppSettings;
use App\Modules\WhatsApp\Services\WhatsAppText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WhatsAppSettingsController extends Controller
{
    public function index(WhatsAppSettings $service)
    {
        Gate::authorize('whatsapp-admin');
        $settings = $service->current();
        $templates = WhatsAppTemplate::orderBy('id_plantilla')->get();
        $available = $service->available();

        return response()->view('whatsapp.settings', compact('settings', 'templates', 'available'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, WhatsAppAudit $audit)
    {
        Gate::authorize('whatsapp-admin');
        $data = $request->validate([
            'activo' => 'required|boolean', 'numero_comercial' => 'nullable|string|max:40',
            'nombre_empresa' => 'required|string|max:100', 'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio',
            'dias_laborables' => 'required|array|min:1|max:7', 'dias_laborables.*' => 'required|integer|between:1,7|distinct',
            'fuera_horario' => 'required|string|max:500',
            'test_mode' => 'prohibited', 'test_number' => 'prohibited', 'provider' => 'prohibited', 'access_token' => 'prohibited', 'cloud' => 'prohibited',
        ]);
        try {
            WhatsAppText::validate($data['nombre_empresa']);
            WhatsAppText::validate($data['fuera_horario']);
            if (preg_match('/[{}<>]|https?:\/\//i', $data['nombre_empresa'].' '.$data['fuera_horario'])) {
                throw new InvalidArgumentException('Use texto simple sin código, variables ni enlaces.');
            }
            $data['numero_comercial'] = empty($data['numero_comercial']) ? null : (new WhatsAppPhoneNormalizer)->normalize($data['numero_comercial']);
            if ($data['numero_comercial'] && config('whatsapp.test_number')
                && $data['numero_comercial'] === (new WhatsAppPhoneNormalizer)->normalize(config('whatsapp.test_number'))) {
                throw new InvalidArgumentException('El número técnico de pruebas se configura únicamente en el entorno.');
            }
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['configuracion' => $e->getMessage()]);
        }
        $data['dias_laborables'] = array_map('intval', $data['dias_laborables']);
        DB::transaction(function () use ($data, $audit, $request) {
            WhatsAppSetting::updateOrCreate(['id_configuracion' => 1], $data + ['actualizado_en' => now()]);
            $audit->record($request->user(), 'CONFIGURACION_ACTUALIZADA', 'configuracion');
        });

        return back()->with('success', 'Configuración de WhatsApp actualizada.');
    }
}
