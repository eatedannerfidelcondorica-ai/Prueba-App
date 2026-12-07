<?php
require_once __DIR__ . '/../modelos/Adjunto.php';
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Historial.php';
require_once __DIR__ . '/../modelos/Procedimiento.php';
require_once __DIR__ . '/../modelos/Catalogo.php';

// Historial clínico, vacunas, desparasitaciones, cirugías y hospitalizaciones
class ClinicoControlador extends Controlador {

    // ---------- HISTORIAL CLÍNICO (RF16) ----------
    public function historial(): void {
        $this->vista('historial/index', ['mascotas' => (new Catalogo())->mascotas(), 'tituloPagina' => 'Historial clínico']);
    }

    // Abre el expediente escribiendo su número (MA-00001)
    public function expediente(): void {
        $id = idDesdeExpediente(get('codigo'));
        if ($id && (new Historial())->mascota($id)) redirigir('historial_ver', ['id' => $id]);
        flash('No existe una mascota con el expediente "' . strtoupper(get('codigo')) . '".', 'error');
        redirigir('historial');
    }

    public function historialVer(): void {
        $id = idGet();
        $h = new Historial();
        $mascota = $id ? $h->mascota($id) : null;
        if (!$mascota) { flash('Seleccione una mascota válida.', 'error'); redirigir('historial'); }
        $this->vista('historial/ver', [
            'm' => $mascota, 'eventos' => $h->eventos($id, get('tipo')), 'tipo' => get('tipo'),
            'consultas' => $h->consultas($id), 'dx' => $h->diagnosticosTratamientos($id), 'vacunas' => $h->vacunas($id),
            'desparasitaciones' => $h->desparasitaciones($id), 'cirugias' => $h->cirugias($id), 'hospitalizaciones' => $h->hospitalizaciones($id),
            'adjuntos' => (new Adjunto())->listar($id), 'tituloPagina' => 'Historial de ' . $mascota['nombre'],
        ]);
    }

    // ---------- VACUNAS (RF15) ----------
    public function vacunas(): void {
        $this->vista('vacunas/index', ['vacunas' => (new Vacuna())->listar(get('filtro')), 'filtro' => get('filtro'), 'tituloPagina' => 'Vacunas']);
    }

    public function vacunaCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['id_mascota' => get('mascota'), 'id_veterinario' => $cat->veterinarioDeUsuario($this->usuarioId()), 'fecha_aplicacion' => date('Y-m-d'), 'fecha_proxima_dosis' => date('Y-m-d', strtotime('+1 year'))];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'nombre_vacuna', 'lote', 'fecha_aplicacion', 'fecha_proxima_dosis', 'observaciones']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario', 'nombre_vacuna' => 'Vacuna', 'fecha_aplicacion' => 'Fecha de aplicación']);
            if (!$error && (!fechaValida($datos['fecha_aplicacion']) || $datos['fecha_aplicacion'] > date('Y-m-d'))) $error = 'La fecha de aplicación no puede ser futura.';
            if (!$error && $datos['fecha_proxima_dosis'] !== '' && $datos['fecha_proxima_dosis'] <= $datos['fecha_aplicacion']) $error = 'La próxima dosis debe ser posterior a la fecha de aplicación.';
            if (!$error) {
                (new Vacuna())->crear($datos);
                flash('Vacuna registrada. Se agregó al historial clínico y al recordatorio de próximas dosis.');
                redirigir('vacunas');
            }
        }
        $this->vista('vacunas/form', ['datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(),
            'productos' => $cat->productos('Vacuna'), 'tituloPagina' => 'Registrar vacuna']);
    }

    // ---------- DESPARASITACIONES (RF15) ----------
    public function desparasitaciones(): void {
        $this->vista('desparasitaciones/index', ['registros' => (new Desparasitacion())->listar(), 'tituloPagina' => 'Desparasitaciones']);
    }

    public function desparasitacionCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['id_mascota' => get('mascota'), 'id_veterinario' => $cat->veterinarioDeUsuario($this->usuarioId()), 'fecha_aplicacion' => date('Y-m-d'), 'fecha_proxima_dosis' => date('Y-m-d', strtotime('+3 months')), 'via_administracion' => 'Oral', 'tipo_parasito' => 'Interno'];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'nombre_producto', 'principio_activo', 'lote', 'fecha_aplicacion', 'fecha_proxima_dosis', 'dosis', 'via_administracion', 'tipo_parasito', 'observaciones']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario', 'nombre_producto' => 'Producto', 'fecha_aplicacion' => 'Fecha de aplicación', 'tipo_parasito' => 'Tipo de parásito']);
            if (!$error && (!fechaValida($datos['fecha_aplicacion']) || $datos['fecha_aplicacion'] > date('Y-m-d'))) $error = 'La fecha de aplicación no puede ser futura.';
            if (!$error && $datos['fecha_proxima_dosis'] !== '' && $datos['fecha_proxima_dosis'] <= $datos['fecha_aplicacion']) $error = 'La próxima dosis debe ser posterior a la fecha de aplicación.';
            if (!$error && (!in_array($datos['via_administracion'], ['Oral', 'Tópica', 'Inyectable', 'Otro'], true) || !in_array($datos['tipo_parasito'], ['Interno', 'Externo', 'Ambos'], true))) $error = 'Vía o tipo de parásito no válidos.';
            if (!$error) {
                (new Desparasitacion())->crear($datos);
                flash('Desparasitación registrada y añadida al historial clínico.');
                redirigir('desparasitaciones');
            }
        }
        $this->vista('desparasitaciones/form', ['datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(), 'tituloPagina' => 'Registrar desparasitación']);
    }

    // ---------- CIRUGÍAS (RF17) ----------
    public function cirugias(): void {
        $this->vista('cirugias/index', ['cirugias' => (new Cirugia())->listar(), 'estados' => Cirugia::ESTADOS, 'tituloPagina' => 'Cirugías']);
    }

    public function cirugiaCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['id_mascota' => get('mascota'), 'nivel_riesgo' => 'Medio', 'fecha' => date('Y-m-d', strtotime('+1 day')), 'hora' => '10:00', 'duracion_estimada' => 60];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'nombre_procedimiento', 'descripcion', 'fecha', 'hora', 'duracion_estimada', 'tipo_cirugia', 'nivel_riesgo', 'anestesia_utilizada', 'cirujano_principal', 'cirujano_asistente', 'observaciones_preoperatorias']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario responsable', 'nombre_procedimiento' => 'Procedimiento', 'fecha' => 'Fecha', 'hora' => 'Hora', 'tipo_cirugia' => 'Tipo de cirugía']);
            if (!$error && !in_array($datos['tipo_cirugia'], Cirugia::TIPOS, true)) $error = 'Tipo de cirugía no válido.';
            if (!$error && !in_array($datos['nivel_riesgo'], ['Bajo', 'Medio', 'Alto'], true)) $error = 'Nivel de riesgo no válido.';
            if (!$error && !fechaValida($datos['fecha'])) $error = 'Fecha no válida.';
            if (!$error) {
                $datos['fecha_cirugia'] = $datos['fecha'] . ' ' . $datos['hora'] . ':00';
                (new Cirugia())->crear($datos);
                flash('Cirugía programada y registrada en el historial clínico.');
                redirigir('cirugias');
            }
        }
        $this->vista('cirugias/form', ['datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(), 'tipos' => Cirugia::TIPOS, 'tituloPagina' => 'Programar cirugía']);
    }

    public function cirugiaEstado(): void {
        $id = idPost();
        $estado = post('estado');
        $m = new Cirugia();
        if (!$id || !$m->obtener($id) || !in_array($estado, Cirugia::ESTADOS, true)) { flash('Solicitud no válida.', 'error'); redirigir('cirugias'); }
        $m->actualizarEstado($id, $estado, post('observaciones_postoperatorias'));
        flash('Estado de la cirugía #' . $id . ' actualizado a "' . $estado . '".');
        redirigir('cirugias');
    }

    // ---------- HOSPITALIZACIONES (RF17) ----------
    public function hospitalizaciones(): void {
        $this->vista('hospitalizaciones/index', ['registros' => (new Hospitalizacion())->listar(), 'tituloPagina' => 'Hospitalización']);
    }

    public function hospitalizacionCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['id_mascota' => get('mascota'), 'fecha_ingreso' => date('Y-m-d\TH:i')];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'fecha_ingreso', 'motivo', 'diagnostico', 'tratamiento', 'observaciones']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario', 'fecha_ingreso' => 'Fecha de ingreso', 'motivo' => 'Motivo']);
            $h = new Hospitalizacion();
            if (!$error && $h->mascotaHospitalizada((int)$datos['id_mascota'])) $error = 'La mascota ya tiene una hospitalización activa. Registre el alta antes de un nuevo ingreso.';
            if (!$error) {
                $datos['fecha_ingreso'] = str_replace('T', ' ', $datos['fecha_ingreso']);
                $h->crear($datos);
                flash('Ingreso a hospitalización registrado.');
                redirigir('hospitalizaciones');
            }
        }
        $this->vista('hospitalizaciones/form', ['datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(), 'tituloPagina' => 'Registrar hospitalización']);
    }

    public function hospitalizacionEvolucion(): void {
        $id = idPost();
        $nota = post('nota');
        $h = new Hospitalizacion();
        $reg = $id ? $h->obtener($id) : null;
        if (!$reg || $reg['estado'] !== 'Activa' || $nota === '') { flash('Escriba la evolución de un paciente con hospitalización activa.', 'error'); redirigir('hospitalizaciones'); }
        $h->registrarEvolucion($id, $nota);
        flash('Evolución registrada para la hospitalización #' . $id . '.');
        redirigir('hospitalizaciones');
    }

    public function hospitalizacionAlta(): void {
        $id = idPost();
        $h = new Hospitalizacion();
        $reg = $id ? $h->obtener($id) : null;
        if (!$reg || $reg['estado'] !== 'Activa') { flash('La hospitalización no está activa.', 'error'); redirigir('hospitalizaciones'); }
        $h->darAlta($id, post('observaciones'));
        flash('Alta médica registrada para la hospitalización #' . $id . '.');
        redirigir('hospitalizaciones');
    }
}
