CREATE TABLE IF NOT EXISTS reprogramacion_salida (
    id_reprogramacion integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_salida integer NOT NULL REFERENCES salida (id_salida),
    horario_anterior timestamp NOT NULL,
    horario_nuevo timestamp NOT NULL,
    registrado_en timestamp NOT NULL,
    CHECK (horario_anterior <> horario_nuevo)
);

CREATE INDEX IF NOT EXISTS idx_reprogramacion_salida_orden
    ON reprogramacion_salida (id_salida, id_reprogramacion DESC);

CREATE TABLE IF NOT EXISTS aviso_reprogramacion (
    id_aviso integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_reprogramacion integer NOT NULL REFERENCES reprogramacion_salida (id_reprogramacion),
    id_reserva integer NOT NULL REFERENCES reserva (id_reserva),
    confirmado_en timestamp,
    id_usuario_confirmacion integer REFERENCES usuario (id_usuario),
    UNIQUE (id_reprogramacion, id_reserva),
    CHECK ((confirmado_en IS NULL) = (id_usuario_confirmacion IS NULL))
);

CREATE INDEX IF NOT EXISTS idx_aviso_reprogramacion_pendiente
    ON aviso_reprogramacion (id_reprogramacion, id_reserva)
    WHERE confirmado_en IS NULL;
