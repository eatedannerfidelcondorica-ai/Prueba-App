<?php
require_once __DIR__ . '/Modelo.php';

// Historial clínico consolidado por mascota (RF16, RN04)
class Historial extends Modelo {
    public function mascota(int $id) {
        return $this->uno("SELECT m.*, CONCAT(p.nombre,' ',p.apellido) AS propietario, p.celular, p.email, p.ci
            FROM mascotas m JOIN propietarios pr ON pr.id_propietario = m.id_propietario
            JOIN personas p ON p.id_persona = pr.id_persona WHERE m.id_mascota = ?", [$id]);
    }

    public function eventos(int $id, string $tipo = ''): array {
        $sql = "SELECT * FROM historial_clinico WHERE id_mascota = ?";
        $p = [$id];
        if ($tipo !== '') { $sql .= " AND tipo_evento = ?"; $p[] = $tipo; }
        return $this->todos($sql . " ORDER BY fecha_evento DESC, id_historial DESC", $p);
    }

    public function consultas(int $id): array {
        return $this->todos("SELECT c.id_consulta, c.fecha_consulta, c.motivo_consulta, c.peso_actual, c.temperatura,
                CONCAT(pv.nombre,' ',pv.apellido) AS veterinario
            FROM consultas c JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE c.id_mascota = ? ORDER BY c.fecha_consulta DESC", [$id]);
    }

    public function diagnosticosTratamientos(int $id): array {
        return $this->todos("SELECT d.id_diagnostico, d.fecha_diagnostico, d.descripcion, d.gravedad, d.tipo_diagnostico,
                GROUP_CONCAT(CONCAT(t.nombre_medicamento, ' ', COALESCE(t.dosis,''), ' ', COALESCE(t.frecuencia,'')) SEPARATOR '; ') AS tratamientos
            FROM diagnosticos d LEFT JOIN tratamientos t ON t.id_diagnostico = d.id_diagnostico
            WHERE d.id_mascota = ? GROUP BY d.id_diagnostico ORDER BY d.fecha_diagnostico DESC", [$id]);
    }

    public function vacunas(int $id): array {
        return $this->todos("SELECT * FROM vacunas WHERE id_mascota = ? ORDER BY fecha_aplicacion DESC", [$id]);
    }

    public function desparasitaciones(int $id): array {
        return $this->todos("SELECT * FROM desparacitaciones WHERE id_mascota = ? ORDER BY fecha_aplicacion DESC", [$id]);
    }

    public function cirugias(int $id): array {
        return $this->todos("SELECT * FROM cirugias WHERE id_mascota = ? ORDER BY fecha_cirugia DESC", [$id]);
    }

    public function hospitalizaciones(int $id): array {
        return $this->todos("SELECT * FROM hospitalizaciones WHERE id_mascota = ? ORDER BY fecha_ingreso DESC", [$id]);
    }
}
