<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Seguridad\Controllers\AuthController;
use App\Modules\Seguridad\Controllers\DashboardController;
use App\Modules\Seguridad\Controllers\UsuarioController;
use App\Modules\Clientes\Controllers\ClienteController;
use App\Modules\Catalogo\Controllers\AsistenciaController;
use App\Modules\Catalogo\Controllers\DestinoController;
use App\Modules\Catalogo\Controllers\ListaEsperaController;
use App\Modules\Catalogo\Controllers\ReprogramacionController;
use App\Modules\Catalogo\Controllers\ProductoController;
use App\Modules\Catalogo\Controllers\SalidaController;
use App\Modules\Ventas\Controllers\CotizacionController;
use App\Modules\Ventas\Controllers\ReservaController;
use App\Modules\Finanzas\Controllers\PagoController;
use App\Modules\Finanzas\Controllers\WebhookPasarelaController;
use App\Modules\Reportes\Controllers\ReporteController;
use App\Modules\PortalCliente\Controllers\PortalClienteController;
use App\Modules\PortalCliente\Controllers\RegistroClienteController;
use App\Modules\AsistenteIA\Controllers\AsistenteIaController;

require __DIR__.'/whatsapp.php';

// --- Rutas Públicas de Acceso (CU01 y Registro B2C) ---
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/captcha/refresh', [AuthController::class, 'refreshCaptcha'])->name('captcha.refresh');
Route::get('/registro', [RegistroClienteController::class, 'showRegistro'])->name('registro');
Route::post('/registro', [RegistroClienteController::class, 'registrar'])->name('registro.post');

// --- Webhook de la pasarela de pagos (sin sesión; exento de CSRF en bootstrap/app.php) ---
Route::post('/webhooks/pasarela', WebhookPasarelaController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.pasarela');

// --- Rutas Protegidas por Autenticación ---
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Inicio / Dashboard (CU02) - Accesible para todos los roles autenticados
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Asistente Turístico con IA (Recomendaciones inteligentes de Tacna)
    Route::get('/asistente-ia', [AsistenteIaController::class, 'index'])->name('asistente.index');
    Route::post('/asistente-ia/consultar', [AsistenteIaController::class, 'consultar'])->name('asistente.consultar');

    // --- Sub-módulos para GERENTE y COUNTER ---
    Route::middleware(['rol:GERENTE,COUNTER'])->group(function () {
        // Clientes (CU06, CU07)
        Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::put('/clientes/{id}', [ClienteController::class, 'update'])->name('clientes.update');
        Route::post('/clientes/{id}/toggle', [ClienteController::class, 'toggleEstado'])->name('clientes.toggle');
        Route::get('/clientes/{id}/historial', [ClienteController::class, 'historial'])->name('clientes.historial');

        // Destinos (CU08)
        Route::get('/destinos', [DestinoController::class, 'index'])->name('destinos.index');
        Route::post('/destinos', [DestinoController::class, 'store'])->name('destinos.store');
        Route::put('/destinos/{id}', [DestinoController::class, 'update'])->name('destinos.update');
        Route::post('/destinos/{id}/toggle', [DestinoController::class, 'toggleEstado'])->name('destinos.toggle');

        // Tours y Paquetes (CU09, CU10, CU11)
        Route::get('/tours', [ProductoController::class, 'index'])->name('tours.index');
        Route::post('/tours', [ProductoController::class, 'store'])->name('tours.store');
        Route::post('/tours/{id}/precio', [ProductoController::class, 'cambiarPrecio'])->name('tours.precio');
        Route::post('/tours/{id}/editar', [ProductoController::class, 'update'])->name('tours.update');
        Route::post('/tours/{id}/toggle', [ProductoController::class, 'toggleEstado'])->name('tours.toggle');
        // Composición del producto (CU10)
        Route::get('/tours/{id}/composicion', [ProductoController::class, 'composicion'])->name('tours.composicion');
        Route::post('/tours/{id}/destinos', [ProductoController::class, 'asignarDestino'])->name('tours.destinos.asignar');
        Route::post('/tours/{id}/destinos/{idDestino}/quitar', [ProductoController::class, 'quitarDestino'])->name('tours.destinos.quitar');
        Route::post('/tours/{id}/servicios', [ProductoController::class, 'asignarServicio'])->name('tours.servicios.asignar');
        Route::post('/tours/{id}/servicios/{idServicio}/quitar', [ProductoController::class, 'quitarServicio'])->name('tours.servicios.quitar');

        // Salidas y Cupos (CU12, CU13, CU14)
        Route::get('/salidas', [SalidaController::class, 'index'])->name('salidas.index');
        Route::post('/salidas', [SalidaController::class, 'store'])->name('salidas.store');
        Route::post('/salidas/{id}/editar', [SalidaController::class, 'editar'])->name('salidas.editar');
        Route::post('/salidas/{id}/capacidad', [SalidaController::class, 'cambiarCapacidad'])->name('salidas.capacidad');
        Route::post('/salidas/{id}/cancelar', [SalidaController::class, 'cancelar'])->name('salidas.cancelar');

        Route::get('/salidas/lista-espera', [ListaEsperaController::class, 'index'])->name('lista-espera.index');
        Route::get('/salidas/lista-espera/avisos', [ListaEsperaController::class, 'avisos'])->name('lista-espera.avisos');
        Route::post('/salidas/{salida}/lista-espera', [ListaEsperaController::class, 'store'])->name('lista-espera.store');
        Route::post('/salidas/lista-espera/{espera}/retirar', [ListaEsperaController::class, 'retirar'])->name('lista-espera.retirar');
        Route::post('/salidas/lista-espera/{espera}/cotizar', [ListaEsperaController::class, 'cotizar'])->name('lista-espera.cotizar');

        Route::get('/salidas/reprogramaciones', [ReprogramacionController::class, 'index'])->name('reprogramaciones.index');
        Route::get('/salidas/reprogramaciones/avisos', [ReprogramacionController::class, 'avisos'])->name('reprogramaciones.avisos');
        Route::get('/salidas/reprogramaciones/{reprogramacion}', [ReprogramacionController::class, 'show'])->name('reprogramaciones.show');
        Route::post('/salidas/reprogramaciones/avisos/{aviso}/confirmacion', [ReprogramacionController::class, 'confirmar'])->name('reprogramaciones.confirmar');
        Route::post('/salidas/reprogramaciones/avisos/{aviso}/whatsapp', [ReprogramacionController::class, 'whatsapp'])->middleware('throttle:30,1')->name('reprogramaciones.whatsapp');

        Route::get('/salidas/{salida}/asistencia', [AsistenciaController::class, 'show'])->name('asistencia.show');
        Route::post('/salidas/{salida}/asistencia/{detalle}/{persona}', [AsistenciaController::class, 'marcar'])
            ->whereNumber(['detalle', 'persona'])->name('asistencia.marcar');
        Route::post('/salidas/{salida}/asistencia/cerrar', [AsistenciaController::class, 'cerrar'])->name('asistencia.cerrar');

        // Cotizaciones (CU15, CU16, CU17)
        Route::get('/cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('/cotizaciones/crear', [CotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::post('/cotizaciones', [CotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::get('/cotizaciones/{id}', [CotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::get('/cotizaciones/{id}/editar', [CotizacionController::class, 'edit'])->name('cotizaciones.edit');
        Route::post('/cotizaciones/{id}/editar', [CotizacionController::class, 'update'])->name('cotizaciones.update');
        Route::post('/cotizaciones/{id}/estado', [CotizacionController::class, 'cambiarEstado'])->name('cotizaciones.estado');

        // Reservas (CU20, CU21, CU22, CU23)
        Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index');
        Route::get('/reservas/nueva', [ReservaController::class, 'create'])->name('reservas.create');
        Route::get('/reservas/persona', [ReservaController::class, 'buscarPersona'])->name('reservas.persona');
        Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store');
        Route::get('/reservas/{id}', [ReservaController::class, 'show'])->name('reservas.show');
        Route::get('/reservas/{id}/editar', [ReservaController::class, 'edit'])->name('reservas.edit');
        Route::post('/reservas/{id}/modificar', [ReservaController::class, 'update'])->name('reservas.update');
        Route::post('/reservas/{id}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
        Route::post('/reservas/{id}/completar', [ReservaController::class, 'completar'])->name('reservas.completar');
    });

    // Emisión de Documento PDF de Cotización (CU16) accesible para GERENTE, COUNTER y CLIENTE
    Route::get('/cotizaciones/{id}/pdf', [CotizacionController::class, 'pdf'])
        ->middleware('rol:GERENTE,COUNTER,CLIENTE')
        ->name('cotizaciones.pdf');

    // --- Sub-módulos para GERENTE, COUNTER y CONTABILIDAD ---
    Route::middleware(['rol:GERENTE,COUNTER,CONTABILIDAD'])->group(function () {
        // Pagos - Listado, Registro y Visualización de comprobante (CU18)
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::post('/pagos', [PagoController::class, 'store'])->middleware('rol:GERENTE,COUNTER')->name('pagos.store');
        Route::get('/pagos/{id}/comprobante', [PagoController::class, 'comprobante'])->name('pagos.comprobante');
    });

    // --- Sub-módulos para GERENTE y CONTABILIDAD ---
    Route::middleware(['rol:GERENTE,CONTABILIDAD'])->group(function () {
        // Validación / Rechazo de Pagos (CU19)
        Route::post('/pagos/{id}/validar', [PagoController::class, 'validar'])->name('pagos.validar');
        Route::post('/pagos/{id}/rechazar', [PagoController::class, 'rechazar'])->name('pagos.rechazar');
        Route::post('/pagos/{id}/devolver', [PagoController::class, 'devolver'])->name('pagos.devolver');

        // Reportes Gerenciales y de Operación (CU24)
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf');
    });

    // --- Sub-módulos exclusivos para GERENTE ---
    Route::middleware(['rol:GERENTE'])->group(function () {
        // Gestión de Usuarios del Sistema (CU04, CU05)
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::post('/usuarios/{id}/toggle', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle');
        Route::post('/usuarios/{id}/password', [UsuarioController::class, 'cambiarContrasena'])->name('usuarios.password');
        Route::post('/usuarios/{id}/editar', [UsuarioController::class, 'update'])->name('usuarios.update');
    });

    // --- Portal del Cliente / Turista (Autoconsulta B2C) ---
    Route::middleware(['rol:CLIENTE'])->group(function () {
        Route::get('/mi-portal', [PortalClienteController::class, 'dashboard'])->name('portal.dashboard');
        Route::get('/mi-portal/cotizaciones', [PortalClienteController::class, 'cotizaciones'])->name('portal.cotizaciones');
        Route::post('/mi-portal/cotizaciones/{id}/aceptar', [PortalClienteController::class, 'aceptarCotizacion'])->name('portal.aceptar');
        Route::get('/mi-portal/reservas', [PortalClienteController::class, 'reservas'])->name('portal.reservas');
        Route::get('/mi-portal/reservas/{id}/voucher', [PortalClienteController::class, 'voucherPdf'])->name('portal.voucher');
        Route::post('/mi-portal/pagos', [PortalClienteController::class, 'subirPago'])->name('portal.pago');
        Route::post('/mi-portal/pagos/online', [PortalClienteController::class, 'pagarOnline'])
            ->middleware('throttle:10,1')
            ->name('portal.pago.online');
        Route::get('/mi-portal/tours', [PortalClienteController::class, 'tours'])->name('portal.tours');
        Route::post('/mi-portal/solicitar', [PortalClienteController::class, 'solicitarCotizacion'])->name('portal.solicitar');
    });
});
