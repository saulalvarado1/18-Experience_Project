# Entrega web para Saúl

No se ha realizado el despliegue. Las pruebas manuales de WhatsApp Web/móvil, emojis, copia/pegado y apertura con/sin mensaje fueron aprobadas por la responsable el 02/12/2026. No es necesario repetirlas para integrar estas ramas.

## Plataforma y persistencia

El sistema requiere un servidor con PHP 8.2/Apache y PostgreSQL 16; GitHub Pages solo sirve el simulador HTML, no ejecuta Laravel. La imagen Docker instala las extensiones y dependencias desde el lock. Usar un dominio público con HTTPS; `APP_URL` y los enlaces `/storage` deben llevar ese dominio, no el localhost del visitante.

Los volúmenes `18exp_pgdata` y `app_storage` conservan PostgreSQL, sesiones y documentos entre recreaciones. Mantener el mismo `COMPOSE_PROJECT_NAME` y archivo de entorno. Respaldar PostgreSQL y documentos antes de actualizar; no ejecutar `down -v`, `migrate:fresh` ni reimportar el snapshot sobre datos existentes. La actualización es `app:database-upgrade --yes`, después de revisar destino/respaldo.

## Entorno privado del servidor

Crear un archivo `.env.docker.web` fuera del seguimiento, con permisos solo del administrador, a partir de `.env.docker.example`. No copiar los secretos de desarrollo. Configurar:

```dotenv
DOCKER_ENV_FILE=.env.docker.web
COMPOSE_PROJECT_NAME=18experience-web
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMINIO_AUTORIZADO
APP_PORT=8000
APP_TIMEZONE=America/Lima
DB_TIMEZONE=America/Lima
DB_HOST=db
DB_PORT=5432
DB_DATABASE=db_18_experience
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
TRUSTED_PROXIES=IP_O_CIDR_REAL_DEL_PROXY
WHATSAPP_ENABLED=false
WHATSAPP_PROVIDER=click_to_chat
WHATSAPP_TEST_MODE=false
WHATSAPP_TEST_NUMBER=
WHATSAPP_BUSINESS_NUMBER=
WHATSAPP_COUNTRY_CODE=51
WHATSAPP_TIMEZONE=America/Lima
WHATSAPP_CLOUD_API_ENABLED=false
```

Completar también `APP_KEY`, `DB_USERNAME` y `DB_PASSWORD` con secretos nuevos para una instalación nueva. En una instalación existente conservar su clave vigente y credenciales salvo rotación coordinada. No imprimir el entorno expandido de Compose en reportes. Mantener vacías las credenciales Meta y no activar servicios de pagos o IA externos sin configuración/autorización propias.

## HTTPS y acceso desde Internet

El Compose mantiene Apache y PostgreSQL publicados solo en la interfaz loopback del servidor. Publicar únicamente el proxy TLS en 80/443; nunca exponer PostgreSQL a Internet. Configurar DNS, certificado válido y renovación en el proxy elegido. Un proxy en el mismo host puede dirigir tráfico al puerto privado 8000 del servidor; esto no hace que el navegador remoto dependa de su propio localhost.

Configurar `TRUSTED_PROXIES` exclusivamente con la IP/CIDR real desde la que el proxy llega a Laravel (puede ser la puerta de enlace de Docker). El proxy debe conservar el Host público y establecer `X-Forwarded-Proto: https` y el puerto 443. No confiar en `*` ni en cabeceras aportadas directamente por clientes. La configuración vacía conserva el comportamiento local sin confiar en proxies.

Antes de abrir el dominio, comprobar el formulario de login y sus recursos: deben apuntar al dominio HTTPS y la cookie de sesión debe ser Secure. El soporte se prueba con un proxy autorizado y se rechaza la suplantación de esquema/Host desde otro origen. Certificado, DNS y conectividad reales se validan al desplegar; no se certifican sin acceso al servidor.

## Preparación y actualización

Los siguientes comandos son para el servidor de Saúl; no se ejecutaron aquí:

```bash
docker compose --env-file .env.docker.web config --quiet
docker compose --env-file .env.docker.web build app
# Base nueva: la primera inicialización crea esquema/catálogos, sin usuarios históricos.
docker compose --env-file .env.docker.web up -d db
# Solo con respaldo y destino revisados; también conserva datos de instalaciones existentes.
docker compose --env-file .env.docker.web run --rm --no-deps --entrypoint php app artisan app:database-upgrade --yes
docker compose --env-file .env.docker.web up -d app
docker compose --env-file .env.docker.web exec --user www-data app php artisan app:database-check
docker compose --env-file .env.docker.web exec --user www-data app php artisan config:cache
docker compose --env-file .env.docker.web exec --user www-data app php artisan view:cache
```

Esperar que PostgreSQL esté healthy antes de actualizar. En una instalación vacía, provisionar la cuenta autorizada de Gerencia mediante los servicios existentes y una consola privada antes de habilitar acceso comercial; no usar las cuentas ficticias en producción. La clave existente nunca debe regenerarse indiscriminadamente.

## WhatsApp local, web restringida y comercial

- Click to Chat y las 19 plantillas se mantienen; Cloud API sigue deshabilitada. Counter y Gerente son responsables de atención. Gerencia administra número, horarios y plantillas. No se modifica el horario guardado: el seeder conserva configuraciones y personalizaciones existentes.
- La prueba web debe ser otro proyecto/base/volúmenes, con `APP_ENV=staging`, `APP_DEBUG=false`, HTTPS y acceso restringido en el proxy a **todo** el sitio mediante autenticación o lista de acceso. Configurar allí `WHATSAPP_ENABLED=true`, `WHATSAPP_TEST_MODE=true`, el número técnico autorizado únicamente en el archivo privado y número comercial vacío. No publicar ese archivo ni el número.
- Usar exclusivamente datos ficticios. Si la base de staging está vacía, el comando existente de demostración puede ejecutarse una vez como proceso `APP_ENV=testing` sobre esa base aislada, con `LOCAL_DEMO_PASSWORD` privado de al menos 16 caracteres; no cambia el entorno del servicio ni sobrescribe cuentas. No ejecutar esta preparación sobre la base comercial.
- En comercial mantener WhatsApp desactivado hasta disponer del número oficial autorizado. Después Gerencia configura ese número y activa el módulo; habilitar también el interruptor técnico, con `WHATSAPP_TEST_MODE=false`, número técnico vacío y Cloud API false. Recrear solo app y actualizar la caché si cambian variables del contenedor.
- Los enlaces abren borradores; la persona verifica destinatario y decide el envío. No hay envíos automáticos ni confirmaciones de entrega. La cuenta remitente depende del WhatsApp abierto, no de `APP_URL`.

## Credenciales históricas: aviso para Saúl

El historial de Git contiene una antigua configuración local con APP_KEY y credenciales de webhook/base. Se retiró del seguimiento y no debe reutilizarse. Las credenciales locales se renovaron previamente; no se reescribió el historial para conservar los commits académicos. Crear secretos distintos para el servidor y revisar con los responsables cualquier uso externo anterior. Si existió, coordinar rotación de claves/webhooks antes de abrir ese entorno, cuidando datos cifrados y sesiones. Nunca subir `.env`, respaldos ni secretos a GitHub o a la imagen.

Referencias: [Laravel y proxies HTTPS](https://laravel.com/docs/12.x/requests#configuring-trusted-proxies), [Docker y volúmenes](https://docs.docker.com/engine/storage/volumes/).
