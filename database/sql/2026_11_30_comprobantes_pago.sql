CREATE TABLE IF NOT EXISTS pago_comprobante (
    id_pago integer PRIMARY KEY REFERENCES pago (id_pago) ON DELETE CASCADE,
    mime varchar(50) NOT NULL,
    contenido bytea NOT NULL
);
