<?php
/**
 * Webhook de WhatsApp Cloud API (Meta).
 * URL a registrar en Meta: https://<su-dominio-o-ngrok>/vet_v1/whatsapp_webhook.php
 * - GET: verificación (hub.verify_token)
 * - POST: el propietario responde a los avisos (Confirmo / Cancelar / Reprogramar);
 *         el sistema actualiza la cita, le muestra horarios libres y notifica a recepción.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/modelos/Configuracion.php';
require_once __DIR__ . '/modelos/RespuestaWhatsApp.php';

$cfg = new Configuracion();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $modo = $_GET['hub_mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? '';
    if ($modo === 'subscribe' && hash_equals($cfg->obtener('wa_verify_token', 'datamaster_vet_2026'), (string)$token)) {
        header('Content-Type: text/plain');
        echo (string)($_GET['hub_challenge'] ?? '');
        exit;
    }
    http_response_code(403);
    echo 'Token de verificación incorrecto';
    exit;
}

// Twilio WhatsApp: llega como formulario (From=whatsapp:+591..., Body=texto)
if (isset($_POST['From']) && strpos((string)$_POST['From'], 'whatsapp:') === 0) {
    $db = Database::getInstance()->getConnection();
    $sidMsg = (string)($_POST['MessageSid'] ?? '');
    // Mensajes del bot propio (QR): solo se aceptan con la clave compartida
    if (strpos($sidMsg, 'bot-') === 0) {
        $claveBot = (new Configuracion())->obtener('bot_secret');
        if ($claveBot === '' || !hash_equals($claveBot, (string)($_SERVER['HTTP_X_BOT_KEY'] ?? ''))) { http_response_code(403); echo 'Clave del bot incorrecta'; exit; }
        // El bot va vinculado a un número que también es personal: solo se atienden los chats de propietarios registrados;
        // los demás contactos no reciben respuesta automática ni se guardan.
        $ult8 = substr(preg_replace('/\D+/', '', (string)$_POST['From']), -8);
        $esProp = $db->prepare("SELECT COUNT(*) FROM propietarios pr JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND RIGHT(REPLACE(REPLACE(p.celular, ' ', ''), '-', ''), 8) = ?");
        $esProp->execute([$ult8]);
        if (!$esProp->fetchColumn()) { header('Content-Type: text/xml; charset=utf-8'); echo '<Response></Response>'; exit; }
    }
    $dup = $db->prepare("SELECT COUNT(*) FROM whatsapp_mensajes WHERE wamid = ?");
    $dup->execute([$sidMsg]);
    header('Content-Type: text/xml; charset=utf-8');
    if ($sidMsg && $dup->fetchColumn()) { echo '<Response></Response>'; exit; }
    $tel = preg_replace('/\D+/', '', (string)$_POST['From']);
    $texto = trim((string)($_POST['Body'] ?? ''));
    $db->prepare("INSERT INTO whatsapp_mensajes (telefono, direccion, tipo, contenido, media_ruta, canal, wamid) VALUES (?, 'Entrante', 'texto', ?, NULL, 'WhatsApp', ?)")
       ->execute([$tel, $texto, $sidMsg ?: null]);
    try { (new RespuestaWhatsApp())->procesar($tel, '', $texto); } catch (Throwable $e) { error_log('Webhook Twilio: ' . $e->getMessage()); }
    echo '<Response></Response>';
    exit;
}

$cuerpo = file_get_contents('php://input');
// Validación opcional de la firma de Meta
$secreto = $cfg->obtener('wa_app_secret');
if ($secreto !== '') {
    $firma = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
    if (!hash_equals('sha256=' . hash_hmac('sha256', (string)$cuerpo, $secreto), $firma)) {
        http_response_code(401);
        exit;
    }
}
http_response_code(200);
$datos = json_decode((string)$cuerpo, true);
$valor = $datos['entry'][0]['changes'][0]['value'] ?? [];
$mensaje = $valor['messages'][0] ?? null;
if (!$mensaje) exit; // notificaciones de estado (enviado/entregado/leído)

$db = Database::getInstance()->getConnection();
$wamid = $mensaje['id'] ?? '';
$dup = $db->prepare("SELECT COUNT(*) FROM whatsapp_mensajes WHERE wamid = ?");
$dup->execute([$wamid]);
if ($wamid && $dup->fetchColumn()) exit; // Meta reintenta: evitar respuestas dobles

$tel = preg_replace('/\D+/', '', (string)($mensaje['from'] ?? ''));
$tipo = (string)($mensaje['type'] ?? '');
$texto = '';
$idBoton = '';
$imagen = null;
if ($tipo === 'text') {
    $texto = (string)($mensaje['text']['body'] ?? '');
} elseif ($tipo === 'interactive') {
    // Botón tocado o fila de la lista de horarios elegida
    $r = $mensaje['interactive']['button_reply'] ?? $mensaje['interactive']['list_reply'] ?? [];
    $idBoton = (string)($r['id'] ?? '');
    $texto = (string)($r['title'] ?? '');
} elseif ($tipo === 'button') {
    // Botón de respuesta rápida de una plantilla aprobada
    $idBoton = (string)($mensaje['button']['payload'] ?? '');
    $texto = (string)($mensaje['button']['text'] ?? '');
} elseif ($tipo === 'image') {
    $texto = (string)($mensaje['image']['caption'] ?? '');
    $imagen = descargarMedia((string)($mensaje['image']['id'] ?? ''), $cfg);
}

// Se registra lo que escribió o tocó el propietario
$db->prepare("INSERT INTO whatsapp_mensajes (telefono, direccion, tipo, contenido, media_ruta, canal, wamid) VALUES (?, 'Entrante', ?, ?, ?, 'WhatsApp', ?)")
   ->execute([$tel, $imagen ? 'imagen' : ($idBoton ? 'boton' : 'texto'), $texto !== '' ? $texto : ($imagen ? '📷 Foto' : ''), $imagen['ruta'] ?? null, $wamid ?: null]);

// Confirmar, cancelar o reprogramar la cita según lo que respondió
try {
    (new RespuestaWhatsApp())->procesar($tel, $idBoton, $texto);
} catch (Throwable $e) {
    error_log('Webhook WhatsApp: ' . $e->getMessage());
}

// Descarga una imagen enviada por el propietario (Graph API: /{media-id} -> url -> binario)
function descargarMedia(string $id, Configuracion $cfg): ?array {
    if ($id === '' || !function_exists('curl_init')) return null;
    $token = $cfg->obtener('wa_token');
    $ver = $cfg->obtener('wa_api_version', 'v23.0');
    $get = static function (string $url) use ($token) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
        $r = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        return $c === 200 ? $r : null;
    };
    $meta = json_decode((string)$get("https://graph.facebook.com/{$ver}/{$id}"), true);
    if (empty($meta['url'])) return null;
    $bin = $get($meta['url']);
    if (!$bin || strlen($bin) > 6 * 1024 * 1024) return null;
    $mime = $meta['mime_type'] ?? 'image/jpeg';
    $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
    $dir = __DIR__ . '/uploads/whatsapp';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nombre = 'wa_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    file_put_contents($dir . '/' . $nombre, $bin);
    return ['mime' => $mime, 'base64' => base64_encode($bin), 'ruta' => 'whatsapp/' . $nombre];
}
