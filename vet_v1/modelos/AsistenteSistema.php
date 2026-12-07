<?php
require_once __DIR__ . '/Modelo.php';
require_once __DIR__ . '/AsistenteIA.php';
require_once __DIR__ . '/Configuracion.php';

/**
 * Asistente virtual interno (chatbot dentro del sistema).
 * Responde al personal en lenguaje natural consultando la base de datos
 * y usa el asistente IA cuando se describen síntomas o se envía una foto.
 * Respeta los permisos del rol que inicia sesión.
 */
class AsistenteSistema extends Modelo {

    private static function norm(string $t): string {
        $t = mb_strtolower(trim($t), 'UTF-8');
        return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', '¿' => '', '?' => '', '¡' => '', '!' => '']);
    }

    private static function tiene(string $t, array $palabras): bool {
        foreach ($palabras as $p) if (str_contains($t, $p)) return true;
        return false;
    }

    /** Devuelve ['texto' => markdown simple, 'acciones' => [[etiqueta, url]], 'sugerencias' => [...]] */
    public function procesar(string $texto, ?array $imagen = null): array {
        $t = self::norm($texto);
        $nombre = explode(' ', $_SESSION['user_name'] ?? '')[0];

        if ($imagen || $this->pareceSintomas($t)) {
            if (!puede('ia')) return $this->r('El análisis de síntomas con IA está disponible para veterinarios, laboratoristas y asistentes. Su rol no tiene acceso a esa función.');
            return $this->sintomas($texto, $imagen);
        }
        if ($t === '' || self::tiene($t, ['hola', 'buenas', 'ayuda', 'menu', 'que puedes', 'que sabes', 'opciones'])) return $this->ayuda($nombre);
        if (self::tiene($t, ['urgenc', 'urgente', 'emergencia', 'triaje', 'prioridad'])) return $this->urgencias();
        if (self::tiene($t, ['manana'])) return $this->citasDia(1);
        if (self::tiene($t, ['cita', 'agenda', 'hoy', 'turno'])) return $this->citasDia(0);
        if (self::tiene($t, ['vacuna', 'dosis', 'desparasit'])) return $this->dosis();
        if (self::tiene($t, ['stock', 'inventario', 'producto', 'agotad', 'falta'])) return $this->stock();
        if (self::tiene($t, ['resumen', 'indicador', 'como vamos', 'estadistica', 'ingreso', 'cobrar'])) return $this->resumen();
        if (self::tiene($t, ['horario', 'direccion', 'telefono de la clinica'])) return $this->clinica();
        if (self::tiene($t, ['whatsapp', 'mensaje', 'recordatorio'])) return $this->whatsapp();
        // Búsqueda de mascota o propietario: "buscar Luna", "Luna", "María Quispe"
        $q = trim(preg_replace('/^(buscar|busca|mascota|propietario|dueno|datos de|info de|informacion de|quien es|expediente)\s+/u', '', $t));
        if (preg_match('/\bma[\s-]*\d{1,7}\b/', $q, $mm) && ($id = idDesdeExpediente($mm[0])) && ($res = $this->buscar('', $id))) return $res;
        if ($q !== '' && mb_strlen($q, 'UTF-8') >= 3 && ($res = $this->buscar($q))) return $res;
        return $this->r("No entendí la consulta 🤔. Puede preguntarme por ejemplo:\n• *citas de hoy* o *citas de mañana*\n• *urgencias*\n• *vacunas pendientes*\n• *buscar Luna* (mascota o propietario)\n• o describir los *síntomas* de un paciente / enviar una *foto*.", [], ['Citas de hoy', 'Urgencias', 'Ayuda']);
    }

    private function r(string $texto, array $acciones = [], array $sugerencias = []): array {
        return ['texto' => $texto, 'acciones' => $acciones, 'sugerencias' => $sugerencias];
    }

    private function pareceSintomas(string $t): bool {
        $t = ' ' . $t . ' ';
        $claves = ['vomit', 'diarrea', ' tos ', ' tose', 'fiebre', 'no come', 'cojea', 'se rasca', 'picazon', 'sangre', 'decaido', 'convuls', 'no orina', 'herida', 'costra', 'lagrim', 'estornud',
                   'hinchad', 'dolor', 'sintoma', 'atropell', 'envenen', 'temblor', 'respira', 'caida de pelo', ' ojo', ' oreja', 'otitis', 'jadea'];
        $n = 0;
        foreach ($claves as $c) if (str_contains($t, $c)) $n++;
        return $n >= 1 && (str_word_count($t) >= 4 || str_contains($t, 'sintoma'));
    }

    private function ayuda(string $nombre): array {
        $op = [];
        if (puede('citas')) { $op[] = '📅 *Citas de hoy* / *citas de mañana*'; $op[] = '🚨 *Urgencias* (triaje rojo y amarillo)'; }
        if (puede('vacunas') || puede('historial')) $op[] = '💉 *Vacunas pendientes* (próximos 7 días)';
        if (puede('inventario')) $op[] = '📦 *Stock bajo* del inventario';
        if (puede('reportes') || puede('facturas')) $op[] = '📊 *Resumen* del día';
        if (puede('mascotas') || puede('propietarios')) $op[] = '🔎 *Buscar Luna* o *MA-00001* — datos de una mascota por nombre, dueño o N° de expediente';
        if (puede('ia')) $op[] = '🩺 Describir *síntomas* o enviar una *foto* 📷 para un análisis con IA';
        $op[] = '🏥 *Horario* y datos de la clínica';
        $sug = array_values(array_filter([puede('citas') ? 'Citas de hoy' : null, puede('citas') ? 'Urgencias' : null, (puede('vacunas') || puede('historial')) ? 'Vacunas pendientes' : null,
            puede('inventario') ? 'Stock bajo' : null, puede('ia') ? 'Perro con vómitos y diarrea con sangre' : null]));
        return $this->r("👋 Hola *{$nombre}*, soy el asistente virtual de DataMaster.\nPuedo ayudarle con:\n\n" . implode("\n", $op), [], $sug);
    }

    private function citasDia(int $dias): array {
        if (!puede('citas') && !puede('calendario')) return $this->r('Su rol no tiene acceso a la agenda de citas.');
        $rows = $this->todos("SELECT c.id_cita, c.fecha_cita, c.estado, c.triaje, c.motivo, m.nombre AS mascota, CONCAT(pv.nombre,' ',pv.apellido) AS vet
            FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE DATE(c.fecha_cita) = DATE_ADD(CURDATE(), INTERVAL ? DAY) AND c.estado NOT IN ('Cancelada')
            ORDER BY FIELD(c.triaje,'Rojo','Amarillo','Verde'), c.fecha_cita", [$dias]);
        $dia = $dias === 0 ? 'hoy' : 'mañana';
        if (!$rows) return $this->r("No hay citas para {$dia} (" . date('d/m/Y', strtotime("+{$dias} day")) . ').', [['Agendar cita', url('cita_crear')], ['Ver calendario', url('calendario')]], [$dias ? 'Citas de hoy' : 'Citas de mañana']);
        $ico = ['Rojo' => '🔴', 'Amarillo' => '🟡', 'Verde' => '🟢'];
        $l = [];
        foreach ($rows as $c) $l[] = $ico[$c['triaje']] . ' *' . date('H:i', strtotime($c['fecha_cita'])) . '* · ' . $c['mascota'] . ' — ' . $c['motivo'] . "\n    " . $c['vet'] . ' · ' . $c['estado'];
        return $this->r('📅 *' . count($rows) . " cita(s) para {$dia}* (" . date('d/m/Y', strtotime("+{$dias} day")) . "):\n\n" . implode("\n", $l),
            [['Ver lista', url('citas', ['fecha' => date('Y-m-d', strtotime("+{$dias} day")), 'vista' => 'todas'])], ['Calendario', url('calendario')]], [$dias ? 'Citas de hoy' : 'Citas de mañana', 'Urgencias']);
    }

    private function urgencias(): array {
        if (!puede('citas')) return $this->r('Su rol no tiene acceso a la agenda de citas.');
        $rows = $this->todos("SELECT c.fecha_cita, c.triaje, c.motivo, m.nombre AS mascota FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            WHERE c.triaje IN ('Rojo','Amarillo') AND c.estado IN ('Agendada','Confirmada','En curso') AND c.fecha_cita >= CURDATE()
            ORDER BY FIELD(c.triaje,'Rojo','Amarillo'), c.fecha_cita LIMIT 15");
        if (!$rows) return $this->r('✅ No hay citas urgentes pendientes.', [], ['Citas de hoy']);
        $l = array_map(static fn($c) => ($c['triaje'] === 'Rojo' ? '🔴 Emergencia' : '🟡 Urgente') . ' · *' . $c['mascota'] . '* — ' . date('d/m H:i', strtotime($c['fecha_cita'])) . "\n    " . $c['motivo'], $rows);
        return $this->r('🚨 *' . count($rows) . " cita(s) con prioridad:*\n\n" . implode("\n", $l), [['Ver por prioridad', url('citas', ['vista' => 'proximas'])]], ['Citas de hoy']);
    }

    private function dosis(): array {
        if (!puede('vacunas') && !puede('historial')) return $this->r('Su rol no tiene acceso a vacunas.');
        $rows = $this->todos("SELECT 'Vacuna' t, va.nombre_vacuna p, va.fecha_proxima_dosis f, m.nombre mascota, pp.celular FROM vacunas va
                JOIN mascotas m ON m.id_mascota = va.id_mascota JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                WHERE va.fecha_proxima_dosis BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            UNION ALL SELECT 'Desparasitación', d.nombre_producto, d.fecha_proxima_dosis, m.nombre, pp.celular FROM desparacitaciones d
                JOIN mascotas m ON m.id_mascota = d.id_mascota JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                WHERE d.fecha_proxima_dosis BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ORDER BY f LIMIT 20");
        if (!$rows) return $this->r('✅ No hay vacunas ni desparasitaciones vencidas o próximas (7 días).', [['Ver vacunas', url('vacunas')]]);
        $l = array_map(static fn($v) => ($v['f'] < date('Y-m-d') ? '⚠️ Vencida' : '💉') . ' *' . $v['mascota'] . '* — ' . $v['p'] . ' (' . $v['t'] . ') · ' . date('d/m/Y', strtotime($v['f'])) . ' · 📱 ' . $v['celular'], $rows);
        return $this->r("💉 *Dosis vencidas o próximas:*\n\n" . implode("\n", $l), [['Ver vacunas', url('vacunas')]]);
    }

    private function stock(): array {
        if (!puede('inventario')) return $this->r('Su rol no tiene acceso al inventario.');
        $rows = $this->todos("SELECT nombre, stock AS stock_actual, stock_minimo FROM productos WHERE activo = 1 AND stock <= stock_minimo ORDER BY stock - stock_minimo LIMIT 15");
        if (!$rows) return $this->r('✅ Ningún producto está por debajo del stock mínimo.', [['Inventario', url('inventario')]]);
        $l = array_map(static fn($p) => '📦 *' . $p['nombre'] . '* — quedan ' . (float)$p['stock_actual'] . ' (mínimo ' . (float)$p['stock_minimo'] . ')', $rows);
        return $this->r('⚠️ *' . count($rows) . " producto(s) con stock bajo:*\n\n" . implode("\n", $l), [['Ver inventario', url('inventario', ['filtro' => 'bajo'])]]);
    }

    private function resumen(): array {
        $hoy = (int)$this->valor("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = CURDATE() AND estado <> 'Cancelada'");
        $urg = (int)$this->valor("SELECT COUNT(*) FROM citas WHERE triaje IN ('Rojo','Amarillo') AND estado IN ('Agendada','Confirmada','En curso') AND fecha_cita >= CURDATE()");
        $cons = (int)$this->valor("SELECT COUNT(*) FROM consultas WHERE DATE(fecha_consulta) = CURDATE()");
        $hosp = (int)$this->valor("SELECT COUNT(*) FROM hospitalizaciones WHERE fecha_salida IS NULL");
        $txt = "📊 *Resumen de hoy* (" . date('d/m/Y') . ")\n\n📅 Citas: *{$hoy}*\n🚨 Urgencias pendientes: *{$urg}*\n🩺 Consultas registradas: *{$cons}*\n🏥 Pacientes hospitalizados: *{$hosp}*";
        if (puede('facturas') || puede('reportes')) {
            $ing = (float)$this->valor("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE DATE(fecha_pago) = CURDATE()");
            $cob = (float)$this->valor("SELECT COALESCE(SUM(f.total - COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.id_factura = f.id_factura),0)),0) FROM facturas f WHERE f.estado_pago IN ('Pendiente','Parcial')");
            $txt .= "\n💰 Cobrado hoy: *Bs " . number_format($ing, 2) . "*\n🧾 Por cobrar: *Bs " . number_format($cob, 2) . '*';
        }
        return $this->r($txt, puede('reportes') ? [['Reportes', url('reportes')]] : [], ['Citas de hoy', 'Urgencias']);
    }

    private function clinica(): array {
        $c = (new Configuracion())->todas();
        return $this->r("🏥 *Clínica Veterinaria Mundo Animal*\n🕗 " . ($c['clinica_horario'] ?? '') . "\n📍 " . ($c['clinica_direccion'] ?? '') . "\n📞 " . ($c['clinica_telefono'] ?? ''));
    }

    private function whatsapp(): array {
        if (!puede('whatsapp')) return $this->r('Los mensajes de WhatsApp los gestiona recepción.');
        $r = $this->todos("SELECT estado, COUNT(*) n FROM notificaciones_whatsapp WHERE DATE(fecha_creacion) = CURDATE() GROUP BY estado");
        $l = $r ? implode("\n", array_map(static fn($x) => '• ' . $x['estado'] . ': *' . $x['n'] . '*', $r)) : 'Hoy todavía no se enviaron mensajes.';
        return $this->r("📱 *Avisos de WhatsApp de hoy:*\n" . $l, [['Centro de mensajes', url('whatsapp')]]);
    }

    private function buscar(string $q, ?int $id = null): ?array {
        $like = '%' . $q . '%';
        $mas = $this->todos("SELECT m.id_mascota, m.nombre, m.especie, m.raza, CONCAT(p.nombre,' ',p.apellido) dueno, p.celular,
                (SELECT MAX(fecha_consulta) FROM consultas WHERE id_mascota = m.id_mascota) ult,
                (SELECT MIN(fecha_cita) FROM citas WHERE id_mascota = m.id_mascota AND fecha_cita >= NOW() AND estado IN ('Agendada','Confirmada')) prox
            FROM mascotas m JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas p ON p.id_persona = pr.id_persona
            WHERE m.activo = 1 AND " . ($id ? "m.id_mascota = ?" : "(m.nombre LIKE ? OR CONCAT(p.nombre,' ',p.apellido) LIKE ? OR p.ci LIKE ? OR p.celular LIKE ?)") . " LIMIT 5", $id ? [$id] : [$like, $like, $like, $like]);
        if (!$mas) return null;
        if (!puede('mascotas') && !puede('propietarios') && !puede('historial')) return $this->r('Su rol no tiene acceso a los datos de mascotas.');
        $l = []; $acc = [];
        foreach ($mas as $m) {
            $l[] = '🐾 *' . $m['nombre'] . '* · Exp. *' . codigoExpediente($m['id_mascota']) . '* (' . $m['especie'] . ($m['raza'] ? ', ' . $m['raza'] : '') . ")\n    Dueño: " . $m['dueno'] . ' · 📱 ' . $m['celular']
                . "\n    Última consulta: " . ($m['ult'] ? date('d/m/Y', strtotime($m['ult'])) : '—') . ' · Próxima cita: ' . ($m['prox'] ? date('d/m/Y H:i', strtotime($m['prox'])) : '—');
            if (puede('historial') && count($acc) < 3) $acc[] = ['Historial de ' . $m['nombre'], url('historial_ver', ['id' => $m['id_mascota']])];
        }
        return $this->r('🔎 *Resultados:*' . "\n\n" . implode("\n\n", $l), $acc);
    }

    private function sintomas(string $texto, ?array $imagen): array {
        $ia = new AsistenteIA();
        $res = $ia->analizar($texto, [], $imagen, 'profesional');
        $id = $ia->guardar($res, $texto, ['id_usuario' => $_SESSION['user_id'] ?? null, 'origen' => 'Asistente virtual', 'imagen_ruta' => $imagen['ruta'] ?? null]);
        $ico = ['Rojo' => '🔴', 'Amarillo' => '🟡', 'Verde' => '🟢'][$res['triaje']] ?? '⚪';
        $dx = array_map(static fn($d) => '• ' . $d['nombre'] . ' (' . $d['probabilidad'] . ')', array_slice($res['posibles_diagnosticos'], 0, 3));
        $txt = "🩺 *Análisis del asistente IA*\n{$ico} Urgencia: *{$res['urgencia']}* (triaje {$res['triaje']})\n\n" . $res['resumen']
            . ($res['analisis_imagen'] ? "\n\n📷 " . $res['analisis_imagen'] : '')
            . "\n\n*Posibles diagnósticos:*\n" . implode("\n", $dx)
            . ($res['examenes_recomendados'] ? "\n\n*Exámenes:* " . implode(', ', array_slice($res['examenes_recomendados'], 0, 4)) : '')
            . "\n*¿Cirugía?* " . $res['requiere_cirugia']['valor']
            . ($res['inyectables_posibles'] ? "\n*Inyectables posibles:* " . implode(', ', $res['inyectables_posibles']) : '')
            . "\n\n_Orientación de apoyo: confirme con examen clínico._";
        $acc = [['Ver análisis completo', url('ia_ver', ['id' => $id])]];
        if (puede('citas')) $acc[] = ['Agendar con triaje ' . $res['triaje'], url('cita_crear', ['triaje' => $res['triaje'], 'motivo' => 'Evaluación: ' . ($res['posibles_diagnosticos'][0]['nombre'] ?? 'síntomas')])];
        return $this->r($txt, $acc);
    }
}
