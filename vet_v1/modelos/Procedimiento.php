<?php
require_once __DIR__ . '/Modelo.php';

// Vacunas y desparasitaciones (RF15, RN09, HU29)
class Vacuna extends Modelo {
    public function listar(string $filtro = ''): array {
        $sql = "SELECT va.*, m.nombre AS mascota, m.especie, CONCAT(pp.nombre,' ',pp.apellido) AS propietario, pp.celular,
                       CONCAT(pv.nombre,' ',pv.apellido) AS veterinario, DATEDIFF(va.fecha_proxima_dosis, CURDATE()) AS dias_restantes
                FROM vacunas va JOIN mascotas m ON m.id_mascota = va.id_mascota
                JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                JOIN veterinarios v ON v.id_veterinario = va.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona";
        if ($filtro === 'proximas') $sql .= " WHERE va.fecha_proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        return $this->todos($sql . ($filtro === 'proximas' ? " ORDER BY va.fecha_proxima_dosis" : " ORDER BY va.fecha_aplicacion DESC"));
    }
    public function crear(array $d): int {
        $this->ejecutar("INSERT INTO vacunas (id_mascota, id_veterinario, nombre_vacuna, lote, fecha_aplicacion, fecha_proxima_dosis, observaciones) VALUES (?,?,?,?,?,?,?)",
            [$d['id_mascota'], $d['id_veterinario'], $d['nombre_vacuna'], self::nulo($d['lote'] ?? ''), $d['fecha_aplicacion'], self::nulo($d['fecha_proxima_dosis'] ?? ''), self::nulo($d['observaciones'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }
}

class Desparasitacion extends Modelo {
    public function listar(): array {
        return $this->todos("SELECT d.*, m.nombre AS mascota, m.especie, CONCAT(pp.nombre,' ',pp.apellido) AS propietario,
                CONCAT(pv.nombre,' ',pv.apellido) AS veterinario, DATEDIFF(d.fecha_proxima_dosis, CURDATE()) AS dias_restantes
            FROM desparacitaciones d JOIN mascotas m ON m.id_mascota = d.id_mascota
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN veterinarios v ON v.id_veterinario = d.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            ORDER BY d.fecha_aplicacion DESC");
    }
    public function crear(array $d): int {
        $this->ejecutar("INSERT INTO desparacitaciones (id_mascota, id_veterinario, nombre_producto, principio_activo, lote, fecha_aplicacion, fecha_proxima_dosis, dosis, via_administracion, tipo_parasito, observaciones)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)", [$d['id_mascota'], $d['id_veterinario'], $d['nombre_producto'], self::nulo($d['principio_activo'] ?? ''),
            self::nulo($d['lote'] ?? ''), $d['fecha_aplicacion'], self::nulo($d['fecha_proxima_dosis'] ?? ''), self::nulo($d['dosis'] ?? ''),
            $d['via_administracion'], $d['tipo_parasito'], self::nulo($d['observaciones'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }
}

// Cirugías y hospitalizaciones (RF17)
class Cirugia extends Modelo {
    public const TIPOS = ['Esterilización','Ortopédica','Cardiaca','Dental','Oncológica','Oftalmológica','Urgencia','Estética','Otro'];
    public const ESTADOS = ['Programada','En curso','Completada','Complicaciones','Cancelada'];
    public function listar(): array {
        return $this->todos("SELECT c.*, m.nombre AS mascota, m.especie, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario
            FROM cirugias c JOIN mascotas m ON m.id_mascota = c.id_mascota
            JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            ORDER BY FIELD(c.estado,'Programada','En curso','Complicaciones','Completada','Cancelada'), c.fecha_cirugia DESC");
    }
    public function obtener(int $id) { return $this->uno("SELECT * FROM cirugias WHERE id_cirugia = ?", [$id]); }
    public function crear(array $d): int {
        $this->ejecutar("INSERT INTO cirugias (id_mascota, id_veterinario, nombre_procedimiento, descripcion, fecha_cirugia, duracion_estimada, tipo_cirugia, nivel_riesgo, anestesia_utilizada, cirujano_principal, cirujano_asistente, estado, observaciones_preoperatorias)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", [$d['id_mascota'], $d['id_veterinario'], $d['nombre_procedimiento'], self::nulo($d['descripcion'] ?? ''),
            $d['fecha_cirugia'], self::nulo($d['duracion_estimada'] ?? ''), $d['tipo_cirugia'], $d['nivel_riesgo'], self::nulo($d['anestesia_utilizada'] ?? ''),
            self::nulo($d['cirujano_principal'] ?? ''), self::nulo($d['cirujano_asistente'] ?? ''), 'Programada', self::nulo($d['observaciones_preoperatorias'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }
    public function actualizarEstado(int $id, string $estado, string $obsPost): bool {
        return $this->ejecutar("UPDATE cirugias SET estado = ?, observaciones_postoperatorias = COALESCE(NULLIF(?,''), observaciones_postoperatorias),
            fecha_alta = IF(? = 'Completada', NOW(), fecha_alta) WHERE id_cirugia = ?", [$estado, $obsPost, $estado, $id]);
    }
}

class Hospitalizacion extends Modelo {
    public function listar(): array {
        return $this->todos("SELECT h.*, m.nombre AS mascota, m.especie, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario,
                TIMESTAMPDIFF(HOUR, h.fecha_ingreso, COALESCE(h.fecha_salida, NOW())) AS horas
            FROM hospitalizaciones h JOIN mascotas m ON m.id_mascota = h.id_mascota
            JOIN veterinarios v ON v.id_veterinario = h.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            ORDER BY FIELD(h.estado,'Activa','Finalizada','Alta médica'), h.fecha_ingreso DESC");
    }
    public function obtener(int $id) { return $this->uno("SELECT * FROM hospitalizaciones WHERE id_hospitalizacion = ?", [$id]); }
    public function mascotaHospitalizada(int $idMascota): bool {
        return (int)$this->valor("SELECT COUNT(*) FROM hospitalizaciones WHERE id_mascota = ? AND estado = 'Activa'", [$idMascota]) > 0;
    }
    public function crear(array $d): int {
        $this->ejecutar("INSERT INTO hospitalizaciones (id_mascota, id_veterinario, fecha_ingreso, motivo, diagnostico, tratamiento, estado, observaciones)
            VALUES (?,?,?,?,?,?,'Activa',?)", [$d['id_mascota'], $d['id_veterinario'], $d['fecha_ingreso'], $d['motivo'],
            self::nulo($d['diagnostico'] ?? ''), self::nulo($d['tratamiento'] ?? ''), self::nulo($d['observaciones'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }
    // HU18: evolución diaria del paciente internado
    public function registrarEvolucion(int $id, string $nota): bool {
        return $this->ejecutar("UPDATE hospitalizaciones SET observaciones = CONCAT_WS('\n', observaciones, CONCAT(DATE_FORMAT(NOW(), '%d/%m %H:%i'), ' — ', ?))
            WHERE id_hospitalizacion = ? AND estado = 'Activa'", [$nota, $id]);
    }

    public function darAlta(int $id, string $obs): bool {
        return $this->ejecutar("UPDATE hospitalizaciones SET estado = 'Alta médica', fecha_salida = NOW(),
            observaciones = CONCAT_WS(' | ', observaciones, NULLIF(?, '')) WHERE id_hospitalizacion = ? AND estado = 'Activa'", [$obs, $id]);
    }
}
