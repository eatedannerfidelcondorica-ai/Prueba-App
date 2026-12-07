<?php
require_once __DIR__ . '/Configuracion.php';

/**
 * Integración con WhatsApp Cloud API (Meta).
 * - Modo "simulacion": registra el mensaje como Simulado (para demostraciones sin cuenta de Meta).
 * - Modo "real": envía por POST https://graph.facebook.com/{version}/{phone_number_id}/messages
 */
class WhatsApp extends Modelo {
    private $cfg;

    public function __construct() {
        parent::__construct();
        $this->cfg = new Configuracion();
    }

    // Proveedor de WhatsApp: 'meta' (WhatsApp Cloud API) o 'twilio' (Twilio WhatsApp)
    public function proveedor(): string {
        $p = $this->cfg->obtener('wa_proveedor', 'meta');
        return in_array($p, ['twilio', 'callmebot', 'bot'], true) ? $p : 'meta';
    }

    public function modoReal(): bool {
        if ($this->cfg->obtener('wa_modo', 'simulacion') !== 'real') return false;
        if ($this->proveedor() === 'twilio') return $this->cfg->obtener('tw_account_sid') !== '' && $this->cfg->obtener('tw_auth_token') !== '';
        if ($this->proveedor() === 'callmebot') return $this->cfg->obtener('cmb_apikey') !== '';
        if ($this->proveedor() === 'bot') return $this->cfg->obtener('bot_url') !== '' && $this->cfg->obtener('bot_secret') !== '';
        return $this->cfg->obtener('wa_token') !== '' && $this->cfg->obtener('wa_phone_id') !== '';
    }

    // 71234567 -> 59171234567 (formato internacional sin "+")
    public function normalizarNumero(string $celular): ?string {
        $n = preg_replace('/\D+/', '', $celular);
        if ($n === '') return null;
        $prefijo = $this->cfg->obtener('wa_prefijo_pais', '591');
        if (strlen($n) === 8) $n = $prefijo . $n;
        return strlen($n) >= 10 ? $n : null;
    }

    // ---------- Envío de bajo nivel ----------
    private function llamarApi(array $payload): array {
        $url = 'https://graph.facebook.com/' . $this->cfg->obtener('wa_api_version', 'v23.0') . '/' . $this->cfg->obtener('wa_phone_id') . '/messages';
        if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'La extensión cURL de PHP no está habilitada.'];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $this->cfg->obtener('wa_token')],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $cuerpo = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errCurl = curl_error($ch);
        curl_close($ch);
        if ($cuerpo === false) return ['ok' => false, 'error' => 'Sin conexión con WhatsApp: ' . $errCurl];
        $json = json_decode((string)$cuerpo, true) ?: [];
        if ($http >= 200 && $http < 300 && !empty($json['messages'][0]['id'])) {
            return ['ok' => true, 'wamid' => $json['messages'][0]['id'], 'raw' => $cuerpo];
        }
        $msg = $json['error']['message'] ?? ('HTTP ' . $http);
        $code = $json['error']['code'] ?? '';
        if ((string)$code === '131047') $msg .= ' (Fuera de la ventana de 24 h: active el uso de plantillas aprobadas.)';
        if ((string)$code === '131030') $msg .= ' (El número no está en la lista de destinatarios de prueba de Meta.)';
        if ((string)$code === '190') $msg .= ' (El token venció: genere uno nuevo en Meta.)';
        return ['ok' => false, 'error' => trim($code . ' ' . $msg), 'raw' => $cuerpo];
    }

    // ---------- Twilio ----------
    private function llamarTwilio(string $to, string $texto): array {
        if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'La extensión cURL de PHP no está habilitada.'];
        $sid = $this->cfg->obtener('tw_account_sid');
        $desde = $this->cfg->obtener('tw_numero', 'whatsapp:+14155238886');
        if (strpos($desde, 'whatsapp:') !== 0) $desde = 'whatsapp:' . (strpos($desde, '+') === 0 ? $desde : '+' . preg_replace('/\D+/', '', $desde));
        $ch = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_USERPWD => $sid . ':' . $this->cfg->obtener('tw_auth_token'),
            CURLOPT_POSTFIELDS => http_build_query(['From' => $desde, 'To' => 'whatsapp:+' . $to, 'Body' => mb_substr($texto, 0, 1600, 'UTF-8')]),
        ]);
        $cuerpo = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errCurl = curl_error($ch);
        curl_close($ch);
        if ($cuerpo === false) return ['ok' => false, 'error' => 'Sin conexión con Twilio: ' . $errCurl];
        $json = json_decode((string)$cuerpo, true) ?: [];
        if ($http >= 200 && $http < 300 && !empty($json['sid'])) return ['ok' => true, 'wamid' => $json['sid'], 'raw' => $cuerpo];
        $msg = trim(($json['code'] ?? '') . ' ' . ($json['message'] ?? ('HTTP ' . $http)));
        if ((string)($json['code'] ?? '') === '63015') $msg .= ' (El celular debe unirse primero al Sandbox de Twilio enviando el mensaje "join ...".)';
        if ((string)($json['code'] ?? '') === '20003') $msg .= ' (Account SID o Auth Token incorrectos.)';
        return ['ok' => false, 'error' => $msg, 'raw' => $cuerpo];
    }

    // ---------- Bot propio vinculado por QR (servicio Node + Baileys) ----------
    public function llamarBot(string $to, string $texto): array {
        if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'La extensión cURL de PHP no está habilitada.'];
        $ch = curl_init(rtrim($this->cfg->obtener('bot_url'), '/') . '/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $this->cfg->obtener('bot_secret')],
            CURLOPT_POSTFIELDS => json_encode(['to' => $to, 'text' => $texto], JSON_UNESCAPED_UNICODE),
        ]);
        $cuerpo = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errCurl = curl_error($ch);
        curl_close($ch);
        if ($cuerpo === false) return ['ok' => false, 'error' => 'Sin conexión con el bot de WhatsApp: ' . $errCurl];
        $json = json_decode((string)$cuerpo, true) ?: [];
        if ($http === 200 && !empty($json['ok'])) return ['ok' => true, 'wamid' => $json['id'] ?? ('bot-' . date('YmdHis')), 'raw' => $cuerpo];
        return ['ok' => false, 'error' => 'Bot de WhatsApp: ' . ($json['error'] ?? ('HTTP ' . $http)), 'raw' => $cuerpo];
    }

    // ---------- CallMeBot (API gratuita de uso personal: solo envía al número que activó el apikey) ----------
    private function llamarCallMeBot(string $to, string $texto): array {
        if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'La extensión cURL de PHP no está habilitada.'];
        $url = 'https://api.callmebot.com/whatsapp.php?' . http_build_query([
            'phone' => '+' . $to, 'text' => mb_substr($texto, 0, 1500, 'UTF-8'), 'apikey' => $this->cfg->obtener('cmb_apikey'),
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true]);
        $cuerpo = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errCurl = curl_error($ch);
        curl_close($ch);
        if ($cuerpo === false) return ['ok' => false, 'error' => 'Sin conexión con CallMeBot: ' . $errCurl];
        $plano = trim(preg_replace('/\s+/', ' ', strip_tags((string)$cuerpo)));
        if ($http >= 200 && $http < 300 && stripos($plano, 'queued') !== false) return ['ok' => true, 'wamid' => 'cmb-' . date('YmdHis'), 'raw' => $plano];
        $msg = 'CallMeBot: ' . mb_substr($plano !== '' ? $plano : 'HTTP ' . $http, 0, 250, 'UTF-8');
        if (stripos($plano, 'apikey') !== false) $msg .= ' (Revise el apikey: solo sirve para el celular que lo activó.)';
        return ['ok' => false, 'error' => $msg, 'raw' => $plano];
    }

    // Con Twilio no hay botones: se envían las opciones numeradas y se recuerda a qué acción corresponde cada número
    public static function opcionesNumeradas(?array $i): string {
        if (!$i) return '';
        $num = ['1️⃣', '2️⃣', '3️⃣', '4️⃣', '5️⃣', '6️⃣', '7️⃣', '8️⃣', '9️⃣', '🔟'];
        if (($i['tipo'] ?? '') === 'lista') {
            $l = [];
            foreach (array_values($i['filas']) as $n => $f) $l[] = $num[$n] . ' ' . $f[1] . (!empty($f[2]) ? ' — ' . $f[2] : '');
            return "\n\n" . implode("\n", $l) . "\n\n✍️ Responda solo con el número del horario.";
        }
        $l = [];
        foreach (array_values($i['botones']) as $n => $b) $l[] = $num[$n] . ' ' . $b[1];
        return "\n\n" . implode("\n", $l) . "\n\n✍️ Responda solo con el número.";
    }

    private function guardarOpcionesTexto(string $tel, ?array $i): void {
        if (!$i) return;
        $ids = array_map(static fn($x) => $x[0], array_values(($i['tipo'] ?? '') === 'lista' ? $i['filas'] : $i['botones']));
        $this->ejecutar("INSERT INTO whatsapp_opciones_texto (telefono, opciones) VALUES (?, ?) ON DUPLICATE KEY UPDATE opciones = VALUES(opciones), actualizado = CURRENT_TIMESTAMP",
            [$tel, json_encode($ids)]);
    }

    public function payloadTexto(string $to, string $texto): array {
        return ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'text', 'text' => ['preview_url' => false, 'body' => $texto]];
    }

    public function payloadPlantilla(string $to, string $nombre, array $parametros, array $botones = []): array {
        $p = ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template', 'template' => [
            'name' => $nombre, 'language' => ['code' => $this->cfg->obtener('wa_idioma_plantilla', 'es')]]];
        $comp = [];
        if ($parametros) $comp[] = ['type' => 'body', 'parameters' => array_map(static fn($t) => ['type' => 'text', 'text' => (string)$t], $parametros)];
        // Botones de respuesta rápida definidos en la plantilla: se envía el identificador de cada uno
        foreach (array_values($botones) as $i => $b) {
            $comp[] = ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => (string)$i, 'parameters' => [['type' => 'payload', 'payload' => $b[0]]]];
        }
        if ($comp) $p['template']['components'] = $comp;
        return $p;
    }

    /**
     * Mensaje interactivo (dentro de la ventana de 24 h).
     * ['tipo' => 'botones', 'botones' => [[id, título], ...]]   (máx. 3, título hasta 20 caracteres)
     * ['tipo' => 'lista', 'boton' => 'Ver horarios', 'filas' => [[id, título, descripción], ...]]   (máx. 10)
     */
    public function payloadInteractivo(string $to, string $texto, array $i): array {
        $texto = mb_substr($texto, 0, 1024, 'UTF-8');
        if (($i['tipo'] ?? '') === 'lista') {
            $filas = array_map(static fn($f) => ['id' => $f[0], 'title' => mb_substr($f[1], 0, 24, 'UTF-8'), 'description' => mb_substr($f[2] ?? '', 0, 72, 'UTF-8')], array_slice($i['filas'], 0, 10));
            $inter = ['type' => 'list', 'body' => ['text' => $texto], 'action' => ['button' => mb_substr($i['boton'] ?? 'Ver opciones', 0, 20, 'UTF-8'),
                'sections' => [['title' => mb_substr($i['seccion'] ?? 'Horarios libres', 0, 24, 'UTF-8'), 'rows' => $filas]]]];
        } else {
            $inter = ['type' => 'button', 'body' => ['text' => $texto], 'action' => ['buttons' => array_map(static fn($b) => ['type' => 'reply',
                'reply' => ['id' => $b[0], 'title' => mb_substr($b[1], 0, 20, 'UTF-8')]], array_slice($i['botones'], 0, 3))]];
        }
        if (!empty($i['pie'])) $inter['footer'] = ['text' => mb_substr($i['pie'], 0, 60, 'UTF-8')];
        return ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'interactive', 'interactive' => $inter];
    }

    // Texto que se guarda en el historial para ver qué botones u opciones recibió el propietario
    public static function textoOpciones(?array $i): string {
        if (!$i) return '';
        if (($i['tipo'] ?? '') === 'lista') return "\n\n📋 Opciones:\n" . implode("\n", array_map(static fn($f, $n) => ($n + 1) . '. ' . $f[1] . (!empty($f[2]) ? ' — ' . $f[2] : ''), $i['filas'], array_keys($i['filas'])));
        return "\n\n" . implode('   ', array_map(static fn($b) => '[ ' . $b[1] . ' ]', $i['botones']));
    }

    /**
     * Registra y envía un mensaje. $plantilla = ['nombre' => ..., 'parametros' => [...]] (opcional)
     * Devuelve ['estado' => Enviado|Simulado|Error|Duplicado, 'detalle' => ...]
     */
    public function enviar(string $celular, string $tipo, string $texto, array $ctx = [], ?array $plantilla = null, ?array $interactivo = null): array {
        $to = $this->normalizarNumero($celular);
        if (!$to) return ['estado' => 'Error', 'detalle' => 'El propietario no tiene un celular válido.'];
        $clave = $ctx['clave_unica'] ?? null;
        if ($clave && $this->valor("SELECT COUNT(*) FROM notificaciones_whatsapp WHERE clave_unica = ?", [$clave])) {
            return ['estado' => 'Duplicado', 'detalle' => 'Ya se había enviado este aviso.'];
        }
        $real = $this->modoReal();
        $twilio = in_array($this->proveedor(), ['twilio', 'callmebot', 'bot'], true);
        if ($twilio && $interactivo) $texto = str_replace(['Toque *Ver horarios* y elija', 'Toque *'], ['Elija', 'Responda *'], $texto);
        $this->ejecutar("INSERT INTO notificaciones_whatsapp (id_cita, id_mascota, telefono, tipo, mensaje, estado, modo, clave_unica) VALUES (?,?,?,?,?, 'Pendiente', ?, ?)",
            [$ctx['id_cita'] ?? null, $ctx['id_mascota'] ?? null, $to, $tipo, $texto . ($twilio ? self::opcionesNumeradas($interactivo) : self::textoOpciones($interactivo)), $real ? 'real' : 'simulacion', $clave]);
        if ($twilio) $this->guardarOpcionesTexto($to, $interactivo);
        $id = (int)$this->db->lastInsertId();
        if (!$real) {
            $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Simulado', fecha_envio = NOW(), respuesta = 'Modo simulación: configure WhatsApp Cloud API en Integraciones para enviar de verdad.' WHERE id_notificacion = ?", [$id]);
            return ['estado' => 'Simulado', 'detalle' => 'Mensaje registrado en modo simulación.', 'id' => $id];
        }
        if ($this->proveedor() === 'bot') {
            $r = $this->llamarBot($to, $texto . self::opcionesNumeradas($interactivo));
            if ($r['ok']) {
                $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Enviado', wamid = ?, fecha_envio = NOW(), respuesta = ? WHERE id_notificacion = ?", [$r['wamid'], 'Bot de WhatsApp (QR)' . ($interactivo ? ' · opciones numeradas' : ''), $id]);
                return ['estado' => 'Enviado', 'detalle' => 'Mensaje enviado por WhatsApp.', 'id' => $id];
            }
            $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Error', respuesta = ? WHERE id_notificacion = ?", [$r['error'], $id]);
            return ['estado' => 'Error', 'detalle' => $r['error'], 'id' => $id];
        }
        if ($this->proveedor() === 'callmebot') {
            $r = $this->llamarCallMeBot($to, $texto . self::opcionesNumeradas($interactivo));
            if ($r['ok']) {
                $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Enviado', wamid = ?, fecha_envio = NOW(), respuesta = ? WHERE id_notificacion = ?", [$r['wamid'], 'CallMeBot WhatsApp', $id]);
                return ['estado' => 'Enviado', 'detalle' => 'Mensaje enviado por WhatsApp (CallMeBot).', 'id' => $id];
            }
            $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Error', respuesta = ? WHERE id_notificacion = ?", [$r['error'], $id]);
            return ['estado' => 'Error', 'detalle' => $r['error'], 'id' => $id];
        }
        if ($this->proveedor() === 'twilio') {
            $r = $this->llamarTwilio($to, $texto . self::opcionesNumeradas($interactivo));
            if ($r['ok']) {
                $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Enviado', wamid = ?, fecha_envio = NOW(), respuesta = ? WHERE id_notificacion = ?", [$r['wamid'], 'Twilio WhatsApp' . ($interactivo ? ' (opciones numeradas)' : ''), $id]);
                return ['estado' => 'Enviado', 'detalle' => 'Mensaje enviado por WhatsApp (Twilio).', 'id' => $id];
            }
            $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Error', respuesta = ? WHERE id_notificacion = ?", [$r['error'], $id]);
            return ['estado' => 'Error', 'detalle' => $r['error'], 'id' => $id];
        }
        $usarPlantilla = $plantilla && $this->cfg->obtener('wa_usar_plantillas', '0') === '1';
        if ($usarPlantilla) $payload = $this->payloadPlantilla($to, $plantilla['nombre'], $plantilla['parametros'], $plantilla['botones'] ?? []);
        elseif ($interactivo) $payload = $this->payloadInteractivo($to, $texto, $interactivo);
        else $payload = $this->payloadTexto($to, $texto);
        $r = $this->llamarApi($payload);
        if ($r['ok']) {
            $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Enviado', wamid = ?, fecha_envio = NOW(), respuesta = ? WHERE id_notificacion = ?", [$r['wamid'], $usarPlantilla ? 'Plantilla ' . $plantilla['nombre'] : ($interactivo ? 'Mensaje con botones' : 'Texto'), $id]);
            return ['estado' => 'Enviado', 'detalle' => 'Mensaje enviado por WhatsApp.', 'id' => $id];
        }
        $this->ejecutar("UPDATE notificaciones_whatsapp SET estado = 'Error', respuesta = ? WHERE id_notificacion = ?", [$r['error'], $id]);
        return ['estado' => 'Error', 'detalle' => $r['error'], 'id' => $id];
    }

    // Respuesta automática al propietario (dentro de la ventana de 24 h abierta por su mensaje)
    public function responder(string $tel, string $texto, ?array $interactivo = null, array $ctx = []): array {
        $r = $this->enviar($tel, 'Respuesta al propietario', $texto, $ctx, null, $interactivo);
        if ($r['estado'] !== 'Error') $this->registrarSaliente($tel, $texto . ($this->proveedor() !== 'meta' ? self::opcionesNumeradas($interactivo) : self::textoOpciones($interactivo)));
        return $r;
    }

    // Deja constancia del mensaje enviado por recepción en la conversación con el propietario
    public function registrarSaliente(string $celular, string $texto): void {
        $to = $this->normalizarNumero($celular);
        if ($to) $this->ejecutar("INSERT INTO whatsapp_mensajes (telefono, direccion, tipo, contenido, canal) VALUES (?, 'Saliente', 'texto', ?, 'Sistema')", [$to, $texto]);
    }

    // ---------- Avisos de citas ----------
    public function datosCita(int $idCita) {
        return $this->uno("SELECT c.id_cita, c.fecha_cita, c.motivo, c.estado, c.id_mascota, m.nombre AS mascota, m.especie,
                pp.nombre AS dueno, pp.apellido AS dueno_apellido, pp.celular, CONCAT(pv.nombre, ' ', pv.apellido) AS veterinario
            FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE c.id_cita = ?", [$idCita]);
    }

    private static function diaSemana(string $fecha): string {
        return ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'][(int)date('w', strtotime($fecha))];
    }

    public function mensajeCita(array $c, string $tipo): string {
        $f = strtotime($c['fecha_cita']);
        $fecha = self::diaSemana($c['fecha_cita']) . ' ' . date('d/m/Y', $f);
        $hora = date('H:i', $f);
        $dir = $this->cfg->obtener('clinica_direccion');
        $tel = $this->cfg->obtener('clinica_telefono');
        $cab = "🐾 *Clínica Veterinaria Mundo Animal*\n\n";
        $det = "🐶 Mascota: *{$c['mascota']}*\n📅 Fecha: *{$fecha}*\n⏰ Hora: *{$hora}*\n👩‍⚕️ Veterinario(a): {$c['veterinario']}\n📝 Motivo: {$c['motivo']}\n";
        switch ($tipo) {
            case 'Recordatorio de cita':
                return $cab . "⏰ *Recordatorio de cita*\nHola {$c['dueno']}, le recordamos que *mañana* {$c['mascota']} tiene su cita.\n\n" . $det
                    . "\n📍 {$dir}\nPor favor llegue 10 minutos antes y traiga el carnet de vacunas.\n\nToque *Confirmo* si asistirá, o *Cancelar* / *Reprogramar* si no puede venir (le mostraremos los horarios libres).";
            case 'Cita reprogramada':
                return $cab . "🔄 Hola {$c['dueno']}, su cita fue *reprogramada*. Estos son los nuevos datos:\n\n" . $det . "\n📍 {$dir}\nConsultas: {$tel}";
            case 'Cita cancelada':
                return $cab . "❌ Hola {$c['dueno']}, la cita de *{$c['mascota']}* del {$fecha} a las {$hora} fue *cancelada*.\nPara agendar una nueva cita llámenos al {$tel} o escríbanos por aquí.";
            default:
                return $cab . "✅ Hola {$c['dueno']}, su cita fue *reservada* con éxito.\n\n" . $det
                    . "\n📍 {$dir}\nUn día antes le enviaremos un recordatorio. Si necesita cambiarla, toque *Reprogramar* o *Cancelar*.";
        }
    }

    // Botones que acompañan a los avisos de cita (el propietario responde desde WhatsApp)
    public static function botonesCita(int $idCita, string $tipo): ?array {
        if ($tipo === 'Recordatorio de cita') return ['tipo' => 'botones', 'botones' => [['CITA_CONF_' . $idCita, '✅ Confirmo'], ['CITA_CANC_' . $idCita, '❌ Cancelar'], ['CITA_REPR_' . $idCita, '🔄 Reprogramar']]];
        if ($tipo === 'Confirmación de cita' || $tipo === 'Cita reprogramada') return ['tipo' => 'botones', 'botones' => [['CITA_REPR_' . $idCita, '🔄 Reprogramar'], ['CITA_CANC_' . $idCita, '❌ Cancelar']]];
        return null;
    }

    public function notificarCita(int $idCita, string $tipo, bool $forzar = false): array {
        $c = $this->datosCita($idCita);
        if (!$c) return ['estado' => 'Error', 'detalle' => 'Cita no encontrada'];
        $plantilla = null;
        $params = [$c['dueno'], $c['mascota'], date('d/m/Y', strtotime($c['fecha_cita'])), date('H:i', strtotime($c['fecha_cita'])), $c['veterinario']];
        if ($tipo === 'Confirmación de cita' || $tipo === 'Cita reprogramada') $plantilla = ['nombre' => $this->cfg->obtener('wa_plantilla_confirmacion', 'cita_confirmada'), 'parametros' => $params];
        if ($tipo === 'Recordatorio de cita') $plantilla = ['nombre' => $this->cfg->obtener('wa_plantilla_recordatorio', 'recordatorio_cita'), 'parametros' => $params];
        $botones = self::botonesCita($idCita, $tipo);
        if ($plantilla && $botones) $plantilla['botones'] = $botones['botones'];
        $ctx = ['id_cita' => $idCita, 'id_mascota' => $c['id_mascota']];
        if ($tipo === 'Recordatorio de cita' && !$forzar) $ctx['clave_unica'] = 'recordatorio:' . $idCita . ':' . date('YmdHi', strtotime($c['fecha_cita']));
        $r = $this->enviar((string)$c['celular'], $tipo, $this->mensajeCita($c, $tipo), $ctx, $plantilla, $botones);
        if ($r['estado'] !== 'Duplicado' && $r['estado'] !== 'Error') $this->registrarSaliente((string)$c['celular'], $this->mensajeCita($c, $tipo) . self::textoOpciones($botones));
        return $r;
    }

    /**
     * Envía los recordatorios pendientes: citas de MAÑANA (1 día antes) y vacunas cuya próxima dosis es en 3 días.
     * Lo ejecuta automáticamente el sistema (cada 10 min mientras alguien lo usa) y también cron/recordatorios.php
     */
    public function procesarRecordatorios(int $limite = 25): array {
        $res = ['citas' => 0, 'vacunas' => 0, 'errores' => 0];
        $citas = $this->todos("SELECT c.id_cita FROM citas c
            WHERE DATE(c.fecha_cita) = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND c.estado IN ('Agendada','Confirmada')
              AND NOT EXISTS (SELECT 1 FROM notificaciones_whatsapp n WHERE n.clave_unica = CONCAT('recordatorio:', c.id_cita, ':', DATE_FORMAT(c.fecha_cita, '%Y%m%d%H%i')))
            ORDER BY c.fecha_cita LIMIT " . (int)$limite);
        foreach ($citas as $c) {
            $r = $this->notificarCita((int)$c['id_cita'], 'Recordatorio de cita');
            if (in_array($r['estado'], ['Enviado', 'Simulado'], true)) $res['citas']++; elseif ($r['estado'] === 'Error') $res['errores']++;
        }
        $vacunas = $this->todos("SELECT va.id_vacuna, va.nombre_vacuna, va.fecha_proxima_dosis, m.id_mascota, m.nombre AS mascota, pp.nombre AS dueno, pp.celular
            FROM vacunas va JOIN mascotas m ON m.id_mascota = va.id_mascota JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            WHERE va.fecha_proxima_dosis = DATE_ADD(CURDATE(), INTERVAL 3 DAY)
              AND NOT EXISTS (SELECT 1 FROM notificaciones_whatsapp n WHERE n.clave_unica = CONCAT('vacuna:', va.id_vacuna, ':', va.fecha_proxima_dosis)) LIMIT " . (int)$limite);
        foreach ($vacunas as $v) {
            $txt = "🐾 *Clínica Veterinaria Mundo Animal*\n\n💉 Hola {$v['dueno']}, le recordamos que *{$v['mascota']}* tiene su próxima dosis de *{$v['nombre_vacuna']}* el *" . date('d/m/Y', strtotime($v['fecha_proxima_dosis']))
                . "*.\nResponda a este mensaje o llámenos al " . $this->cfg->obtener('clinica_telefono') . " para reservar su cita.";
            $r = $this->enviar((string)$v['celular'], 'Recordatorio de vacuna', $txt, ['id_mascota' => $v['id_mascota'], 'clave_unica' => 'vacuna:' . $v['id_vacuna'] . ':' . $v['fecha_proxima_dosis']]);
            if (in_array($r['estado'], ['Enviado', 'Simulado'], true)) $res['vacunas']++; elseif ($r['estado'] === 'Error') $res['errores']++;
        }
        $this->cfg->guardar('cron_ultima_ejecucion', date('Y-m-d H:i:s'));
        return $res;
    }

    // Ejecución automática ligera: como máximo cada 10 minutos
    public function ejecutarSiCorresponde(): void {
        $ultima = $this->cfg->obtener('cron_ultima_ejecucion');
        if ($ultima !== '' && strtotime($ultima) > time() - 600) return;
        try { $this->procesarRecordatorios(10); } catch (Throwable $e) { /* nunca interrumpe la navegación */ }
    }

    public function reintentar(int $id): array {
        $n = $this->uno("SELECT * FROM notificaciones_whatsapp WHERE id_notificacion = ?", [$id]);
        if (!$n || $n['estado'] !== 'Error') return ['estado' => 'Error', 'detalle' => 'Solo se pueden reintentar mensajes con error.'];
        $this->ejecutar("UPDATE notificaciones_whatsapp SET clave_unica = NULL WHERE id_notificacion = ?", [$id]);
        if ($n['id_cita'] && in_array($n['tipo'], ['Confirmación de cita', 'Recordatorio de cita', 'Cita reprogramada', 'Cita cancelada'], true)) {
            return $this->notificarCita((int)$n['id_cita'], $n['tipo']);
        }
        return $this->enviar($n['telefono'], $n['tipo'], $n['mensaje'], ['id_cita' => $n['id_cita'], 'id_mascota' => $n['id_mascota']]);
    }

    public function listar(array $f = []): array {
        $sql = "SELECT n.*, m.nombre AS mascota FROM notificaciones_whatsapp n LEFT JOIN mascotas m ON m.id_mascota = n.id_mascota WHERE 1=1";
        $p = [];
        if (!empty($f['estado'])) { $sql .= " AND n.estado = ?"; $p[] = $f['estado']; }
        if (!empty($f['tipo'])) { $sql .= " AND n.tipo = ?"; $p[] = $f['tipo']; }
        return $this->todos($sql . " ORDER BY n.id_notificacion DESC LIMIT 300", $p);
    }

    public function resumen(): array {
        return $this->todos("SELECT estado, COUNT(*) total FROM notificaciones_whatsapp GROUP BY estado");
    }

    public function conversaciones(): array {
        return $this->todos("SELECT w.telefono, MAX(w.fecha) AS ultima, COUNT(*) AS mensajes,
                (SELECT CONCAT(p.nombre, ' ', p.apellido) FROM personas p WHERE RIGHT(REPLACE(p.celular,' ',''), 8) = RIGHT(w.telefono, 8) LIMIT 1) AS nombre
            FROM whatsapp_mensajes w GROUP BY w.telefono ORDER BY ultima DESC LIMIT 50");
    }

    public function mensajesDe(string $tel): array {
        return $this->todos("SELECT * FROM whatsapp_mensajes WHERE telefono = ? ORDER BY id_mensaje", [$tel]);
    }

    public function citasManana(): int {
        return (int)$this->valor("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND estado IN ('Agendada','Confirmada')");
    }

    public function propietariosConCelular(): array {
        return $this->todos("SELECT CONCAT(p.nombre, ' ', p.apellido) AS nombre, p.celular FROM propietarios pr JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND p.celular IS NOT NULL AND p.celular <> '' ORDER BY p.nombre LIMIT 50");
    }
}
