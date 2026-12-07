<?php
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Cita.php';
require_once __DIR__ . '/../modelos/Catalogo.php';
require_once __DIR__ . '/../modelos/WhatsApp.php';

class CitaControlador extends Controlador {
    private const CAMPOS = ['id_mascota', 'id_veterinario', 'fecha', 'hora', 'duracion', 'motivo', 'estado', 'triaje', 'notas_previas'];

    public function index(): void {
        $filtros = ['fecha' => get('fecha'), 'veterinario' => get('veterinario'), 'estado' => get('estado'), 'triaje' => get('triaje'), 'vista' => get('vista', 'proximas')];
        if ($filtros['fecha'] !== '' || $filtros['estado'] !== '') $filtros['vista'] = get('vista', 'todas');
        $cat = new Catalogo();
        $this->vista('citas/index', [
            'citas' => (new Cita())->listar($filtros), 'filtros' => $filtros,
            'veterinarios' => $cat->veterinarios(), 'estados' => Cita::ESTADOS, 'tituloPagina' => 'Citas',
        ]);
    }

    public function crear(): void { $this->formulario(null); }
    public function editar(): void {
        $id = idGet();
        $cita = $id ? (new Cita())->obtener($id) : null;
        if (!$cita) { flash('La cita solicitada no existe.', 'error'); redirigir('citas'); }
        if (in_array($cita['estado'], ['Completada', 'Cancelada'], true)) { flash('Una cita ' . strtolower($cita['estado']) . ' no puede reprogramarse.', 'warning'); redirigir('citas'); }
        $this->formulario($cita);
    }

    private function formulario(?array $cita): void {
        $modelo = new Cita();
        $error = null;
        $datos = $cita ? [
            'id_mascota' => $cita['id_mascota'], 'id_veterinario' => $cita['id_veterinario'],
            'fecha' => date('Y-m-d', strtotime($cita['fecha_cita'])), 'hora' => date('H:i', strtotime($cita['fecha_cita'])),
            'duracion' => $cita['duracion'], 'motivo' => $cita['motivo'], 'estado' => $cita['estado'], 'triaje' => $cita['triaje'] ?? 'Verde', 'notas_previas' => $cita['notas_previas'],
        ] : ['id_mascota' => get('mascota'), 'duracion' => 30, 'estado' => 'Agendada', 'triaje' => in_array(get('triaje'), ['Verde', 'Amarillo', 'Rojo'], true) ? get('triaje') : 'Verde',
             'motivo' => get('motivo'), 'fecha' => fechaValida(get('fecha')) ? get('fecha') : date('Y-m-d', strtotime('+1 day')),
             'hora' => preg_match('/^\d{2}:\d{2}$/', get('hora')) ? get('hora') : '09:00'];

        if ($this->esPost()) {
            $datos = $this->datosPost(self::CAMPOS);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario', 'fecha' => 'Fecha', 'hora' => 'Hora', 'motivo' => 'Motivo']);
            $inicio = $datos['fecha'] . ' ' . $datos['hora'] . ':00';
            $dur = (int)$datos['duracion'];
            if (!$error && (!fechaValida($datos['fecha']) || !preg_match('/^\d{2}:\d{2}$/', $datos['hora']))) $error = 'La fecha u hora no son válidas.';
            elseif (!$error && strtotime($inicio) < time() && !$cita) $error = 'No se puede agendar una cita en una fecha u hora pasada.';
            elseif (!$error && ($datos['hora'] < HORA_APERTURA || $datos['hora'] >= HORA_CIERRE)) $error = 'La hora debe estar dentro del horario de atención (' . HORA_APERTURA . ' a ' . HORA_CIERRE . ').';
            elseif (!$error && ($dur < 10 || $dur > 240)) $error = 'La duración debe estar entre 10 y 240 minutos.';
            elseif (!$error && !in_array($datos['estado'] ?: 'Agendada', Cita::ESTADOS, true)) $error = 'Estado no válido.';
            elseif (!$error && !isset(Cita::TRIAJE[$datos['triaje'] ?: 'Verde'])) $error = 'Nivel de triaje no válido.';
            if (!$error && ($choque = $modelo->haySuperposicion((int)$datos['id_veterinario'], $inicio, $dur, $cita['id_cita'] ?? null))) {
                $error = 'Horario no disponible (RN06): el veterinario ya tiene la cita #' . $choque['id_cita'] . ' de ' . $choque['mascota'] . ' a las ' . date('H:i', strtotime($choque['fecha_cita'])) . ' (' . $choque['duracion'] . ' min). Seleccione otro horario.';
            }
            if (!$error) {
                $reg = ['id_mascota' => $datos['id_mascota'], 'id_veterinario' => $datos['id_veterinario'], 'fecha_cita' => $inicio, 'duracion' => $dur,
                        'motivo' => $datos['motivo'], 'estado' => $datos['estado'] ?: 'Agendada', 'triaje' => $datos['triaje'] ?: 'Verde', 'notas_previas' => $datos['notas_previas']];
                if ($cita) {
                    $modelo->actualizar((int)$cita['id_cita'], $reg);
                    $aviso = '';
                    if (strtotime($cita['fecha_cita']) !== strtotime($inicio) && $reg['estado'] !== 'Cancelada') $aviso = self::avisoWhatsApp((int)$cita['id_cita'], 'Cita reprogramada');
                    flash('Cita #' . $cita['id_cita'] . ' reprogramada correctamente para el ' . fmtFecha($inicio, true) . '.' . $aviso);
                } else {
                    $id = $modelo->crear($reg);
                    flash('Cita #' . $id . ' agendada correctamente para el ' . fmtFecha($inicio, true) . '.' . self::avisoWhatsApp($id, 'Confirmación de cita'));
                }
                redirigir('citas');
            }
        }
        $cat = new Catalogo();
        $this->vista('citas/form', ['cita' => $cita, 'datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(),
            'veterinarios' => $cat->veterinarios(), 'estados' => Cita::ESTADOS, 'tituloPagina' => $cita ? 'Reprogramar cita' : 'Agendar cita']);
    }

    public function estado(): void {
        $id = idPost();
        $estado = post('estado');
        $modelo = new Cita();
        $cita = $id ? $modelo->obtener($id) : null;
        if (!$cita || !in_array($estado, Cita::ESTADOS, true)) { flash('Solicitud no válida.', 'error'); redirigir('citas'); }
        if ($cita['estado'] === 'Completada') { flash('La cita ya fue atendida; no se puede cambiar su estado (RN07).', 'warning'); redirigir('citas'); }
        $modelo->cambiarEstado($id, $estado);
        $aviso = $estado === 'Cancelada' ? self::avisoWhatsApp($id, 'Cita cancelada') : '';
        flash('La cita #' . $id . ' ahora está en estado "' . $estado . '".' . $aviso, $estado === 'Cancelada' ? 'warning' : 'success');
        redirigir('citas', array_filter(['vista' => post('vista')]));
    }

    // Envía el aviso por WhatsApp y devuelve un texto corto para el mensaje de confirmación
    public static function avisoWhatsApp(int $idCita, string $tipo): string {
        try {
            $r = (new WhatsApp())->notificarCita($idCita, $tipo);
        } catch (Throwable $e) {
            return ' 📱 WhatsApp: no se pudo enviar.';
        }
        switch ($r['estado']) {
            case 'Enviado': return ' 📱 Aviso enviado por WhatsApp al propietario.';
            case 'Simulado': return ' 📱 Aviso de WhatsApp registrado (modo simulación).';
            case 'Duplicado': return '';
            default: return ' 📱 WhatsApp: ' . $r['detalle'];
        }
    }

    // Reenvía el recordatorio con botones (Confirmo / Cancelar / Reprogramar) cuando recepción lo necesite
    public function recordar(): void {
        $id = idPost();
        $c = $id ? (new Cita())->obtener($id) : null;
        if (!$c || !in_array($c['estado'], ['Agendada', 'Confirmada'], true)) { flash('Solo se puede enviar recordatorio de citas agendadas o confirmadas.', 'error'); redirigir('citas'); }
        $r = (new WhatsApp())->notificarCita($id, 'Recordatorio de cita', true);
        flash('Recordatorio de la cita #' . $id . ' (' . $c['mascota'] . '): ' . $r['estado'] . ' — ' . $r['detalle'], $r['estado'] === 'Error' ? 'error' : 'success');
        redirigir('citas', ['vista' => post('vista', 'proximas')]);
    }

    // ---------- Calendario visual ----------
    public function calendario(): void {
        $this->vista('citas/calendario', ['veterinarios' => (new Catalogo())->veterinarios(), 'tituloPagina' => 'Calendario de citas']);
    }

    public function eventos(): void {
        $desde = substr(get('start'), 0, 10); $hasta = substr(get('end'), 0, 10);
        if (!fechaValida($desde) || !fechaValida($hasta)) { $desde = date('Y-m-01'); $hasta = date('Y-m-t', strtotime('+1 month')); }
        $vet = get('veterinario') !== '' ? (int)get('veterinario') : null;
        $colorEstado = ['Agendada' => '#5d7f87', 'Confirmada' => '#276b78', 'En curso' => '#c98a2e', 'Completada' => '#4f8b6d', 'Cancelada' => '#b9b9b9', 'No asistió' => '#6c757d'];
        $borde = ['Rojo' => '#d9363e', 'Amarillo' => '#e9a23b', 'Verde' => null];
        $out = [];
        foreach ((new Cita())->eventos($desde . ' 00:00:00', $hasta . ' 23:59:59', $vet) as $c) {
            $ini = strtotime($c['fecha_cita']);
            $editable = in_array($c['estado'], ['Agendada', 'Confirmada'], true);
            $out[] = [
                'id' => (int)$c['id_cita'],
                'title' => ($c['triaje'] === 'Rojo' ? '🔴 ' : ($c['triaje'] === 'Amarillo' ? '🟡 ' : '')) . $c['mascota'] . ' · ' . $c['motivo'],
                'start' => date('Y-m-d\TH:i:s', $ini), 'end' => date('Y-m-d\TH:i:s', $ini + 60 * (int)$c['duracion']),
                'backgroundColor' => $colorEstado[$c['estado']] ?? '#276b78', 'borderColor' => $borde[$c['triaje']] ?? ($colorEstado[$c['estado']] ?? '#276b78'),
                'editable' => $editable, 'url' => $editable ? url('cita_editar', ['id' => $c['id_cita']]) : null,
                'extendedProps' => ['veterinario' => $c['veterinario'], 'estado' => $c['estado'], 'triaje' => $c['triaje'], 'especie' => $c['especie']],
            ];
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    // Reprogramar arrastrando la cita en el calendario (valida cruces RN06)
    public function mover(): void {
        header('Content-Type: application/json; charset=utf-8');
        $id = idPost(); $inicio = post('inicio');
        $m = new Cita();
        $c = $id ? $m->obtener($id) : null;
        $dt = DateTime::createFromFormat('Y-m-d\TH:i:s', substr($inicio, 0, 19)) ?: DateTime::createFromFormat('Y-m-d\TH:i', substr($inicio, 0, 16));
        if (!$c || !$dt) { echo json_encode(['ok' => false, 'msg' => 'Datos no válidos.']); return; }
        if (!in_array($c['estado'], ['Agendada', 'Confirmada'], true)) { echo json_encode(['ok' => false, 'msg' => 'Solo se pueden mover citas agendadas o confirmadas.']); return; }
        $ini = $dt->format('Y-m-d H:i:s'); $hora = $dt->format('H:i');
        if ($dt->getTimestamp() < time()) { echo json_encode(['ok' => false, 'msg' => 'No se puede mover una cita al pasado.']); return; }
        if ($hora < HORA_APERTURA || $hora >= HORA_CIERRE) { echo json_encode(['ok' => false, 'msg' => 'Fuera del horario de atención (' . HORA_APERTURA . '–' . HORA_CIERRE . ').']); return; }
        if ($ch = $m->haySuperposicion((int)$c['id_veterinario'], $ini, (int)$c['duracion'], $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Horario no disponible: el veterinario ya tiene la cita #' . $ch['id_cita'] . ' de ' . $ch['mascota'] . ' a las ' . date('H:i', strtotime($ch['fecha_cita'])) . '.']); return;
        }
        $m->mover($id, $ini);
        echo json_encode(['ok' => true, 'msg' => 'Cita #' . $id . ' reprogramada para el ' . fmtFecha($ini, true) . '.' . self::avisoWhatsApp($id, 'Cita reprogramada')], JSON_UNESCAPED_UNICODE);
    }
}
