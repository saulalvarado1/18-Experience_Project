-- Actualización de bases existentes: conservar coordenadas vacías y personalizadas.
-- La carga de coordenadas de referencia sigue siendo exclusiva de la instalación nueva.
ALTER TABLE destino
    ADD COLUMN IF NOT EXISTS latitud NUMERIC(9, 6) NULL,
    ADD COLUMN IF NOT EXISTS longitud NUMERIC(9, 6) NULL,
    ADD COLUMN IF NOT EXISTS radio_zona_m INTEGER NULL DEFAULT 1500;
