# Evidencias de estabilización

Fecha: 01/12/2026, America/Lima. Base revisada: origin/main f84b020. main local permanece en 9dae6f6. No se realizaron push ni fusiones de ramas; la validación conjunta utiliza un árbol temporal.

## Resultados ejecutados

| Alcance | Pruebas | Aserciones | Fallos / omisiones |
|---|---:|---:|---:|
| Estabilización, incluido aislamiento de pruebas | 128 | 535 | 0 / 0 |
| WhatsApp corregido | 192 | 798 | 0 / 0 |
| Árbol combinado con main, estabilización y WhatsApp | 200 | 829 | 0 / 0 |

Las 195 pruebas / 814 aserciones anteriores son referencia histórica. Las cinco pruebas nuevas de infraestructura aportan quince aserciones; no se eliminaron ni debilitaron pruebas existentes. La combinación conserva las 120 pruebas originales y los tres casos adicionales de geolocalización de Saúl.

Se corrigió una interferencia real del entorno Docker: las variables de caché/sesión inyectadas prevalecían sobre las opciones de PHPUnit y provocaban HTTP 429 entre casos. Ahora se fuerzan env y server, manteniendo las pruebas reales de throttling. Se añadió una comprobación de los cinco valores efectivos de aislamiento. Las pruebas y mantenimiento se ejecutan como www-data; la caché de PHPUnit se ubica en storage para evitar archivos inaccesibles a Apache.

La instalación nueva de estabilización crea 21 tablas y 2 vistas; con WhatsApp crea 24 tablas y 2 vistas, 75 restricciones validadas, 46 índices y 22 secuencias. Se encontraron los objetos esperados y UTF8. WhatsApp instala 19 plantillas. El fixture heredado no se importa por defecto ni se incorpora a la imagen.

Se ejecutó la actualización dos veces sobre una base aislada con registros heredados: se conservaron conteos y hashes de las columnas originales de 20 tablas. Se verificó además la repetición sobre el esquema completo de 24 tablas. La reparación histórica de fechas no se aplicó automáticamente.

La prueba de reinicio comparó el contenido de las 24 tablas, incluida una plantilla y horario personalizados de WhatsApp: idéntico antes/después. La recuperación del entorno original también conservó los datos tras reiniciar PostgreSQL y Laravel.

Se verificaron 29 comprobaciones HTTP con cuentas ficticias: login de Gerente, Counter, Contabilidad y Cliente, páginas autorizadas, rechazo 403 de accesos ajenos y registro de un cliente ficticio. No se abrieron conversaciones WhatsApp ni se enviaron mensajes reales. Los avisos de errores de pasarela dentro de los logs de PHPUnit pertenecen a escenarios simulados de las pruebas.

## Seguridad y recuperación

El propietario confirmó que la APP_KEY y credenciales históricas solo se utilizaron en desarrollo local. `.env.docker` se retiró del seguimiento; se conserva una copia privada. Solo las dos plantillas públicas `.env.example` y `.env.docker.example` permanecen versionadas. El escaneo focalizado no encontró los valores históricos ni tokens reconocibles en los archivos de texto actuales examinados. El historial no fue reescrito y sigue conteniendo las versiones anteriores.

El entorno recuperado genera una APP_KEY nueva y contraseña PostgreSQL propia. Se comprobó que la contraseña anterior es rechazada y la nueva conecta; APP_PREVIOUS_KEYS está vacío. Las credenciales no aparecen en el entorno ni historial de construcción de la imagen y los archivos locales de entorno no están incorporados en ella. No se modificó la APP_KEY de Windows ni credenciales de producción. Las credenciales Culqi/webhook están vacías en el nuevo entorno local de simulación; su procedimiento de rotación coordinada está documentado para una intervención futura autorizada si fuera necesario.

Se respaldaron base y roles antes de intervenir. El volumen original `18-experience_project_18exp_pgdata` tenía cero tablas de aplicación y se reutilizó por su nombre exacto: no se eliminó ni reemplazó. La aplicación anterior nunca había arrancado. La importación compatible con PostgreSQL 16, incrementos y creación de cuentas ficticias se realizaron después de comprobar ese estado. Se preservó también la imagen anterior para reversión, sin reutilizar sus credenciales.

El puerto 5433 estaba ocupado por PostgreSQL de Windows. El Docker recuperado publica PostgreSQL en 127.0.0.1:5548 y la aplicación en http://localhost:8000; no se cambiaron los servicios de Windows. La configuración de ejecución permanece en el archivo local ignorado `.env.docker.recovered` del directorio de validación conjunta; no utilizar el archivo heredado de la rama WhatsApp para gestionar este entorno.

Las validaciones independientes usaron los proyectos 18exp-stab (8086/5546) y 18exp-combined (8087/5547), con volúmenes propios. El generador rechaza sobrescribir configuraciones, el preparador de pruebas rechaza una base existente, una base vacía falla el healthcheck y una APP_KEY vacía impide el arranque. El comando de demostración rechaza producción. Los scripts PowerShell se guardan en UTF-8 con BOM para compatibilidad con Windows PowerShell 5; PHP/Blade mantienen UTF-8 sin BOM.

## Funcionalidades y pendientes

La regresión cubre autenticación, roles, clientes, destinos, productos, salidas, cotizaciones/PDF, reservas/pasajeros, pagos/devoluciones, portal, reportes y auditoría. Se preservan el mapa turístico e Inti de Saúl. No se incorporaron ramas de Miranda ni se modificaron servicios comerciales durante la estabilización.

WA-01–WA-15 conservan su evidencia automatizada de atención, consultas, cotización, reserva, boleto privado, pagos/saldo, recordatorio, itinerario, configuración, plantillas, historial, seguimiento y satisfacción. Cloud API permanece false y bloqueada; proveedor Click to Chat y modo de pruebas. Se verifican propiedad de documentos, Unicode y permisos. No se declaran hechas las pruebas físicas o externas.

RF08/CU15 sigue parcialmente pendiente: la cotización admite id_salida nulo y la reserva solo bloquea cupos para detalles con salida; además se usa COT-año-correlativo frente al formato alternativo del SRS. El impacto es operativo: un servicio sin salida no vincula fecha/capacidad a una salida programada. Requiere decisión de Gerencia sobre servicios a pedido y obligatoriedad de salida. Es comportamiento heredado de main y no se declara resuelto ni se cambia en esta etapa. No se detectaron regresiones nuevas de RF01–RF15.

Pendientes: pruebas del propietario en WhatsApp Web/Android/iOS, borradores sin envíos reales, adjunto manual de un PDF ficticio y aceptación visual completa en dispositivos. La lista exacta está en [DOCKER_SEGURO.md](DOCKER_SEGURO.md). Con los bloqueos técnicos cerrados, el dictamen es **APTO CON VALIDACIONES MANUALES PENDIENTES** para estas correcciones; la decisión comercial de RF08 y la autorización de integración corresponden al propietario.

## Revisión y publicación

Consultar los hashes definitivos con `git log --oneline origin/main..fix/docker-security-stabilization` y `git log --oneline origin/feature/whatsapp-integration..feature/whatsapp-integration`. Se conservan los siete commits publicados de WhatsApp y 8e08301; se añade b3be316 para el bloque de snapshot WhatsApp compatible con PostgreSQL 16.

La documentación se reorganizó para conservar las instrucciones de ambos PR sin conflicto en README. Publicar y revisar primero estabilización; después WhatsApp sobre la base actualizada. La combinación temporal no sustituye la aprobación de merge. Cualquier cambio posterior de main requiere repetir comparación y comprobaciones afectadas.

Las evidencias completas y respaldos privados de esta sesión se guardan fuera del contenido versionado. No se incluyen números técnicos personales, tokens, contraseñas, logs sensibles, `.agents/` ni instrucciones originales del encargo en estos commits.


## Actualización del cierre — 02/12/2026

Resultados nuevos: estabilización 135 pruebas/557 aserciones; WhatsApp 228/925; combinación con origin/main f39fae6 e instalación Docker aislada 260/1212 en ambos casos, sin errores, fallos ni omisiones. Las cifras anteriores son históricas. Los cinco PR ya aprobados en main y sus cuatro informes FD01–FD04 se preservan.

Se amplió la lista explícita de incrementos opcionales y sus comprobaciones para comprobantes, lista de espera, reprogramaciones y asistencia, conservando los scripts de sus autores. Los scripts SQL se ejecutan en una transacción Laravel sin permitir que sus delimitadores externos confirmen prematuramente cambios. Una prueba verifica la reversión completa ante un incremento posterior inválido.

La actualización de bases existentes añade únicamente la estructura de geolocalización mediante 2026_12_02_destinos_geolocalizacion_estructura.sql: no vuelve a rellenar coordenadas vacías ni sobrescribe valores personalizados. La instalación nueva conserva el incremento original de coordenadas aprobado en main. Se añadió una regresión con latitud vacía, longitud personalizada y radio personalizado, repetida dos veces. En el entorno local se restituyeron desde el respaldo tres filas cuyo llenado se detectó durante la verificación; todas las filas anteriores se conservaron.

La instalación aislada completa tiene 30 tablas, dos vistas, cuatro usuarios ficticios y 19 plantillas. El reinicio mantuvo todos los hashes de registros. Una copia aislada del respaldo operativo pasó dos actualizaciones sin cambiar columnas ni registros previos. PostgreSQL local conserva 5548 y su volumen/contenedor originales; no se cambian credenciales ni se borran registros.

El árbol temporal resuelve los conflictos de README, entrypoint y fixture. No se ha fusionado main ni publicado ramas. PR01 debe integrarse primero con Create a merge commit; después se incorporará ese main en WhatsApp, se aplicará la compatibilidad del editor de reprogramaciones ya probada y se repetirán las comprobaciones. No usar squash, force push ni reconstrucción de la base.

La propietaria confirmó en esta conversación que las claves históricas solo se usaron en desarrollo local. Esa declaración no equivale a una auditoría de producción ni a confirmación independiente de terceros; si otro responsable informa de uso externo, corresponde una rotación coordinada antes del despliegue. Los valores retirados siguen en el historial y no deben reutilizarse.
