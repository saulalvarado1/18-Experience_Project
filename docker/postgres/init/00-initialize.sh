#!/bin/sh
set -eu
echo 'Inicializando esquema y catálogos base; los errores detienen la instalación.'
export PGPASSWORD="$POSTGRES_PASSWORD"
psql -X --no-password --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    --set ON_ERROR_STOP=1 --single-transaction \
    --file /opt/database/schema/pgsql-schema.sql \
    --file /opt/database/schema/datos-base.sql
# El ajuste histórico de fechas requiere revisión humana; no pertenece a una instalación nueva.
for name in 2026_11_12_composicion_producto 2026_11_12_devoluciones_pago 2026_11_12_pasarela_online 2026_11_26_asistente_ia_log 2026_12_01_destinos_geolocalizacion 2026_11_30_comprobantes_pago 2026_11_30_lista_espera_salida 2026_11_30_reprogramaciones_salida 2026_11_30_asistencia_salida 2026_11_30_whatsapp; do
    file="/opt/database/sql/$name.sql"
    if [ -f "$file" ]; then
        psql -X --no-password --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set ON_ERROR_STOP=1 --file "$file"
    fi
done
PGHOST=/var/run/postgresql sh /usr/local/bin/check-schema.sh
echo 'Inicialización SQL completada y esquema verificado.'
