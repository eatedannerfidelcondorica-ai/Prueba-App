-- =============================================
-- BASE DE DATOS: CLÍNICA VETERINARIA (BOLIVIA)
-- Script completo — v6.1 (inventario, pagos, WhatsApp con respuestas del propietario, IA, triaje, adjuntos, carnet y notificaciones)
-- Incluye: ROLES + PERSONAS 1:1 con USUARIOS
-- Corrección: CI duplicado '6543210 LP' → '6543211 LP'
-- =============================================

SET NAMES utf8mb4;
DROP DATABASE IF EXISTS clinica_veterinaria;
CREATE DATABASE clinica_veterinaria
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE clinica_veterinaria;

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

-- =============================================
-- 1. PERSONAS  ← NÚCLEO DE IDENTIDAD (1:1 con usuarios)
-- =============================================
CREATE TABLE personas (
    id_persona INT PRIMARY KEY AUTO_INCREMENT,
    ci VARCHAR(20) UNIQUE,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    telefono VARCHAR(15),
    celular VARCHAR(15),
    fecha_nacimiento DATE,
    genero ENUM('Masculino','Femenino','Otro','Prefiero no decir') DEFAULT 'Prefiero no decir',
    direccion TEXT,
    ciudad VARCHAR(50) DEFAULT 'Santa Cruz',
    pais VARCHAR(50) DEFAULT 'Bolivia',
    foto_perfil VARCHAR(255),
    cuenta_creada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_sesion DATETIME NULL,
    activo BOOLEAN DEFAULT TRUE,
    observaciones TEXT
);

-- =============================================
-- 2. ROLES
-- =============================================
CREATE TABLE roles (
    id_rol INT PRIMARY KEY AUTO_INCREMENT,
    nombre_rol VARCHAR(50) UNIQUE NOT NULL,
    descripcion TEXT,
    permisos JSON,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 3. PROPIETARIOS (1:1 con personas)
-- =============================================
CREATE TABLE propietarios (
    id_propietario INT PRIMARY KEY AUTO_INCREMENT,
    id_persona INT UNIQUE NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_persona) REFERENCES personas(id_persona) ON DELETE CASCADE
);

-- =============================================
-- 4. VETERINARIOS (1:1 con personas)
-- =============================================
CREATE TABLE veterinarios (
    id_veterinario INT PRIMARY KEY AUTO_INCREMENT,
    id_persona INT UNIQUE NOT NULL,
    especialidad VARCHAR(50),
    matricula_profesional VARCHAR(30) UNIQUE,
    fecha_contratacion DATE,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_persona) REFERENCES personas(id_persona) ON DELETE CASCADE
);

-- =============================================
-- 5. MASCOTAS
-- =============================================
CREATE TABLE mascotas (
    id_mascota INT PRIMARY KEY AUTO_INCREMENT,
    id_propietario INT NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    especie ENUM('Perro','Gato','Ave','Roedor','Reptil','Otro') NOT NULL,
    raza VARCHAR(50),
    sexo ENUM('Macho','Hembra') NOT NULL,
    fecha_nacimiento DATE,
    edad_aproximada INT,
    color VARCHAR(30),
    peso DECIMAL(5,2),
    esterilizado BOOLEAN DEFAULT FALSE,
    numero_chip VARCHAR(20) UNIQUE,
    foto VARCHAR(255),
    activo BOOLEAN DEFAULT TRUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_propietario) REFERENCES propietarios(id_propietario) ON DELETE CASCADE
);

-- =============================================
-- 6. CITAS
-- =============================================
CREATE TABLE citas (
    id_cita INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha_cita DATETIME NOT NULL,
    duracion INT DEFAULT 30,
    motivo TEXT NOT NULL,
    estado ENUM('Agendada','En curso','Completada','Cancelada','No asistió') DEFAULT 'Agendada',
    notas_previas TEXT,
    fecha_agendamiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE
);

-- =============================================
-- 7. CONSULTAS
-- =============================================
CREATE TABLE consultas (
    id_consulta INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    id_cita INT NULL,
    fecha_consulta DATETIME DEFAULT CURRENT_TIMESTAMP,
    motivo_consulta TEXT NOT NULL,
    diagnostico TEXT,
    tratamiento TEXT,
    observaciones TEXT,
    peso_actual DECIMAL(5,2),
    temperatura DECIMAL(4,2),
    frecuencia_cardiaca INT,
    fecha_proxima_revision DATETIME,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE SET NULL
);

-- =============================================
-- 8. DIAGNOSTICOS
-- =============================================
CREATE TABLE diagnosticos (
    id_diagnostico INT PRIMARY KEY AUTO_INCREMENT,
    id_consulta INT NOT NULL,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    codigo_cie VARCHAR(20),
    descripcion TEXT NOT NULL,
    tipo_diagnostico ENUM('Presuntivo','Definitivo','Diferencial') DEFAULT 'Presuntivo',
    gravedad ENUM('Leve','Moderada','Grave','Crítica') DEFAULT 'Leve',
    fecha_diagnostico DATETIME DEFAULT CURRENT_TIMESTAMP,
    observaciones TEXT,
    FOREIGN KEY (id_consulta)    REFERENCES consultas(id_consulta)       ON DELETE CASCADE,
    FOREIGN KEY (id_mascota)     REFERENCES mascotas(id_mascota)         ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE
);

-- =============================================
-- 9. TRATAMIENTOS
-- =============================================
CREATE TABLE tratamientos (
    id_tratamiento INT PRIMARY KEY AUTO_INCREMENT,
    id_consulta INT NOT NULL,
    id_diagnostico INT NULL,
    nombre_medicamento VARCHAR(100) NOT NULL,
    dosis VARCHAR(50),
    frecuencia VARCHAR(50),
    duracion VARCHAR(50),
    via_administracion VARCHAR(50),
    instrucciones TEXT,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    FOREIGN KEY (id_consulta)    REFERENCES consultas(id_consulta)       ON DELETE CASCADE,
    FOREIGN KEY (id_diagnostico) REFERENCES diagnosticos(id_diagnostico) ON DELETE SET NULL
);

-- =============================================
-- 10. VACUNAS
-- =============================================
CREATE TABLE vacunas (
    id_vacuna INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    nombre_vacuna VARCHAR(100) NOT NULL,
    lote VARCHAR(50),
    fecha_aplicacion DATE NOT NULL,
    fecha_proxima_dosis DATE,
    observaciones TEXT,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE
);

-- =============================================
-- 11. SERVICIOS
-- =============================================
CREATE TABLE servicios (
    id_servicio INT PRIMARY KEY AUTO_INCREMENT,
    nombre_servicio VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio_base DECIMAL(10,2) NOT NULL,
    categoria ENUM('Consulta','Vacunación','Cirugía','Laboratorio','Estética','Hospitalización','Otro') NOT NULL,
    activo BOOLEAN DEFAULT TRUE
);

-- =============================================
-- 12. FACTURAS
-- =============================================
CREATE TABLE facturas (
    id_factura INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_propietario INT NOT NULL,
    id_veterinario INT NULL,
    nit_factura VARCHAR(20),
    razon_social VARCHAR(150),
    fecha_emision TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(10,2) NOT NULL,
    iva DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('Efectivo','Tarjeta Débito','Tarjeta Crédito','Transferencia','QR Simple','Cheque','Otro') NOT NULL,
    estado_pago ENUM('Pagado','Pendiente','Parcial','Anulado') DEFAULT 'Pendiente',
    observaciones TEXT,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_propietario) REFERENCES propietarios(id_propietario) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE SET NULL
);

-- =============================================
-- 13. DETALLE_FACTURA
-- =============================================
CREATE TABLE detalle_factura (
    id_detalle INT PRIMARY KEY AUTO_INCREMENT,
    id_factura INT NOT NULL,
    id_servicio INT NULL,
    id_producto INT NULL,
    descripcion VARCHAR(255) NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    descuento DECIMAL(10,2) DEFAULT 0.00,
    total_item DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_factura) REFERENCES facturas(id_factura) ON DELETE CASCADE,
    FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio) ON DELETE SET NULL
);

-- =============================================
-- 14. HOSPITALIZACIONES
-- =============================================
CREATE TABLE hospitalizaciones (
    id_hospitalizacion INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha_ingreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_salida DATETIME,
    motivo TEXT NOT NULL,
    diagnostico TEXT,
    tratamiento TEXT,
    estado ENUM('Activa','Finalizada','Alta médica') DEFAULT 'Activa',
    observaciones TEXT,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE
);

-- =============================================
-- 15. HISTORIAL_CLINICO
-- =============================================
CREATE TABLE historial_clinico (
    id_historial INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    fecha_evento DATETIME DEFAULT CURRENT_TIMESTAMP,
    tipo_evento ENUM(
        'Consulta','Vacuna','Tratamiento','Hospitalización',
        'Cirugía','Examen','Desparasitación','Estética','Diagnóstico'
    ) NOT NULL,
    descripcion TEXT NOT NULL,
    id_referencia INT,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE
);

-- =============================================
-- 16. USUARIOS (1:1 con personas)
-- =============================================
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    id_persona INT UNIQUE NOT NULL,
    id_veterinario INT NULL,
    id_rol INT NOT NULL,
    nombre_usuario VARCHAR(50) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    contrasena_confirmada VARCHAR(255) NOT NULL,
    email_verificado BOOLEAN DEFAULT FALSE,
    token_recuperacion VARCHAR(255) NULL,
    intentos_fallidos INT DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    activo BOOLEAN DEFAULT TRUE,
    ultimo_acceso DATETIME,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_persona)     REFERENCES personas(id_persona)         ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE SET NULL,
    FOREIGN KEY (id_rol)         REFERENCES roles(id_rol)               ON DELETE RESTRICT
);

-- =============================================
-- 17. DESPARACITACIONES
-- =============================================
CREATE TABLE desparacitaciones (
    id_desparacitacion INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    id_consulta INT NULL,
    nombre_producto VARCHAR(100) NOT NULL,
    principio_activo VARCHAR(100),
    lote VARCHAR(50),
    fecha_aplicacion DATE NOT NULL,
    fecha_proxima_dosis DATE,
    dosis VARCHAR(50),
    via_administracion ENUM('Oral','Tópica','Inyectable','Otro') DEFAULT 'Oral',
    tipo_parasito ENUM('Interno','Externo','Ambos') NOT NULL,
    observaciones TEXT,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE,
    FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE SET NULL
);

-- =============================================
-- 18. CIRUGIAS
-- =============================================
CREATE TABLE cirugias (
    id_cirugia INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    id_consulta INT NULL,
    nombre_procedimiento VARCHAR(100) NOT NULL,
    descripcion TEXT,
    fecha_cirugia DATETIME NOT NULL,
    duracion_estimada INT,
    tipo_cirugia ENUM('Esterilización','Ortopédica','Cardiaca','Dental','Oncológica','Oftalmológica','Urgencia','Estética','Otro') NOT NULL,
    nivel_riesgo ENUM('Bajo','Medio','Alto') DEFAULT 'Medio',
    anestesia_utilizada VARCHAR(100),
    cirujano_principal VARCHAR(100),
    cirujano_asistente VARCHAR(100),
    estado ENUM('Programada','En curso','Completada','Complicaciones','Cancelada') DEFAULT 'Programada',
    observaciones_preoperatorias TEXT,
    observaciones_postoperatorias TEXT,
    fecha_alta DATETIME,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE CASCADE,
    FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE SET NULL
);

-- =============================================
-- 19. ESTETICAS
-- =============================================
CREATE TABLE esteticas (
    id_estetica INT PRIMARY KEY AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_veterinario INT NULL,
    id_servicio INT NOT NULL,
    fecha_servicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    tipo_servicio ENUM('Baño','Corte de pelo','Corte de uñas','Limpieza de oídos','Cepillado dental','Peinado','Deslanado','Otro') NOT NULL,
    nivel_pelaje ENUM('Corto','Medio','Largo','Muy largo') NULL,
    productos_utilizados TEXT,
    duracion_estimada INT,
    observaciones TEXT,
    calificacion ENUM('Excelente','Bueno','Regular','Malo') NULL,
    FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota) ON DELETE CASCADE,
    FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario) ON DELETE SET NULL,
    FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio) ON DELETE CASCADE
);

-- =============================================
-- ÍNDICES
-- =============================================
CREATE INDEX idx_persona_email               ON personas(email);
CREATE INDEX idx_persona_ci                  ON personas(ci);
CREATE INDEX idx_mascota_propietario         ON mascotas(id_propietario);
CREATE INDEX idx_cita_mascota                ON citas(id_mascota);
CREATE INDEX idx_cita_veterinario            ON citas(id_veterinario);
CREATE INDEX idx_consulta_mascota            ON consultas(id_mascota);
CREATE INDEX idx_diagnostico_consulta        ON diagnosticos(id_consulta);
CREATE INDEX idx_diagnostico_mascota         ON diagnosticos(id_mascota);
CREATE INDEX idx_tratamiento_diagnostico     ON tratamientos(id_diagnostico);
CREATE INDEX idx_tratamiento_consulta        ON tratamientos(id_consulta);
CREATE INDEX idx_factura_propietario         ON facturas(id_propietario);
CREATE INDEX idx_factura_mascota             ON facturas(id_mascota);
CREATE INDEX idx_vacuna_mascota              ON vacunas(id_mascota);
CREATE INDEX idx_hospitalizacion_mascota     ON hospitalizaciones(id_mascota);
CREATE INDEX idx_desparacitacion_mascota     ON desparacitaciones(id_mascota);
CREATE INDEX idx_cirugia_mascota             ON cirugias(id_mascota);
CREATE INDEX idx_estetica_mascota            ON esteticas(id_mascota);
CREATE INDEX idx_historial_mascota           ON historial_clinico(id_mascota);
CREATE INDEX idx_usuario_rol                 ON usuarios(id_rol);
CREATE INDEX idx_usuario_persona             ON usuarios(id_persona);
CREATE INDEX idx_rol_nombre                  ON roles(nombre_rol);

-- =============================================
-- DATOS DE PRUEBA — CONTEXTO BOLIVIANO
-- =============================================

-- ---------------------------------------------
-- PERSONAS (13 iniciales: 8 propietarios + 5 veterinarios)
-- ⚠️ CORRECCIÓN v4.1: persona 12 (Rodrigo Mamani) ahora usa '6543211 LP'
--    (antes '6543210 LP' → chocaba con Carlos Andrés Vargas Rojas)
-- ---------------------------------------------
INSERT INTO personas (ci, nombre, apellido, email, telefono, celular, direccion, ciudad) VALUES
-- 1..8 → propietarios
('8765432 LP', 'María Fernanda', 'Quispe Mamani',   'maria.quispe@gmail.com',    '3-345678', '71234567', 'Av. Arce #2345, Sopocachi',        'La Paz'),
('6543210 LP', 'Carlos Andrés',  'Vargas Rojas',    'carlos.vargas@gmail.com',   '3-456789', '72345678', 'Calle 21 de Calacoto #123',        'La Paz'),
('7891234 SC', 'Ana Lucía',      'Martínez Suárez', 'ana.martinez@hotmail.com',  '3-567890', '73456789', 'Av. Cristo Redentor Km 5',         'Santa Cruz'),
('4567890 CB', 'Jorge Luis',     'Condori Apaza',   'jorge.condori@gmail.com',   '4-678901', '74567890', 'Calle Baptista #456',              'Cochabamba'),
('5678901 OR', 'Silvia',         'Flores Villarroel','silvia.flores@yahoo.com',  '4-789012', '75678901', 'Av. 6 de Agosto #789',             'Oruro'),
('3456789 TJ', 'Roberto',        'Choque Huanca',   'roberto.choque@gmail.com',  '4-890123', '76789012', 'Zona Central, Calle Bolívar #12',  'Tarija'),
('2345678 LP', 'Patricia',       'Aguilar Nina',    'patricia.aguilar@gmail.com','2-901234', '77890123', 'Av. 16 de Julio #345',             'El Alto'),
('1234567 SC', 'Diego',          'Rojas Ferrufino', 'diego.rojas@gmail.com',     '3-012345', '78901234', 'Equipetrol, Calle 7 Este #45',     'Santa Cruz'),
-- 9..13 → veterinarios
('9876543 LP', 'Laura',   'Sánchez Ticona',   'laura.sanchez@vetbolivia.bo',  '2-555123', '71111111', 'Av. 6 de Agosto #2100',          'La Paz'),
('8765432 CB', 'Javier',  'Pérez Quisbert',   'javier.perez@vetbolivia.bo',   '4-555678', '72222222', 'Calle España #145',              'Cochabamba'),
('7654321 SC', 'Carmen',  'López Vaca',       'carmen.lopez@vetbolivia.bo',   '3-555901', '73333333', 'Av. Monseñor Rivero #300',       'Santa Cruz'),
('6543211 LP', 'Rodrigo', 'Mamani Callisaya', 'rodrigo.mamani@vetbolivia.bo', '2-555234', '74444444', 'Zona Villa Fátima, Calle 8 #45', 'La Paz'),  -- ⚠️ CI corregido
('5432109 SC', 'Daniela', 'Suárez Pedraza',   'daniela.suarez@vetbolivia.bo', '3-555345', '75555555', 'Av. Beni #4500',                 'Santa Cruz');

-- ---------------------------------------------
-- PROPIETARIOS (id_persona 1..8)
-- ---------------------------------------------
INSERT INTO propietarios (id_persona) VALUES
(1),(2),(3),(4),(5),(6),(7),(8);

-- ---------------------------------------------
-- VETERINARIOS (id_persona 9..13)
-- ---------------------------------------------
INSERT INTO veterinarios (id_persona, especialidad, matricula_profesional, fecha_contratacion) VALUES
(9,  'Medicina Interna', 'MPV-LP-0456', '2020-01-15'),
(10, 'Cirugía',          'MPV-CB-0789', '2019-06-01'),
(11, 'Dermatología',     'MPV-SC-0234', '2021-03-20'),
(12, 'Traumatología',    'MPV-LP-0891', '2018-09-10'),
(13, 'Oftalmología',     'MPV-SC-0567', '2022-02-14');

-- ---------------------------------------------
-- ROLES (6: 4 originales + 2 nuevos)
-- ---------------------------------------------
INSERT INTO roles (nombre_rol, descripcion, permisos, activo) VALUES
('Administrador', 'Acceso total al sistema. Gestiona usuarios, roles, facturación y configuración.',
 JSON_OBJECT(
    'usuarios', JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'roles',    JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'mascotas', JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'citas',    JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'consultas',JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'facturas', JSON_ARRAY('crear','leer','actualizar','eliminar'),
    'reportes', JSON_ARRAY('leer')
 ), TRUE),
('Veterinario', 'Atiende consultas, registra diagnósticos, tratamientos, vacunas y cirugías.',
 JSON_OBJECT(
    'mascotas',  JSON_ARRAY('leer','actualizar'),
    'citas',     JSON_ARRAY('leer','actualizar'),
    'consultas', JSON_ARRAY('crear','leer','actualizar'),
    'diagnosticos', JSON_ARRAY('crear','leer','actualizar'),
    'tratamientos', JSON_ARRAY('crear','leer','actualizar'),
    'vacunas',   JSON_ARRAY('crear','leer'),
    'cirugias',  JSON_ARRAY('crear','leer','actualizar'),
    'reportes',  JSON_ARRAY('leer')
 ), TRUE),
('Recepcionista', 'Gestiona citas, propietarios, mascotas y facturación básica.',
 JSON_OBJECT(
    'propietarios', JSON_ARRAY('crear','leer','actualizar'),
    'mascotas',     JSON_ARRAY('crear','leer','actualizar'),
    'citas',        JSON_ARRAY('crear','leer','actualizar','cancelar'),
    'facturas',     JSON_ARRAY('crear','leer'),
    'servicios',    JSON_ARRAY('leer')
 ), TRUE),
('Asistente', 'Apoya en estética, desparasitaciones y hospitalización.',
 JSON_OBJECT(
    'mascotas',         JSON_ARRAY('leer'),
    'esteticas',        JSON_ARRAY('crear','leer','actualizar'),
    'desparacitaciones',JSON_ARRAY('crear','leer'),
    'hospitalizaciones',JSON_ARRAY('leer','actualizar')
 ), TRUE),
('Peluquero', 'Encargado exclusivo del área de estética y peluquería canina/felina.',
 JSON_OBJECT(
    'mascotas',   JSON_ARRAY('leer'),
    'esteticas',  JSON_ARRAY('crear','leer','actualizar'),
    'servicios',  JSON_ARRAY('leer'),
    'facturas',   JSON_ARRAY('leer')
 ), TRUE),
('Laboratorista', 'Realiza y registra análisis clínicos, radiografías y ecografías.',
 JSON_OBJECT(
    'mascotas',      JSON_ARRAY('leer'),
    'consultas',     JSON_ARRAY('leer'),
    'diagnosticos',  JSON_ARRAY('crear','leer'),
    'servicios',     JSON_ARRAY('leer'),
    'reportes',      JSON_ARRAY('leer')
 ), TRUE);

-- ---------------------------------------------
-- PERSONAS extra para usuarios sin perfil veterinario (14..20)
-- ---------------------------------------------
INSERT INTO personas (ci, nombre, apellido, email, telefono, celular, direccion, ciudad) VALUES
('1122334 SC', 'Danner',        'Condori Quispe',  'danner.condori@vetbolivia.bo',   '3-111222', '70001111', 'Av. Santos Dumont #150',   'Santa Cruz'),
('2233445 SC', 'Jhamyl',        'Aguilar Vaca',    'jhamyl.aguilar@vetbolivia.bo',   '3-222333', '70002222', 'Calle 8 Este #45',         'Santa Cruz'),
('3344556 SC', 'Ramiro',        'Mamani Huanca',   'ramiro.mamani@vetbolivia.bo',    '3-333444', '70003333', 'Av. Alemana #220',         'Santa Cruz'),
('4455667 SC', 'Alejandro',     'Limachi Choque',  'alejandro.limachi@vetbolivia.bo','3-444555', '70004444', 'Calle Los Pitones #10',    'Santa Cruz'),
('5566778 SC', 'Limbert',       'Tudela Roca',     'limbert.tudela@vetbolivia.bo',   '3-555666', '70005555', 'Av. Cañoto #321',          'Santa Cruz'),
('6677889 SC', 'Recepcion',     'Uno',             'recepcion1@vetbolivia.bo',       '3-666777', '70006666', 'Av. Irala #180',           'Santa Cruz'),
('7788990 SC', 'Peluquero',     'Uno',             'peluquero1@vetbolivia.bo',       '3-777888', '70007777', 'Calle Bolívar #55',        'Santa Cruz'),
('8899001 SC', 'Laboratorista', 'Uno',             'lab1@vetbolivia.bo',             '3-888999', '70008888', 'Av. Bush #120',            'Santa Cruz');

-- ---------------------------------------------
-- USUARIOS (9 totales) — 1:1 con personas
--   Personas 9..13 son veterinarios 1..5.
--   Personas 14..20 son usuarios sin perfil veterinario.
-- ---------------------------------------------
INSERT INTO usuarios (id_persona, id_veterinario, id_rol, nombre_usuario, contrasena, contrasena_confirmada, email_verificado, activo) VALUES
-- Originales (5 admins que también son veterinarios)
(9,  1,    1, 'admin',              'admin123',   'admin123',   TRUE, TRUE),
(10, 2,    1, 'jhamylaguilar',      '123456',     '123456',     TRUE, TRUE),
(11, 3,    1, 'ramiromamani',       '123456',     '123456',     TRUE, TRUE),
(12, 4,    1, 'alejandrolimachi',   '123456',     '123456',     TRUE, TRUE),
(13, 5,    1, 'limberttudela',      '123456',     '123456',     TRUE, TRUE),
-- Admins sin perfil veterinario
(14, NULL, 1, 'dannercondori',      '123456',     '123456',     TRUE, TRUE),
-- Recepcionista
(15, NULL, 3, 'recepcion1',         'recep123',   'recep123',   TRUE, TRUE),
-- Nuevos roles
(16, NULL, 5, 'peluquero1',         'pelo123',    'pelo123',    TRUE, TRUE),
(17, NULL, 6, 'lab1',               'lab123',     'lab123',     TRUE, TRUE);

-- ---------------------------------------------
-- MASCOTAS
-- ---------------------------------------------
INSERT INTO mascotas (id_propietario, nombre, especie, raza, sexo, fecha_nacimiento, peso, esterilizado, numero_chip, color) VALUES
(1, 'Luna',   'Perro', 'Labrador Retriever', 'Hembra', '2021-05-15', 28.50, TRUE,  'CHIP-BO-0001', 'Dorado'),
(1, 'Max',    'Perro', 'Poodle',             'Macho',  '2022-08-20',  6.20, FALSE, 'CHIP-BO-0002', 'Negro'),
(2, 'Michi',  'Gato',  'Siamés',             'Hembra', '2020-11-10',  4.00, TRUE,  'CHIP-BO-0003', 'Crema'),
(3, 'Rocky',  'Perro', 'Bulldog Francés',    'Macho',  '2021-03-05', 12.30, FALSE, 'CHIP-BO-0004', 'Atigrado'),
(3, 'Canela', 'Perro', 'Golden Retriever',   'Hembra', '2019-09-22', 30.10, TRUE,  'CHIP-BO-0005', 'Dorado'),
(4, 'Piolín', 'Ave',   'Canario',            'Macho',  '2022-01-05',  0.03, FALSE, NULL,           'Amarillo'),
(5, 'Coco',   'Perro', 'Schnauzer',          'Macho',  '2020-06-18',  8.50, TRUE,  'CHIP-BO-0006', 'Sal y pimienta'),
(6, 'Nala',   'Gato',  'Persa',              'Hembra', '2021-12-01',  3.80, FALSE, 'CHIP-BO-0007', 'Blanco'),
(7, 'Thor',   'Perro', 'Pastor Alemán',      'Macho',  '2018-04-14', 35.00, TRUE,  'CHIP-BO-0008', 'Negro y café'),
(8, 'Kiara',  'Perro', 'Beagle',             'Hembra', '2022-07-30', 10.20, FALSE, 'CHIP-BO-0009', 'Tricolor');

-- ---------------------------------------------
-- SERVICIOS
-- ---------------------------------------------
INSERT INTO servicios (nombre_servicio, descripcion, precio_base, categoria) VALUES
('Consulta General',            'Examen físico completo y diagnóstico',       80.00,  'Consulta'),
('Consulta de Especialidad',    'Atención con veterinario especialista',     150.00, 'Consulta'),
('Vacunación Antirrábica',      'Vacuna contra rabia (obligatoria)',          60.00,  'Vacunación'),
('Vacuna Quíntuple Canina',     'Protección contra 5 enfermedades',          100.00, 'Vacunación'),
('Vacuna Triple Felina',        'Protección contra 3 enfermedades felinas',   90.00,  'Vacunación'),
('Limpieza Dental',             'Limpieza y revisión dental',                250.00, 'Estética'),
('Esterilización Canina',       'Cirugía de esterilización (perro)',         450.00, 'Cirugía'),
('Esterilización Felina',       'Cirugía de esterilización (gato)',          350.00, 'Cirugía'),
('Análisis de Sangre Completo', 'Hemograma + bioquímica',                    180.00, 'Laboratorio'),
('Radiografía',                 'Placa radiográfica simple',                 200.00, 'Laboratorio'),
('Ecografía',                   'Ecografía abdominal',                       220.00, 'Laboratorio'),
('Hospitalización por día',     'Cuidados y monitoreo 24h',                  180.00, 'Hospitalización'),
('Baño y Corte',                'Baño + corte de pelo completo',             120.00, 'Estética'),
('Corte de Uñas',               'Corte higiénico de uñas',                    40.00,  'Estética'),
('Desparasitación Interna',     'Tratamiento antiparasitario oral',           70.00,  'Consulta');

-- ---------------------------------------------
-- CITAS
-- ---------------------------------------------
INSERT INTO citas (id_mascota, id_veterinario, fecha_cita, duracion, motivo, estado) VALUES
(1, 1, '2026-03-20 09:00:00', 30, 'Control anual y vacunación',  'Completada'),
(2, 1, '2026-03-20 10:00:00', 30, 'Revisión por cojera',          'Completada'),
(3, 2, '2026-03-21 11:00:00', 45, 'Esterilización programada',   'Completada'),
(4, 1, '2026-03-22 15:00:00', 30, 'Revisión dermatológica',       'Completada'),
(5, 3, '2026-03-23 16:00:00', 30, 'Problema de piel, alergia',    'Completada'),
(6, 5, '2026-03-24 09:30:00', 20, 'Revisión general ave',         'Completada'),
(7, 4, '2026-03-25 10:00:00', 30, 'Traumatismo en pata trasera',  'Completada');

-- ---------------------------------------------
-- CONSULTAS
-- ---------------------------------------------
INSERT INTO consultas (id_mascota, id_veterinario, id_cita, motivo_consulta, peso_actual, temperatura, frecuencia_cardiaca, observaciones) VALUES
(1, 1, 1, 'Control anual y vacunación',              28.50, 38.50,  90, 'Mascota sana, se aplica refuerzo'),
(2, 1, 2, 'Cojera de miembro posterior derecho',      6.30, 38.70, 110, 'Se sospecha lesión ligamentosa'),
(3, 2, 3, 'Esterilización programada',                4.00, 38.20, 180, 'Sin complicaciones'),
(4, 1, 4, 'Picazón intensa y pérdida de pelo',       12.40, 38.60, 100, 'Lesiones en zona lumbar'),
(5, 3, 5, 'Alergia alimentaria sospechada',          30.00, 38.40,  95, 'Se cambia dieta'),
(6, 5, 6, 'Decaimiento y plumas erizadas',            0.03, 41.00, 400, 'Ave con estrés, se recomienda revisión'),
(7, 4, 7, 'Traumatismo en pata trasera',              8.60, 38.80, 105, 'Se solicita radiografía');

-- ---------------------------------------------
-- DIAGNOSTICOS
-- ---------------------------------------------
INSERT INTO diagnosticos (id_consulta, id_mascota, id_veterinario, codigo_cie, descripcion, tipo_diagnostico, gravedad, observaciones) VALUES
(1, 1, 1, 'VET-SANO',   'Paciente clínicamente sano. Esquema de vacunación al día.', 'Definitivo', 'Leve',     'Se refuerza vacuna antirrábica'),
(2, 2, 1, 'VET-ORT-01', 'Lesión del ligamento cruzado anterior (sospecha).',          'Presuntivo', 'Moderada', 'Se recomienda radiografía para confirmar'),
(3, 3, 2, 'VET-CIR-02', 'Esterilización electiva sin complicaciones.',                  'Definitivo', 'Leve',     'Post-operatorio favorable'),
(4, 4, 1, 'VET-DER-03', 'Dermatitis alérgica por pulgas.',                              'Definitivo', 'Moderada', 'Se inicia tratamiento antiparasitario'),
(5, 5, 3, 'VET-DER-04', 'Dermatitis atópica canina.',                                   'Presuntivo', 'Moderada', 'Se solicita panel alérgico'),
(6, 6, 5, 'VET-AVE-01', 'Cuadro de estrés y deshidratación leve en ave.',               'Definitivo', 'Leve',     'Se recomienda hidratación y ambiente tranquilo'),
(7, 7, 4, 'VET-TRA-01', 'Traumatismo en miembro posterior, sin fractura aparente.',     'Presuntivo', 'Moderada', 'Pendiente resultado de radiografía');

-- ---------------------------------------------
-- TRATAMIENTOS
-- ---------------------------------------------
INSERT INTO tratamientos (id_consulta, id_diagnostico, nombre_medicamento, dosis, frecuencia, duracion, via_administracion, instrucciones, fecha_inicio, fecha_fin) VALUES
(1, 1, 'Vacuna Antirrábica',         '1 dosis',    'Única',     '1 día',   'Inyectable', 'Aplicar vía subcutánea',                '2026-03-20', '2026-03-20'),
(2, 2, 'Meloxicam',                  '0.2 mg/kg',  'Cada 24h',  '7 días',  'Oral',       'Administrar con alimento',              '2026-03-20', '2026-03-27'),
(2, 2, 'Condroitina + Glucosamina',  '1 tableta',  'Cada 12h',  '30 días', 'Oral',       'Suplemento articular',                  '2026-03-20', '2026-04-19'),
(3, 3, 'Enrofloxacina',              '5 mg/kg',    'Cada 24h',  '5 días',  'Inyectable', 'Antibiótico post-quirúrgico',           '2026-03-21', '2026-03-26'),
(3, 3, 'Tramadol',                   '2 mg/kg',    'Cada 12h',  '3 días',  'Oral',       'Manejo del dolor post-operatorio',      '2026-03-21', '2026-03-24'),
(4, 4, 'Fipronil + S-Metopreno',     '1 pipeta',   'Única',     '1 día',   'Tópica',     'Aplicar en la nuca',                    '2026-03-22', '2026-03-22'),
(4, 4, 'Prednisolona',               '0.5 mg/kg',  'Cada 24h',  '10 días', 'Oral',       'Reducir dosis progresivamente',         '2026-03-22', '2026-04-01'),
(5, 5, 'Cefalexina',                 '20 mg/kg',   'Cada 12h',  '10 días', 'Oral',       'Antibiótico para infección secundaria', '2026-03-23', '2026-04-02'),
(5, 5, 'Dieta hipoalergénica',       'Según peso', 'Diario',    '60 días', 'Oral',       'Alimento medicado hipoalergénico',      '2026-03-23', '2026-05-22'),
(6, 6, 'Solución hidratante oral',   '1 ml',       'Cada 6h',   '3 días',  'Oral',       'Administrar con gotero',                '2026-03-24', '2026-03-27'),
(7, 7, 'Carprofeno',                 '2.2 mg/kg',  'Cada 12h',  '5 días',  'Oral',       'Antiinflamatorio no esteroidal',        '2026-03-25', '2026-03-30');

-- ---------------------------------------------
-- VACUNAS
-- ---------------------------------------------
INSERT INTO vacunas (id_mascota, id_veterinario, nombre_vacuna, lote, fecha_aplicacion, fecha_proxima_dosis, observaciones) VALUES
(1, 1, 'Antirrábica',   'LOTE-AR-2026-001', '2026-03-20', '2027-03-20', 'Refuerzo anual'),
(1, 1, 'Quíntuple',     'LOTE-QT-2026-014', '2026-03-20', '2027-03-20', 'Refuerzo anual'),
(2, 1, 'Quíntuple',     'LOTE-QT-2026-015', '2026-03-20', '2027-03-20', 'Refuerzo anual'),
(3, 2, 'Triple Felina', 'LOTE-TF-2026-003', '2026-03-21', '2027-03-21', 'Refuerzo anual'),
(4, 1, 'Quíntuple',     'LOTE-QT-2026-016', '2026-03-22', '2027-03-22', 'Refuerzo anual'),
(7, 4, 'Quíntuple',     'LOTE-QT-2026-017', '2026-03-25', '2027-03-25', 'Refuerzo anual');

-- ---------------------------------------------
-- DESPARACITACIONES
-- ---------------------------------------------
INSERT INTO desparacitaciones (id_mascota, id_veterinario, id_consulta, nombre_producto, principio_activo, lote, fecha_aplicacion, fecha_proxima_dosis, dosis, via_administracion, tipo_parasito) VALUES
(1, 1, 1, 'NexGard Spectra', 'Afoxolaner + Milbemicina',   'NX-2026-001', '2026-03-20', '2026-06-20', '1 tableta', 'Oral',   'Ambos'),
(2, 1, 2, 'Advocate',        'Imidacloprid + Moxidectina', 'AD-2026-045', '2026-03-20', '2026-06-20', '0.4 ml',    'Tópica', 'Ambos'),
(3, 2, 3, 'Stronghold',      'Selamectina',                'SH-2026-012', '2026-03-21', '2026-06-21', '0.75 ml',   'Tópica', 'Externo'),
(4, 1, 4, 'Bravecto',        'Fluralaner',                 'BR-2026-078', '2026-03-22', '2026-06-22', '1 tableta', 'Oral',   'Externo'),
(7, 4, 7, 'Drontal Plus',    'Praziquantel + Pyrantel',    'DR-2026-034', '2026-03-25', '2026-06-25', '1 tableta', 'Oral',   'Interno');

-- ---------------------------------------------
-- CIRUGIAS
-- ---------------------------------------------
INSERT INTO cirugias (id_mascota, id_veterinario, id_consulta, nombre_procedimiento, descripcion, fecha_cirugia, tipo_cirugia, nivel_riesgo, estado, cirujano_principal, anestesia_utilizada, observaciones_preoperatorias, observaciones_postoperatorias) VALUES
(3, 2, 3, 'Esterilización',         'Ovariohisterectomía en gata',                    '2026-03-21 10:00:00', 'Esterilización', 'Medio', 'Completada', 'Dr. Javier Pérez',  'Isoflurano',    'Ayuno de 12 horas', 'Recuperación favorable, alta al día siguiente'),
(7, 4, 7, 'Radiografía y vendaje',  'Evaluación traumatismo y colocación de vendaje', '2026-03-25 15:00:00', 'Urgencia',       'Bajo',  'Completada', 'Dr. Rodrigo Mamani','Sedación leve', 'Paciente estable',  'Se envía a casa con analgesia');

-- ---------------------------------------------
-- ESTETICAS
-- ---------------------------------------------
INSERT INTO esteticas (id_mascota, id_veterinario, id_servicio, fecha_servicio, tipo_servicio, nivel_pelaje, productos_utilizados, observaciones, calificacion) VALUES
(1, NULL, 13, '2026-03-22 09:00:00', 'Baño',         'Medio', 'Shampoo hipoalergénico, acondicionador', 'Mascota nerviosa, se calmó con paciencia', 'Excelente'),
(2, NULL, 13, '2026-03-22 11:30:00', 'Corte de pelo','Largo', 'Tijeras, máquina Oster',                  'Corte estilo caniche',                    'Bueno'),
(4, NULL, 14, '2026-03-24 16:00:00', 'Corte de uñas', NULL,   'Cortaúñas',                               'Primera vez, se portó bien',              'Bueno'),
(8, NULL, 13, '2026-03-26 10:00:00', 'Baño',         'Largo', 'Shampoo para gatos, cepillo',             'Gata persa, requiere cepillado diario',   'Excelente');

-- ---------------------------------------------
-- FACTURAS
-- ---------------------------------------------
INSERT INTO facturas (id_mascota, id_propietario, id_veterinario, nit_factura, razon_social, subtotal, iva, total, metodo_pago, estado_pago, observaciones) VALUES
(1, 1, 1, '3456789012', 'María Fernanda Quispe Mamani',  140.00,  18.20, 158.20, 'Efectivo',        'Pagado',    'Consulta + vacuna antirrábica'),
(2, 1, 1, '3456789012', 'María Fernanda Quispe Mamani',  230.00,  29.90, 259.90, 'QR Simple',       'Pagado',    'Consulta + tratamiento articular'),
(3, 2, 2, '4567890123', 'Carlos Andrés Vargas Rojas',    350.00,  45.50, 395.50, 'Tarjeta Débito',  'Pagado',    'Esterilización felina'),
(4, 3, 1, '5678901234', 'Ana Lucía Martínez Suárez',     320.00,  41.60, 361.60, 'Transferencia',   'Pagado',    'Consulta dermatológica + tratamiento'),
(5, 3, 3, '5678901234', 'Ana Lucía Martínez Suárez',     450.00,  58.50, 508.50, 'Tarjeta Crédito', 'Pendiente', 'Tratamiento alergia + dieta'),
(6, 4, 5, '6789012345', 'Jorge Luis Condori Apaza',       80.00,  10.40,  90.40, 'Efectivo',        'Pagado',    'Consulta ave'),
(7, 5, 4, '7890123456', 'Silvia Flores Villarroel',      280.00,  36.40, 316.40, 'QR Simple',       'Pagado',    'Consulta traumatología + radiografía');

-- ---------------------------------------------
-- DETALLE_FACTURA
-- ---------------------------------------------
INSERT INTO detalle_factura (id_factura, id_servicio, descripcion, cantidad, precio_unitario, descuento, total_item) VALUES
(1, 1,  'Consulta General',             1,  80.00,   0.00,  80.00),
(1, 3,  'Vacunación Antirrábica',       1,  60.00,   0.00,  60.00),
(2, 1,  'Consulta General',             1,  80.00,   0.00,  80.00),
(2, 15, 'Desparasitación Interna',      1,  70.00,   0.00,  70.00),
(2, 9,  'Análisis de Sangre Completo',  1, 180.00, 100.00,  80.00),
(3, 8,  'Esterilización Felina',        1, 350.00,   0.00, 350.00),
(4, 1,  'Consulta General',             1,  80.00,   0.00,  80.00),
(4, 9,  'Análisis de Sangre Completo',  1, 180.00,   0.00, 180.00),
(4, 15, 'Desparasitación Interna',      1,  70.00,  10.00,  60.00),
(5, 2,  'Consulta de Especialidad',     1, 150.00,   0.00, 150.00),
(5, 9,  'Análisis de Sangre Completo',  1, 180.00,   0.00, 180.00),
(5, 15, 'Desparasitación Interna',      1,  70.00,   0.00,  70.00),
(5, 14, 'Corte de Uñas',                1,  40.00,   0.00,  40.00),
(6, 1,  'Consulta General',             1,  80.00,   0.00,  80.00),
(7, 1,  'Consulta General',             1,  80.00,   0.00,  80.00),
(7, 10, 'Radiografía',                  1, 200.00,   0.00, 200.00);

-- ---------------------------------------------
-- HOSPITALIZACIONES
-- ---------------------------------------------
INSERT INTO hospitalizaciones (id_mascota, id_veterinario, fecha_ingreso, fecha_salida, motivo, diagnostico, tratamiento, estado) VALUES
(3, 2, '2026-03-21 12:00:00', '2026-03-22 10:00:00', 'Post-operatorio esterilización',   'Esterilización electiva',     'Observación 24h, analgesia', 'Alta médica'),
(7, 4, '2026-03-25 16:00:00', '2026-03-26 09:00:00', 'Traumatismo en miembro posterior', 'Traumatismo sin fractura',    'Vendaje y analgesia',        'Alta médica');

-- ---------------------------------------------
-- HISTORIAL_CLINICO
-- ---------------------------------------------
INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia) VALUES
(1, 'Consulta',    'Consulta anual de control',       1),
(1, 'Vacuna',      'Vacuna Antirrábica aplicada',     1),
(2, 'Consulta',    'Consulta por cojera',             2),
(3, 'Cirugía',     'Esterilización completada',       1),
(4, 'Consulta',    'Consulta dermatológica',          4),
(5, 'Consulta',    'Consulta por alergia alimentaria',5),
(6, 'Consulta',    'Consulta general ave',            6),
(7, 'Consulta',    'Consulta traumatología',          7);

-- =============================================
-- VISTAS
-- =============================================

CREATE VIEW vista_personas_completo AS
SELECT
    p.id_persona,
    p.ci,
    p.nombre,
    p.apellido,
    p.email,
    p.telefono,
    p.celular,
    p.fecha_nacimiento,
    p.genero,
    p.direccion,
    p.ciudad,
    p.pais,
    p.foto_perfil,
    p.cuenta_creada,
    p.ultima_sesion,
    p.activo,
    CASE
        WHEN v.id_veterinario IS NOT NULL THEN 'Veterinario'
        WHEN pr.id_propietario IS NOT NULL THEN 'Propietario'
        ELSE 'Sin perfil asignado'
    END AS perfil
FROM personas p
LEFT JOIN veterinarios v   ON v.id_persona  = p.id_persona
LEFT JOIN propietarios pr  ON pr.id_persona = p.id_persona
ORDER BY p.id_persona;

CREATE VIEW vista_mascotas_completo AS
SELECT
    m.id_mascota,
    m.nombre AS nombre_mascota,
    m.especie,
    m.raza,
    m.sexo,
    m.fecha_nacimiento,
    m.peso,
    p.nombre   AS nombre_propietario,
    p.apellido AS apellido_propietario,
    p.telefono,
    p.celular,
    p.email,
    p.ciudad
FROM mascotas m
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas p      ON pr.id_persona     = p.id_persona
WHERE m.activo = TRUE;

CREATE VIEW vista_citas_detalle AS
SELECT
    c.id_cita,
    m.nombre AS mascota,
    CONCAT(pp.nombre, ' ', pp.apellido) AS propietario,
    CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario,
    c.fecha_cita,
    c.motivo,
    c.estado,
    c.duracion
FROM citas c
JOIN mascotas m      ON c.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
JOIN veterinarios v  ON c.id_veterinario  = v.id_veterinario
JOIN personas pv     ON v.id_persona      = pv.id_persona
ORDER BY c.fecha_cita DESC;

CREATE VIEW vista_facturas_resumen AS
SELECT
    f.id_factura,
    pp.nombre AS propietario,
    m.nombre  AS mascota,
    f.fecha_emision,
    f.total,
    f.metodo_pago,
    f.estado_pago,
    CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario
FROM facturas f
JOIN propietarios pr ON f.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona    = pp.id_persona
JOIN mascotas m      ON f.id_mascota     = m.id_mascota
LEFT JOIN veterinarios v ON f.id_veterinario = v.id_veterinario
LEFT JOIN personas pv    ON v.id_persona     = pv.id_persona
ORDER BY f.fecha_emision DESC;

CREATE VIEW vista_desparacitaciones_completo AS
SELECT
    d.id_desparacitacion,
    m.nombre AS mascota,
    pp.nombre AS propietario,
    CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario,
    d.nombre_producto,
    d.principio_activo,
    d.fecha_aplicacion,
    d.fecha_proxima_dosis,
    d.tipo_parasito,
    d.via_administracion,
    d.observaciones
FROM desparacitaciones d
JOIN mascotas m      ON d.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
JOIN veterinarios v  ON d.id_veterinario  = v.id_veterinario
JOIN personas pv     ON v.id_persona      = pv.id_persona
ORDER BY d.fecha_aplicacion DESC;

CREATE VIEW vista_cirugias_detalle AS
SELECT
    c.id_cirugia,
    m.nombre AS mascota,
    pp.nombre AS propietario,
    CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario,
    c.nombre_procedimiento,
    c.descripcion,
    c.fecha_cirugia,
    c.tipo_cirugia,
    c.nivel_riesgo,
    c.estado,
    c.anestesia_utilizada,
    c.observaciones_preoperatorias,
    c.observaciones_postoperatorias
FROM cirugias c
JOIN mascotas m      ON c.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
JOIN veterinarios v  ON c.id_veterinario  = v.id_veterinario
JOIN personas pv     ON v.id_persona      = pv.id_persona
ORDER BY c.fecha_cirugia DESC;

CREATE VIEW vista_esteticas_detalle AS
SELECT
    e.id_estetica,
    m.nombre AS mascota,
    pp.nombre AS propietario,
    COALESCE(CONCAT(pv.nombre, ' ', pv.apellido), 'Personal estético') AS responsable,
    s.nombre_servicio,
    e.tipo_servicio,
    e.fecha_servicio,
    e.nivel_pelaje,
    e.duracion_estimada,
    e.calificacion,
    e.observaciones
FROM esteticas e
JOIN mascotas m      ON e.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
LEFT JOIN veterinarios v ON e.id_veterinario = v.id_veterinario
LEFT JOIN personas pv    ON v.id_persona     = pv.id_persona
JOIN servicios s ON e.id_servicio = s.id_servicio
ORDER BY e.fecha_servicio DESC;

CREATE VIEW vista_diagnosticos_completo AS
SELECT
    d.id_diagnostico,
    m.nombre AS mascota,
    pp.nombre AS propietario,
    CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario,
    d.codigo_cie,
    d.descripcion,
    d.tipo_diagnostico,
    d.gravedad,
    d.fecha_diagnostico,
    d.id_consulta,
    d.observaciones
FROM diagnosticos d
JOIN mascotas m      ON d.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
JOIN veterinarios v  ON d.id_veterinario  = v.id_veterinario
JOIN personas pv     ON v.id_persona      = pv.id_persona
ORDER BY d.fecha_diagnostico DESC;

CREATE VIEW vista_diagnostico_tratamientos AS
SELECT
    d.id_diagnostico,
    d.descripcion AS diagnostico,
    d.gravedad,
    m.nombre AS mascota,
    t.id_tratamiento,
    t.nombre_medicamento,
    t.dosis,
    t.frecuencia,
    t.duracion,
    t.fecha_inicio,
    t.fecha_fin
FROM diagnosticos d
JOIN mascotas m          ON d.id_mascota     = m.id_mascota
LEFT JOIN tratamientos t ON t.id_diagnostico = d.id_diagnostico
ORDER BY d.id_diagnostico, t.id_tratamiento;

CREATE VIEW vista_historial_consolidado AS
SELECT
    m.id_mascota,
    m.nombre AS mascota,
    pp.nombre AS propietario,
    h.fecha_evento,
    h.tipo_evento,
    h.descripcion,
    h.id_referencia
FROM historial_clinico h
JOIN mascotas m      ON h.id_mascota     = m.id_mascota
JOIN propietarios pr ON m.id_propietario = pr.id_propietario
JOIN personas pp     ON pr.id_persona     = pp.id_persona
ORDER BY m.id_mascota, h.fecha_evento;

CREATE VIEW vista_resumen_diagnosticos AS
SELECT
    gravedad,
    tipo_diagnostico,
    COUNT(*) AS total
FROM diagnosticos
GROUP BY gravedad, tipo_diagnostico
ORDER BY total DESC;

CREATE VIEW vista_usuarios_personas AS
SELECT
    u.id_usuario,
    p.id_persona,
    p.ci,
    p.nombre,
    p.apellido,
    p.email,
    p.telefono,
    p.celular,
    p.ciudad,
    p.foto_perfil,
    u.nombre_usuario,
    r.nombre_rol,
    r.descripcion AS descripcion_rol,
    r.permisos,
    u.email_verificado,
    u.activo,
    p.cuenta_creada,
    u.ultimo_acceso,
    p.ultima_sesion,
    u.intentos_fallidos,
    u.bloqueado_hasta,
    COALESCE(CONCAT(pv.nombre, ' ', pv.apellido), 'Sin veterinario asignado') AS veterinario_asociado
FROM usuarios u
JOIN personas p          ON u.id_persona     = p.id_persona
JOIN roles r             ON u.id_rol         = r.id_rol
LEFT JOIN veterinarios v ON u.id_veterinario = v.id_veterinario
LEFT JOIN personas pv    ON v.id_persona     = pv.id_persona
ORDER BY u.id_usuario;

CREATE VIEW vista_permisos_por_rol AS
SELECT
    r.id_rol,
    r.nombre_rol,
    r.descripcion,
    r.activo,
    r.permisos
FROM roles r
ORDER BY r.id_rol;

CREATE VIEW vista_conteo_usuarios_por_rol AS
SELECT
    r.id_rol,
    r.nombre_rol,
    COUNT(u.id_usuario) AS total_usuarios,
    SUM(CASE WHEN u.activo = TRUE THEN 1 ELSE 0 END) AS usuarios_activos
FROM roles r
LEFT JOIN usuarios u ON r.id_rol = u.id_rol
GROUP BY r.id_rol, r.nombre_rol
ORDER BY r.id_rol;

CREATE VIEW vista_personas_sin_usuario AS
SELECT
    p.id_persona,
    p.ci,
    p.nombre,
    p.apellido,
    p.email,
    p.celular,
    p.ciudad,
    CASE
        WHEN pr.id_propietario IS NOT NULL THEN 'Propietario'
        WHEN v.id_veterinario  IS NOT NULL THEN 'Veterinario'
        ELSE 'Sin perfil'
    END AS perfil
FROM personas p
LEFT JOIN usuarios u      ON u.id_persona     = p.id_persona
LEFT JOIN propietarios pr ON pr.id_persona    = p.id_persona
LEFT JOIN veterinarios v  ON v.id_persona     = p.id_persona
WHERE u.id_usuario IS NULL
ORDER BY p.id_persona;

-- =============================================
-- PROCEDIMIENTOS ALMACENADOS
-- =============================================

DELIMITER //

CREATE PROCEDURE sp_registrar_consulta_completa(
    IN p_id_mascota INT,
    IN p_id_veterinario INT,
    IN p_motivo TEXT,
    IN p_diagnostico TEXT,
    IN p_tipo_diagnostico VARCHAR(20),
    IN p_gravedad VARCHAR(20),
    IN p_tratamiento TEXT,
    IN p_peso DECIMAL(5,2),
    IN p_temperatura DECIMAL(4,2)
)
BEGIN
    DECLARE v_id_consulta INT;
    DECLARE v_id_diagnostico INT;

    INSERT INTO consultas (id_mascota, id_veterinario, motivo_consulta, diagnostico, tratamiento, peso_actual, temperatura)
    VALUES (p_id_mascota, p_id_veterinario, p_motivo, p_diagnostico, p_tratamiento, p_peso, p_temperatura);
    SET v_id_consulta = LAST_INSERT_ID();

    INSERT INTO diagnosticos (id_consulta, id_mascota, id_veterinario, descripcion, tipo_diagnostico, gravedad)
    VALUES (v_id_consulta, p_id_mascota, p_id_veterinario, p_diagnostico, p_tipo_diagnostico, p_gravedad);
    SET v_id_diagnostico = LAST_INSERT_ID();

    UPDATE mascotas SET peso = p_peso WHERE id_mascota = p_id_mascota;

    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (p_id_mascota, 'Consulta', CONCAT('Consulta por: ', p_motivo), v_id_consulta);

    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (p_id_mascota, 'Diagnóstico', CONCAT('Diagnóstico: ', LEFT(p_diagnostico, 200)), v_id_diagnostico);

    SELECT v_id_consulta AS id_consulta, v_id_diagnostico AS id_diagnostico;
END //

CREATE PROCEDURE sp_proximas_vacunas(IN p_dias INT)
BEGIN
    SELECT
        m.nombre AS mascota,
        pp.nombre AS propietario,
        pp.celular,
        v.nombre_vacuna,
        v.fecha_proxima_dosis
    FROM vacunas v
    JOIN mascotas m      ON v.id_mascota     = m.id_mascota
    JOIN propietarios pr ON m.id_propietario = pr.id_propietario
    JOIN personas pp     ON pr.id_persona     = pp.id_persona
    WHERE v.fecha_proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL p_dias DAY)
    ORDER BY v.fecha_proxima_dosis ASC;
END //

CREATE PROCEDURE sp_registrar_desparacitacion(
    IN p_id_mascota INT,
    IN p_id_veterinario INT,
    IN p_nombre_producto VARCHAR(100),
    IN p_fecha_aplicacion DATE,
    IN p_fecha_proxima_dosis DATE,
    IN p_tipo_parasito VARCHAR(20),
    IN p_observaciones TEXT
)
BEGIN
    INSERT INTO desparacitaciones (
        id_mascota, id_veterinario, nombre_producto,
        fecha_aplicacion, fecha_proxima_dosis, tipo_parasito, observaciones
    ) VALUES (
        p_id_mascota, p_id_veterinario, p_nombre_producto,
        p_fecha_aplicacion, p_fecha_proxima_dosis, p_tipo_parasito, p_observaciones
    );

    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (
        p_id_mascota,
        'Desparasitación',
        CONCAT('Desparasitación con ', p_nombre_producto, ' (', p_tipo_parasito, ')'),
        LAST_INSERT_ID()
    );
END //

CREATE PROCEDURE sp_cirugias_por_estado(IN p_estado VARCHAR(20))
BEGIN
    SELECT
        c.id_cirugia,
        m.nombre AS mascota,
        c.nombre_procedimiento,
        c.fecha_cirugia,
        CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario,
        c.nivel_riesgo,
        c.estado
    FROM cirugias c
    JOIN mascotas m     ON c.id_mascota     = m.id_mascota
    JOIN veterinarios v ON c.id_veterinario = v.id_veterinario
    JOIN personas pv    ON v.id_persona     = pv.id_persona
    WHERE c.estado = p_estado
    ORDER BY c.fecha_cirugia ASC;
END //

CREATE PROCEDURE sp_diagnosticos_por_gravedad(IN p_gravedad VARCHAR(20))
BEGIN
    SELECT
        d.id_diagnostico,
        m.nombre AS mascota,
        d.descripcion,
        d.tipo_diagnostico,
        d.gravedad,
        d.fecha_diagnostico,
        CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario
    FROM diagnosticos d
    JOIN mascotas m     ON d.id_mascota     = m.id_mascota
    JOIN veterinarios v ON d.id_veterinario = v.id_veterinario
    JOIN personas pv    ON v.id_persona     = pv.id_persona
    WHERE d.gravedad = p_gravedad
    ORDER BY d.fecha_diagnostico DESC;
END //

CREATE PROCEDURE sp_agregar_tratamiento(
    IN p_id_consulta INT,
    IN p_id_diagnostico INT,
    IN p_medicamento VARCHAR(100),
    IN p_dosis VARCHAR(50),
    IN p_frecuencia VARCHAR(50),
    IN p_duracion VARCHAR(50),
    IN p_via VARCHAR(50),
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE
)
BEGIN
    INSERT INTO tratamientos (
        id_consulta, id_diagnostico, nombre_medicamento,
        dosis, frecuencia, duracion, via_administracion,
        fecha_inicio, fecha_fin
    ) VALUES (
        p_id_consulta, p_id_diagnostico, p_medicamento,
        p_dosis, p_frecuencia, p_duracion, p_via,
        p_fecha_inicio, p_fecha_fin
    );
END //

CREATE PROCEDURE sp_historial_mascota(IN p_id_mascota INT)
BEGIN
    SELECT
        h.fecha_evento,
        h.tipo_evento,
        h.descripcion,
        h.id_referencia
    FROM historial_clinico h
    WHERE h.id_mascota = p_id_mascota
    ORDER BY h.fecha_evento DESC;
END //

CREATE PROCEDURE sp_crear_rol(
    IN p_nombre_rol VARCHAR(50),
    IN p_descripcion TEXT,
    IN p_permisos JSON
)
BEGIN
    INSERT INTO roles (nombre_rol, descripcion, permisos) VALUES (p_nombre_rol, p_descripcion, p_permisos);
    SELECT LAST_INSERT_ID() AS id_rol, 'Rol creado correctamente' AS mensaje;
END //

CREATE PROCEDURE sp_asignar_rol_usuario(
    IN p_id_usuario INT,
    IN p_id_rol INT
)
BEGIN
    UPDATE usuarios SET id_rol = p_id_rol WHERE id_usuario = p_id_usuario;
    SELECT 'Rol asignado correctamente' AS mensaje;
END //

CREATE PROCEDURE sp_listar_roles()
BEGIN
    SELECT id_rol, nombre_rol, descripcion, permisos, activo, fecha_creacion
    FROM roles
    ORDER BY id_rol;
END //

CREATE PROCEDURE sp_listar_usuarios_por_rol(IN p_nombre_rol VARCHAR(50))
BEGIN
    SELECT
        u.id_usuario,
        p.nombre,
        p.apellido,
        u.nombre_usuario,
        r.nombre_rol,
        u.activo,
        u.ultimo_acceso
    FROM usuarios u
    JOIN personas p ON u.id_persona = p.id_persona
    JOIN roles r    ON u.id_rol     = r.id_rol
    WHERE r.nombre_rol = p_nombre_rol
    ORDER BY p.apellido, p.nombre;
END //

CREATE PROCEDURE sp_crear_persona_con_usuario(
    IN p_ci VARCHAR(20),
    IN p_nombre VARCHAR(50),
    IN p_apellido VARCHAR(50),
    IN p_email VARCHAR(100),
    IN p_telefono VARCHAR(15),
    IN p_celular VARCHAR(15),
    IN p_ciudad VARCHAR(50),
    IN p_nombre_usuario VARCHAR(50),
    IN p_contrasena VARCHAR(255),
    IN p_contrasena_confirmada VARCHAR(255),
    IN p_id_rol INT,
    IN p_id_veterinario INT
)
BEGIN
    DECLARE v_id_persona INT;

    IF p_contrasena <> p_contrasena_confirmada THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Las contraseñas no coinciden.';
    END IF;

    INSERT INTO personas (ci, nombre, apellido, email, telefono, celular, ciudad)
    VALUES (p_ci, p_nombre, p_apellido, p_email, p_telefono, p_celular, p_ciudad);
    SET v_id_persona = LAST_INSERT_ID();

    INSERT INTO usuarios (id_persona, id_veterinario, id_rol, nombre_usuario, contrasena, contrasena_confirmada)
    VALUES (v_id_persona, p_id_veterinario, p_id_rol, p_nombre_usuario, p_contrasena, p_contrasena_confirmada);

    SELECT v_id_persona AS id_persona, LAST_INSERT_ID() AS id_usuario, 'Persona + Usuario creados correctamente' AS mensaje;
END //

CREATE PROCEDURE sp_actualizar_datos_persona(
    IN p_id_persona INT,
    IN p_nombre VARCHAR(50),
    IN p_apellido VARCHAR(50),
    IN p_email VARCHAR(100),
    IN p_telefono VARCHAR(15),
    IN p_celular VARCHAR(15),
    IN p_direccion TEXT,
    IN p_ciudad VARCHAR(50)
)
BEGIN
    UPDATE personas
       SET nombre    = p_nombre,
           apellido  = p_apellido,
           email     = p_email,
           telefono  = p_telefono,
           celular   = p_celular,
           direccion = p_direccion,
           ciudad    = p_ciudad
     WHERE id_persona = p_id_persona;
    SELECT 'Datos personales actualizados' AS mensaje;
END //

CREATE PROCEDURE sp_listar_personas(IN p_filtro VARCHAR(100))
BEGIN
    SELECT id_persona, ci, nombre, apellido, email, telefono, celular, ciudad, activo
    FROM personas
    WHERE (p_filtro IS NULL OR p_filtro = ''
           OR nombre LIKE CONCAT('%', p_filtro, '%')
           OR apellido LIKE CONCAT('%', p_filtro, '%')
           OR email LIKE CONCAT('%', p_filtro, '%'))
    ORDER BY apellido, nombre;
END //

CREATE PROCEDURE sp_obtener_persona_por_usuario(IN p_nombre_usuario VARCHAR(50))
BEGIN
    SELECT
        p.id_persona, p.ci, p.nombre, p.apellido, p.email, p.telefono, p.celular,
        p.ciudad, p.foto_perfil, p.cuenta_creada, p.ultima_sesion,
        u.id_usuario, u.nombre_usuario, u.id_rol, u.activo, u.ultimo_acceso
    FROM usuarios u
    JOIN personas p ON u.id_persona = p.id_persona
    WHERE u.nombre_usuario = p_nombre_usuario;
END //

CREATE PROCEDURE sp_verificar_contrasena(
    IN p_nombre_usuario VARCHAR(50),
    IN p_contrasena VARCHAR(255)
)
BEGIN
    DECLARE v_count INT DEFAULT 0;
    SELECT COUNT(*) INTO v_count
      FROM usuarios
     WHERE nombre_usuario = p_nombre_usuario
       AND contrasena     = p_contrasena
       AND activo         = TRUE;
    IF v_count = 1 THEN
        SELECT 'OK' AS resultado;
    ELSE
        SELECT 'FAIL' AS resultado;
    END IF;
END //

CREATE PROCEDURE sp_registrar_ultimo_acceso(IN p_id_usuario INT)
BEGIN
    UPDATE usuarios
       SET ultimo_acceso = NOW(),
           intentos_fallidos = 0
     WHERE id_usuario = p_id_usuario;
    UPDATE personas p
       JOIN usuarios u ON u.id_persona = p.id_persona
       SET p.ultima_sesion = NOW()
     WHERE u.id_usuario = p_id_usuario;
    SELECT 'Acceso registrado' AS mensaje;
END //

DELIMITER ;

-- =============================================
-- TRIGGERS
-- =============================================

DELIMITER //

CREATE TRIGGER trg_actualizar_cita_consulta
AFTER INSERT ON consultas
FOR EACH ROW
BEGIN
    IF NEW.id_cita IS NOT NULL THEN
        UPDATE citas SET estado = 'Completada' WHERE id_cita = NEW.id_cita;
    END IF;
END //

CREATE TRIGGER trg_historial_vacuna
AFTER INSERT ON vacunas
FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Vacuna', CONCAT('Vacuna aplicada: ', NEW.nombre_vacuna), NEW.id_vacuna);
END //

CREATE TRIGGER trg_historial_cirugia
AFTER INSERT ON cirugias
FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Cirugía', CONCAT('Cirugía: ', NEW.nombre_procedimiento, ' (', NEW.tipo_cirugia, ')'), NEW.id_cirugia);
END //

CREATE TRIGGER trg_historial_estetica
AFTER INSERT ON esteticas
FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Estética', CONCAT('Servicio estético: ', NEW.tipo_servicio), NEW.id_estetica);
END //

CREATE TRIGGER trg_historial_diagnostico
AFTER INSERT ON diagnosticos
FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (
        NEW.id_mascota,
        'Diagnóstico',
        CONCAT('Diagnóstico: ', LEFT(NEW.descripcion, 200)),
        NEW.id_diagnostico
    );
END //

CREATE TRIGGER trg_historial_tratamiento
AFTER INSERT ON tratamientos
FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    SELECT
        c.id_mascota,
        'Tratamiento',
        CONCAT('Medicamento: ', NEW.nombre_medicamento, ' (', NEW.dosis, ')'),
        NEW.id_tratamiento
    FROM consultas c
    WHERE c.id_consulta = NEW.id_consulta;
END //

CREATE TRIGGER trg_calcular_total_item
BEFORE INSERT ON detalle_factura
FOR EACH ROW
BEGIN
    SET NEW.total_item = (NEW.cantidad * NEW.precio_unitario) - NEW.descuento;
END //

CREATE TRIGGER trg_actualizar_total_item
BEFORE UPDATE ON detalle_factura
FOR EACH ROW
BEGIN
    SET NEW.total_item = (NEW.cantidad * NEW.precio_unitario) - NEW.descuento;
END //

CREATE TRIGGER trg_validar_rol_usuario
BEFORE INSERT ON usuarios
FOR EACH ROW
BEGIN
    DECLARE v_activo BOOLEAN;
    SELECT activo INTO v_activo FROM roles WHERE id_rol = NEW.id_rol;
    IF v_activo = FALSE THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede asignar un rol inactivo a un usuario.';
    END IF;
END //

CREATE TRIGGER trg_validar_contrasenas
BEFORE INSERT ON usuarios
FOR EACH ROW
BEGIN
    IF NEW.contrasena <> NEW.contrasena_confirmada THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La contraseña y la confirmación no coinciden.';
    END IF;
END //

CREATE TRIGGER trg_actualizar_ultima_sesion
AFTER UPDATE ON usuarios
FOR EACH ROW
BEGIN
    IF NEW.ultimo_acceso IS NOT NULL
       AND (OLD.ultimo_acceso IS NULL OR NEW.ultimo_acceso <> OLD.ultimo_acceso) THEN
        UPDATE personas
           SET ultima_sesion = NEW.ultimo_acceso
         WHERE id_persona = NEW.id_persona;
    END IF;
END //

DELIMITER ;

-- =============================================
-- VERIFICACIÓN FINAL
-- =============================================
SELECT '✅ Base de datos creada (v4.1: personas + roles + usuarios 1:1)' AS mensaje;

SELECT
    (SELECT COUNT(*) FROM personas)         AS personas,
    (SELECT COUNT(*) FROM propietarios)     AS propietarios,
    (SELECT COUNT(*) FROM veterinarios)     AS veterinarios,
    (SELECT COUNT(*) FROM roles)            AS roles,
    (SELECT COUNT(*) FROM usuarios)         AS usuarios,
    (SELECT COUNT(*) FROM mascotas)         AS mascotas,
    (SELECT COUNT(*) FROM citas)            AS citas,
    (SELECT COUNT(*) FROM consultas)        AS consultas,
    (SELECT COUNT(*) FROM diagnosticos)     AS diagnosticos,
    (SELECT COUNT(*) FROM tratamientos)     AS tratamientos,
    (SELECT COUNT(*) FROM vacunas)          AS vacunas,
    (SELECT COUNT(*) FROM facturas)         AS facturas,
    (SELECT COUNT(*) FROM historial_clinico) AS historial;

SELECT '--- PERSONAS registradas ---' AS info;
SELECT * FROM vista_personas_completo;

SELECT '--- USUARIOS + PERSONAS + ROL ---' AS info;
SELECT * FROM vista_usuarios_personas;

SELECT '--- PERSONAS SIN USUARIO ---' AS info;
SELECT * FROM vista_personas_sin_usuario;

SELECT '--- Roles registrados ---' AS info;
SELECT id_rol, nombre_rol, activo FROM roles;

SELECT '--- Conteo de usuarios por rol ---' AS info;
SELECT * FROM vista_conteo_usuarios_por_rol;

-- =============================================
-- FIN DEL SCRIPT v4.1 (base)
-- =============================================

-- #############################################################
-- v5.0 — HITO 4 (incluido también en db/actualizacion_hito4.sql)
-- #############################################################
-- =============================================
-- DATAMASTER 3.0 — ACTUALIZACIÓN HITO 4
-- Inventario, pagos, consumo de materiales y
-- trazabilidad Consulta -> Diagnóstico -> Tratamiento
-- (Ejecutar después de clinica_veterinaria.sql si la BD ya existe)
-- =============================================
SET NAMES utf8mb4;
USE clinica_veterinaria;
SET FOREIGN_KEY_CHECKS = 0;

-- Estados de cita alineados con RF12 (pendiente/confirmada/atendida/cancelada)
ALTER TABLE citas MODIFY estado ENUM('Agendada','Confirmada','En curso','Completada','Cancelada','No asistió') DEFAULT 'Agendada';

-- Consulta con diagnóstico obligatorio antes del tratamiento (observación del docente)
-- La relación ya existe en tratamientos.id_diagnostico; se agregan índices y vista.

-- =============================================
-- 20. PRODUCTOS (INVENTARIO)  RF19–RF21
-- =============================================
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT PRIMARY KEY AUTO_INCREMENT,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    categoria ENUM('Medicamento','Vacuna','Antiparasitario','Material estético','Alimento','Accesorio','Insumo clínico','Otro') NOT NULL,
    unidad_medida VARCHAR(20) NOT NULL DEFAULT 'Unidad',
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    precio_compra DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta DECIMAL(10,2) NOT NULL DEFAULT 0,
    proveedor VARCHAR(100),
    fecha_vencimiento DATE NULL,
    activo BOOLEAN DEFAULT TRUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (stock >= 0)
);

-- =============================================
-- 21. MOVIMIENTOS DE INVENTARIO  RN10
-- =============================================
CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
    id_producto INT NOT NULL,
    tipo ENUM('Entrada','Salida','Ajuste') NOT NULL,
    cantidad INT NOT NULL,
    stock_resultante INT NOT NULL,
    motivo VARCHAR(150) NOT NULL,
    referencia VARCHAR(50) NULL,
    id_usuario INT NULL,
    fecha_movimiento DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
);

-- =============================================
-- 22. CONSUMO DE MATERIALES EN ESTÉTICA  HU20
-- =============================================
CREATE TABLE IF NOT EXISTS estetica_materiales (
    id_estetica_material INT PRIMARY KEY AUTO_INCREMENT,
    id_estetica INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (id_estetica) REFERENCES esteticas(id_estetica) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE RESTRICT
);

-- =============================================
-- 23. PAGOS  RF23–RF24, RN12
-- =============================================
CREATE TABLE IF NOT EXISTS pagos (
    id_pago INT PRIMARY KEY AUTO_INCREMENT,
    id_factura INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('Efectivo','Tarjeta Débito','Tarjeta Crédito','Transferencia','QR Simple','Cheque','Otro') NOT NULL,
    fecha_pago DATETIME DEFAULT CURRENT_TIMESTAMP,
    referencia VARCHAR(60) NULL,
    observaciones VARCHAR(255) NULL,
    id_usuario INT NULL,
    FOREIGN KEY (id_factura) REFERENCES facturas(id_factura) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    CHECK (monto > 0)
);

-- Ítems de factura que corresponden a productos del inventario
ALTER TABLE detalle_factura ADD CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL;

CREATE INDEX idx_mov_producto  ON movimientos_inventario(id_producto);
CREATE INDEX idx_pago_factura  ON pagos(id_factura);
CREATE INDEX idx_cita_fecha    ON citas(fecha_cita);

-- =============================================
-- DATOS DE PRUEBA HITO 4
-- =============================================
INSERT INTO productos (codigo, nombre, categoria, unidad_medida, stock, stock_minimo, precio_compra, precio_venta, proveedor, fecha_vencimiento) VALUES
('MED-001', 'Meloxicam 2 mg (tabletas)',        'Medicamento',       'Tableta', 120, 30, 1.50,  3.00,  'Droguería INTI',        '2027-08-30'),
('MED-002', 'Enrofloxacina 50 mg/ml',           'Medicamento',       'Frasco',   14, 10, 45.00, 75.00, 'Droguería INTI',        '2027-05-15'),
('MED-003', 'Carprofeno 50 mg',                 'Medicamento',       'Tableta',   8, 20, 3.20,  6.00,  'Bagó Bolivia',          '2027-02-28'),
('VAC-001', 'Vacuna antirrábica (dosis)',       'Vacuna',            'Dosis',    40, 15, 25.00, 60.00, 'SENASAG / Distribuidora','2027-01-31'),
('VAC-002', 'Vacuna quíntuple canina (dosis)',  'Vacuna',            'Dosis',     9, 12, 48.00, 100.00,'Zoetis Bolivia',        '2026-12-31'),
('ANT-001', 'NexGard Spectra M',                'Antiparasitario',   'Tableta',  25, 10, 70.00, 120.00,'Boehringer Ingelheim',  '2027-09-30'),
('ANT-002', 'Drontal Plus',                     'Antiparasitario',   'Tableta',   4, 10, 18.00, 35.00, 'Bayer',                 '2027-04-30'),
('EST-001', 'Shampoo hipoalergénico 1 L',       'Material estético', 'Litro',    12,  5, 55.00, 0.00,  'PetCare Import',        NULL),
('EST-002', 'Acondicionador canino 1 L',        'Material estético', 'Litro',     3,  5, 60.00, 0.00,  'PetCare Import',        NULL),
('EST-003', 'Perfume para mascotas 250 ml',     'Material estético', 'Frasco',   10,  4, 35.00, 0.00,  'PetCare Import',        NULL),
('ALI-001', 'Alimento hipoalergénico 3 kg',     'Alimento',          'Bolsa',    18,  6, 150.00,220.00,'Royal Canin Bolivia',   '2027-06-30'),
('INS-001', 'Jeringa descartable 3 ml',         'Insumo clínico',    'Unidad',  300, 100, 0.80, 2.00,  'Insumos Médicos SRL',   '2028-12-31'),
('ACC-001', 'Collar antipulgas mediano',        'Accesorio',         'Unidad',   15,  5, 40.00, 75.00, 'PetCare Import',        NULL);

INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, stock_resultante, motivo, referencia, id_usuario) VALUES
(1,'Entrada',120,120,'Inventario inicial','INV-INICIAL',1),(2,'Entrada',14,14,'Inventario inicial','INV-INICIAL',1),
(3,'Entrada',8,8,'Inventario inicial','INV-INICIAL',1),(4,'Entrada',40,40,'Inventario inicial','INV-INICIAL',1),
(5,'Entrada',9,9,'Inventario inicial','INV-INICIAL',1),(6,'Entrada',25,25,'Inventario inicial','INV-INICIAL',1),
(7,'Entrada',4,4,'Inventario inicial','INV-INICIAL',1),(8,'Entrada',12,12,'Inventario inicial','INV-INICIAL',1),
(9,'Entrada',3,3,'Inventario inicial','INV-INICIAL',1),(10,'Entrada',10,10,'Inventario inicial','INV-INICIAL',1),
(11,'Entrada',18,18,'Inventario inicial','INV-INICIAL',1),(12,'Entrada',300,300,'Inventario inicial','INV-INICIAL',1),
(13,'Entrada',15,15,'Inventario inicial','INV-INICIAL',1);

-- Fechas coherentes de los datos de prueba (historial y reportes por mes)
UPDATE consultas c JOIN citas ci ON ci.id_cita = c.id_cita SET c.fecha_consulta = ci.fecha_cita;
UPDATE diagnosticos d JOIN consultas c ON c.id_consulta = d.id_consulta SET d.fecha_diagnostico = c.fecha_consulta;
UPDATE facturas f SET f.fecha_emision = (SELECT MIN(c.fecha_consulta) FROM consultas c WHERE c.id_mascota = f.id_mascota) + INTERVAL 1 HOUR;
UPDATE facturas SET fecha_emision = '2026-09-14 10:30:00' WHERE id_factura IN (6, 7);
UPDATE facturas SET fecha_emision = '2026-10-08 16:10:00' WHERE id_factura IN (4, 5);
UPDATE historial_clinico h JOIN consultas c ON c.id_consulta = h.id_referencia SET h.fecha_evento = c.fecha_consulta WHERE h.tipo_evento = 'Consulta';
UPDATE historial_clinico h JOIN vacunas v ON v.id_vacuna = h.id_referencia SET h.fecha_evento = v.fecha_aplicacion WHERE h.tipo_evento = 'Vacuna';
UPDATE historial_clinico h JOIN cirugias c ON c.id_cirugia = h.id_referencia SET h.fecha_evento = c.fecha_cirugia WHERE h.tipo_evento = 'Cirugía';

-- Pagos de las facturas ya emitidas (las "Pagado" quedan saldadas)
INSERT INTO pagos (id_factura, monto, metodo_pago, fecha_pago, referencia, id_usuario)
SELECT id_factura, total, metodo_pago, fecha_emision, CONCAT('PAG-', LPAD(id_factura,5,'0')), 7
FROM facturas WHERE estado_pago = 'Pagado';

-- Citas futuras para demostrar agenda, recordatorios y validación de horarios
INSERT INTO citas (id_mascota, id_veterinario, fecha_cita, duracion, motivo, estado) VALUES
(8, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 9 HOUR,  30, 'Control dermatológico',          'Confirmada'),
(9, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, 30, 'Revisión de cadera',             'Agendada'),
(10,1, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, 30, 'Primera consulta y vacunación', 'Agendada'),
(1, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 15 HOUR, 30, 'Control post vacunación',       'Agendada');

-- Vacuna con próxima dosis cercana (alerta HU29)
INSERT INTO vacunas (id_mascota, id_veterinario, nombre_vacuna, lote, fecha_aplicacion, fecha_proxima_dosis, observaciones) VALUES
(10, 1, 'Quíntuple (1ra dosis)', 'LOTE-QT-2026-030', DATE_SUB(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Cachorro: completar esquema');

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================
-- VISTAS Y TRIGGERS HITO 4
-- =============================================
CREATE OR REPLACE VIEW vista_stock_bajo AS
SELECT id_producto, codigo, nombre, categoria, stock, stock_minimo, (stock_minimo - stock) AS faltante
FROM productos WHERE activo = TRUE AND stock <= stock_minimo;

CREATE OR REPLACE VIEW vista_saldo_facturas AS
SELECT f.id_factura, f.total, COALESCE(SUM(p.monto),0) AS pagado, f.total - COALESCE(SUM(p.monto),0) AS saldo, f.estado_pago
FROM facturas f LEFT JOIN pagos p ON p.id_factura = f.id_factura
GROUP BY f.id_factura, f.total, f.estado_pago;

DELIMITER //
DROP TRIGGER IF EXISTS trg_historial_desparacitacion //
CREATE TRIGGER trg_historial_desparacitacion AFTER INSERT ON desparacitaciones FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Desparasitación', CONCAT('Desparasitación: ', NEW.nombre_producto, ' (', NEW.tipo_parasito, ')'), NEW.id_desparacitacion);
END //
DROP TRIGGER IF EXISTS trg_historial_hospitalizacion //
CREATE TRIGGER trg_historial_hospitalizacion AFTER INSERT ON hospitalizaciones FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Hospitalización', CONCAT('Ingreso a hospitalización: ', LEFT(NEW.motivo, 180)), NEW.id_hospitalizacion);
END //
DROP TRIGGER IF EXISTS trg_historial_consulta //
CREATE TRIGGER trg_historial_consulta AFTER INSERT ON consultas FOR EACH ROW
BEGIN
    INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia)
    VALUES (NEW.id_mascota, 'Consulta', CONCAT('Consulta: ', LEFT(NEW.motivo_consulta, 180)), NEW.id_consulta);
END //
DELIMITER ;

SELECT '✅ Actualización Hito 4 aplicada (inventario, pagos, materiales, triggers)' AS mensaje;


-- #############################################################
-- v6.0 — WHATSAPP CLOUD API, ASISTENTE IA, TRIAJE, ADJUNTOS Y CARNET
-- (incluido también en db/actualizacion_v6_whatsapp_ia.sql)
-- #############################################################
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
('cron_ultima_ejecucion', NULL, 'Última ejecución automática de recordatorios'),
('wa_proveedor', 'meta', 'meta = WhatsApp Cloud API; bot = bot propio por QR; twilio = Twilio; callmebot = CallMeBot'),
('tw_account_sid', '', 'Account SID de Twilio'),
('tw_auth_token', '', 'Auth Token de Twilio'),
('cmb_apikey', '', 'Apikey de CallMeBot (WhatsApp gratuito de uso personal)'),
('bot_url', '', 'URL del bot propio de WhatsApp vinculado por QR (carpeta wa-bot)'),
('bot_secret', '', 'Clave compartida entre el sistema y el bot de WhatsApp'),
('tw_numero', 'whatsapp:+14155238886', 'Número de WhatsApp de Twilio (Sandbox: whatsapp:+14155238886)');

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
ALTER TABLE mascotas ADD COLUMN codigo_carnet VARCHAR(32) NULL;
UPDATE mascotas SET codigo_carnet = LEFT(SHA2(CONCAT(id_mascota, '-', UUID(), RAND()), 256), 24) WHERE codigo_carnet IS NULL;
ALTER TABLE mascotas ADD UNIQUE KEY uq_codigo_carnet (codigo_carnet);

-- Triaje de urgencias (semáforo)
ALTER TABLE citas ADD COLUMN triaje ENUM('Verde','Amarillo','Rojo') NOT NULL DEFAULT 'Verde' AFTER estado;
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

-- Opciones numeradas enviadas por Twilio (el propietario responde 1, 2, 3...)
CREATE TABLE IF NOT EXISTS whatsapp_opciones_texto (
    telefono VARCHAR(20) PRIMARY KEY,
    opciones TEXT NOT NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
