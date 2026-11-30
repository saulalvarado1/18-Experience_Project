<?php

namespace App\Modules\WhatsApp\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WhatsApp\Models\WhatsAppActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WhatsAppHistoryController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('whatsapp-history');
        $data = $request->validate(['desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde', 'tipo' => 'nullable|string|max:50', 'responsable' => 'nullable|integer|min:1']);
        $query = WhatsAppActivityLog::with('usuario');
        if (! $request->user()->tieneRol('GERENTE')) {
            $query->where('id_usuario', $request->user()->id_usuario);
        }
        if (! empty($data['desde'])) {
            $query->where('fecha_hora', '>=', $data['desde'].' 00:00:00');
        }
        if (! empty($data['hasta'])) {
            $query->where('fecha_hora', '<=', $data['hasta'].' 23:59:59');
        }
        if (! empty($data['tipo'])) {
            $query->where('tipo', $data['tipo']);
        }
        if (! empty($data['responsable'])) {
            $query->where('id_usuario', $data['responsable']);
        }
        $logs = $query->orderByDesc('id_actividad')->paginate(30)->withQueryString();

        return response()->view('whatsapp.history', compact('logs'))->header('Cache-Control', 'private, no-store');
    }
}
