<?php
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Consulta.php';
require_once __DIR__ . '/../modelos/Cita.php';
require_once __DIR__ . '/../modelos/Catalogo.php';

class ConsultaControlador extends Controlador {
    public function index(): void {
        $this->vista('consultas/index', ['consultas' => (new Consulta())->listar(get('q')), 'q' => get('q'), 'tituloPagina' => 'Consultas']);
    }

    public function crear(): void {
        $cat = new Catalogo();
        $error = null;
        $cita = null;
        $idCita = idGet('cita') ?? idPost('id_cita');
        if ($idCita) $cita = (new Cita())->obtener($idCita);
        $vetUsuario = $cat->veterinarioDeUsuario($this->usuarioId());
        $datos = ['id_mascota' => $cita['id_mascota'] ?? get('mascota'), 'id_veterinario' => $cita['id_veterinario'] ?? $vetUsuario, 'motivo_consulta' => $cita['motivo'] ?? '', 'id_cita' => $cita['id_cita'] ?? ''];

        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'id_cita', 'motivo_consulta', 'observaciones', 'peso_actual', 'temperatura', 'frecuencia_cardiaca', 'fecha_proxima_revision']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_veterinario' => 'Veterinario', 'motivo_consulta' => 'Motivo de la consulta']);
            if (!$error && $datos['peso_actual'] !== '' && ((float)$datos['peso_actual'] <= 0 || (float)$datos['peso_actual'] > 150)) $error = 'El peso debe estar entre 0.01 y 150 kg.';
            if (!$error && $datos['temperatura'] !== '' && ((float)$datos['temperatura'] < 30 || (float)$datos['temperatura'] > 45)) $error = 'La temperatura debe estar entre 30 °C y 45 °C.';
            if (!$error && $datos['frecuencia_cardiaca'] !== '' && ((int)$datos['frecuencia_cardiaca'] < 10 || (int)$datos['frecuencia_cardiaca'] > 500)) $error = 'La frecuencia cardiaca no es válida.';
            if (!$error && $datos['fecha_proxima_revision'] !== '') $datos['fecha_proxima_revision'] = str_replace('T', ' ', $datos['fecha_proxima_revision']);
            if (!$error) {
                $id = (new Consulta())->crear($datos);
                flash('Consulta #' . $id . ' registrada. Ahora registre el diagnóstico y el tratamiento derivado.');
                redirigir('consulta_ver', ['id' => $id]);
            }
        }
        $this->vista('consultas/form', ['datos' => $datos, 'error' => $error, 'cita' => $cita, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(), 'tituloPagina' => 'Registrar consulta']);
    }

    public function ver(): void {
        $id = idGet();
        $m = new Consulta();
        $consulta = $id ? $m->obtener($id) : null;
        if (!$consulta) { flash('La consulta no existe.', 'error'); redirigir('consultas'); }
        $tratamientos = [];
        foreach ($m->tratamientos($id) as $t) $tratamientos[$t['id_diagnostico'] ?? 0][] = $t;
        $this->vista('consultas/ver', ['c' => $consulta, 'diagnosticos' => $m->diagnosticos($id), 'tratamientos' => $tratamientos,
            'error' => $_SESSION['consulta_error'] ?? null, 'tituloPagina' => 'Consulta #' . $id]);
        unset($_SESSION['consulta_error']);
    }

    public function diagnostico(): void {
        $id = idPost('id_consulta');
        $m = new Consulta();
        if (!$id || !$m->obtener($id)) { flash('Consulta no válida.', 'error'); redirigir('consultas'); }
        $d = $this->datosPost(['codigo_cie', 'descripcion', 'tipo_diagnostico', 'gravedad', 'observaciones']);
        if ($d['descripcion'] === '') { flash('La descripción del diagnóstico es obligatoria.', 'error'); redirigir('consulta_ver', ['id' => $id]); }
        if (!in_array($d['tipo_diagnostico'], ['Presuntivo', 'Definitivo', 'Diferencial'], true) || !in_array($d['gravedad'], ['Leve', 'Moderada', 'Grave', 'Crítica'], true)) {
            flash('Tipo o gravedad del diagnóstico no válidos.', 'error'); redirigir('consulta_ver', ['id' => $id]);
        }
        $m->agregarDiagnostico($id, $d);
        flash('Diagnóstico registrado y añadido al historial clínico.');
        redirigir('consulta_ver', ['id' => $id]);
    }

    public function tratamiento(): void {
        $id = idPost('id_consulta');
        $m = new Consulta();
        if (!$id || !$m->obtener($id)) { flash('Consulta no válida.', 'error'); redirigir('consultas'); }
        $d = $this->datosPost(['id_diagnostico', 'nombre_medicamento', 'dosis', 'frecuencia', 'duracion', 'via_administracion', 'instrucciones', 'fecha_inicio', 'fecha_fin']);
        $idDiag = (int)$d['id_diagnostico'];
        if (!$idDiag || !$m->diagnosticoPertenece($idDiag, $id)) { flash('Todo tratamiento debe derivar de un diagnóstico de esta consulta (RN08).', 'error'); redirigir('consulta_ver', ['id' => $id]); }
        if ($d['nombre_medicamento'] === '' || !fechaValida($d['fecha_inicio'])) { flash('Medicamento y fecha de inicio son obligatorios.', 'error'); redirigir('consulta_ver', ['id' => $id]); }
        if ($d['fecha_fin'] !== '' && (!fechaValida($d['fecha_fin']) || $d['fecha_fin'] < $d['fecha_inicio'])) { flash('La fecha de fin no puede ser anterior a la de inicio.', 'error'); redirigir('consulta_ver', ['id' => $id]); }
        $m->agregarTratamiento($id, $d);
        flash('Tratamiento registrado y vinculado al diagnóstico.');
        redirigir('consulta_ver', ['id' => $id]);
    }
}
