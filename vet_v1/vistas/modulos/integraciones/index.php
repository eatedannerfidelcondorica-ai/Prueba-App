<?php require __DIR__ . '/../../inc/layout_inicio.php';
$val = static fn($k, $d = '') => e($v[$k] ?? $d);
$secreto = static function ($k) use ($v) {
    $s = $v[$k] ?? '';
    return $s === '' ? '<span class="badge text-bg-light">Sin configurar</span>' : '<span class="badge text-bg-success">Guardado (…' . e(substr($s, -4)) . ')</span>';
};
?>
<?= encabezado('Gestión', 'Integraciones', 'fas fa-plug', 'Conexión con WhatsApp Cloud API (Meta) para los avisos automáticos a los propietarios, y con Google Gemini para el asistente y el diagnóstico con IA.') ?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card"><span class="module-icon <?= $modoReal ? 'icon-green' : 'icon-orange' ?>"><i class="fab fa-whatsapp"></i></span><div><span class="stat-value"><?= $modoReal ? 'Real' : 'Simulación' ?></span><span class="stat-label">Modo de WhatsApp</span></div></div></div>
    <div class="col-md-4"><div class="stat-card"><span class="module-icon <?= $iaActiva ? 'icon-green' : 'icon-orange' ?>"><i class="fas fa-robot"></i></span><div><span class="stat-value"><?= $iaActiva ? 'Gemini' : 'Base local' ?></span><span class="stat-label">Motor del asistente IA</span></div></div></div>
    <div class="col-md-4"><div class="stat-card"><span class="module-icon <?= $curl ? 'icon-green' : 'icon-orange' ?>"><i class="fas fa-server"></i></span><div><span class="stat-value"><?= $curl ? 'cURL OK' : 'Sin cURL' ?></span><span class="stat-label">Servidor PHP<?= $gd ? ' · GD OK' : ' · sin GD' ?></span></div></div></div>
</div>
<?php if (!$curl): ?><div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Habilite <code>extension=curl</code> en <code>C:\xampp\php\php.ini</code> y reinicie Apache para usar WhatsApp real y Gemini.</div><?php endif; ?>
<form method="POST" action="<?= e(url('integraciones')) ?>">
    <?= csrfCampo() ?>
    <div class="row g-4">
        <div class="col-xl-7">
            <section class="card card-custom form-card h-100">
                <div class="form-section-title"><i class="fab fa-whatsapp"></i> WhatsApp</div>
                <div class="mb-3"><label for="wa_proveedor">Proveedor de WhatsApp</label>
                    <select id="wa_proveedor" name="wa_proveedor" class="form-select">
                        <option value="meta" <?= !in_array($v['wa_proveedor'] ?? 'meta', ['twilio', 'callmebot'], true) ? 'selected' : '' ?>>Meta · WhatsApp Cloud API (botones interactivos)</option>
                        <option value="twilio" <?= ($v['wa_proveedor'] ?? '') === 'twilio' ? 'selected' : '' ?>>Twilio WhatsApp (opciones numeradas)</option>
                        <option value="bot" <?= ($v['wa_proveedor'] ?? '') === 'bot' ? 'selected' : '' ?>>Bot propio vinculado por QR (envía y recibe, gratis)</option>
                        <option value="callmebot" <?= ($v['wa_proveedor'] ?? '') === 'callmebot' ? 'selected' : '' ?>>CallMeBot (gratis, solo al celular que activó el apikey)</option>
                    </select></div>
                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="fw-semibold mb-2"><i class="fas fa-qrcode"></i> Bot propio (QR)</div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label for="bot_url">URL del bot</label><input id="bot_url" name="bot_url" class="form-control" value="<?= $val('bot_url') ?>" placeholder="https://…ample.run"></div>
                        <div class="col-md-6 mb-2"><label for="bot_secret">Clave del bot <?= $secreto('bot_secret') ?></label><input id="bot_secret" name="bot_secret" type="password" class="form-control" autocomplete="off" placeholder="Vacío = conservar la actual"></div>
                    </div>
                    <?php if (!empty($v['bot_url']) && !empty($v['bot_secret'])): ?><a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?= e(rtrim($v['bot_url'], '/') . '/?k=' . rawurlencode($v['bot_secret'])) ?>"><i class="fas fa-qrcode"></i> Vincular WhatsApp (ver QR / estado)</a><?php endif; ?>
                    <small class="d-block text-muted mt-1">Se vincula como en WhatsApp Web: WhatsApp → Dispositivos vinculados → Vincular un dispositivo. Envía los avisos y recibe las respuestas de los propietarios.</small>
                </div>
                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="fw-semibold mb-2"><i class="fas fa-bell"></i> CallMeBot</div>
                    <div class="mb-2"><label for="cmb_apikey">Apikey de CallMeBot <?= $secreto('cmb_apikey') ?></label><input id="cmb_apikey" name="cmb_apikey" type="password" class="form-control" autocomplete="off" placeholder="Pegue el apikey (vacío = conservar el actual)">
                        <?php if (!empty($v['cmb_apikey'])): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="borrar_cmb_apikey" id="b4"><label class="form-check-label small" for="b4">Borrar apikey guardado</label></div><?php endif; ?></div>
                    <small class="text-muted">Desde el WhatsApp del celular que recibirá los avisos, envíe <em>I allow callmebot to send me messages</em> al +34 610 08 67 05; el bot responde con el apikey. Solo envía mensajes a ese número y no recibe respuestas.</small>
                </div>
                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="fw-semibold mb-2"><i class="fas fa-comment-dots"></i> Twilio</div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label for="tw_account_sid">Account SID</label><input id="tw_account_sid" name="tw_account_sid" class="form-control" value="<?= $val('tw_account_sid') ?>" placeholder="AC…"></div>
                        <div class="col-md-6 mb-2"><label for="tw_numero">Número de WhatsApp de Twilio</label><input id="tw_numero" name="tw_numero" class="form-control" value="<?= $val('tw_numero', 'whatsapp:+14155238886') ?>"></div>
                    </div>
                    <div class="mb-2"><label for="tw_auth_token">Auth Token <?= $secreto('tw_auth_token') ?></label><input id="tw_auth_token" name="tw_auth_token" type="password" class="form-control" autocomplete="off" placeholder="Pegue el Auth Token (vacío = conservar el actual)">
                        <?php if (!empty($v['tw_auth_token'])): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="borrar_tw_auth_token" id="b3"><label class="form-check-label small" for="b3">Borrar Auth Token guardado</label></div><?php endif; ?></div>
                    <small class="text-muted">En Twilio → Messaging → Try it out → Send a WhatsApp message → Sandbox settings, ponga en <em>When a message comes in</em>: <code><?= e($webhook) ?></code> (método POST).</small>
                </div>
                <div class="fw-semibold mb-2"><i class="fab fa-facebook"></i> Meta · WhatsApp Cloud API</div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label for="wa_modo">Modo de envío</label>
                        <select id="wa_modo" name="wa_modo" class="form-select">
                            <option value="simulacion" <?= ($v['wa_modo'] ?? '') !== 'real' ? 'selected' : '' ?>>Simulación (registra sin enviar)</option>
                            <option value="real" <?= ($v['wa_modo'] ?? '') === 'real' ? 'selected' : '' ?>>Real (envía por WhatsApp)</option>
                        </select></div>
                    <div class="col-md-3 mb-3"><label for="wa_api_version">Versión API</label><input id="wa_api_version" name="wa_api_version" class="form-control" value="<?= $val('wa_api_version', 'v23.0') ?>"></div>
                    <div class="col-md-3 mb-3"><label for="wa_prefijo_pais">Prefijo país</label><input id="wa_prefijo_pais" name="wa_prefijo_pais" class="form-control" value="<?= $val('wa_prefijo_pais', '591') ?>"></div>
                </div>
                <div class="mb-3"><label for="wa_phone_id">Phone number ID</label><input id="wa_phone_id" name="wa_phone_id" class="form-control" value="<?= $val('wa_phone_id') ?>" placeholder="Ej. 123456789012345 (Meta → WhatsApp → Configuración de la API)"></div>
                <div class="mb-3"><label for="wa_token">Token de acceso <?= $secreto('wa_token') ?></label><input id="wa_token" name="wa_token" type="password" class="form-control" autocomplete="off" placeholder="Pegue el token (déjelo vacío para conservar el actual)">
                    <?php if (!empty($v['wa_token'])): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="borrar_wa_token" id="b1"><label class="form-check-label small" for="b1">Borrar token guardado</label></div><?php endif; ?></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label for="wa_verify_token">Token de verificación del webhook</label><input id="wa_verify_token" name="wa_verify_token" class="form-control" value="<?= $val('wa_verify_token') ?>"></div>
                    <div class="col-md-6 mb-3"><label for="wa_app_secret">App secret (opcional) <?= $secreto('wa_app_secret') ?></label><input id="wa_app_secret" name="wa_app_secret" type="password" class="form-control" autocomplete="off" placeholder="Valida la firma de Meta"></div>
                </div>
                <div class="mb-3"><label>URL del webhook (necesaria para que funcionen los botones Confirmo / Cancelar / Reprogramar)</label><input class="form-control" readonly value="<?= e($webhook) ?>" onclick="this.select()"><small class="text-muted">Debe ser HTTPS pública. En XAMPP use <strong>ngrok</strong>: <code>ngrok http 80</code> y reemplace <code>http://localhost</code> por la URL https que entrega ngrok.</small></div>
                <div class="form-section-title mt-2"><i class="fas fa-file-alt"></i> Plantillas (para avisos fuera de la ventana de 24 h)</div>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="wa_usar_plantillas" name="wa_usar_plantillas" <?= ($v['wa_usar_plantillas'] ?? '0') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="wa_usar_plantillas">Usar plantillas aprobadas por Meta en confirmaciones y recordatorios</label></div>
                <div class="row">
                    <div class="col-md-5 mb-3"><label for="wa_plantilla_confirmacion">Plantilla de confirmación</label><input id="wa_plantilla_confirmacion" name="wa_plantilla_confirmacion" class="form-control" value="<?= $val('wa_plantilla_confirmacion', 'cita_confirmada') ?>"></div>
                    <div class="col-md-5 mb-3"><label for="wa_plantilla_recordatorio">Plantilla de recordatorio</label><input id="wa_plantilla_recordatorio" name="wa_plantilla_recordatorio" class="form-control" value="<?= $val('wa_plantilla_recordatorio', 'recordatorio_cita') ?>"></div>
                    <div class="col-md-2 mb-3"><label for="wa_idioma_plantilla">Idioma</label><input id="wa_idioma_plantilla" name="wa_idioma_plantilla" class="form-control" value="<?= $val('wa_idioma_plantilla', 'es') ?>"></div>
                </div>
                <small class="text-muted d-block mb-3">Cuerpo (5 variables): <em>Hola {{1}}, … {{2}} … el {{3}} a las {{4}} con {{5}}.</em> Botones de respuesta rápida, en este orden: recordatorio → <strong>Confirmo, Cancelar, Reprogramar</strong>; confirmación → <strong>Reprogramar, Cancelar</strong>. Ver GUIA_WHATSAPP_IA.md.</small>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="card card-custom form-card mb-4">
                <div class="form-section-title"><i class="fas fa-robot"></i> Inteligencia artificial (Google Gemini)</div>
                <div class="mb-3"><label for="gemini_api_key">API key <?= $secreto('gemini_api_key') ?></label><input id="gemini_api_key" name="gemini_api_key" type="password" class="form-control" autocomplete="off" placeholder="Obténgala gratis en aistudio.google.com">
                    <?php if (!empty($v['gemini_api_key'])): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="borrar_gemini_api_key" id="b2"><label class="form-check-label small" for="b2">Borrar clave guardada</label></div><?php endif; ?></div>
                <div class="mb-2"><label for="gemini_modelo">Modelo</label><input id="gemini_modelo" name="gemini_modelo" class="form-control" value="<?= $val('gemini_modelo', 'gemini-2.5-flash') ?>"></div>
                <small class="text-muted">Sin clave o sin internet, el asistente usa la base de conocimiento local (19 cuadros clínicos frecuentes) y el sistema sigue funcionando.</small>
            </section>
            <section class="card card-custom form-card">
                <div class="form-section-title"><i class="fas fa-clinic-medical"></i> Datos de la clínica (se usan en los mensajes)</div>
                <div class="mb-3"><label for="clinica_telefono">Teléfono</label><input id="clinica_telefono" name="clinica_telefono" class="form-control" value="<?= $val('clinica_telefono') ?>"></div>
                <div class="mb-3"><label for="clinica_direccion">Dirección</label><input id="clinica_direccion" name="clinica_direccion" class="form-control" value="<?= $val('clinica_direccion') ?>"></div>
                <div class="mb-1"><label for="clinica_horario">Horario</label><input id="clinica_horario" name="clinica_horario" class="form-control" value="<?= $val('clinica_horario') ?>"></div>
            </section>
        </div>
    </div>
    <div class="form-actions mt-3"><button class="btn btn-accento"><i class="fas fa-save"></i> Guardar configuración</button></div>
</form>
<div class="row g-4 mt-1">
    <div class="col-md-6"><section class="card card-custom panel h-100"><h3><i class="fas fa-paper-plane"></i>Probar WhatsApp</h3>
        <form method="POST" action="<?= e(url('integracion_probar_wa')) ?>" class="d-flex gap-2"><?= csrfCampo() ?>
            <input name="numero" class="form-control" placeholder="Celular de prueba, ej. 71572803" value="71572803" required>
            <button class="btn btn-outline-primary text-nowrap"><i class="fab fa-whatsapp"></i> Enviar prueba</button></form>
        <small class="text-muted d-block mt-2">Con el número de prueba de Meta, el celular destino debe estar agregado como destinatario (máximo 5) y haberle escrito antes al número, o usar la plantilla <em>hello_world</em>.</small>
    </section></div>
    <div class="col-md-6"><section class="card card-custom panel h-100"><h3><i class="fas fa-vial"></i>Probar asistente IA</h3>
        <form method="POST" action="<?= e(url('integracion_probar_ia')) ?>"><?= csrfCampo() ?><button class="btn btn-outline-primary"><i class="fas fa-robot"></i> Ejecutar análisis de prueba</button></form>
        <small class="text-muted d-block mt-2">Analiza un caso de ejemplo (vómitos y diarrea con sangre) e indica si respondió Gemini o la base local.</small>
    </section></div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
