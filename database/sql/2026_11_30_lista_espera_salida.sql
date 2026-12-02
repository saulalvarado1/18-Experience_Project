CREATE TABLE IF NOT EXISTS lista_espera_salida (
    id_espera integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_salida integer NOT NULL REFERENCES salida (id_salida),
    id_cliente integer NOT NULL REFERENCES cliente (id_cliente),
    pasajeros smallint NOT NULL CHECK (pasajeros > 0),
    inscrito_en timestamp NOT NULL,
    retirado_en timestamp,
    id_cotizacion integer UNIQUE REFERENCES cotizacion (id_cotizacion),
    CHECK (retirado_en IS NULL OR id_cotizacion IS NULL)
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_lista_espera_salida_cliente_pendiente
    ON lista_espera_salida (id_salida, id_cliente)
    WHERE retirado_en IS NULL AND id_cotizacion IS NULL;

CREATE INDEX IF NOT EXISTS idx_lista_espera_salida_orden
    ON lista_espera_salida (id_salida, id_espera)
    WHERE retirado_en IS NULL AND id_cotizacion IS NULL;
