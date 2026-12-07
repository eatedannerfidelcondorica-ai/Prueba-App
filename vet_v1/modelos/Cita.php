<?php
require_once __DIR__ . '/Modelo.php';

// Módulo de agenda (RF09–RF12, RN05–RN07)
class Cita extends Modelo {
    public const ESTADOS = ['Agendada', 'Confirmada', 'En curso', 'Completada', 'Cancelada', 'No asistió'];
    public const TRIAJE = ['Verde' => 'Normal', 'Amarillo' => 'Urgente', 'Rojo' => 'Emergencia'];

    public function listar(array $f = []): array {
        $sql = "SELECT c.*, m.nombre AS mascota, m.especie, m.foto,
                       CONCAT(pp.nombre,' ',pp.apellido) AS propietario, pp.celular,
                       CONCAT(pv.nombre,' ',pv.apellido) AS veterinario
                FROM citas c
                JOIN mascotas m ON m.id_mascota = c.id_mascota
                JOIN propietarios pr ON pr.id_propietario = m.id_propietario
                JOIN personas pp ON pp.id_persona = pr.id_persona
                JOIN veterinarios v ON v.id_veterinario = c.id_veterinario
                JOIN personas pv ON pv.id_persona = v.id_persona
                WHERE 1=1";
        $p = [];
        if (!empty($f['fecha']))       { $sql .= " AND DATE(c.fecha_cita) = :fecha"; $p[':fecha'] = $f['fecha']; }
        if (!empty($f['veterinario'])) { $sql .= " AND c.id_veterinario = :vet"; $p[':vet'] = $f['veterinario']; }
        if (!empty($f['estado']))      { $sql .= " AND c.estado = :estado"; $p[':estado'] = $f['estado']; }
        if (!empty($f['mascota']))     { $sql .= " AND c.id_mascota = :mas"; $p[':mas'] = $f['mascota']; }
        if (!empty($f['triaje']))      { $sql .= " AND c.triaje = :tri"; $p[':tri'] = $f['triaje']; }
        if (($f['vista'] ?? '') === 'proximas') { $sql .= " AND c.fecha_cita >= CURDATE() AND c.estado IN ('Agendada','Confirmada')"; }
        $sql .= ($f['vista'] ?? '') === 'proximas' ? " ORDER BY FIELD(c.triaje, 'Rojo', 'Amarillo', 'Verde'), c.fecha_cita ASC" : " ORDER BY c.fecha_cita DESC";
        return $this->todos($sql, $p);
    }

    public function obtener(int $id) {
        return $this->uno("SELECT c.*, m.nombre AS mascota, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario
            FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE c.id_cita = ?", [$id]);
    }

    // RN06: no se permiten dos citas superpuestas para el mismo profesional
    public function haySuperposicion(int $idVet, string $inicio, int $duracion, ?int $excluir = null): ?array {
        $sql = "SELECT c.id_cita, c.fecha_cita, c.duracion, m.nombre AS mascota FROM citas c
                JOIN mascotas m ON m.id_mascota = c.id_mascota
                WHERE c.id_veterinario = :vet AND c.estado NOT IN ('Cancelada','No asistió')
                  AND c.fecha_cita < DATE_ADD(:ini, INTERVAL :dur MINUTE)
                  AND DATE_ADD(c.fecha_cita, INTERVAL c.duracion MINUTE) > :ini2";
        $p = [':vet' => $idVet, ':ini' => $inicio, ':dur' => $duracion, ':ini2' => $inicio];
        if ($excluir) { $sql .= " AND c.id_cita <> :ex"; $p[':ex'] = $excluir; }
        $r = $this->uno($sql . " LIMIT 1", $p);
        return $r ?: null;
    }

    public function crear(array $d): int {
        $this->ejecutar("INSERT INTO citas (id_mascota, id_veterinario, fecha_cita, duracion, motivo, estado, triaje, notas_previas)
            VALUES (?,?,?,?,?,?,?,?)", [$d['id_mascota'], $d['id_veterinario'], $d['fecha_cita'], $d['duracion'], $d['motivo'], $d['estado'] ?? 'Agendada', $d['triaje'] ?? 'Verde', self::nulo($d['notas_previas'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): bool {
        return $this->ejecutar("UPDATE citas SET id_mascota=?, id_veterinario=?, fecha_cita=?, duracion=?, motivo=?, estado=?, triaje=?, notas_previas=? WHERE id_cita=?",
            [$d['id_mascota'], $d['id_veterinario'], $d['fecha_cita'], $d['duracion'], $d['motivo'], $d['estado'], $d['triaje'] ?? 'Verde', self::nulo($d['notas_previas'] ?? ''), $id]);
    }

    public function cambiarEstado(int $id, string $estado): bool {
        return $this->ejecutar("UPDATE citas SET estado = ? WHERE id_cita = ?", [$estado, $id]);
    }

    public function conteoPorEstado(): array {
        return $this->todos("SELECT estado, COUNT(*) total FROM citas GROUP BY estado ORDER BY total DESC");
    }

    // Eventos para el calendario visual (FullCalendar)
    public function eventos(string $desde, string $hasta, ?int $vet = null): array {
        $sql = "SELECT c.id_cita, c.fecha_cita, c.duracion, c.estado, c.triaje, c.motivo, m.nombre AS mascota, m.especie,
                       CONCAT(pv.nombre,' ',pv.apellido) AS veterinario, c.id_veterinario
                FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
                JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
                WHERE c.fecha_cita >= ? AND c.fecha_cita < ?";
        $p = [$desde, $hasta];
        if ($vet) { $sql .= " AND c.id_veterinario = ?"; $p[] = $vet; }
        return $this->todos($sql . " ORDER BY c.fecha_cita", $p);
    }

    public function mover(int $id, string $inicio): bool {
        return $this->ejecutar("UPDATE citas SET fecha_cita = ? WHERE id_cita = ?", [$inicio, $id]);
    }

    public function urgentesPendientes(): int {
        return (int)$this->valor("SELECT COUNT(*) FROM citas WHERE triaje IN ('Rojo','Amarillo') AND estado IN ('Agendada','Confirmada','En curso') AND fecha_cita >= CURDATE()");
    }

    /**
     * Horarios libres reales del veterinario (lunes a sábado, dentro del horario de atención,
     * sin cruces con otras citas y al menos 1 hora después de ahora). Máximo $porDia por día para dar variedad.
     * Devuelve ['Y-m-d H:i:s', ...]
     */
    public function horariosLibres(int $idVet, int $duracion, ?int $excluir = null, int $cantidad = 10, int $dias = 14, int $porDia = 3): array {
        $desde = date('Y-m-d 00:00:00');
        $hasta = date('Y-m-d 23:59:59', strtotime("+{$dias} day"));
        $ocupadas = [];
        foreach ($this->todos("SELECT id_cita, fecha_cita, duracion FROM citas WHERE id_veterinario = ? AND estado NOT IN ('Cancelada','No asistió')
                AND fecha_cita BETWEEN ? AND ?", [$idVet, $desde, $hasta]) as $c) {
            if ($excluir && (int)$c['id_cita'] === $excluir) continue;
            $ini = strtotime($c['fecha_cita']);
            $ocupadas[] = [$ini, $ini + 60 * (int)$c['duracion']];
        }
        $minimo = time() + 3600;
        $libres = [];
        for ($d = 0; $d <= $dias && count($libres) < $cantidad; $d++) {
            $dia = strtotime("+{$d} day", strtotime(date('Y-m-d')));
            if ((int)date('w', $dia) === 0) continue; // domingo cerrado
            $ab = strtotime(date('Y-m-d', $dia) . ' ' . HORA_APERTURA);
            $ci = strtotime(date('Y-m-d', $dia) . ' ' . HORA_CIERRE);
            // Una opción por franja: mañana, mediodía y tarde (para que el propietario tenga variedad)
            $franjas = [[$ab, strtotime(date('Y-m-d', $dia) . ' 12:00')], [strtotime(date('Y-m-d', $dia) . ' 12:00'), strtotime(date('Y-m-d', $dia) . ' 15:00')], [strtotime(date('Y-m-d', $dia) . ' 15:00'), $ci]];
            foreach (array_slice($franjas, 0, $porDia) as [$fi, $ff]) {
                if (count($libres) >= $cantidad) break;
                for ($t = $fi; $t < $ff && $t + 60 * $duracion <= $ci; $t += 1800) {
                    if ($t < $minimo) continue;
                    $fin = $t + 60 * $duracion; $choca = false;
                    foreach ($ocupadas as [$oi, $of]) if ($t < $of && $fin > $oi) { $choca = true; break; }
                    if ($choca) continue;
                    $libres[] = date('Y-m-d H:i:s', $t);
                    break;
                }
            }
        }
        return $libres;
    }

    public function porId(int $id) {
        return $this->uno("SELECT * FROM citas WHERE id_cita = ?", [$id]);
    }
}
