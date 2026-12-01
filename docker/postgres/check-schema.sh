#!/bin/sh
set -eu
export PGPASSWORD="$POSTGRES_PASSWORD"
result=$(psql -X --no-password -h "${PGHOST:-127.0.0.1}" -U "$POSTGRES_USER" -d "$POSTGRES_DB" -At \
    -v ON_ERROR_STOP=1 -f /opt/database/schema/check-installation.sql 2>/dev/null) || {
    echo 'Conexión o comprobación del esquema fallida.' >&2; exit 1;
}
if [ "$result" != t ]; then
    echo 'Esquema incompleto: faltan tablas, vistas o columnas requeridas.' >&2
    exit 1
fi
if [ -f /opt/database/sql/2026_11_30_whatsapp.sql ]; then
    result=$(psql -X --no-password -h "${PGHOST:-127.0.0.1}" -U "$POSTGRES_USER" -d "$POSTGRES_DB" -At -v ON_ERROR_STOP=1 \
        -c "SELECT to_regclass('public.whatsapp_configuracion') IS NOT NULL AND to_regclass('public.whatsapp_plantilla') IS NOT NULL AND to_regclass('public.whatsapp_actividad') IS NOT NULL")
    [ "$result" = t ] || { echo 'Esquema WhatsApp incompleto.' >&2; exit 1; }
fi
