# Instalación Docker y recuperación sin pérdida de datos

Verificado para PHP 8.2, Laravel 12 y PostgreSQL 16. Empresa: 18 Grados Sur, M & E Perú Travels S.A.C. Compose se configura para desarrollo local, con puertos publicados únicamente en 127.0.0.1.

## Fuente de verdad

El dominio usa `database/schema/pgsql-schema.sql`, catálogos `database/schema/datos-base.sql` e incrementos explícitos de `app/Support/DatabaseInstallation.php`. El arranque nuevo importa los dos primeros con ON_ERROR_STOP y transacción; después aplica incrementos idempotentes y comprueba tablas, vistas y columnas de geolocalización.

Las tres migraciones `0001_*` son plantillas del framework para `users`, caché y colas; no representan el esquema de negocio `usuario`. No se ejecutan ni se marcan falsamente como aplicadas. `migrate:status` puede indicar que falta la tabla `migrations`; no significa que falten tablas del dominio. Se usan sesiones/caché en archivos y cola síncrona. No ejecutar `composer setup`, `migrate:fresh`, rollback ni importación del snapshot para actualizar una instalación con datos.

Los dumps históricos provienen de PostgreSQL 18. Se reemplazó exclusivamente SET transaction_timeout, incorporado en 17 e incompatible con 16, conservando el resto de DDL, secuencias, restricciones, claves, índices y vistas. Se emparejó restrict/unrestrict en el fixture antiguo. Utilizar psql actualizado, como el de postgres:16-alpine verificado. El fixture con usuarios/ventas no se importa en una instalación nueva ni se incluye en la imagen.

`2026_11_12_zona_horaria.sql` es una reparación histórica excluida del arranque y actualización automáticos: requiere comprobar procedencia de fechas, marcador en ajuste_datos y respaldo. Se conservan los incrementos de geolocalización de Saúl.

## Instalación nueva

Requisitos: Git, Docker Desktop con motor Linux y PowerShell. Desde la raíz:

```powershell
powershell -ExecutionPolicy Bypass -File docker/Configure-Local.ps1
powershell -ExecutionPolicy Bypass -File docker/Verify-Configuration.ps1
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker exec app php artisan app:database-check
```

Abrir http://localhost:8000. El generador crea APP_KEY, DB_PASSWORD y LOCAL_DEMO_PASSWORD mediante aleatoriedad criptográfica y rechaza sobrescribir archivos existentes. La plantilla tiene secretos vacíos. Para aislar otro entorno:

```powershell
powershell -ExecutionPolicy Bypass -File docker/Configure-Local.ps1 -OutputPath .env.docker.prueba -ProjectName 18exp-prueba -AppPort 8086 -DbPort 5546
docker compose --env-file .env.docker.prueba up -d --build
```

Elegir puertos libres. El proyecto aísla contenedores, red y volúmenes. Conservar el mismo archivo: cambiar COMPOSE_PROJECT_NAME puede crear otra base y aparentar pérdida de datos. Las dependencias se instalan desde composer.lock y el código se incorpora al construir; reconstruir después de modificarlo. El árbol del host con `.env`, cachés y vendor no se monta. PostgreSQL y storage persisten en volúmenes.

Si Docker rechaza publicar 5433, comprobar si PostgreSQL de Windows u otro proceso ya lo utiliza. Elegir otro DbPort al generar un archivo nuevo o cambiar solamente DB_FORWARD_PORT del archivo existente, conservando APP_KEY y DB_PASSWORD. No desactivar servicios, firewall ni protecciones para forzar ese puerto.

La base nueva no contiene usuarios. Opcional, solo para demostración local sin cuentas:

```powershell
docker compose --env-file .env.docker exec app php artisan app:demo-setup
```

Crea admin, counter1, contabilidad1 y cliente_demo, dos clientes ficticios y catálogo de demostración. El propietario consulta la contraseña en LOCAL_DEMO_PASSWORD del archivo local; nunca se imprime ni debe pegarse en reportes. El comando rechaza producción y bases con usuarios. No modifica contraseñas existentes.

## Configuración y secretos

`--env-file` proporciona la interpolación de Compose; DOCKER_ENV_FILE selecciona el env_file que recibe el contenedor. El generador mantiene ambos consistentes. Verify-Configuration compara APP_KEY, DB_PASSWORD y LOCAL_DEMO_PASSWORD sin imprimirlos. Variables exportadas del shell tienen precedencia: corregirlas si se detectan diferencias.

APP_KEY y DB_PASSWORD vacíos bloquean el arranque. No hay contraseñas reutilizables de respaldo. No compartir `docker compose config` sin --quiet ni docker inspect completo: pueden mostrar el entorno expandido. `.env.docker` y variantes están ignorados y excluidos del contexto de construcción, junto con `.env`, credenciales Composer, cachés, registros y respaldos. No introducir secretos en Dockerfile, ARG, etiquetas, comandos guardados o documentación.

## Instalación existente y actualización

Comprobar contenedor, proyecto, servidor, base, usuario, esquemas y volumen exactos; revisar también las otras bases no plantilla. Respaldar datos/esquema con pg_dump -Fc y roles con pg_dumpall --globals-only; copiar los archivos fuera del contenedor y verificar pg_restore --list. Guardar todo en ubicación privada: los roles incluyen hashes sensibles.

Conservar APP_KEY y credenciales vigentes al preparar el entorno. No generar claves aleatorias indiscriminadamente. Tras comprobar respaldo y destino:

```powershell
docker compose --env-file .env.docker exec app php artisan app:database-upgrade --yes
docker compose --env-file .env.docker exec app php artisan app:database-check
```

`--yes` confirma revisión de destino y respaldo. No se reimporta el snapshot, no se borra información y no se reparan fechas históricas automáticamente. Cuando WhatsApp está presente se crean sus tablas y se usa el seeder idempotente, conservando plantillas/configuración. Los incrementos no se ejecutan al reiniciar Apache.

## Recuperación de un volumen con cero tablas

PGDATA puede existir aunque la inicialización SQL haya fallado; PostgreSQL omite entonces los scripts de primera instalación. pg_isready puede dar éxito sin esquema. El nuevo healthcheck consulta los objetos requeridos y el app vuelve a verificarlos antes de arrancar.

No usar down -v, volume prune, DROP DATABASE ni borrados de tablas. Si aparecen datos inesperados, detener la recuperación y revisar su procedencia.

1. Identificar el volumen mediante Mounts sin divulgar el entorno; consultar current_database(), current_user, esquemas y tablas en todas las bases no plantilla.
2. Respaldar base y roles; copiar y verificar los archivos privados.
3. Comprobar expresamente cero tablas de aplicación. Solo entonces importar snapshot y catálogos con psql -X -v ON_ERROR_STOP=1 --single-transaction y aplicar los incrementos del instalador. Si existen tablas, usar actualización incremental.
4. Reutilizar el volumen por su nombre real, sin sustituirlo. Cambiar el nombre del proyecto puede seleccionar otro volumen. Reemplazar uno con información requiere autorización.
5. Para rotar una contraseña local expuesta, actualizar coordinadamente rol PostgreSQL y entorno: cambiar POSTGRES_PASSWORD en Compose no cambia un rol ya existente. No incluir valores en el historial del shell ni logs.
6. Iniciar Laravel, comprobar login/datos ficticios, reiniciar ambos contenedores y comparar registros, configuración y plantillas.

El healthcheck concede 120 s de inicio para recuperaciones observadas de unos 75 s. El app tiene intentos acotados y falla si faltan objetos. Consultar logs de db/app y anonimizar antes de compartir.

## Rotación de credenciales históricas

El propietario confirmó el 01/12/2026 que las credenciales históricas se usaron únicamente en desarrollo local. Retirar `.env.docker` del seguimiento no elimina commits anteriores. No se reescribe historial ni se hace force push.

Laravel existente: inventariar Crypt, casts cifrados, cookies, sesiones y trabajos; respaldar y verificar recuperación; planificar recifrado antes de cambiar APP_KEY. Invalidar sesiones cuando corresponda. Si una migración autorizada necesita claves anteriores temporalmente, fijar fecha de retiro; nunca conservar indefinidamente una clave comprometida en APP_PREVIOUS_KEYS. La plantilla deja esa lista vacía. Las instalaciones nuevas tienen claves independientes.

Webhooks: generar otra credencial fuera de Git, coordinar proveedor y entorno, verificar rechazo de la anterior y peticiones anónimas, y aceptar solo eventos autenticados/reconsultados según la pasarela. No modificar producción sin autorización. Aquí se usa el simulador local y Culqi/webhook quedan sin credenciales; no se ejecutan eventos reales ni cambios en proveedores externos.

## Pruebas aisladas

No usar DB_DATABASE operativa. El preparador crea una base nueva terminada en _test, restaura exclusivamente el fixture de pruebas y aplica los incrementos y DemoTacnaSeeder con DB_DATABASE explícito. Rechaza bases existentes; elegir otro nombre para otra ejecución, sin borrar las anteriores. El fixture heredado está en docker/postgres/init/01-db_18_experience.sql; no es la fuente de datos de una instalación nueva.

```powershell
powershell -ExecutionPolicy Bypass -File docker/Prepare-TestDatabase.ps1 -EnvFile .env.docker -Database db_18exp_regresion_test -RunTests

# Para repetir la suite sobre esa base ya preparada:
docker compose --env-file .env.docker exec -T --user www-data -e APP_ENV=testing -e DB_DATABASE=db_18exp_regresion_test app php tests/Support/verify-incremental.php
docker compose --env-file .env.docker exec -T --user www-data -e APP_ENV=testing -e DB_DATABASE=db_18exp_regresion_test app php vendor/phpunit/phpunit/phpunit
```

verify-incremental rechaza producción y nombres sin _test; compara conteos/hashes de columnas originales y comprueba que repetir los incrementos no modifica registros. Los resultados reales se entregan en el informe, sin imponer una cifra artificial.

PHPUnit fuerza los valores de pruebas tanto en env como en server, porque Docker también expone variables a $_SERVER y Laravel consulta ese adaptador primero. Se mantienen los límites HTTP reales, pero caché/sesiones/correo se aíslan en memoria. Ejecutar mantenimiento y pruebas como www-data evita crear archivos de caché propiedad de root que Apache no pueda actualizar.

## WhatsApp: validación manual pendiente

Mantener Cloud API false y proveedor click_to_chat. Usar modo de pruebas, datos ficticios y número técnico autorizado únicamente en el entorno ignorado.

1. Atención: botón en login/portal, separación del formulario, horario abierto/cerrado y vista previa.
2. Gerente: días, horarios, plantillas con tildes, desactivación/restauración y rechazo de otros roles.
3. Counter: cotización vigente, seguimiento, reserva confirmada e itinerario. Cancelada no debe anunciarse confirmada; satisfacción exige reserva completada.
4. Contabilidad/Gerente: pago registrado/validado y saldo; Counter no confirma validaciones contables.
5. Cliente: documentos propios; descargar PDF autenticado sin publicar enlaces privados.
6. Historial: fecha, responsable, tipo y teléfono enmascarado; generar/copiar/abrir no equivale a entregar.
7. Unicode: comparar ñ/Ñ, áéíóú, ¿/¡, saltos, 👋, 🏝️ y 👩🏽‍💻. El propietario abre Web/Android/iOS autorizado y compara el borrador sin enviar datos reales. Registrar versión y evidencia anonimizada fuera de Git.
8. PDF: adjuntar un documento ficticio en entorno controlado autorizado. Las descargas reales están bloqueadas en modo de pruebas; no desactivarlo sobre datos reales para validar.
9. Responsive: 320/390/768/1280 px, teclado, zoom 200 % y orientación horizontal en dispositivos disponibles.

Estas pruebas de WhatsApp y dispositivos físicos no se declaran realizadas por la automatización.

## Referencias

- [Docker: interpolación y precedencia](https://docs.docker.com/compose/how-tos/environment-variables/variable-interpolation/).
- [Docker: variables del contenedor](https://docs.docker.com/compose/how-tos/environment-variables/set-environment-variables/).
- [PostgreSQL 17: transaction_timeout](https://www.postgresql.org/docs/17/release-17.html).


### Compatibilidad con el main aprobado y conservación de coordenadas

`app:database-upgrade --yes` aplica también los incrementos operativos disponibles y verifica sus tablas. En bases existentes utiliza el incremento de estructura de geolocalización del 02/12, que conserva incluso coordenadas vacías; el script original de coordenadas de referencia se conserva para la instalación nueva. Respaldar y revisar siempre el destino antes de actualizar. No reimportar el esquema completo sobre un volumen existente.

Los conflictos del entrypoint con main se resuelven conservando credenciales de ejecución, permisos acotados, verificación de esquema y actualizaciones incrementales explícitas. La función de los incrementos nuevos se mantiene en el instalador; no se recupera la copia insegura de .env ni la generación de APP_KEY sobre configuraciones existentes.
