-- Actualización final de WhatsApp (bot propio por QR, Twilio y CallMeBot).
-- Solo es necesaria si la base se creó con una versión anterior del script principal.
USE clinica_veterinaria;
CREATE TABLE IF NOT EXISTS whatsapp_opciones_texto (
    telefono VARCHAR(20) PRIMARY KEY,
    opciones TEXT NOT NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
('wa_proveedor', 'meta', 'meta = WhatsApp Cloud API; bot = bot propio por QR; twilio = Twilio; callmebot = CallMeBot'),
('tw_account_sid', '', 'Account SID de Twilio'),
('tw_auth_token', '', 'Auth Token de Twilio'),
('cmb_apikey', '', 'Apikey de CallMeBot (WhatsApp gratuito de uso personal)'),
('bot_url', '', 'URL del bot propio de WhatsApp vinculado por QR (carpeta wa-bot)'),
('bot_secret', '', 'Clave compartida entre el sistema y el bot de WhatsApp'),
('tw_numero', 'whatsapp:+14155238886', 'Número de WhatsApp de Twilio (Sandbox: whatsapp:+14155238886)');
