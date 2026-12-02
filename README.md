# 18 Experience — Sistema de Gestión y Operaciones Turísticas

Sistema integral de gestión para la agencia de viajes y operador turístico **18 Grados Sur** (Tacna, Perú).

## 🚀 Características Principales

- **Seguridad & RBAC:** Control de acceso por roles (Gerente, Counter, Contabilidad, Cliente) con autenticación protegida por CAPTCHA.
- **Catálogo de Operaciones:** Gestión de destinos, tours/paquetes, asignación de itinerarios y programación de salidas con control estricto de cupos y prevención de sobreventa (*pessimistic locking*).
- **Ventas & Reservas:** Emisión de cotizaciones con código único, cálculo de anticipos mínimos del 50%, generación de PDF corporativos y registro de reservas con detalle de pasajeros.
- **Finanzas:** Registro de pagos en efectivo, transferencias, Yape/Plin, pasarela online y validación contable segregada.
- **Portal del Cliente:** Autoregistro B2C, consulta de cotizaciones, carga de vouchers y pagos en línea.
- **WhatsApp:** Atención, consultas del portal, cotizaciones, reservas y comunicaciones contables mediante Click to Chat, con plantillas administrables, vista previa y auditoría. [Configuración y uso](Documentacion/WHATSAPP.md) · [Evidencias y commits](Documentacion/WHATSAPP_EVIDENCIAS.md).
- **Contenedores Docker:** Entorno listo para producción y desarrollo local con PHP 8.2, Apache y PostgreSQL 16.

## 🛠️ Tecnologías

- **Backend:** Laravel 12 / PHP 8.2
- **Base de Datos:** PostgreSQL 18 / 16
- **Frontend:** Bootstrap 5, Blade, Bootstrap Icons
- **Documentos:** DomPDF
- **Contenedores:** Docker & Docker Compose
- **Testing:** PHPUnit; resultados y límites de aceptación en la documentación de validación de cada módulo.

## 🐳 Ejecución con Docker

La instalación nueva carga el esquema y catálogos base, sin importar usuarios ni ventas del respaldo histórico. Para una demostración local sin usuarios, ejecutar `docker compose --env-file .env.docker exec app php artisan app:demo-setup`; las cuentas ficticias usan la contraseña aleatoria de `LOCAL_DEMO_PASSWORD` del archivo local ignorado. No se sobrescriben cuentas existentes.

No ejecutar una importación completa sobre bases existentes ni usar `down -v` para resolver errores. [Instalación, actualización, recuperación y rotación segura](Documentacion/DOCKER_SEGURO.md).

Las cifras antiguas del resumen son históricas; [resultados ejecutados de estabilización, regresión y persistencia](Documentacion/ESTABILIZACION_EVIDENCIAS.md).

```bash
# Iniciar contenedores en segundo plano
powershell -ExecutionPolicy Bypass -File docker/Configure-Local.ps1
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker exec app php artisan app:database-check

# Acceder al sistema
http://localhost:8000
```

## Lista de espera de salidas

Desde **Salidas**, abre **Lista de espera** en la salida correspondiente e inscribe al cliente con el número de pasajeros. El sistema muestra un aviso a Counter y Gerencia cuando hay cupos para el primer grupo que pueda atenderse, según el orden de inscripción. Desde **Ver grupos con cupo** se puede emitir la cotización. Los cupos se confirman al generar la reserva.

## Avisos de reprogramación

Al editar la fecha u hora de una salida, abre **Reprogramaciones** para ver las reservas que tenía confirmadas. Desde **Preparar mensaje** puedes editar el texto, copiarlo o abrirlo en WhatsApp. Registra la respuesta con **Marcar confirmada**. Un nuevo cambio vuelve a solicitar confirmación y conserva el historial anterior.

## Asistencia y cierre del abordaje

En **Reservas → Manifiesto**, abre **Asistencia** para la salida correspondiente. Marca a cada pasajero como presente o ausente. Cuando todos estén marcados, usa **Cerrar abordaje** para guardar el total de presentes y ausentes y la lista de quienes faltaron. El resumen conserva los datos del momento del cierre.

La instalación incremental del módulo WhatsApp se ejecuta sobre una base ya inicializada:

```bash
php artisan whatsapp:install
```

El módulo está desactivado por defecto. Configure las variables `WHATSAPP_*` exclusivamente en el entorno local y active la atención desde **Configuración de WhatsApp**, con un usuario Gerente. El número técnico de pruebas y las credenciales nunca se versionan. No se necesita Meta para Click to Chat.

El proveedor Click to Chat utiliza el destino oficial `https://api.whatsapp.com/send`, con validación del enlace, diagnóstico Unicode y alternativa de conversación sin mensaje. Consulta [la validación y aceptación de WhatsApp](Documentacion/WHATSAPP.md); Cloud API permanece deshabilitada.
