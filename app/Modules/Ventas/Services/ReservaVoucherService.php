<?php

namespace App\Modules\Ventas\Services;

use App\Modules\Ventas\Models\Reserva;
use Barryvdh\DomPDF\Facade\Pdf;

class ReservaVoucherService
{
    /** El controlador debe autorizar al solicitante antes de llamar a este servicio. */
    public function download(Reserva $reserva)
    {
        $reserva->load(['cotizacion.cliente.persona', 'detalles.producto', 'detalles.salida', 'detalles.pasajeros.persona']);
        $logoPath = public_path('img/logo-18-grados-sur.png');
        $logoBase64 = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : '';

        return Pdf::loadView('portal.voucher-pdf', compact('reserva', 'logoBase64'))
            ->setPaper('a4', 'portrait')->download("Voucher_Viaje_{$reserva->codigo}.pdf");
    }
}
