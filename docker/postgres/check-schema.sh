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
check_optional() {
    script=$1
    shift
    [ -f "/opt/database/sql/$script.sql" ] || return 0
    for table in "$@"; do
        # Los nombres proceden exclusivamente de la lista fija siguiente.
        result=$(psql -X --no-password -h "${PGHOST:-127.0.0.1}" -U "$POSTGRES_USER" -d "$POSTGRES_DB" -At -v ON_ERROR_STOP=1 \
            -c "SELECT to_regclass('public.$table') IS NOT NULL")
        [ "$result" = t ] || { echo "Esquema incompleto: falta $table." >&2; exit 1; }
    done
}
check_optional 2026_11_30_comprobantes_pago pago_comprobante
check_optional 2026_11_30_lista_espera_salida lista_espera_salida
check_optional 2026_11_30_reprogramaciones_salida reprogramacion_salida aviso_reprogramacion
check_optional 2026_11_30_asistencia_salida asistencia_pasajero abordaje_salida
check_optional 2026_11_30_whatsapp whatsapp_configuracion whatsapp_plantilla whatsapp_actividad
