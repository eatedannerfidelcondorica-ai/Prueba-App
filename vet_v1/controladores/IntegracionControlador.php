<?php
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Configuracion.php';
require_once __DIR__ . '/../modelos/WhatsApp.php';
require_once __DIR__ . '/../modelos/AsistenteIA.php';
require_once __DIR__ . '/../modelos/AsistenteSistema.php';
require_once __DIR__ . '/../modelos/NotificacionSistema.php';
require_once __DIR__ . '/../modelos/Adjunto.php';
require_once __DIR__ . '/../modelos/Carnet.php';
require_once __DIR__ . '/../modelos/Historial.php';
require_once __DIR__ . '/../modelos/Catalogo.php';
require_once __DIR__ . '/../modelos/Consulta.php';

// Avisos por WhatsApp Cloud API, asistente virtual, diagnóstico IA, adjuntos y carnet digital (v6)
class IntegracionControlador extends Controlador {

    // ================= CONFIGURACIÓN (solo Administrador) =================
    private const CLAVES = ['wa_proveedor', 'tw_account_sid', 'tw_auth_token', 'tw_numero', 'cmb_apikey', 'bot_url', 'bot_secret', 'wa_modo', 'wa_token', 'wa_phone_id', 'wa_api_version', 'wa_verify_token', 'wa_app_secret', 'wa_prefijo_pais',
        'wa_usar_plantillas', 'wa_plantilla_confirmacion', 'wa_plantilla_recordatorio', 'wa_idioma_plantilla',
        'gemini_api_key', 'gemini_modelo', 'clinica_telefono', 'clinica_direccion', 'clinica_horario'];
    private const SECRETAS = ['wa_token', 'wa_app_secret', 'gemini_api_key', 'tw_auth_token', 'cmb_apikey', 'bot_secret'];

    public function integraciones(): void {
        $cfg = new Configuracion();
        if ($this->esPost()) {
            foreach (self::CLAVES as $k) {
                if ($k === 'wa_usar_plantillas') { $cfg->guardar($k, isset($_POST[$k]) ? '1' : '0'); continue; }
                $v = post($k);
                if (in_array($k, self::SECRETAS, true) && $v === '') continue; // vacío = conservar el valor guardado
                if ($k === 'wa_modo' && !in_array($v, ['simulacion', 'real'], true)) $v = 'simulacion';
                if ($k === 'wa_proveedor' && !in_array($v, ['meta', 'twilio', 'callmebot', 'bot'], true)) $v = 'meta';
                $cfg->guardar($k, $v);
            }
            foreach (self::SECRETAS as $k) if (isset($_POST['borrar_' . $k])) $cfg->guardar($k, '');
            flash('Configuración de integraciones guardada.');
            redirigir('integraciones');
        }
        $valores = $cfg->todas();
        $wa = new WhatsApp();
        $this->vista('integraciones/index', [
            'v' => $valores, 'modoReal' => $wa->modoReal(), 'iaActiva' => (new AsistenteIA())->geminiConfigurado(),
            'webhook' => BASE_URL . 'whatsapp_webhook.php', 'curl' => function_exists('curl_init'), 'gd' => function_exists('imagecreatefromstring'),
            'tituloPagina' => 'Integraciones',
        ]);
    }

    public function probarWhatsApp(): void {
        $num = post('numero');
        $txt = "🐾 *Clínica Veterinaria Mundo Animal*\n\n✅ Mensaje de prueba de DataMaster 3.0.\nSi lo recibió, la integración con WhatsApp funciona correctamente.\n" . date('d/m/Y H:i');
        $r = (new WhatsApp())->enviar($num, 'Prueba', $txt);
        flash('Prueba de WhatsApp: ' . $r['estado'] . ' — ' . $r['detalle'], $r['estado'] === 'Error' ? 'error' : 'success');
        redirigir('integraciones');
    }

    public function probarIA(): void {
        $r = (new AsistenteIA())->analizar('Perro de 2 años con vómitos y diarrea con sangre desde ayer, decaído y sin comer.', ['especie' => 'Perro', 'edad' => '2 años']);
        $txt = 'Asistente IA respondió con la fuente "' . $r['fuente'] . '". Diagnóstico principal: ' . ($r['posibles_diagnosticos'][0]['nombre'] ?? '—') . '.';
        if (!empty($r['aviso_tecnico'])) $txt .= ' Aviso: ' . $r['aviso_tecnico'];
        flash($txt, $r['fuente'] === 'Gemini' ? 'success' : 'warning');
        redirigir('integraciones');
    }

    // ================= CENTRO DE MENSAJES WHATSAPP =================
    public function whatsapp(): void {
        $wa = new WhatsApp();
        $f = ['estado' => get('estado'), 'tipo' => get('tipo')];
        $resumen = ['Enviado' => 0, 'Simulado' => 0, 'Error' => 0, 'Pendiente' => 0];
        foreach ($wa->resumen() as $r) $resumen[$r['estado']] = (int)$r['total'];
        $tel = get('tel');
        $this->vista('whatsapp/index', [
            'notificaciones' => $wa->listar($f), 'f' => $f, 'resumen' => $resumen, 'modoReal' => $wa->modoReal(),
            'conversaciones' => $wa->conversaciones(), 'tel' => $tel, 'mensajes' => $tel !== '' ? $wa->mensajesDe($tel) : [],
            'ultimaEjecucion' => (new Configuracion())->obtener('cron_ultima_ejecucion'),
            'manana' => $wa->citasManana(),
            'tipos' => ['Confirmación de cita', 'Recordatorio de cita', 'Cita reprogramada', 'Cita cancelada', 'Recordatorio de vacuna', 'Respuesta al propietario', 'Prueba', 'Mensaje manual'],
            'tituloPagina' => 'WhatsApp',
        ]);
    }

    public function whatsappRecordatorios(): void {
        $r = (new WhatsApp())->procesarRecordatorios(100);
        flash("Recordatorios procesados: {$r['citas']} de citas para mañana y {$r['vacunas']} de vacunas." . ($r['errores'] ? " Con error: {$r['errores']}." : ''), $r['errores'] ? 'warning' : 'success');
        redirigir('whatsapp');
    }

    public function whatsappReintentar(): void {
        $r = (new WhatsApp())->reintentar(idPost());
        flash('Reintento: ' . $r['estado'] . ' — ' . $r['detalle'], $r['estado'] === 'Error' ? 'error' : 'success');
        redirigir('whatsapp');
    }

    public function whatsappEnviar(): void {
        $num = post('telefono'); $msg = post('mensaje');
        if ($num === '' || $msg === '') { flash('Indique el número y el mensaje.', 'error'); redirigir('whatsapp'); }
        $wa = new WhatsApp();
        $r = $wa->enviar($num, 'Mensaje manual', "🐾 *Clínica Veterinaria Mundo Animal*\n\n" . $msg);
        if ($r['estado'] !== 'Error') $wa->registrarSaliente($num, $msg);
        flash('Mensaje manual: ' . $r['estado'] . ' — ' . $r['detalle'], $r['estado'] === 'Error' ? 'error' : 'success');
        redirigir('whatsapp', post('tel') !== '' ? ['tel' => post('tel')] : []);
    }

    // ================= NOTIFICACIONES DEL SISTEMA (campanita) =================
    public function notificaciones(): void {
        $n = new NotificacionSistema();
        $lista = $n->listar();
        $n->marcarLeidas();
        $this->vista('notificaciones/index', ['avisos' => $lista, 'tituloPagina' => 'Notificaciones']);
    }

    // Consulta ligera que hace la pantalla cada 20 segundos para mostrar avisos nuevos
    public function notificacionesNuevas(): void {
        $n = new NotificacionSistema();
        $desde = (int)get('desde');
        $nuevas = $desde > 0 ? $n->desde($desde) : [];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['total' => $n->noLeidas(), 'ultimo' => $n->ultimoId(), 'nuevas' => array_map(static fn($a) => [
            'tipo' => $a['tipo'], 'titulo' => $a['titulo'], 'detalle' => $a['detalle'], 'url' => $a['id_cita'] ? url('citas', ['vista' => 'todas']) : url('notificaciones')], $nuevas)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // ================= ASISTENTE VIRTUAL (chatbot interno del sistema) =================
    public function asistente(): void {
        $this->vista('asistente/index', ['tituloPagina' => 'Asistente virtual']);
    }

    public function asistenteMensaje(): void {
        header('Content-Type: application/json; charset=utf-8');
        $imagen = null;
        if (!empty($_FILES['imagen']['name'])) {
            try {
                $g = Adjunto::guardarArchivo($_FILES['imagen'], 'ia');
                if (strpos($g['mime'], 'image/') !== 0) throw new DomainException('Envíe una imagen (JPG, PNG o WEBP).');
                $imagen = ['mime' => $g['mime'], 'base64' => base64_encode((string)file_get_contents(Adjunto::carpeta() . '/' . $g['ruta'])), 'ruta' => $g['ruta']];
            } catch (DomainException $e) {
                echo json_encode(['ok' => false, 'texto' => '⚠️ ' . $e->getMessage(), 'acciones' => [], 'sugerencias' => []], JSON_UNESCAPED_UNICODE); return;
            }
        }
        $r = (new AsistenteSistema())->procesar(mb_substr(post('texto'), 0, 1500), $imagen);
        echo json_encode(['ok' => true] + $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // ================= ASISTENTE IA DE SÍNTOMAS Y FOTOS =================
    public function ia(): void {
        $error = null;
        $idConsulta = (int)get('consulta');
        $consulta = $idConsulta ? (new Consulta())->obtener($idConsulta) : null;
        $datos = ['id_mascota' => $consulta['id_mascota'] ?? get('mascota'), 'sintomas' => $consulta['motivo_consulta'] ?? '', 'id_consulta' => $consulta['id_consulta'] ?? ''];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'sintomas', 'id_consulta', 'especie_libre']);
            $mascota = $datos['id_mascota'] ? (new Historial())->mascota((int)$datos['id_mascota']) : null;
            $imagen = null; $ruta = null;
            if (mb_strlen($datos['sintomas'], 'UTF-8') < 8 && empty($_FILES['imagen']['name'])) $error = 'Describa los síntomas (al menos una frase) o adjunte una foto.';
            if (!$error && !empty($_FILES['imagen']['name'])) {
                try {
                    $g = Adjunto::guardarArchivo($_FILES['imagen'], 'ia');
                    if (strpos($g['mime'], 'image/') !== 0) throw new DomainException('Para el análisis visual adjunte una imagen (JPG, PNG o WEBP).');
                    $ruta = $g['ruta'];
                    $imagen = ['mime' => $g['mime'], 'base64' => base64_encode((string)file_get_contents(Adjunto::carpeta() . '/' . $ruta))];
                } catch (DomainException $e) { $error = $e->getMessage(); }
            }
            if (!$error) {
                $ctxMascota = $mascota ? ['nombre' => $mascota['nombre'], 'especie' => $mascota['especie'], 'raza' => $mascota['raza'], 'sexo' => $mascota['sexo'],
                    'edad' => $mascota['fecha_nacimiento'] ? (new DateTime($mascota['fecha_nacimiento']))->diff(new DateTime())->y . ' años' : '', 'peso' => $mascota['peso'] ? $mascota['peso'] . ' kg' : '']
                    : ['especie' => $datos['especie_libre'] ?: 'No indicada'];
                $ia = new AsistenteIA();
                $res = $ia->analizar($datos['sintomas'], $ctxMascota, $imagen, 'profesional');
                $id = $ia->guardar($res, $datos['sintomas'], ['id_mascota' => $mascota['id_mascota'] ?? null, 'id_consulta' => (int)$datos['id_consulta'] ?: null,
                    'id_usuario' => $this->usuarioId(), 'origen' => 'Sistema', 'especie' => $ctxMascota['especie'], 'imagen_ruta' => $ruta]);
                redirigir('ia_ver', ['id' => $id]);
            }
        }
        $this->vista('ia/index', [
            'datos' => $datos, 'error' => $error, 'consulta' => $consulta, 'mascotas' => (new Catalogo())->mascotas(),
            'historial' => (new AsistenteIA())->historial(15), 'iaActiva' => (new AsistenteIA())->geminiConfigurado(), 'tituloPagina' => 'Asistente IA',
        ]);
    }

    public function iaVer(): void {
        $r = (new AsistenteIA())->obtener(idGet());
        if (!$r) { flash('Análisis no encontrado.', 'error'); redirigir('ia'); }
        $this->vista('ia/ver', ['r' => $r, 'res' => $r['res'] ?: [], 'tituloPagina' => 'Resultado del asistente IA']);
    }

    // ================= ADJUNTOS (fotos, rayos X, análisis) =================
    public function adjuntoSubir(): void {
        $id = idPost('id_mascota');
        if (!$id || !(new Historial())->mascota($id)) { flash('Mascota no válida.', 'error'); redirigir('historial'); }
        $tipo = in_array(post('tipo'), Adjunto::TIPOS, true) ? post('tipo') : 'Otro';
        $titulo = post('titulo') ?: $tipo;
        try {
            (new Adjunto())->subir($id, $tipo, mb_substr($titulo, 0, 120), $_FILES['archivo'] ?? [], $this->usuarioId(), isset($_POST['perfil']));
            flash('Archivo "' . $titulo . '" agregado al expediente.');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirigir('historial_ver', ['id' => $id]);
    }

    public function adjuntoEliminar(): void {
        $a = (new Adjunto())->eliminar(idPost());
        flash($a ? 'Archivo eliminado.' : 'El archivo no existe.', $a ? 'warning' : 'error');
        $a ? redirigir('historial_ver', ['id' => $a['id_mascota']]) : redirigir('historial');
    }

    public function adjuntoVer(): void {
        $rel = get('f');
        if (get('mini') === '1' && ($m = Adjunto::miniatura($rel))) $rel = $m;
        $p = Adjunto::rutaSegura($rel);
        if (!$p) { http_response_code(404); exit; }
        $mime = function_exists('mime_content_type') ? mime_content_type($p) : 'application/octet-stream';
        if (!in_array($mime, array_keys(Adjunto::PERMITIDOS), true)) $mime = 'application/octet-stream';
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($p));
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        if ($mime === 'application/pdf') header('Content-Disposition: inline; filename="' . basename($p) . '"');
        readfile($p);
        exit;
    }

    // ================= CARNET DIGITAL DE VACUNAS =================
    public function carnet(): void {
        $pdf = (new Carnet())->generarPDF(idGet());
        if ($pdf === null) { flash('Mascota no encontrada.', 'error'); redirigir('historial'); }
        $m = (new Historial())->mascota(idGet());
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . (get('descargar') ? 'attachment' : 'inline') . '; filename="Carnet_' . preg_replace('/[^A-Za-z0-9]+/', '_', $m['nombre']) . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    // Página pública (sin sesión) a la que apunta el QR del carnet
    public function carnetPublico(): void {
        $c = new Carnet();
        $m = $c->porCodigo(get('codigo'));
        $h = new Historial();
        $this->vista('carnet/publico', [
            'm' => $m, 'vacunas' => $m ? $h->vacunas((int)$m['id_mascota']) : [], 'desparasitaciones' => $m ? $h->desparasitaciones((int)$m['id_mascota']) : [],
            'cfg' => (new Configuracion())->todas(),
        ]);
    }
}
