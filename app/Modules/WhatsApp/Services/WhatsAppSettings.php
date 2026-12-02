<?php

namespace App\Modules\WhatsApp\Services;

use App\Modules\WhatsApp\Models\WhatsAppSetting;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class WhatsAppSettings
{
    public function current(): WhatsAppSetting
    {
        return Schema::hasTable('whatsapp_configuracion')
            ? (WhatsAppSetting::find(1) ?? new WhatsAppSetting(['activo' => false]))
            : new WhatsAppSetting(['activo' => false]);
    }

    public function assertEnabled(): WhatsAppSetting
    {
        // El módulo apagado no debe añadir dependencia de la BD al acceso público.
        if (! config('whatsapp.enabled')) {
            throw new InvalidArgumentException('WhatsApp está desactivado.');
        }
        $settings = $this->current();
        if (! $settings->activo) {
            throw new InvalidArgumentException('WhatsApp está desactivado.');
        }
        if (config('whatsapp.provider') !== 'click_to_chat' || config('whatsapp.cloud.enabled')
            || (app()->environment('production') && config('whatsapp.test_mode'))
            || config('whatsapp.timezone') !== 'America/Lima') {
            throw new InvalidArgumentException('La configuración técnica de WhatsApp está bloqueada.');
        }
        $phone = new WhatsAppPhoneNormalizer;
        if (config('whatsapp.test_mode')) {
            $phone->normalize(config('whatsapp.test_number'));
        } else {
            $business = $phone->normalize($settings->numero_comercial ?: config('whatsapp.business_number'));
            if (config('whatsapp.test_number') && $business === $phone->normalize(config('whatsapp.test_number'))) {
                throw new InvalidArgumentException('El número comercial no puede ser el número técnico de pruebas.');
            }
        }

        return $settings;
    }

    public function available(): bool
    {
        try {
            $this->assertEnabled();

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function hours(WhatsAppSetting $s): string
    {
        $days = [1 => 'lun', 2 => 'mar', 3 => 'mié', 4 => 'jue', 5 => 'vie', 6 => 'sáb', 7 => 'dom'];

        return implode(', ', array_map(fn ($day) => $days[$day], $s->dias_laborables ?? [])).' '.substr($s->hora_inicio, 0, 5).'–'.substr($s->hora_fin, 0, 5).' (hora de Perú)';
    }

    public function actionAvailable(string $type): bool
    {
        // Un único inventario por petición, incluso en tablas con muchas acciones.
        $request = request();
        if (! $request->attributes->has('whatsapp_actions')) {
            $enabled = $this->available();
            $request->attributes->set('whatsapp_actions', $enabled ? WhatsAppTemplate::where('activo', true)->pluck('codigo')->all() : []);
        }

        return in_array($type, $request->attributes->get('whatsapp_actions'), true);
    }

    public function isOpen(WhatsAppSetting $s): bool
    {
        $now = CarbonImmutable::now('America/Lima');

        return in_array($now->dayOfWeekIso, $s->dias_laborables ?? [], true)
            && $now->format('H:i:s') >= $s->hora_inicio && $now->format('H:i:s') < $s->hora_fin;
    }
}
