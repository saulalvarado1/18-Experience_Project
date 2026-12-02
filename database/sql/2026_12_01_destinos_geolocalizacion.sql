-- ============================================================================
-- Geolocalización opcional para destinos turísticos (Mapa de Zonas + Asistente IA)
-- ============================================================================

ALTER TABLE destino
    ADD COLUMN IF NOT EXISTS latitud NUMERIC(9, 6) NULL,
    ADD COLUMN IF NOT EXISTS longitud NUMERIC(9, 6) NULL,
    ADD COLUMN IF NOT EXISTS radio_zona_m INTEGER NULL DEFAULT 1500;

-- Coordenadas reales de los destinos activos en la región Tacna (solo si aún no tienen valor)
UPDATE destino
SET latitud = -17.136900, longitud = -70.205500, radio_zona_m = 3500
WHERE id_destino = 1 AND latitud IS NULL;

UPDATE destino
SET latitud = -17.878300, longitud = -70.111900, radio_zona_m = 2000
WHERE id_destino = 3 AND latitud IS NULL;

UPDATE destino
SET latitud = -17.926700, longitud = -70.258900, radio_zona_m = 1500
WHERE id_destino = 4 AND latitud IS NULL;

UPDATE destino
SET latitud = -17.997200, longitud = -70.221100, radio_zona_m = 1500
WHERE id_destino = 5 AND latitud IS NULL;

UPDATE destino
SET latitud = -17.474400, longitud = -70.032500, radio_zona_m = 2500
WHERE id_destino = 6 AND latitud IS NULL;
