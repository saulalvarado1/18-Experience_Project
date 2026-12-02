# Integración WhatsApp V1 — 18 Experience

Actualización: 02/12/2026, America/Lima. Rama: `feature/whatsapp-integration`. Los resultados iniciales se conservan como historial; el cierre actualizado figura al final. No se publica ni fusiona sin autorización.

## Diagnóstico y alcance verificado

El checkout inicial estaba en `main`, commit `9dae6f6`, sin cambios versionados y con `.agents/` sin seguimiento. Se conservó esa carpeta y el historial. No había `vendor/` ni `.env` local. Se instalaron las dependencias exactas del lock, sin actualizarlo. Tecnologías observadas: PHP 8.2.12, Laravel 12.70.1, PHPUnit 11.5.57 y PostgreSQL local 17.11. Los archivos Docker prevén PHP 8.2 y PostgreSQL 16; el daemon estaba detenido, por lo que Docker no fue ejecutado.

Se revisaron README, manifiestos, rutas, módulos, modelos, servicios, middleware, migraciones, SQL, seeders, vistas, configuración, Docker y pruebas. La arquitectura real es un monolito modular con esquema PostgreSQL existente y cambios incrementales SQL. Antes de esta integración no había policies ni Form Requests específicos de WhatsApp. La validación de solicitudes sigue el patrón existente de Laravel `Request::validate` y se agregaron policies explícitas.

Se reutilizaron los modelos de catálogo, cotizaciones, reservas, clientes y pagos; `PagoService::montoValidado` y `saldoPendiente`; middleware `rol`; layouts, menú, estilos y confirmaciones; PDF de cotizaciones y la plantilla original del boleto. El boleto pasó a un servicio compartido de lectura, conservando la autorización del portal. No se modificaron los servicios que registran pagos, pasajeros, reservas, cupos o estados comerciales.

Las pruebas usan `db_18exp_whatsapp_verificacion`, una base separada de desarrollo. Se inicializó desde el fixture heredado y el seeder de catálogo. El fixture Docker terminó con una directiva `\unrestrict` huérfana después de restaurar sus objetos/datos; se verificó la restauración con la suite. El archivo heredado se conservó. Las pruebas nuevas usan transacciones y rollback; no usan `RefreshDatabase`, `migrate:fresh` ni borrado de tablas.

## Unicode: evidencia y límites

Los enlaces anteriores estaban en las vistas de cotizaciones y reservas: usaban `urlencode`, limpiaban el teléfono sin validarlo y anteponían `51` siempre. No había normalización central, protección del destinatario ni pruebas de roundtrip. La reserva podía anunciarse como confirmada sin revisar su estado al generar ese enlace.

Los archivos inspeccionados, los layouts con `meta charset`, PostgreSQL y su conexión usan UTF-8. La propietaria aportó una prueba humana independiente: `wa.me` mostró U+FFFD para emojis, mientras `api.whatsapp.com/send` conservó «Hola 👋 🌎 ✅ ñ». Esa evidencia respalda cambiar el enlace de apertura en el entorno probado; no identifica la causa interna exacta del comportamiento de WhatsApp. La aceptación humana del enlace generado por esta versión sigue siendo necesaria.

Ahora un único proveedor genera `https://api.whatsapp.com/send?phone={rawurlencode(telefono)}&text={rawurlencode(mensaje)}` desde el texto original, una sola vez. Se conservan saltos, tildes, caracteres de cuatro bytes, selectores de variación y secuencias ZWJ. Se rechazan UTF-8 inválido, U+FFFD, patrones de mojibake, entidades HTML, Unicode escapado literal y secuencias ya codificadas como `%20`. No se ejecutan plantillas como PHP ni Blade. Las variables opcionales ausentes eliminan su línea completa; se rechazan variables desconocidas o sin resolver. El límite final es 4000 caracteres. No se reparan textos corruptos mediante conversiones ambiguas ni `utf8_encode`.

El roundtrip exacto y la persistencia PostgreSQL están automatizados. Se inspeccionó la vista pública en navegador local y se comprobó la copia con registro de auditoría. Se verificó ancho de escritorio de 1280 px y móvil de 390 px sin desbordamiento horizontal. La atención pública quedó debajo del formulario de acceso, con 16 px de separación; dentro del portal es flotante, con espacio inferior reservado. No se abrió WhatsApp ni se envió ningún mensaje.

## Arquitectura

Los archivos del módulo están en `app/Modules/WhatsApp/`:

- `Services/WhatsAppSettings`: interruptores técnicos y administrativos, estado y horario en Perú.
- `WhatsAppPhoneNormalizer`: móviles peruanos locales e internacionales; extranjeros con prefijo internacional; enmascaramiento. Comprueba estructura y prefijo, no titularidad, existencia de la cuenta ni todos los planes nacionales.
- `WhatsAppContext`, `WhatsAppFinancialContext`: entidades autorizadas y estados reales. Los importes se consultan al servicio financiero existente, incluyendo devoluciones.
- `WhatsAppRecipientResolver`: negocio para visitantes/clientes, cliente correspondiente para personal; número técnico obligatorio en pruebas. Sin fallback al número de pruebas en producción.
- `WhatsAppTemplateRenderer`, `WhatsAppDefaults`, `WhatsAppService`: plantillas seguras, mensajes y preparación del enlace.
- `Providers/ClickToChatProvider`, `Contracts/WhatsAppProviderInterface`: transporte de enlaces. `WhatsAppCloudApiProvider` rechaza toda operación.
- `Controllers/`, `Policies/WhatsAppPolicy`, `Services/WhatsAppAudit`: solicitudes, permisos y actividad mínima.

Persistencia incremental: `database/sql/2026_11_30_whatsapp.sql`, con `whatsapp_configuracion`, `whatsapp_plantilla` y `whatsapp_actividad`, claves, FK a usuario, restricciones, timestamps e índices. `database/schema/pgsql-schema.sql` incorpora el snapshot de estas tablas. No se añadieron migraciones Laravel sobre el esquema heredado. `WhatsAppSeeder` es idempotente y no sobrescribe personalizaciones; se invoca únicamente mediante instalación explícita.

## Instalación y ejecución

Sobre una instalación del proyecto con su base inicializada y una copia de seguridad habitual:

```powershell
composer install --no-interaction --prefer-dist
# Crear .env desde .env.example si todavía no existe; conservar cualquier .env previo.
php artisan key:generate # Solo si APP_KEY aún no existe.
php artisan whatsapp:install
php artisan serve --host=127.0.0.1 --port=8000
```

Activar `pdo_pgsql`, `pgsql`, `gd`, `mbstring` y `zip` en PHP según la instalación. GD es necesario para los PDF existentes. No ejecutar el script Composer `setup` sobre la base heredada: incluye migraciones genéricas ajenas a esta instalación.

En la sesión Windows verificada se utilizó `C:\xampp\php\php.exe` y una configuración PHP temporal en `.git/php.ini`, fuera del contenido versionable. Para repetir allí:

```powershell
$env:PHPRC = (Resolve-Path .git/php.ini).Path
& 'C:\xampp\php\php.exe' artisan test --compact
& 'C:\xampp\php\php.exe' artisan route:list --path=whatsapp
```

Para otro entorno, habilitar esas extensiones en su propio PHP. Preparar una base aislada con los datos de catálogo/roles/usuarios que exige la suite heredada; apuntar `DB_DATABASE` a ella antes de ejecutar pruebas. Mantener `CACHE_STORE=file` para el uso normal y la configuración de tests existente (`array`).

## Configuración local y producción

Todas las variables se leen en `config/whatsapp.php`. Los controladores y vistas usan `config()`, sin llamadas dispersas a `env()`. `.env.example` contiene valores vacíos y el módulo apagado.

| Variable | Uso |
|---|---|
| `WHATSAPP_ENABLED` | Interruptor técnico; debe ser true junto con el interruptor administrativo |
| `WHATSAPP_PROVIDER` | Únicamente `click_to_chat` |
| `WHATSAPP_TEST_MODE` | true durante pruebas, false solo al preparar uso comercial autorizado |
| `WHATSAPP_TEST_NUMBER` | Número técnico exclusivamente local; nunca en documentación, BD ni Git |
| `WHATSAPP_BUSINESS_NUMBER` | Número comercial autorizado, opcional si el gerente lo configuró en BD |
| `WHATSAPP_COUNTRY_CODE` | 51 para móviles peruanos locales; extranjeros deben aportar prefijo |
| `WHATSAPP_TIMEZONE` | `America/Lima`; otra zona bloquea la integración |
| `WHATSAPP_CLOUD_API_ENABLED` | Debe permanecer false |
| `WHATSAPP_API_VERSION`, `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_BUSINESS_ACCOUNT_ID`, `WHATSAPP_WEBHOOK_VERIFY_TOKEN`, `WHATSAPP_APP_SECRET` | Reservadas para una integración futura; vacías en el ejemplo |

En esta verificación se configuró únicamente el número técnico autorizado en el `.env` ignorado y se activó la configuración de la base aislada. No se configuró un número comercial real.

El Gerente entra en **Configuración de WhatsApp** para activar/desactivar, guardar el número comercial, nombre, días, horario de inicio/fin dentro del mismo día y respuesta fuera de horario. Puede editar, desactivar y restaurar las plantillas predefinidas, abrir diagnóstico y consultar historial. No puede cambiar restricciones de entorno, número técnico ni secretos desde el panel.

En modo de pruebas se utiliza siempre el número técnico válido, el prefijo `[PRUEBA 18 EXPERIENCE]`, contexto ficticio y plantillas predeterminadas inmutables durante la generación. Las personalizaciones no se usan en esos mensajes para evitar filtrar datos escritos por el administrador. Las descargas de documentos reales quedan deshabilitadas en la acción de prueba. Los registros se marcan como prueba y no se mezclan conceptualmente con actividad comercial.

Para producción: establecer `APP_ENV=production`, configurar el número comercial autorizado, `WHATSAPP_TEST_MODE=false`, proveedor Click to Chat y Cloud false; activar el módulo desde Gerencia. Producción con pruebas activas, número comercial igual al técnico, proveedor no autorizado, teléfono inválido o módulo desactivado bloquea la generación. Un cliente con teléfono inválido provoca un error, sin sustitución silenciosa.

Después de cambiar entorno:

```powershell
php artisan config:cache
# Comprobar el estado y una vista previa autorizada.
```

Se verificó la generación y el roundtrip con la caché activa; después se limpió con `config:clear` para continuar las pruebas.

## Uso, permisos y privacidad

| Actor | Acciones |
|---|---|
| Visitante | Solo atención general, sin entidades ni datos privados; límite de 15 solicitudes/minuto |
| CLIENTE | Consultar paquetes y solicitar cotización; consultar sus propias cotizaciones, pagos, reservas, boletos e itinerarios; destino comercial |
| COUNTER | Compartir cotización, seguimiento vigente, reserva confirmada, itinerario, boleto, recordatorio futuro y opinión de reserva completada; comunicar pagos registrados y saldos |
| CONTABILIDAD | Saldos, regularizaciones y pagos registrados; confirmar únicamente pagos validados |
| GERENTE | Acciones de personal, administración y diagnóstico ficticio protegido |

La autorización comprueba usuario y rol activos. Las rutas del portal verifican titularidad contra persona/cliente. Las confirmaciones contables requieren pago `VALIDADO` con importe neto positivo, cotización aceptada y reserva no cancelada; los pagos pendientes no se presentan como validados. Seguimiento exige cotización vigente no vencida; recordatorio exige reserva confirmada y salida futura activa; opinión exige reserva completada.

La vista previa muestra cliente, destinatario enmascarado, tipo, mensaje y modo de pruebas. Abrir/copy vuelven a comprobar permisos, estado y configuración; un HMAC detecta cambios desde la vista previa. Generar o abrir enlaces no modifica ventas, pagos, reservas ni cupos. Solo el usuario decide enviar dentro de WhatsApp. Copiar usa el portapapeles del navegador y registra la acción reportada por ese navegador.

Los PDF se descargan mediante rutas autenticadas existentes o la nueva descarga del mismo boleto. El personal debe revisar y adjuntar el archivo manualmente. No se publicaron comprobantes, DNI, cuentas, tarjetas, enlaces de producción ni URLs privadas para incluirlos en WhatsApp. No se alteró la plantilla ni el contenido histórico del boleto.

El historial guarda responsable/rol, entidad/ID, tipo/plantilla, proveedor, modo, teléfono enmascarado, acción, resultado y fecha Perú. No guarda texto completo, URL completa, documentos ni secretos. Acciones: `GENERADO`, `COPIADO`, `REDIRECCION_SOLICITADA`, `FALLO_GENERACION` y cambios administrativos. Ninguna equivale a enviado/entregado/leído. El gerente ve la actividad global; el personal ve la propia, con filtros por fechas, tipo y responsable.

Las acciones POST mantienen CSRF. Las plantillas rechazan código, HTML, variables no autorizadas y URLs libres; Blade escapa el contexto. El destino externo se construye exclusivamente en `ClickToChatProvider` y se verifica con `WhatsAppLink`: HTTPS, host exacto `api.whatsapp.com`, ruta `/send`, teléfono autorizado y parámetros conocidos, sin credenciales, puerto, fragmentos ni parámetros duplicados. No se aceptan URLs aportadas por el navegador. Las acciones autenticadas están limitadas y los mensajes/preview usan `private, no-store` y `no-referrer`. No hay scraping, sesiones QR, envíos automáticos ni nuevas dependencias externas.

## Rutas agregadas

Todas se declaran en `routes/whatsapp.php`, incluido por `routes/web.php` bajo el middleware web:

| Método | Ruta | Acceso |
|---|---|---|
| GET | `/contacto/whatsapp` | Atención general pública |
| POST | `/contacto/whatsapp/accion` | Atención general, CSRF |
| GET | `/whatsapp/preparar/{type}/{entity?}/{id?}` | Sesión y policy contextual |
| POST | `/whatsapp/accion/{type}/{entity?}/{id?}` | Sesión, CSRF, policy y revalidación |
| GET | `/whatsapp/reservas/{id}/documento` | Titular o Gerente/Counter; fuera de pruebas |
| GET | `/whatsapp/saldos` | Gerente/Counter/Contabilidad; selección de contexto |
| GET, PUT | `/whatsapp/configuracion` | Gerente |
| PUT | `/whatsapp/plantillas/{code}` | Gerente |
| POST | `/whatsapp/plantillas/{code}/restaurar` | Gerente, CSRF |
| GET | `/whatsapp/historial` | Personal; visibilidad según policy |

## Trazabilidad funcional

Los nombres de archivos de servicios se refieren a `app/Modules/WhatsApp/Services/`; las vistas a `resources/views/`. La tabla detalla evidencia automática del servidor; la comprobación dentro del cliente WhatsApp sigue pendiente en todos los flujos.

| WA | Funcionalidad y archivos principales | Permisos | Evidencia exacta | Estado |
|---|---|---|---|---|
| 01 | `whatsapp/floating.blade.php`, `WhatsAppSettings.php` | General | `WhatsAppPortalTest::test_visitante_dispone_de_atencion_publica_sin_acceso_a_datos_comerciales` | COMPLETADO Y VERIFICADO en web local |
| 02 | `portal/tours.blade.php`, `WhatsAppContext.php` | Cliente/Counter/Gerente | `WhatsAppPortalTest::test_consulta_y_solicitud_de_paquete_respetan_actividad_y_no_crean_cotizaciones` | COMPLETADO Y VERIFICADO |
| 03 | Misma vista, plantilla `solicitar_cotizacion` | Cliente/Counter/Gerente | Mismo test anterior | COMPLETADO Y VERIFICADO; solicitud asistida |
| 04 | `cotizaciones/index.blade.php`, contexto/preview | Counter/Gerente | `WhatsAppActionsTest::test_copia_y_apertura_se_registran_sin_cambiar_estado_ni_confirmar_envio` | COMPLETADO Y VERIFICADO |
| 05 | `reservas/index.blade.php`, `WhatsAppContext.php` | Counter/Gerente | `WhatsAppActionsTest::test_reserva_itinerario_recordatorio_y_opinion_respetan_estados_reales` | COMPLETADO Y VERIFICADO |
| 06 | `whatsapp/preview.blade.php`, `Ventas/Services/ReservaVoucherService.php` | Titular/Counter/Gerente | `WhatsAppActionsTest::test_permiso_por_rol_idor_y_descarga_privada_del_boleto` | IMPLEMENTADO, PENDIENTE DE VALIDACIÓN MANUAL del adjunto |
| 07 | `pagos/index.blade.php`, `WhatsAppFinancialContext.php` | Personal autorizado | `WhatsAppAccountingTest::test_saldo_y_abonado_reutilizan_calculo_neto_de_devoluciones_sin_datos_privados` | COMPLETADO Y VERIFICADO |
| 08 | Misma vista/servicio, policy contable | Contabilidad/Gerente | `WhatsAppAccountingTest::test_confirmacion_solo_por_contabilidad_o_gerente_y_pago_validado_no_devuelto` | COMPLETADO Y VERIFICADO |
| 09 | `reservas/index.blade.php`, contexto de salida | Counter/Gerente | `WhatsAppSecurityTest::test_itinerario_y_recordatorio_conservan_contexto_de_salida_y_omiten_tramos_cancelados` | COMPLETADO Y VERIFICADO; preparación manual |
| 10 | Itinerario de producto/reserva, vistas portal/reservas | Titular/Counter/Gerente | Mismo test anterior y `WhatsAppPortalTest::test_portal_incluye_botones_contextuales_en_catalogo_detalle_cotizaciones_pagos_y_reservas` | COMPLETADO Y VERIFICADO |
| 11 | `WhatsAppSettings.php`, controller/settings | Gerente | `WhatsAppAdministrationTest::test_gerente_guarda_configuracion_unicode_y_audita_sin_secretos` | COMPLETADO Y VERIFICADO |
| 12 | Renderer, defaults, modelo/controller de plantillas | Gerente | `WhatsAppAdministrationTest::test_persistencia_unicode_edicion_desactivacion_restauracion_y_semilla_idempotente` | COMPLETADO Y VERIFICADO |
| 13 | `WhatsAppAudit.php`, controller/history | Gerente/global; personal/propio | `WhatsAppSecurityTest::test_historial_filtra_por_fecha_tipo_y_responsable_sin_exponer_otro_personal` | COMPLETADO Y VERIFICADO |
| 14 | Plantilla seguimiento y cotizaciones | Counter/Gerente | `WhatsAppActionsTest::test_seguimiento_solo_para_cotizaciones_pendientes_no_vencidas` | COMPLETADO Y VERIFICADO |
| 15 | Plantilla satisfacción y reservas | Counter/Gerente | `WhatsAppActionsTest::test_reserva_itinerario_recordatorio_y_opinion_respetan_estados_reales` | COMPLETADO Y VERIFICADO; preparación manual |

No se inventaron entidades o procesos de origen. Las funcionalidades de salida, itinerario, cotización, pago y boleto ya tenían origen en el sistema. No hay pendientes de código para el alcance Click to Chat documentado. La validación física y la operación comercial autorizada siguen pendientes; Cloud API es preparación futura, no una integración completa.

## Matriz de pruebas obligatorias

| Requisito de prueba | Evidencia exacta |
|---|---|
| 1–3: teléfonos PE/extranjeros/inválidos | `WhatsAppCoreTest::test_normaliza_telefonos_sin_duplicar_pais`, `test_rechaza_telefonos_invalidos` (datasets) |
| 4–10: enlaces, UTF-8, emojis simples/compuestos, tildes, saltos, codificación única | `WhatsAppCoreTest::test_enlace_conserva_unicode_compuesto_tildes_saltos_y_porcentajes_una_sola_vez`, `test_rechaza_contenido_corrupto_o_previamente_codificado` |
| 11: persistencia Unicode PostgreSQL | `WhatsAppAdministrationTest::test_persistencia_unicode_edicion_desactivacion_restauracion_y_semilla_idempotente` |
| 12–14: interpolación, ausencias y variables prohibidas | `WhatsAppCoreTest::test_plantilla_interpolada_omite_lineas_sin_datos`, `test_rechaza_variables_desconocidas_codigo_y_enlaces`, `test_rechaza_placeholders_inyectados_desde_el_contexto` |
| 15: activación/desactivación | `WhatsAppAdministrationTest::test_disponibilidad_respeta_interruptores_y_configuracion_incompatible`, `WhatsAppPortalTest::test_desactivacion_y_plantilla_inactiva_ocultan_acciones_y_bloquean_generacion` |
| 16–18: modo prueba, destinatario técnico, bloqueo de datos reales | `WhatsAppActionsTest::test_prueba_redirige_solo_al_numero_tecnico_y_no_expone_datos_reales_ni_plantillas_personalizadas` |
| 19–22: permisos por rol y propiedad | `WhatsAppAdministrationTest::test_solo_gerente_administra_y_personal_solo_ve_su_historial`, `WhatsAppActionsTest::test_permiso_por_rol_idor_y_descarga_privada_del_boleto`, `WhatsAppPortalTest::test_cliente_solo_consulta_documentos_propios_y_destino_es_el_numero_comercial`, `WhatsAppAccountingTest::test_confirmacion_solo_por_contabilidad_o_gerente_y_pago_validado_no_devuelto` |
| 23: acciones sin cambio de estado comercial | `WhatsAppActionsTest::test_copia_y_apertura_se_registran_sin_cambiar_estado_ni_confirmar_envio` |
| 24: pago confirmado solo tras validación | `WhatsAppAccountingTest::test_confirmacion_solo_por_contabilidad_o_gerente_y_pago_validado_no_devuelto` |
| 25: documentos privados | `WhatsAppActionsTest::test_permiso_por_rol_idor_y_descarga_privada_del_boleto` |
| 26: historial | `WhatsAppSecurityTest::test_historial_filtra_por_fecha_tipo_y_responsable_sin_exponer_otro_personal` |
| 27–28: Cloud y automatización externa bloqueadas | `WhatsAppCoreTest::test_cloud_permanece_bloqueada`, `test_contratos_cloud_no_envian_ni_aceptan_eventos_simulados`; `Http::assertNothingSent` en preparación de prueba |
| 29: configuración sensible | `WhatsAppAdministrationTest::test_no_permite_secretos_numero_tecnico_ni_horarios_invalidos`, `WhatsAppSecurityTest::test_produccion_no_reutiliza_numero_de_pruebas_y_bloquea_proveedor_no_autorizado` |
| 30: regresión | Suite completa, 191 pruebas / 795 aserciones; originales sin modificaciones |
| Seguridad adicional | `WhatsAppActionsTest::test_rutas_requieren_sesion_csrf_y_destinos_conocidos`, `test_revalida_estado_plantilla_y_fingerprint_antes_de_abrir`; `WhatsAppPortalTest::test_vista_previa_escapa_contenido_contextual_y_limita_peticion_publica`; `WhatsAppSecurityTest::test_usuarios_y_roles_inactivos_no_administran_ni_consultan_historial`, `test_publico_tambien_requiere_csrf_y_no_puede_resolver_contextos_privados` |

La ejecución inicial obtuvo 116 correctas y 4 fallos por GD deshabilitado. Tras habilitar GD en configuración temporal, la línea base limpia fue 120/504. Al terminar la implementación: **191 correctas, 795 aserciones**, sin pruebas originales modificadas. Pasaron Pint sobre los archivos nuevos, sintaxis de los PHP modificados, compilación Blade, listado de rutas y `git diff --check`. Se comprobó instalación idempotente, UTF-8 y caché de configuración. Las evidencias de commits y archivos están en [WHATSAPP_EVIDENCIAS.md](WHATSAPP_EVIDENCIAS.md).

## Validación manual pendiente

1. Gerente: habilitar modo de pruebas técnico y abrir **Diagnóstico Unicode con datos ficticios**. Debe aparecer el prefijo de prueba y el mensaje con Tacna/Tarata, fecha de ejemplo, importes ficticios, emojis y tildes. La sección de diagnóstico debe indicar coincidencia exacta.
2. Copiar el texto y comparar saltos, ñ/Ñ, ¿/¡ y emojis. El historial debe indicar COPIADO, modo prueba y destinatario enmascarado.
3. El propietario abre WhatsApp Web desde la vista previa; comprobar destinatario y contenido antes de decidir cualquier envío. Repetir en Android e iOS, usando la app instalada y la cuenta autorizada. Probar `🏝️` y emojis de cuatro bytes; no confundir stickers multimedia con texto Unicode.
4. Registrar plataforma/versión, fecha, resultado por emoji, captura anonimizada y cualquier discrepancia. No incluir números o conversaciones personales en Git.
5. Probar manualmente el adjunto del boleto descargado con una reserva de demostración autorizada, fuera del modo de prueba únicamente en un entorno controlado. Nunca publicar el documento ni convertirlo en enlace público.

Estas pruebas en WhatsApp Web/Android/iOS, el adjunto real y la verificación visual completa de paneles autenticados se clasifican **IMPLEMENTADO, PENDIENTE DE VALIDACIÓN MANUAL**. No se afirma que hayan sido ejecutadas en dispositivos físicos.

## Cloud API y automatizaciones: preparación futura

`WhatsAppCloudTransportInterface` declara texto, plantillas aprobadas, documentos/imágenes/stickers, consentimiento, claves de idempotencia, verificación y procesamiento de webhooks. Cada método del proveedor actual lanza una excepción; no devuelve éxitos simulados, no consume HTTP y no existe una ruta de webhook WhatsApp. Activar una variable no habilita el proveedor.

Para una etapa posterior autorizada: implementar transporte oficial, almacenamiento seguro de tokens, validación de firma sobre cuerpo original (`X-Hub-Signature-256`), alta/verificación de webhook, deduplicación de eventos, estados de entrega basados en evidencia, consentimiento persistente y preferencias de contacto. Agregar colas y reintentos con límites/idempotencia y pruebas aisladas antes de programar automatizaciones. Verificar entonces la versión vigente de Graph API, políticas, ventanas de atención, requisitos de plantillas y precios aplicables; no se fijan tarifas o reglas comerciales potencialmente obsoletas en esta implementación.

Referencias primarias: [Click to Chat de WhatsApp](https://faq.whatsapp.com/5913398998672934/), [webhooks de Meta](https://developers.facebook.com/docs/graph-api/webhooks/getting-started/), [verificación de webhooks del SDK oficial alojado por Meta](https://whatsapp.github.io/WhatsApp-Nodejs-SDK/api-reference/webhooks/start/). La normalización sigue la estructura [E.164 de ITU](https://www.itu.int/rec/T-REC-E.164/en), sin sustituir la validación de cuenta activa.

Estado: **PREPARADO PARA INTEGRACIÓN FUTURA**. Recordatorios, seguimiento y satisfacción son acciones asistidas del personal en V1; no se programaron envíos automáticos.


## Cierre Unicode e integración revisada — 02/12/2026

El enlace alternativo sigue siendo Click to Chat. No activa Cloud API ni requiere credenciales de Meta. `WhatsAppLink::parameters` analiza la consulta con `parse_str`; sus valores ya están decodificados y no se aplica `rawurldecode` nuevamente. El diagnóstico del gerente muestra el texto ficticio recuperado, coincidencia exacta, UTF-8, ausencia de U+FFFD, saltos, host y ruta, conservando el teléfono enmascarado.

La vista previa conserva **Abrir WhatsApp** y **Copiar mensaje**, e incorpora **Abrir conversación sin mensaje**. La tercera acción utiliza el mismo teléfono autorizado, sin parámetro `text`, y permite pegar manualmente el contenido. Las tres acciones revalidan configuración, permisos, estado y fingerprint; las acciones POST conservan CSRF. Las aperturas se registran como `REDIRECCION_SOLICITADA`, que no acredita apertura efectiva, envío, entrega ni lectura.

Regresión ejecutada: rama WhatsApp 228 pruebas/925 aserciones; estabilización 135/557; árbol temporal con el último origin/main `f39fae6` y resolución de compatibilidad 260/1212; instalación Docker aislada 260/1212. Sin fallos ni omisiones. Los resultados de 192/798 y 200/829 son históricos. Los avisos simulados de Culqi y DomPDF pertenecen a pruebas de fallo controlado; no representan operaciones reales.

La rama principal remota incorpora ahora los PR aprobados de lista de espera, reprogramaciones, asistencia y RF06–RF10. La corrección de RF08/CU15 de `main` exige salida para TOUR_LOCAL y utiliza `COT-AAAAMMDD-HHMMSS-XXXX`; sus pruebas pasaron en la combinación. Los fixtures WhatsApp aportan una salida futura y no relajan estas reglas. El mapa turístico, Inti y los flujos originales se mantienen.

La adaptación de los avisos editables de reprogramación se conserva en el árbol temporal de integración y su parche revisable. Usa `prepareOperational` para aplicar permisos, reserva confirmada, proveedor central y destinatario ficticio en prueba; mantiene la edición autorizada y las confirmaciones existentes. Debe aplicarse al sincronizar la rama WhatsApp después de aprobar e integrar estabilización. No se ha fusionado `main` ni publicado este árbol temporal.

Aceptación manual: actualizar el navegador, abrir el diagnóstico y comprobar el enlace generado dentro de WhatsApp Web y móvil sin enviar mensajes. Verificar copia/pegado, la alternativa sin mensaje, historial/filtros, roles, plantillas/horarios, datos ficticios y adjunto exclusivamente ficticio. No desactivar modo de pruebas para descargar documentos reales. La prueba humana anterior del enlace alternativo no sustituye esta aceptación.

La última actualización remota `f39fae6` incorpora los cuatro informes FD01–FD04 aprobados en el PR #5. Se conservaron sin alteraciones en el árbol de revisión; no cambia el código ejecutable validado con los PR #1–#4.
