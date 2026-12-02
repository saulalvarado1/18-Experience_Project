# 18 Experience — Sistema de Gestión y Operaciones Turísticas

Sistema integral de gestión para la agencia de viajes y operador turístico **18 Grados Sur** (Tacna, Perú).

## 🚀 Características Principales

- **Seguridad & RBAC:** Control de acceso por roles (Gerente, Counter, Contabilidad, Cliente) con autenticación protegida por CAPTCHA.
- **Catálogo de Operaciones:** Gestión de destinos, tours/paquetes, asignación de itinerarios y programación de salidas con control estricto de cupos y prevención de sobreventa (*pessimistic locking*).
- **Ventas & Reservas:** Emisión de cotizaciones correlativas (`COT-2026-XXXX`), cálculo de anticipos mínimos del 50%, generación de PDF corporativos y registro de reservas con detalle de pasajeros.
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

```bash
# Iniciar contenedores en segundo plano
docker compose up -d

# Acceder al sistema
http://localhost:8000
```

La instalación incremental del módulo WhatsApp se ejecuta sobre una base ya inicializada:

```bash
php artisan whatsapp:install
```

El módulo está desactivado por defecto. Configure las variables `WHATSAPP_*` exclusivamente en el entorno local y active la atención desde **Configuración de WhatsApp**, con un usuario Gerente. El número técnico de pruebas y las credenciales nunca se versionan. No se necesita Meta para Click to Chat.

El proveedor Click to Chat utiliza el destino oficial `https://api.whatsapp.com/send`, con validación del enlace, diagnóstico Unicode y alternativa de conversación sin mensaje. Consulta [la validación y aceptación de WhatsApp](Documentacion/WHATSAPP.md); Cloud API permanece deshabilitada.
