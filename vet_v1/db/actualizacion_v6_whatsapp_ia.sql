-- =============================================
-- DATAMASTER 3.0 — v6.0: WhatsApp Cloud API, Asistente IA (Gemini),
-- triaje de urgencias, fotos/adjuntos y carnet digital de vacunas
-- (Si ya importó clinica_veterinaria.sql v6 completo, NO necesita este archivo)
-- =============================================
SET NAMES utf8mb4;
USE clinica_veterinaria;

-- Configuración editable desde el sistema (Integraciones)
CREATE TABLE IF NOT EXISTS configuracion (
    clave VARCHAR(60) PRIMARY KEY,
    valor TEXT NULL,
    descripcion VARCHAR(255) NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
('wa_modo', 'simulacion', 'simulacion = registra los mensajes sin enviarlos; real = envía por WhatsApp Cloud API'),
('wa_token', '', 'Token de acceso de la app de Meta (WhatsApp Cloud API)'),
('wa_phone_id', '', 'Identificador del número de teléfono (Phone number ID)'),
('wa_api_version', 'v23.0', 'Versión de Graph API'),
('wa_verify_token', 'datamaster_vet_2026', 'Token de verificación del webhook'),
('wa_app_secret', '', 'Clave secreta de la app (opcional, valida la firma del webhook)'),
('wa_prefijo_pais', '591', 'Código de país que se antepone al celular (Bolivia = 591)'),
('wa_usar_plantillas', '0', '1 = enviar avisos con plantillas aprobadas (necesario fuera de la ventana de 24 h)'),
('wa_plantilla_confirmacion', 'cita_confirmada', 'Nombre de la plantilla de confirmación de cita'),
('wa_plantilla_recordatorio', 'recordatorio_cita', 'Nombre de la plantilla de recordatorio de cita'),
('wa_idioma_plantilla', 'es', 'Código de idioma de las plantillas'),
('gemini_api_key', '', 'Clave de API de Google Gemini (Google AI Studio)'),
('gemini_modelo', 'gemini-2.5-flash', 'Modelo de Gemini con soporte de imágenes'),
('clinica_telefono', '2-2845566', 'Teléfono de la clínica'),
('clinica_direccion', 'Av. Juan Pablo II #1234, Zona 16 de Julio, El Alto', 'Dirección de la clínica'),
('clinica_horario', 'Lunes a sábado de 08:00 a 19:00', 'Horario de atención'),
('cron_ultima_ejecucion', NULL, 'Última ejecución automática de recordatorios');

-- Mensajes de WhatsApp enviados por el sistema (avisos y respuestas)
CREATE TABLE IF NOT EXISTS notificaciones_whatsapp (
    id_notificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_cita INT NULL,
    id_mascota INT NULL,
    telefono VARCHAR(20) NOT NULL,
    tipo ENUM('Confirmación de cita','Recordatorio de cita','Cita reprogramada','Cita cancelada','Recordatorio de vacuna','Prueba','Mensaje manual') NOT NULL,
    mensaje TEXT NOT NULL,
    estado ENUM('Pendiente','Enviado','Simulado','Error') NOT NULL DEFAULT 'Pendiente',
    modo ENUM('real','simulacion') NOT NULL DEFAULT 'simulacion',
    clave_unica VARCHAR(120) NULL UNIQUE,
    wamid VARCHAR(150) NULL,
    respuesta TEXT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_envio DATETIME NULL,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE SET NULL,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE SET NULL
);

-- Mensajes de WhatsApp recibidos de los propietarios (respuestas a los avisos)
CREATE TABLE IF NOT EXISTS whatsapp_mensajes (
    id_mensaje INT PRIMARY KEY AUTO_INCREMENT,
    telefono VARCHAR(20) NOT NULL,
    direccion ENUM('Entrante','Saliente') NOT NULL,
    tipo ENUM('texto','imagen','boton','otro') NOT NULL DEFAULT 'texto',
    contenido TEXT NULL,
    media_ruta VARCHAR(255) NULL,
    canal ENUM('WhatsApp','Sistema') NOT NULL DEFAULT 'WhatsApp',
    wamid VARCHAR(150) NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_tel (telefono, fecha)
);


-- Consultas al asistente de IA
CREATE TABLE IF NOT EXISTS ia_consultas (
    id_ia INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NULL,
    id_consulta INT NULL,
    id_usuario INT NULL,
    origen ENUM('Sistema','Asistente virtual') NOT NULL DEFAULT 'Sistema',
    especie VARCHAR(30) NULL,
    sintomas TEXT NULL,
    imagen_ruta VARCHAR(255) NULL,
    respuesta MEDIUMTEXT NOT NULL,
    fuente ENUM('Gemini','Base de conocimiento local') NOT NULL,
    urgencia VARCHAR(20) NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE SET NULL,
    FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE SET NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
);

-- Fotos y archivos clínicos de cada mascota
CREATE TABLE IF NOT EXISTS adjuntos_mascota (
    id_adjunto INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    tipo ENUM('Foto','Rayos X','Ecografía','Análisis de laboratorio','Receta','Otro') NOT NULL DEFAULT 'Foto',
    titulo VARCHAR(120) NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    mime VARCHAR(60) NOT NULL,
    tamano INT NOT NULL,
    id_usuario INT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
);

-- Código del carnet digital (la columna foto ya existía en mascotas)
ALTER TABLE mascotas ADD COLUMN IF NOT EXISTS codigo_carnet VARCHAR(32) NULL;
UPDATE mascotas SET codigo_carnet = LEFT(SHA2(CONCAT(id_mascota, '-', UUID(), RAND()), 256), 24) WHERE codigo_carnet IS NULL;
ALTER TABLE mascotas ADD UNIQUE KEY IF NOT EXISTS uq_codigo_carnet (codigo_carnet);

-- Triaje de urgencias (semáforo)
ALTER TABLE citas ADD COLUMN IF NOT EXISTS triaje ENUM('Verde','Amarillo','Rojo') NOT NULL DEFAULT 'Verde' AFTER estado;
UPDATE citas SET triaje = 'Amarillo' WHERE id_cita IN (2, 9);

DELIMITER //
DROP TRIGGER IF EXISTS trg_codigo_carnet //
CREATE TRIGGER trg_codigo_carnet BEFORE INSERT ON mascotas FOR EACH ROW
BEGIN
    IF NEW.codigo_carnet IS NULL OR NEW.codigo_carnet = '' THEN
        SET NEW.codigo_carnet = LEFT(SHA2(CONCAT(UUID(), RAND()), 256), 24);
    END IF;
END //
DELIMITER ;

SELECT '✅ Actualización v6 aplicada: WhatsApp, IA, triaje, adjuntos y carnet digital' AS mensaje;

-- =====================================================================
-- v6.1: respuestas del propietario por WhatsApp (confirmar, cancelar,
--       reprogramar eligiendo horario libre) y notificaciones del sistema
-- =====================================================================
ALTER TABLE notificaciones_whatsapp MODIFY tipo ENUM('Confirmación de cita','Recordatorio de cita','Cita reprogramada','Cita cancelada',
    'Recordatorio de vacuna','Respuesta al propietario','Prueba','Mensaje manual') NOT NULL;

ALTER TABLE whatsapp_mensajes MODIFY tipo ENUM('texto','imagen','boton','otro') NOT NULL DEFAULT 'texto';

-- Paso en que está el propietario (p. ej. eligiendo un horario para reprogramar)
CREATE TABLE IF NOT EXISTS whatsapp_flujos (
    telefono VARCHAR(20) PRIMARY KEY,
    id_cita INT NULL,
    paso ENUM('cancelar','reprogramar') NOT NULL,
    opciones TEXT NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE CASCADE
);

-- Avisos que aparecen en la campanita del sistema
CREATE TABLE IF NOT EXISTS notificaciones_sistema (
    id_aviso INT PRIMARY KEY AUTO_INCREMENT,
    tipo ENUM('Confirmó','Canceló','Reprogramó','Mensaje') NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    detalle TEXT NULL,
    id_cita INT NULL,
    leida TINYINT(1) NOT NULL DEFAULT 0,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_leida (leida),
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE SET NULL
);

-- Propietario de prueba para WhatsApp real: Danner Fidel Condori Candia (71572803) y su perro Dexter
INSERT INTO personas (ci, nombre, apellido, email, telefono, celular, direccion, ciudad)
SELECT '9157280 LP', 'Danner Fidel', 'Condori Candia', 'danner.condori.candia@gmail.com', NULL, '71572803', 'Zona 16 de Julio, El Alto', 'El Alto'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM personas WHERE celular = '71572803');
INSERT INTO propietarios (id_persona)
SELECT p.id_persona FROM personas p WHERE p.celular = '71572803'
  AND NOT EXISTS (SELECT 1 FROM propietarios pr WHERE pr.id_persona = p.id_persona);
INSERT INTO mascotas (id_propietario, nombre, especie, raza, sexo, fecha_nacimiento, peso, esterilizado, numero_chip, color)
SELECT pr.id_propietario, 'Dexter', 'Perro', 'Mestizo', 'Macho', '2022-06-10', 18.50, FALSE, NULL, 'Café y negro'
FROM propietarios pr JOIN personas p ON p.id_persona = pr.id_persona
WHERE p.celular = '71572803' AND NOT EXISTS (SELECT 1 FROM mascotas m WHERE m.id_propietario = pr.id_propietario AND m.nombre = 'Dexter');
-- Cita de Dexter para MAÑANA (recibirá el recordatorio con los botones Confirmo / Cancelar / Reprogramar)
INSERT INTO citas (id_mascota, id_veterinario, fecha_cita, duracion, motivo, estado, triaje)
SELECT m.id_mascota, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR + INTERVAL 30 MINUTE, 30, 'Control general y vacuna antirrábica', 'Agendada', 'Verde'
FROM mascotas m JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas p ON p.id_persona = pr.id_persona
WHERE p.celular = '71572803' AND m.nombre = 'Dexter'
  AND NOT EXISTS (SELECT 1 FROM citas c WHERE c.id_mascota = m.id_mascota AND c.fecha_cita >= CURDATE());
-- Vacuna de Dexter con próxima dosis en 3 días (recordatorio de vacuna)
INSERT INTO vacunas (id_mascota, id_veterinario, nombre_vacuna, lote, fecha_aplicacion, fecha_proxima_dosis, observaciones)
SELECT m.id_mascota, 1, 'Antirrábica', 'LOTE-AR-2025-118', DATE_SUB(CURDATE(), INTERVAL 1 YEAR) + INTERVAL 3 DAY, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Refuerzo anual'
FROM mascotas m JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas p ON p.id_persona = pr.id_persona
WHERE p.celular = '71572803' AND m.nombre = 'Dexter' AND NOT EXISTS (SELECT 1 FROM vacunas v WHERE v.id_mascota = m.id_mascota);
INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion)
SELECT m.id_mascota, 'Vacuna', 'Vacuna Antirrábica aplicada' FROM mascotas m
WHERE m.nombre = 'Dexter' AND NOT EXISTS (SELECT 1 FROM historial_clinico h WHERE h.id_mascota = m.id_mascota);

SELECT '✅ Actualización v6.1 aplicada: respuestas por WhatsApp, reprogramación y notificaciones' AS mensaje;
