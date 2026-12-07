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
ALTER TABLE detalle_factura ADD COLUMN IF NOT EXISTS id_producto INT NULL AFTER id_servicio;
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
