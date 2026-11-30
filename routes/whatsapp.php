<?php

use App\Modules\WhatsApp\Controllers\WhatsAppHistoryController;
use App\Modules\WhatsApp\Controllers\WhatsAppSettingsController;
use App\Modules\WhatsApp\Controllers\WhatsAppTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'rol:GERENTE', 'throttle:30,1'])->prefix('whatsapp')->name('whatsapp.')->group(function () {
    Route::get('configuracion', [WhatsAppSettingsController::class, 'index'])->name('settings');
    Route::put('configuracion', [WhatsAppSettingsController::class, 'update'])->name('settings.update');
    Route::put('plantillas/{code}', [WhatsAppTemplateController::class, 'update'])->name('templates.update');
    Route::post('plantillas/{code}/restaurar', [WhatsAppTemplateController::class, 'restore'])->name('templates.restore');
});
Route::get('whatsapp/historial', [WhatsAppHistoryController::class, 'index'])
    ->middleware(['auth', 'rol:GERENTE,COUNTER,CONTABILIDAD'])->name('whatsapp.history');
