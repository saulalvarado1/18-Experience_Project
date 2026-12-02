-- Solo lectura. Un servidor disponible sin esquema NO está listo para Laravel.
WITH required(name, kind) AS (VALUES
 ('ajuste_datos','r'), ('auditoria','r'), ('cliente','r'), ('cotizacion','r'),
 ('destino','r'), ('detalle_cotizacion','r'), ('detalle_reserva','r'),
 ('devolucion_pago','r'), ('metodo_pago','r'), ('pago','r'), ('persona','r'),
 ('producto_destino','r'), ('producto_servicio','r'), ('producto_turistico','r'),
 ('reserva','r'), ('reserva_pasajero','r'), ('rol','r'), ('salida','r'),
 ('servicio','r'), ('usuario','r'), ('asistente_consulta','r'),
 ('vw_disponibilidad_salida','v'), ('vw_saldo_reserva','v')
)
SELECT NOT EXISTS (
 SELECT 1 FROM required r WHERE NOT EXISTS (
  SELECT 1 FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
  WHERE n.nspname='public' AND c.relname=r.name AND c.relkind::text=r.kind
 )
) AND (SELECT count(*)=3 FROM information_schema.columns
 WHERE table_schema='public' AND table_name='destino'
 AND column_name IN ('latitud','longitud','radio_zona_m')) AS ready;
