CREATE TABLE IF NOT EXISTS asistencia_pasajero (
    id_detalle_reserva integer NOT NULL REFERENCES detalle_reserva (id_detalle_reserva) ON DELETE CASCADE,
    id_persona integer NOT NULL REFERENCES persona (id_persona),
    estado varchar(10) NOT NULL CHECK (estado IN ('PRESENTE', 'AUSENTE')),
    registrado_en timestamp NOT NULL,
    id_usuario integer NOT NULL REFERENCES usuario (id_usuario),
    PRIMARY KEY (id_detalle_reserva, id_persona)
);

CREATE TABLE IF NOT EXISTS abordaje_salida (
    id_salida integer PRIMARY KEY REFERENCES salida (id_salida),
    horario timestamp NOT NULL,
    cerrado_en timestamp NOT NULL,
    id_usuario integer NOT NULL REFERENCES usuario (id_usuario),
    manifiesto jsonb NOT NULL CHECK (jsonb_typeof(manifiesto) = 'array')
);
