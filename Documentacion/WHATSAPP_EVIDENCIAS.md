# Evidencias de implementación WhatsApp

Fecha: 30/11/2026 (America/Lima). Rama: `feature/whatsapp-integration`. Base: `9dae6f6`. Commits locales; sin push ni fusión con main.

## Pruebas antes y después

- Antes de cambios: 116 correctas y 4 fallos por GD deshabilitado; después de habilitar GD localmente: **120 correctas / 504 aserciones**.
- Implementación final: **191 correctas / 795 aserciones**, sin modificar pruebas anteriores.
- Instalación `whatsapp:install` ejecutada dos veces: exit 0; personalizaciones conservadas por seeder idempotente.
- `config:cache` + generación + decodificación única: `CACHE_WHATSAPP_OK`; `config:clear` posterior, exit 0.
- Pint, sintaxis PHP, compilación Blade, rutas y comprobación de espacios: correctos.
- Navegador local: Unicode legible; botón de copiar mostró «Mensaje copiado; acción registrada»; escritorio 1280 px, móvil 390 px, sin desbordamiento horizontal. Bloque de atención público separado 16 px del formulario. WhatsApp real y dispositivos físicos: pendientes.

La suite se ejecutó en PostgreSQL aislado, con transacciones y rollback en pruebas nuevas. No hubo envíos de WhatsApp ni llamadas a Meta. Las métricas son resultados ejecutados, no estimaciones de cobertura de código.

## Commits de funcionalidad

| Hash | Descripción del commit | Funcionalidades | Archivos creados o modificados | Pruebas verificadas |
|---|---|---|---|---|
| `d7a4269` | feat(whatsapp): centralizar teléfonos, proveedores y codificación Unicode segura | Teléfonos, proveedor y Unicode | `.env.example`<br>`app/Modules/WhatsApp/Contracts/WhatsAppProviderInterface.php`<br>`app/Modules/WhatsApp/Providers/ClickToChatProvider.php`<br>`app/Modules/WhatsApp/Providers/WhatsAppCloudApiProvider.php`<br>`app/Modules/WhatsApp/Services/WhatsAppPhoneNormalizer.php`<br>`app/Modules/WhatsApp/Services/WhatsAppTemplateRenderer.php`<br>`app/Modules/WhatsApp/Services/WhatsAppText.php`<br>`config/whatsapp.php`<br>`tests/Unit/WhatsAppCoreTest.php` | 151 correctas / 538 aserciones; exit 0 |
| `27c610e` | feat(whatsapp): administrar configuración, plantillas e historial protegido | Configuración, plantillas y auditoría | `app/Modules/WhatsApp/Controllers/WhatsAppHistoryController.php`<br>`app/Modules/WhatsApp/Controllers/WhatsAppSettingsController.php`<br>`app/Modules/WhatsApp/Controllers/WhatsAppTemplateController.php`<br>`app/Modules/WhatsApp/Models/WhatsAppActivityLog.php`<br>`app/Modules/WhatsApp/Models/WhatsAppSetting.php`<br>`app/Modules/WhatsApp/Models/WhatsAppTemplate.php`<br>`app/Modules/WhatsApp/Policies/WhatsAppPolicy.php`<br>`app/Modules/WhatsApp/Services/WhatsAppAudit.php`<br>`app/Modules/WhatsApp/Services/WhatsAppDefaults.php`<br>`app/Modules/WhatsApp/Services/WhatsAppSettings.php`<br>`app/Providers/AppServiceProvider.php`<br>`database/schema/pgsql-schema.sql`<br>`database/seeders/WhatsAppSeeder.php`<br>`database/sql/2026_11_30_whatsapp.sql`<br>`resources/views/layouts/app.blade.php`<br>`resources/views/whatsapp/history.blade.php`<br>`resources/views/whatsapp/settings.blade.php`<br>`routes/console.php`<br>`routes/web.php`<br>`routes/whatsapp.php`<br>`tests/Feature/WhatsAppAdministrationTest.php`<br>`tests/WhatsAppTestCase.php` | 158 correctas / 593 aserciones; exit 0 |
| `4d7e015` | feat(whatsapp): integrar cotizaciones y reservas con vista previa y auditoría | Cotizaciones, reservas, preview y boleto protegido | `app/Modules/PortalCliente/Controllers/PortalClienteController.php`<br>`app/Modules/Ventas/Services/ReservaVoucherService.php`<br>`app/Modules/WhatsApp/Controllers/WhatsAppActionController.php`<br>`app/Modules/WhatsApp/Policies/WhatsAppPolicy.php`<br>`app/Modules/WhatsApp/Services/WhatsAppContext.php`<br>`app/Modules/WhatsApp/Services/WhatsAppDefaults.php`<br>`app/Modules/WhatsApp/Services/WhatsAppRecipientResolver.php`<br>`app/Modules/WhatsApp/Services/WhatsAppService.php`<br>`app/Providers/AppServiceProvider.php`<br>`resources/views/cotizaciones/index.blade.php`<br>`resources/views/reservas/index.blade.php`<br>`resources/views/whatsapp/actions.blade.php`<br>`resources/views/whatsapp/preview.blade.php`<br>`resources/views/whatsapp/settings.blade.php`<br>`routes/whatsapp.php`<br>`tests/Feature/WhatsAppActionsTest.php`<br>`tests/WhatsAppTestCase.php` | 167 correctas / 662 aserciones; exit 0 |
| `a38a0a3` | feat(whatsapp): comunicar saldos y pagos con validación contable | Saldos, regularización y validación contable | `app/Modules/WhatsApp/Controllers/WhatsAppActionController.php`<br>`app/Modules/WhatsApp/Policies/WhatsAppPolicy.php`<br>`app/Modules/WhatsApp/Services/WhatsAppContext.php`<br>`app/Modules/WhatsApp/Services/WhatsAppFinancialContext.php`<br>`resources/views/pagos/index.blade.php`<br>`routes/whatsapp.php`<br>`tests/Feature/WhatsAppAccountingTest.php` | 172 correctas / 693 aserciones; exit 0 |
| `51827ae` | feat(whatsapp): integrar atención pública y consultas del portal del cliente | Atención pública y portal responsive | `app/Modules/WhatsApp/Controllers/WhatsAppActionController.php`<br>`app/Modules/WhatsApp/Services/WhatsAppAudit.php`<br>`app/Modules/WhatsApp/Services/WhatsAppContext.php`<br>`app/Modules/WhatsApp/Services/WhatsAppRecipientResolver.php`<br>`app/Modules/WhatsApp/Services/WhatsAppService.php`<br>`app/Modules/WhatsApp/Services/WhatsAppSettings.php`<br>`resources/views/layouts/app.blade.php`<br>`resources/views/layouts/guest.blade.php`<br>`resources/views/portal/cotizaciones.blade.php`<br>`resources/views/portal/reservas.blade.php`<br>`resources/views/portal/tours.blade.php`<br>`resources/views/whatsapp/actions.blade.php`<br>`resources/views/whatsapp/floating.blade.php`<br>`resources/views/whatsapp/preview.blade.php`<br>`routes/whatsapp.php`<br>`tests/Feature/WhatsAppPortalTest.php` | Portal: 6 correctas / 66 aserciones antes del commit; regresión del commit: 178 correctas / 759 aserciones; exit 0 |
| `f2b5a87` | fix(whatsapp): reforzar codificación, permisos y contratos futuros de Cloud API | Seguridad adicional y contratos Cloud bloqueados | `app/Modules/WhatsApp/Contracts/WhatsAppCloudTransportInterface.php`<br>`app/Modules/WhatsApp/Controllers/WhatsAppHistoryController.php`<br>`app/Modules/WhatsApp/Policies/WhatsAppPolicy.php`<br>`app/Modules/WhatsApp/Providers/WhatsAppCloudApiProvider.php`<br>`app/Modules/WhatsApp/Services/WhatsAppTemplateRenderer.php`<br>`app/Modules/WhatsApp/Services/WhatsAppText.php`<br>`app/Providers/AppServiceProvider.php`<br>`tests/Feature/WhatsAppSecurityTest.php`<br>`tests/Unit/WhatsAppCoreTest.php` | 191 correctas / 795 aserciones; exit 0 |

La documentación y este informe se versionan en un commit posterior. Su hash definitivo puede consultarse con `git log --oneline -15`; no puede incluirse de manera autorreferencial en su propio contenido. La entrega final incluye también ese commit.

## Inventario del código de la integración

Archivos nuevos:

- `app/Modules/Ventas/Services/ReservaVoucherService.php`
- `app/Modules/WhatsApp/Contracts/WhatsAppCloudTransportInterface.php`
- `app/Modules/WhatsApp/Contracts/WhatsAppProviderInterface.php`
- `app/Modules/WhatsApp/Controllers/WhatsAppActionController.php`
- `app/Modules/WhatsApp/Controllers/WhatsAppHistoryController.php`
- `app/Modules/WhatsApp/Controllers/WhatsAppSettingsController.php`
- `app/Modules/WhatsApp/Controllers/WhatsAppTemplateController.php`
- `app/Modules/WhatsApp/Models/WhatsAppActivityLog.php`
- `app/Modules/WhatsApp/Models/WhatsAppSetting.php`
- `app/Modules/WhatsApp/Models/WhatsAppTemplate.php`
- `app/Modules/WhatsApp/Policies/WhatsAppPolicy.php`
- `app/Modules/WhatsApp/Providers/ClickToChatProvider.php`
- `app/Modules/WhatsApp/Providers/WhatsAppCloudApiProvider.php`
- `app/Modules/WhatsApp/Services/WhatsAppAudit.php`
- `app/Modules/WhatsApp/Services/WhatsAppContext.php`
- `app/Modules/WhatsApp/Services/WhatsAppDefaults.php`
- `app/Modules/WhatsApp/Services/WhatsAppFinancialContext.php`
- `app/Modules/WhatsApp/Services/WhatsAppPhoneNormalizer.php`
- `app/Modules/WhatsApp/Services/WhatsAppRecipientResolver.php`
- `app/Modules/WhatsApp/Services/WhatsAppService.php`
- `app/Modules/WhatsApp/Services/WhatsAppSettings.php`
- `app/Modules/WhatsApp/Services/WhatsAppTemplateRenderer.php`
- `app/Modules/WhatsApp/Services/WhatsAppText.php`
- `config/whatsapp.php`
- `database/seeders/WhatsAppSeeder.php`
- `database/sql/2026_11_30_whatsapp.sql`
- `resources/views/whatsapp/actions.blade.php`
- `resources/views/whatsapp/floating.blade.php`
- `resources/views/whatsapp/history.blade.php`
- `resources/views/whatsapp/preview.blade.php`
- `resources/views/whatsapp/settings.blade.php`
- `routes/whatsapp.php`
- `tests/Feature/WhatsAppAccountingTest.php`
- `tests/Feature/WhatsAppActionsTest.php`
- `tests/Feature/WhatsAppAdministrationTest.php`
- `tests/Feature/WhatsAppPortalTest.php`
- `tests/Feature/WhatsAppSecurityTest.php`
- `tests/Unit/WhatsAppCoreTest.php`
- `tests/WhatsAppTestCase.php`

Archivos existentes modificados:

- `.env.example`
- `app/Modules/PortalCliente/Controllers/PortalClienteController.php`
- `app/Providers/AppServiceProvider.php`
- `database/schema/pgsql-schema.sql`
- `resources/views/cotizaciones/index.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/guest.blade.php`
- `resources/views/pagos/index.blade.php`
- `resources/views/portal/cotizaciones.blade.php`
- `resources/views/portal/reservas.blade.php`
- `resources/views/portal/tours.blade.php`
- `resources/views/reservas/index.blade.php`
- `routes/console.php`
- `routes/web.php`

Este commit documental añade `Documentacion/WHATSAPP.md` y `Documentacion/WHATSAPP_EVIDENCIAS.md`, y actualiza `README.md`.

## Revisión final y publicación

Comprobaciones de cierre:

```powershell
git status
git diff --check
git log --oneline -15
```

La carpeta local `.agents/` ya estaba sin seguimiento antes del trabajo y permanece fuera de los commits. `.env`, dependencias, caché, scripts temporales y datos de la verificación no se incluyen en Git. No se versionó el documento de instrucciones utilizado.

Comandos para publicar **solo después de autorización del propietario**:

```powershell
git switch feature/whatsapp-integration
git status
git diff --check
git log --oneline -15
git push -u origin feature/whatsapp-integration
```

El comando de push se entrega para ejecución posterior; no se ejecutó. No se propone ninguna fusión automática con main. La matriz WA-01 a WA-15, permisos, rutas, instalación y pruebas exactas están en [WHATSAPP.md](WHATSAPP.md).


## Cierre revisado del 02/12/2026

Se reemplazó el enlace por `https://api.whatsapp.com/send` tras la evidencia humana aportada por la propietaria. No se deduce una causa interna de WhatsApp. El diagnóstico ahora analiza `phone` y `text` con `parse_str`, sin una segunda decodificación; no expone teléfono ni URL completa. Se mantiene Click to Chat y Cloud API bloqueada.

| Validación actual | Pruebas | Aserciones | Errores/fallos/omisiones |
|---|---:|---:|---:|
| Rama WhatsApp | 228 | 925 | 0/0/0 |
| Rama de estabilización | 135 | 557 | 0/0/0 |
| Árbol temporal con origin/main f39fae6 | 260 | 1212 | 0/0/0 |
| Docker aislado, imagen construida desde el árbol resuelto | 260 | 1212 | 0/0/0 |

Se ejecutaron además 37 comprobaciones HTTP locales, compilación Blade, listado de rutas, Pint de los 32 archivos pertinentes, sintaxis/UTF-8 de 152 archivos PHP, sintaxis de tres scripts shell y tres PowerShell, y diff --check. Los errores simulados de pasarela y DomPDF son escenarios deliberados de las pruebas.

La actualización incremental corregida conserva las coordenadas vacías o personalizadas: el llenado de coordenadas de referencia pertenece a la instalación nueva. Durante la verificación local se detectó el llenado no deseado de tres destinos; se restituyeron únicamente latitud/longitud/radio desde el respaldo y se comprobó la conservación de los registros anteriores. Una copia aislada del respaldo real pasó dos actualizaciones idénticas. Los nuevos incrementos de comprobantes, lista de espera, reprogramaciones y asistencia crean seis tablas sin eliminar registros.

La instalación aislada tiene 30 tablas, dos vistas, cuatro cuentas ficticias y 19 plantillas. La comparación antes/después de reiniciar PostgreSQL y Laravel fue idéntica. El entorno de localhost:8000 conserva volumen, contenedor PostgreSQL, usuarios, contraseñas y datos previos; solo cambia el código de Laravel y añade los incrementos/datos ficticios necesarios. Su número comercial sigue vacío, el número técnico permanece exclusivamente en configuración local y la caché está activa.

Los 15 commits originales siguen presentes. GitHub vincula sus autores con anaesteban1; los commits nuevos usan esa misma identidad y correo. origin/main avanzó e incorpora los cinco PR aprobados; los cuatro informes FD01–FD04 se preservan sin modificar. No se incorporan ramas independientes no aprobadas, no se publica ni fusiona main y no se reescribe historial.

La combinación requiere resolver README, entrypoint y fixture PostgreSQL. La resolución y la adaptación segura del editor de reprogramaciones están preparadas y probadas en el worktree temporal: deben aplicarse durante la integración autorizada, primero estabilización y después WhatsApp. El antiguo .env.docker se retiró también del índice de la rama WhatsApp, conservando intacta su copia local e ignorando variantes locales; ambas ramas dejan de versionar archivos de entorno reales. La instalación reproducible de WhatsApp depende de integrar primero la estabilización. No se añadió ninguna credencial nueva.

Revisión visual realizada en el navegador integrado: vista previa pública a 1280x900, 768x1024 y 390x844, sin desbordamiento horizontal y con los tres botones visibles. El control de copia mostró éxito y registró la acción, pero la API de portapapeles del navegador integrado devolvió vacío: copia/pegado en el navegador habitual pendiente. Las vistas autenticadas se verificaron por HTTP; su aceptación visual, WhatsApp Web y Android/iOS, el enlace generado por esta versión y el adjunto manual ficticio siguen pendientes. No se abrió una conversación externa ni se enviaron mensajes automáticamente.

Para WA-15 existe una única reserva completada ficticia, identificada por DEMO-WA-LOCAL-SATISFACCION-20261202, además de los registros anteriores. Fue creada con servicios de dominio y reloj simulado exclusivo del proceso local, sin modificar fechas de registros previos. El PDF de aceptación es completamente ficticio y se entrega fuera del repositorio; no se desactiva la protección de documentos reales.

## Aceptación e integración autorizada del 02/12/2026

La responsable del proyecto confirmó personalmente como satisfactorias las pruebas de WhatsApp Web y móvil, emojis, generación de mensajes de prueba, copiar/pegar, apertura con mensaje y apertura de conversación sin mensaje. Esta aceptación sustituye los pendientes de esas comprobaciones descritos en el cierre anterior; no se atribuye al agente una prueba en dispositivos físicos ni se repite la comprobación del portapapeles.

Con autorización expresa de publicación, la estabilización se integró primero mediante el PR #6. La combinación final conserva el código funcional del árbol validado c87d70a, incorpora los cambios recientes de main y añade configuración y pruebas de HTTPS detrás de proxies autorizados. La regresión final sobre PostgreSQL aislado terminó con **263 pruebas correctas y 1222 aserciones**, sin fallos. La estabilización previa pasó 153 pruebas y 767 aserciones; la actualización incremental conservó las filas existentes y fue repetible.

Se conserva el horario guardado y no se modifica el entorno local operativo. Click to Chat mantiene sus 19 plantillas y Cloud API permanece deshabilitada. El número personal autorizado se limita a configuración privada de pruebas locales o web restringida con datos ficticios. Para la entrega comercial, WhatsApp permanece desactivado hasta configurar el número oficial. No se realizó el despliegue ni se enviaron mensajes reales. Las instrucciones para Saúl y el aviso sobre credenciales históricas están en [DESPLIEGUE_WEB.md](DESPLIEGUE_WEB.md).
