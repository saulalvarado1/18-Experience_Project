<?php

namespace App\Modules\WhatsApp\Services;

class WhatsAppDefaults
{
    public static function templates(): array
    {
        return [
            'consulta_cotizacion' => ['Consulta del cliente sobre cotización', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera consultar mi cotización {{codigo_cotizacion}}.\n🌄 {{nombre_paquete}}"],
            'consulta_reserva' => ['Consulta del cliente sobre reserva', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera consultar mi reserva {{codigo_reserva}}.\n🌄 {{nombre_paquete}}"],
            'consulta_pago' => ['Consulta del cliente sobre pago', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera coordinar el pago de mi cotización {{codigo_cotizacion}}."],
            'voucher_cliente' => ['Consulta del cliente sobre boleto', "¡Hola, {{nombre_empresa}}! 👋\n🎫 Quisiera consultar el boleto de mi reserva {{codigo_reserva}}."],
            'itinerario_cliente' => ['Consulta del cliente sobre itinerario', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera confirmar el itinerario de mi reserva {{codigo_reserva}}.\n🌄 {{nombre_paquete}}"],
            'atencion' => ['Atención al cliente', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera recibir información turística.\n🕐 {{horario_atencion}}\n¡Gracias! 💚"],
            'consulta_paquete' => ['Consulta de paquete', "¡Hola, {{nombre_empresa}}! 👋\nMe interesa este paquete:\n📍 Destino: {{destino}}\n🌄 Paquete: {{nombre_paquete}}\nQuisiera conocer su disponibilidad y precio.\n¡Gracias! 💚"],
            'solicitar_cotizacion' => ['Solicitud de cotización', "¡Hola, {{nombre_empresa}}! 👋\nQuisiera solicitar una cotización:\n🌄 Paquete: {{nombre_paquete}}\n📍 Destino: {{destino}}\nQuedo atento a su orientación. 💚"],
            'cotizacion' => ['Compartir cotización', "¡Hola, {{nombre_cliente}}! 👋\nTe saludamos de {{nombre_empresa}}.\n📋 Cotización: {{codigo_cotizacion}}\n🌄 Paquete: {{nombre_paquete}}\n📍 Destino: {{destino}}\n👥 Pasajeros por servicio: {{cantidad_pasajeros}}\n💰 Importe total: {{importe_total}}\nQuedamos atentos a tus consultas. 🌎"],
            'seguimiento' => ['Seguimiento de cotización', "¡Hola, {{nombre_cliente}}! 👋\n¿Tienes alguna consulta sobre tu cotización?\n📋 {{codigo_cotizacion}}\n🌄 {{nombre_paquete}}\nEstamos disponibles para ayudarte.\n{{nombre_empresa}} 💚"],
            'reserva' => ['Reserva confirmada', "¡Tu reserva está confirmada! ✅\n📋 Reserva: {{codigo_reserva}}\n🌄 Paquete: {{nombre_paquete}}\n📅 Fecha: {{fecha_salida}}\n🕐 Hora: {{hora_salida}}\n👥 Pasajeros por servicio: {{cantidad_pasajeros}}\nGracias por viajar con {{nombre_empresa}}. 💚"],
            'voucher' => ['Boleto de reserva', "¡Hola, {{nombre_cliente}}! 👋\n🎫 Boleto de reserva: {{codigo_reserva}}\nEl documento se adjunta manualmente por nuestro personal autorizado.\nGracias por viajar con {{nombre_empresa}}. 💚"],
            'pago_pendiente' => ['Saldo pendiente', "¡Hola, {{nombre_cliente}}! 👋\n📋 Cotización: {{codigo_cotizacion}}\n📋 Reserva: {{codigo_reserva}}\n💰 Total: {{importe_total}}\n✅ Abonado: {{importe_pagado}}\n💳 Saldo pendiente: {{saldo_pendiente}}\nTe ayudamos a coordinar tu pago.\n{{nombre_empresa}}"],
            'pago_registrado' => ['Pago en validación', "¡Hola, {{nombre_cliente}}! 👋\n📋 Cotización: {{codigo_cotizacion}}\nTu pago está registrado y pendiente de validación contable.\nTe avisaremos después de su revisión.\n{{nombre_empresa}}"],
            'pago_confirmado' => ['Pago validado', "¡Gracias, {{nombre_cliente}}! ✅\nTu pago ha sido validado correctamente.\n📋 Cotización: {{codigo_cotizacion}}\n📋 Reserva: {{codigo_reserva}}\n💳 Total abonado neto: {{importe_pagado}}\nGracias por confiar en {{nombre_empresa}}."],
            'regularizacion' => ['Regularización de pago', "¡Hola, {{nombre_cliente}}! 👋\n📋 Cotización: {{codigo_cotizacion}}\n💳 Saldo pendiente: {{saldo_pendiente}}\nContáctanos para coordinar la regularización de tu pago.\n{{nombre_empresa}}"],
            'recordatorio' => ['Próxima salida', "¡Tu próxima aventura está cerca! 🌄\n📋 Reserva: {{codigo_reserva}}\n🌄 Tour: {{nombre_paquete}}\n📅 Fecha: {{fecha_salida}}\n🕐 Hora: {{hora_salida}}\n📍 Punto de encuentro: {{punto_encuentro}}\nRecuerda llegar con anticipación. ¡Nos vemos pronto! 🚌"],
            'itinerario' => ['Itinerario turístico', "¡Hola! 👋\n🌄 {{nombre_paquete}}\n📋 Itinerario:\n{{itinerario}}\nGracias por viajar con {{nombre_empresa}}. 💚"],
            'satisfaccion' => ['Opinión después del tour', "¡Gracias por viajar con {{nombre_empresa}}! 💚\n📋 Reserva: {{codigo_reserva}}\n⭐ Nos encantaría conocer tu opinión sobre nuestro servicio.\n¡Gracias por tu preferencia!"],
        ];
    }

    public static function diagnostic(): string
    {
        return "¡Hola! 👋\n🌎 Turismo en Tacna\n📍 Destino: Tarata\n📅 Fecha: 12/12/2026\n👥 Pasajeros: 3\n💰 Total: S/ 450.00\n✅ Confirmación\n🎫 Voucher\n🚌 Transporte\n⭐ Experiencia\n\nCaracteres: áéíóú ñ Ñ ¿ ¡";
    }
}
