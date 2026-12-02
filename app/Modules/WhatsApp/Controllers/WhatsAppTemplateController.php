<?php

namespace App\Modules\WhatsApp\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WhatsApp\Models\WhatsAppTemplate;
use App\Modules\WhatsApp\Services\WhatsAppAudit;
use App\Modules\WhatsApp\Services\WhatsAppDefaults;
use App\Modules\WhatsApp\Services\WhatsAppTemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class WhatsAppTemplateController extends Controller
{
    public function update(Request $request, string $code, WhatsAppTemplateRenderer $renderer, WhatsAppAudit $audit)
    {
        Gate::authorize('whatsapp-admin');
        $template = WhatsAppTemplate::where('codigo', $code)->firstOrFail();
        $data = $request->validate(['contenido' => 'required|string|max:4000', 'activo' => 'required|boolean']);
        try {
            $renderer->validate($data['contenido']);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['contenido' => $e->getMessage()]);
        }
        DB::transaction(function () use ($data, $template, $audit, $request) {
            $template->update($data + ['actualizado_en' => now()]);
            $audit->record($request->user(), 'PLANTILLA_ACTUALIZADA', $template->codigo);
        });

        return back()->with('success', 'Plantilla actualizada.');
    }

    public function restore(Request $request, string $code, WhatsAppAudit $audit)
    {
        Gate::authorize('whatsapp-admin');
        abort_unless(isset(WhatsAppDefaults::templates()[$code]), 404);
        DB::transaction(function () use ($code, $request, $audit) {
            WhatsAppTemplate::where('codigo', $code)->firstOrFail()->update(['contenido' => WhatsAppDefaults::templates()[$code][1], 'activo' => true, 'actualizado_en' => now()]);
            $audit->record($request->user(), 'PLANTILLA_RESTAURADA', $code);
        });

        return back()->with('success', 'Plantilla predeterminada restaurada.');
    }
}
