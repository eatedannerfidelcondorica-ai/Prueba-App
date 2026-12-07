USE clinica_veterinaria;
CREATE TABLE IF NOT EXISTS whatsapp_opciones_texto (
    telefono VARCHAR(20) PRIMARY KEY,
    opciones TEXT NOT NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
('wa_proveedor', 'meta', 'meta = WhatsApp Cloud API; twilio = Twilio WhatsApp'),
('tw_account_sid', '', 'Account SID de Twilio'),
('tw_auth_token', '', 'Auth Token de Twilio'),
('tw_numero', 'whatsapp:+14155238886', 'Número de WhatsApp de Twilio (Sandbox: whatsapp:+14155238886)');
