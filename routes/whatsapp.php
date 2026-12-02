<?php

use App\Modules\WhatsApp\Controllers\WhatsAppActionController;
use App\Modules\WhatsApp\Controllers\WhatsAppHistoryController;
use App\Modules\WhatsApp\Controllers\WhatsAppSettingsController;
use App\Modules\WhatsApp\Controllers\WhatsAppTemplateController;
use Illuminate\Support\Facades\Route;

Route::get('contacto/whatsapp', [WhatsAppActionController::class, 'publicPreview'])->middleware('throttle:15,1')->name('whatsapp.public');
Route::post('contacto/whatsapp/accion', [WhatsAppActionController::class, 'publicAction'])->middleware('throttle:15,1')->name('whatsapp.public.action');

Route::get('whatsapp/saldos', [WhatsAppActionController::class, 'balance'])
    ->middleware(['auth', 'rol:GERENTE,COUNTER,CONTABILIDAD', 'throttle:30,1'])->name('whatsapp.balance');

Route::middleware(['auth', 'rol:GERENTE,COUNTER,CONTABILIDAD,CLIENTE', 'throttle:30,1'])->prefix('whatsapp')->name('whatsapp.')->group(function () {
    Route::get('reservas/{id}/documento', [WhatsAppActionController::class, 'document'])->whereNumber('id')->name('document');
    Route::get('preparar/{type}/{entity?}/{id?}', [WhatsAppActionController::class, 'preview'])->whereNumber('id')->name('preview');
    Route::post('accion/{type}/{entity?}/{id?}', [WhatsAppActionController::class, 'action'])->whereNumber('id')->name('action');
});

Route::middleware(['auth', 'rol:GERENTE', 'throttle:30,1'])->prefix('whatsapp')->name('whatsapp.')->group(function () {
    Route::get('configuracion', [WhatsAppSettingsController::class, 'index'])->name('settings');
    Route::put('configuracion', [WhatsAppSettingsController::class, 'update'])->name('settings.update');
    Route::put('plantillas/{code}', [WhatsAppTemplateController::class, 'update'])->name('templates.update');
    Route::post('plantillas/{code}/restaurar', [WhatsAppTemplateController::class, 'restore'])->name('templates.restore');
});
Route::get('whatsapp/historial', [WhatsAppHistoryController::class, 'index'])
    ->middleware(['auth', 'rol:GERENTE,COUNTER,CONTABILIDAD'])->name('whatsapp.history');
