<?php

namespace Database\Seeders;

use App\Modules\WhatsApp\Models\WhatsAppSetting;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppDefaults;
use Illuminate\Database\Seeder;

class WhatsAppSeeder extends Seeder
{
    public function run(): void
    {
        WhatsAppSetting::firstOrCreate(['id_configuracion' => 1]);
        foreach (WhatsAppDefaults::templates() as $code => [$name, $content]) {
            WhatsAppTemplate::firstOrCreate(['codigo' => $code], ['nombre' => $name, 'contenido' => $content]);
        }
    }
}
