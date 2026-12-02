-- Incremental e idempotente: no altera tablas ni datos comerciales existentes.
BEGIN;
CREATE TABLE IF NOT EXISTS whatsapp_configuracion (
    id_configuracion INTEGER PRIMARY KEY CHECK (id_configuracion = 1),
    activo BOOLEAN NOT NULL DEFAULT FALSE,
    numero_comercial VARCHAR(15),
    nombre_empresa VARCHAR(100) NOT NULL DEFAULT '18 Grados Sur',
    hora_inicio TIME NOT NULL DEFAULT '09:00',
    hora_fin TIME NOT NULL DEFAULT '18:00',
    dias_laborables JSONB NOT NULL DEFAULT '[1,2,3,4,5,6]',
    fuera_horario VARCHAR(500) NOT NULL DEFAULT 'Gracias por escribirnos. Te atenderemos en nuestro próximo horario de atención.',
    actualizado_en TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (hora_inicio < hora_fin),
    CHECK (numero_comercial IS NULL OR numero_comercial ~ '^[1-9][0-9]{7,14}$')
);
CREATE TABLE IF NOT EXISTS whatsapp_plantilla (
    id_plantilla SERIAL PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    contenido TEXT NOT NULL CHECK (char_length(contenido) BETWEEN 1 AND 4000),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    actualizado_en TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS whatsapp_actividad (
    id_actividad BIGSERIAL PRIMARY KEY,
    id_usuario INTEGER REFERENCES usuario(id_usuario) ON DELETE SET NULL,
    rol VARCHAR(30) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    entidad VARCHAR(30),
    id_entidad INTEGER,
    plantilla VARCHAR(50),
    proveedor VARCHAR(30) NOT NULL DEFAULT 'click_to_chat' CHECK (proveedor = 'click_to_chat'),
    modo_prueba BOOLEAN NOT NULL,
    destinatario VARCHAR(20),
    accion VARCHAR(40) NOT NULL CHECK (accion IN ('GENERADO','COPIADO','REDIRECCION_SOLICITADA','FALLO_GENERACION','CONFIGURACION_ACTUALIZADA','PLANTILLA_ACTUALIZADA','PLANTILLA_RESTAURADA')),
    resultado VARCHAR(30) NOT NULL CHECK (resultado IN ('PREPARADO','REGISTRADO','BLOQUEADO')),
    fecha_hora TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_whatsapp_actividad_fecha ON whatsapp_actividad(fecha_hora);
CREATE INDEX IF NOT EXISTS idx_whatsapp_actividad_responsable ON whatsapp_actividad(id_usuario, fecha_hora);
CREATE INDEX IF NOT EXISTS idx_whatsapp_actividad_tipo ON whatsapp_actividad(tipo, fecha_hora);
COMMIT;
