<?php
require_once __DIR__ . '/Modelo.php';

// Atención clínica: Consulta -> Diagnóstico -> Tratamiento (RF13, RF14, RN08)
class Consulta extends Modelo {
    public function listar(string $buscar = ''): array {
        $sql = "SELECT c.*, m.nombre AS mascota, m.especie, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario,
                       (SELECT COUNT(*) FROM diagnosticos d WHERE d.id_consulta = c.id_consulta) AS n_diag,
                       (SELECT COUNT(*) FROM tratamientos t WHERE t.id_consulta = c.id_consulta) AS n_trat
                FROM consultas c
                JOIN mascotas m ON m.id_mascota = c.id_mascota
                JOIN veterinarios v ON v.id_veterinario = c.id_veterinario
                JOIN personas pv ON pv.id_persona = v.id_persona";
        $p = [];
        if ($buscar !== '') { $sql .= " WHERE m.nombre LIKE :b OR c.motivo_consulta LIKE :b2"; $p = [':b' => "%$buscar%", ':b2' => "%$buscar%"]; }
        return $this->todos($sql . " ORDER BY c.fecha_consulta DESC", $p);
    }

    public function obtener(int $id) {
        return $this->uno("SELECT c.*, m.nombre AS mascota, m.especie, m.raza, m.sexo, m.peso AS peso_registrado,
                CONCAT(pp.nombre,' ',pp.apellido) AS propietario, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario
            FROM consultas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE c.id_consulta = ?", [$id]);
    }

    public function crear(array $d): int {
        return $this->transaccion(function () use ($d) {
            $this->ejecutar("INSERT INTO consultas (id_mascota, id_veterinario, id_cita, fecha_consulta, motivo_consulta, observaciones,
                    peso_actual, temperatura, frecuencia_cardiaca, fecha_proxima_revision)
                VALUES (?,?,?,NOW(),?,?,?,?,?,?)", [
                $d['id_mascota'], $d['id_veterinario'], self::nulo($d['id_cita'] ?? ''), $d['motivo_consulta'],
                self::nulo($d['observaciones'] ?? ''), self::nulo($d['peso_actual'] ?? ''), self::nulo($d['temperatura'] ?? ''),
                self::nulo($d['frecuencia_cardiaca'] ?? ''), self::nulo($d['fecha_proxima_revision'] ?? '')]);
            $id = (int)$this->db->lastInsertId();
            // Actualiza el peso de la mascota con la medición más reciente
            if (($d['peso_actual'] ?? '') !== '') {
                $this->ejecutar("UPDATE mascotas SET peso = ? WHERE id_mascota = ?", [$d['peso_actual'], $d['id_mascota']]);
            }
            return $id;
        });
    }

    public function diagnosticos(int $idConsulta): array {
        return $this->todos("SELECT * FROM diagnosticos WHERE id_consulta = ? ORDER BY id_diagnostico", [$idConsulta]);
    }

    public function tratamientos(int $idConsulta): array {
        return $this->todos("SELECT * FROM tratamientos WHERE id_consulta = ? ORDER BY id_tratamiento", [$idConsulta]);
    }

    public function agregarDiagnostico(int $idConsulta, array $d): int {
        $c = $this->obtener($idConsulta);
        $this->ejecutar("INSERT INTO diagnosticos (id_consulta, id_mascota, id_veterinario, codigo_cie, descripcion, tipo_diagnostico, gravedad, observaciones)
            VALUES (?,?,?,?,?,?,?,?)", [$idConsulta, $c['id_mascota'], $c['id_veterinario'], self::nulo($d['codigo_cie'] ?? ''),
            $d['descripcion'], $d['tipo_diagnostico'], $d['gravedad'], self::nulo($d['observaciones'] ?? '')]);
        // Resumen textual en la consulta (compatibilidad con reportes anteriores)
        $this->ejecutar("UPDATE consultas SET diagnostico = CONCAT_WS(' | ', diagnostico, ?) WHERE id_consulta = ?", [$d['descripcion'], $idConsulta]);
        return (int)$this->db->lastInsertId();
    }

    // El tratamiento SIEMPRE deriva de un diagnóstico de la misma consulta (observación del docente)
    public function diagnosticoPertenece(int $idDiag, int $idConsulta): bool {
        return (int)$this->valor("SELECT COUNT(*) FROM diagnosticos WHERE id_diagnostico = ? AND id_consulta = ?", [$idDiag, $idConsulta]) === 1;
    }

    public function agregarTratamiento(int $idConsulta, array $d): int {
        $this->ejecutar("INSERT INTO tratamientos (id_consulta, id_diagnostico, nombre_medicamento, dosis, frecuencia, duracion, via_administracion, instrucciones, fecha_inicio, fecha_fin)
            VALUES (?,?,?,?,?,?,?,?,?,?)", [$idConsulta, $d['id_diagnostico'], $d['nombre_medicamento'], self::nulo($d['dosis'] ?? ''),
            self::nulo($d['frecuencia'] ?? ''), self::nulo($d['duracion'] ?? ''), self::nulo($d['via_administracion'] ?? ''),
            self::nulo($d['instrucciones'] ?? ''), $d['fecha_inicio'], self::nulo($d['fecha_fin'] ?? '')]);
        $this->ejecutar("UPDATE consultas SET tratamiento = CONCAT_WS(' | ', tratamiento, ?) WHERE id_consulta = ?", [$d['nombre_medicamento'], $idConsulta]);
        return (int)$this->db->lastInsertId();
    }
}
