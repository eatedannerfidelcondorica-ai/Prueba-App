<?php
require_once __DIR__ . '/WhatsApp.php';
require_once __DIR__ . '/Cita.php';
require_once __DIR__ . '/NotificacionSistema.php';

/**
 * Respuestas del propietario a los avisos de WhatsApp:
 *  ✅ Confirmo → la cita pasa a "Confirmada"
 *  ❌ Cancelar → pide confirmación y libera el horario
 *  🔄 Reprogramar → muestra los horarios libres reales del veterinario; el propietario elige uno
 *     y el sistema vuelve a verificar que siga libre antes de mover la cita.
 * Cada acción genera una notificación en el sistema (campanita) para recepción.
 */
class RespuestaWhatsApp extends Modelo {
    private $wa;
    private $citas;
    private $avisos;
    private $cfg;

    public function __construct() {
        parent::__construct();
        $this->wa = new WhatsApp();
        $this->citas = new Cita();
        $this->avisos = new NotificacionSistema();
        $this->cfg = new Configuracion();
    }

    private static function norm(string $t): string {
        $t = mb_strtolower(trim($t), 'UTF-8');
        return trim(strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', '¿' => '', '?' => '', '¡' => '', '!' => '', '.' => '', ',' => '']));
    }

    private static function ultimos8(string $tel): string {
        return substr(preg_replace('/\D+/', '', $tel), -8);
    }

    private function propietario(string $tel) {
        return $this->uno("SELECT pr.id_propietario, p.nombre, p.apellido, p.celular FROM propietarios pr JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND RIGHT(REPLACE(REPLACE(p.celular, ' ', ''), '-', ''), 8) = ? LIMIT 1", [self::ultimos8($tel)]) ?: null;
    }

    // Cita activa (agendada o confirmada, futura) que pertenece al propietario de ese teléfono
    private function citaDelPropietario(int $idCita, int $idProp) {
        return $this->uno("SELECT c.*, m.nombre AS mascota FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            WHERE c.id_cita = ? AND m.id_propietario = ?", [$idCita, $idProp]) ?: null;
    }

    private function proximaCita(int $idProp) {
        return $this->uno("SELECT c.*, m.nombre AS mascota FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            WHERE m.id_propietario = ? AND c.estado IN ('Agendada','Confirmada') AND c.fecha_cita >= NOW() ORDER BY c.fecha_cita LIMIT 1", [$idProp]) ?: null;
    }

    private function flujo(string $tel) {
        $f = $this->uno("SELECT * FROM whatsapp_flujos WHERE telefono = ?", [$tel]);
        if (!$f || strtotime($f['actualizado']) < time() - 86400) return null;
        $f['opciones'] = json_decode((string)$f['opciones'], true) ?: [];
        return $f;
    }

    private function guardarFlujo(string $tel, int $idCita, string $paso, array $opciones = []): void {
        $this->ejecutar("INSERT INTO whatsapp_flujos (telefono, id_cita, paso, opciones) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE id_cita = VALUES(id_cita), paso = VALUES(paso), opciones = VALUES(opciones), actualizado = CURRENT_TIMESTAMP",
            [$tel, $idCita, $paso, json_encode($opciones)]);
    }

    private function limpiarFlujo(string $tel): void {
        $this->ejecutar("DELETE FROM whatsapp_flujos WHERE telefono = ?", [$tel]);
    }

    private static function fechaLarga(string $f): string {
        $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        return $dias[(int)date('w', strtotime($f))] . ' ' . date('d/m/Y', strtotime($f)) . ' a las ' . date('H:i', strtotime($f));
    }

    private static function fechaCorta(string $f): string {
        $dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        return $dias[(int)date('w', strtotime($f))] . ' ' . date('d/m', strtotime($f)) . ' · ' . date('H:i', strtotime($f));
    }

    /**
     * Procesa un mensaje entrante. $idBoton = id del botón o de la fila elegida (vacío si escribió texto).
     * Devuelve la acción realizada (para pruebas y registro).
     */
    public function procesar(string $tel, string $idBoton, string $texto): string {
        $tel = $this->wa->normalizarNumero($tel) ?? $tel;
        $prop = $this->propietario($tel);
        $clinicaTel = $this->cfg->obtener('clinica_telefono');
        if (!$prop) {
            $this->wa->responder($tel, "🐾 *Clínica Veterinaria Mundo Animal*\n\nNo encontramos su número registrado en la clínica. Por favor llámenos al {$clinicaTel} para actualizar sus datos.");
            $this->avisos->crear('Mensaje', 'Mensaje de un número no registrado (+' . $tel . ')', $texto);
            return 'no_registrado';
        }
        $nombre = explode(' ', $prop['nombre'])[0];

        // 1) Botones y opciones de lista (identificador: CITA_ACCION_ID o SLOT_ID_YmdHi)
        if (preg_match('/^CITA_(CONF|CANC|CANCSI|CANCNO|REPR)_(\d+)$/', $idBoton, $m)) {
            $c = $this->citaDelPropietario((int)$m[2], (int)$prop['id_propietario']);
            return $this->accion($m[1], $c, $tel, $nombre);
        }
        if (preg_match('/^SLOT_(\d+)_(\d{12})$/', $idBoton, $m)) {
            $c = $this->citaDelPropietario((int)$m[1], (int)$prop['id_propietario']);
            $dt = DateTime::createFromFormat('YmdHi', $m[2]);
            return $this->elegirHorario($c, $dt ? $dt->format('Y-m-d H:i:00') : '', $tel, $nombre);
        }

        // 2) Texto escrito (por si responde sin tocar los botones)
        $t = self::norm($texto);
        // Twilio: el propietario responde con el número de la opción que se le envió
        if ($idBoton === '' && preg_match('/^\d{1,2}$/', $t)) {
            $op = $this->uno("SELECT opciones, actualizado FROM whatsapp_opciones_texto WHERE telefono = ?", [$tel]);
            $lista = $op && strtotime($op['actualizado']) > time() - 86400 ? (json_decode((string)$op['opciones'], true) ?: []) : [];
            if (isset($lista[(int)$t - 1])) {
                $this->ejecutar("DELETE FROM whatsapp_opciones_texto WHERE telefono = ?", [$tel]);
                return $this->procesar($tel, (string)$lista[(int)$t - 1], $texto);
            }
        }
        $f = $this->flujo($tel);
        if ($f && $f['paso'] === 'reprogramar' && preg_match('/^\d{1,2}$/', $t) && isset($f['opciones'][(int)$t - 1])) {
            return $this->elegirHorario($this->citaDelPropietario((int)$f['id_cita'], (int)$prop['id_propietario']), $f['opciones'][(int)$t - 1], $tel, $nombre);
        }
        if ($f && $f['paso'] === 'cancelar' && in_array($t, ['si', 'si cancelar', 'confirmo cancelar', '1'], true)) {
            return $this->accion('CANCSI', $this->citaDelPropietario((int)$f['id_cita'], (int)$prop['id_propietario']), $tel, $nombre);
        }
        if ($f && $f['paso'] === 'cancelar' && in_array($t, ['no', 'no cancelar', 'mantener', '2'], true)) {
            return $this->accion('CANCNO', $this->citaDelPropietario((int)$f['id_cita'], (int)$prop['id_propietario']), $tel, $nombre);
        }
        $c = $this->proximaCita((int)$prop['id_propietario']);
        if ($c && preg_match('/^(confirm|si asistire|asistire|ok|1$)/', $t)) return $this->accion('CONF', $c, $tel, $nombre);
        if ($c && preg_match('/^(cancel|anul|no podre|no puedo|2$)/', $t)) return $this->accion('CANC', $c, $tel, $nombre);
        if ($c && preg_match('/^(reprogram|cambiar|otro dia|otra hora|otro horario|mover|3$)/', $t)) return $this->accion('REPR', $c, $tel, $nombre);

        // 3) Chatbot: preguntas frecuentes y orientación por síntomas
        $bot = $this->chatbot($t, $texto, $prop, $tel, $nombre, $c);
        if ($bot !== null) return $bot;

        // 4) Cualquier otro mensaje: se avisa a recepción y se ofrecen los botones de su próxima cita
        $this->avisos->crear('Mensaje', 'Mensaje de ' . $prop['nombre'] . ' ' . $prop['apellido'], $texto, $c['id_cita'] ?? null);
        if ($c) {
            $this->wa->responder($tel, "🐾 *Clínica Veterinaria Mundo Animal*\n\nHola {$nombre} 👋 Su próxima cita es la de *{$c['mascota']}* el *" . self::fechaLarga($c['fecha_cita'])
                . "*.\n\n¿Qué desea hacer? (Si es otra consulta, recepción le responderá pronto.)", WhatsApp::botonesCita((int)$c['id_cita'], 'Recordatorio de cita'), ['id_cita' => $c['id_cita']]);
        } else {
            $this->wa->responder($tel, "🐾 *Clínica Veterinaria Mundo Animal*\n\nHola {$nombre} 👋 No tiene citas pendientes. Recepción leerá su mensaje y le responderá pronto. Para agendar llámenos al {$clinicaTel}.");
        }
        return 'mensaje';
    }

    // Respuestas automáticas a preguntas frecuentes y a mensajes que describen síntomas de la mascota
    private function chatbot(string $t, string $texto, array $prop, string $tel, string $nombre, $c): ?string {
        $cab = "🐾 *Clínica Veterinaria Mundo Animal*\n\n";
        if (preg_match('/^(hola|buenas|buenos dias|buenas tardes|buenas noches|menu|ayuda)\b/', $t) && mb_strlen($t) < 25) {
            $this->wa->responder($tel, $cab . "Hola {$nombre} 👋 Soy el asistente de la clínica. Puede escribirme:\n\n• *cita* → ver su próxima cita\n• *horario* → horario de atención\n• *dirección* → cómo llegar\n• Lo que le pasa a su mascota (ej. _mi perro vomita y no come_) → le doy una orientación\n\nSi es una emergencia, venga directo a la clínica.");
            return 'menu';
        }
        if (preg_match('/horario|atienden|abren|cierran|que hora/', $t)) {
            $this->wa->responder($tel, $cab . '🕘 Atendemos: *' . $this->cfg->obtener('clinica_horario', 'Lunes a sábado de 08:00 a 19:00') . '*.');
            return 'horario';
        }
        if (preg_match('/direccion|donde (estan|queda|se encuentran)|ubicacion|como llego/', $t)) {
            $this->wa->responder($tel, $cab . '📍 ' . ($this->cfg->obtener('clinica_direccion') ?: 'Consulte la dirección en recepción') . "\n📞 " . $this->cfg->obtener('clinica_telefono'));
            return 'direccion';
        }
        if (preg_match('/^(mi )?cita|proxima cita|cuando es/', $t)) {
            if ($c) $this->wa->responder($tel, $cab . "Su próxima cita es la de *{$c['mascota']}* el *" . self::fechaLarga($c['fecha_cita']) . '*.', WhatsApp::botonesCita((int)$c['id_cita'], 'Recordatorio de cita'), ['id_cita' => $c['id_cita']]);
            else $this->wa->responder($tel, $cab . 'No tiene citas pendientes. Para agendar llámenos al ' . $this->cfg->obtener('clinica_telefono') . '.');
            return 'cita';
        }
        $sintomas = '/vomit|diarrea|no come|no quiere comer|fiebre|tos|estornud|cojea|herid|sangr|picaz|rasca|decaid|triste|convulsi|respira|orina|caca|heces|ojo|oreja|piel|pelo|se cayo|atropell|envenen|hinchad|dolor|llora|tiembla/';
        if (mb_strlen($t) >= 12 && preg_match($sintomas, $t)) {
            require_once __DIR__ . '/AsistenteIA.php';
            $mascota = $this->uno("SELECT nombre, especie, raza FROM mascotas WHERE id_propietario = ? ORDER BY id_mascota LIMIT 1", [$prop['id_propietario']]) ?: [];
            try { $r = (new AsistenteIA())->analizar($texto, $mascota, null, 'propietario'); } catch (Throwable $e) { return null; }
            $icono = ['Emergencia' => '🔴', 'Alta' => '🟠', 'Media' => '🟡', 'Baja' => '🟢'][$r['urgencia']] ?? '🟡';
            $msg = $cab . "Gracias por escribirnos, {$nombre}. Esto es una *orientación* automática, no reemplaza la consulta:\n\n" . $icono . ' Urgencia estimada: *' . $r['urgencia'] . "*\n";
            if ($r['resumen'] !== '') $msg .= "\n" . $r['resumen'] . "\n";
            if ($r['cuidados_en_casa']) $msg .= "\n*Mientras tanto:*\n• " . implode("\n• ", array_slice($r['cuidados_en_casa'], 0, 3)) . "\n";
            if ($r['signos_de_alarma']) $msg .= "\n*Venga de inmediato si:*\n• " . implode("\n• ", array_slice($r['signos_de_alarma'], 0, 3)) . "\n";
            $msg .= in_array($r['urgencia'], ['Emergencia', 'Alta'], true)
                ? "\n⚠️ Le recomendamos traerlo *hoy mismo*. Llámenos al " . $this->cfg->obtener('clinica_telefono') . '.'
                : "\nSi quiere, agende una consulta llamando al " . $this->cfg->obtener('clinica_telefono') . '.';
            $this->wa->responder($tel, $msg);
            $this->avisos->crear('Mensaje', 'Consulta por síntomas de ' . $prop['nombre'] . ' ' . $prop['apellido'] . ' (urgencia ' . $r['urgencia'] . ')', $texto, $c['id_cita'] ?? null);
            return 'orientacion';
        }
        return null;
    }

    private function accion(string $acc, $c, string $tel, string $nombre): string {
        if (!$c || !in_array($c['estado'], ['Agendada', 'Confirmada'], true) || strtotime($c['fecha_cita']) < time()) {
            $this->wa->responder($tel, "🐾 Esa cita ya no está activa (" . ($c ? 'estado: ' . $c['estado'] : 'no encontrada') . "). Si necesita una nueva cita llámenos al " . $this->cfg->obtener('clinica_telefono') . '.');
            return 'cita_inactiva';
        }
        $id = (int)$c['id_cita'];
        $ctx = ['id_cita' => $id, 'id_mascota' => $c['id_mascota']];
        switch ($acc) {
            case 'CONF':
                $this->citas->cambiarEstado($id, 'Confirmada');
                $this->limpiarFlujo($tel);
                $this->wa->responder($tel, "✅ ¡Gracias {$nombre}! La cita de *{$c['mascota']}* para el *" . self::fechaLarga($c['fecha_cita']) . "* quedó *confirmada*. Lo esperamos 🐾", null, $ctx);
                $this->avisos->crear('Confirmó', $c['mascota'] . ': el propietario confirmó su cita', 'Cita #' . $id . ' del ' . self::fechaLarga($c['fecha_cita']) . '.', $id);
                return 'confirmada';
            case 'CANC':
                $this->guardarFlujo($tel, $id, 'cancelar');
                $this->wa->responder($tel, "¿Seguro que desea *cancelar* la cita de *{$c['mascota']}* del *" . self::fechaLarga($c['fecha_cita']) . "*?\nSi prefiere otro día, toque *Reprogramar*.",
                    ['tipo' => 'botones', 'botones' => [['CITA_CANCSI_' . $id, 'Sí, cancelar'], ['CITA_REPR_' . $id, '🔄 Reprogramar'], ['CITA_CANCNO_' . $id, 'No, mantener']]], $ctx);
                return 'pregunta_cancelar';
            case 'CANCSI':
                $this->citas->cambiarEstado($id, 'Cancelada');
                $this->limpiarFlujo($tel);
                $this->wa->responder($tel, "❌ Listo {$nombre}, la cita de *{$c['mascota']}* del " . self::fechaLarga($c['fecha_cita']) . " fue *cancelada*.\nCuando quiera agendar otra, escríbanos o llámenos al " . $this->cfg->obtener('clinica_telefono') . '.', null, $ctx);
                $this->avisos->crear('Canceló', $c['mascota'] . ': el propietario canceló su cita', 'Cita #' . $id . ' del ' . self::fechaLarga($c['fecha_cita']) . '. El horario quedó libre.', $id);
                return 'cancelada';
            case 'CANCNO':
                $this->limpiarFlujo($tel);
                $this->wa->responder($tel, "👍 Perfecto, la cita de *{$c['mascota']}* se mantiene para el *" . self::fechaLarga($c['fecha_cita']) . '*.', null, $ctx);
                return 'mantenida';
            case 'REPR':
                return $this->ofrecerHorarios($c, $tel, $nombre, '');
        }
        return 'sin_accion';
    }

    private function ofrecerHorarios(array $c, string $tel, string $nombre, string $prefacio): string {
        $id = (int)$c['id_cita'];
        $libres = $this->citas->horariosLibres((int)$c['id_veterinario'], (int)$c['duracion'], $id, 10);
        $vet = $this->valor("SELECT CONCAT(p.nombre,' ',p.apellido) FROM veterinarios v JOIN personas p ON p.id_persona = v.id_persona WHERE v.id_veterinario = ?", [$c['id_veterinario']]);
        if (!$libres) {
            $this->limpiarFlujo($tel);
            $this->wa->responder($tel, $prefacio . "😕 En este momento no hay horarios libres en los próximos días. Por favor llámenos al " . $this->cfg->obtener('clinica_telefono') . ' y le ayudamos.', null, ['id_cita' => $id]);
            $this->avisos->crear('Mensaje', $c['mascota'] . ': el propietario quiere reprogramar y no hay horarios libres', 'Cita #' . $id, $id);
            return 'sin_horarios';
        }
        $this->guardarFlujo($tel, $id, 'reprogramar', $libres);
        $filas = [];
        foreach ($libres as $f) $filas[] = ['SLOT_' . $id . '_' . date('YmdHi', strtotime($f)), self::fechaCorta($f), 'Con ' . $vet];
        $this->wa->responder($tel, $prefacio . "🔄 Estos son los horarios *libres* para la cita de *{$c['mascota']}* (cita actual: " . self::fechaLarga($c['fecha_cita']) . ").\n\nToque *Ver horarios* y elija el que le quede mejor (o responda con el número).",
            ['tipo' => 'lista', 'boton' => 'Ver horarios', 'seccion' => 'Horarios libres', 'filas' => $filas], ['id_cita' => $id]);
        return 'horarios_ofrecidos';
    }

    private function elegirHorario($c, string $inicio, string $tel, string $nombre): string {
        if (!$c || !in_array($c['estado'], ['Agendada', 'Confirmada'], true)) return $this->accion('REPR', $c, $tel, $nombre);
        $id = (int)$c['id_cita'];
        $ts = strtotime($inicio);
        $h = $ts ? date('H:i', $ts) : '';
        $valido = $ts && $ts > time() + 1800 && (int)date('w', $ts) !== 0 && $h >= HORA_APERTURA && date('H:i', $ts + 60 * (int)$c['duracion']) <= HORA_CIERRE;
        $cruce = $valido ? $this->citas->haySuperposicion((int)$c['id_veterinario'], date('Y-m-d H:i:s', $ts), (int)$c['duracion'], $id) : null;
        if (!$valido || $cruce) {
            // El horario se ocupó mientras el propietario elegía: se le muestran las opciones actualizadas
            return $this->ofrecerHorarios($c, $tel, $nombre, "⚠️ Ese horario ya no está disponible.\n\n");
        }
        $anterior = $c['fecha_cita'];
        $this->citas->mover($id, date('Y-m-d H:i:s', $ts));
        $this->citas->cambiarEstado($id, 'Confirmada'); // la eligió el propio propietario
        $this->limpiarFlujo($tel);
        $this->wa->notificarCita($id, 'Cita reprogramada');
        $this->avisos->crear('Reprogramó', $c['mascota'] . ': el propietario reprogramó su cita',
            'Cita #' . $id . ': de ' . self::fechaLarga($anterior) . ' → ' . self::fechaLarga(date('Y-m-d H:i:s', $ts)) . '.', $id);
        return 'reprogramada';
    }
}
