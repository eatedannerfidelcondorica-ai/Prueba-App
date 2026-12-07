# Bot de WhatsApp de DataMaster 3.0 (vinculado por QR)

Pequeño servicio en Node.js (librería Baileys) que conecta el sistema con un número de WhatsApp,
igual que WhatsApp Web. Envía los avisos del sistema y devuelve al webhook las respuestas de los propietarios.

## Instalar y ejecutar
1. Instalar Node.js 22 o superior.
2. En esta carpeta: `npm install` (descarga las librerías de package-lock.json).
3. Iniciar el bot:
   - Windows (PowerShell):
     `$env:BOT_SECRET="claveLarga"; $env:WEBHOOK_URL="https://SU-DOMINIO/whatsapp_webhook.php"; node index.js`
   - Linux / Mac:
     `BOT_SECRET=claveLarga WEBHOOK_URL=https://SU-DOMINIO/whatsapp_webhook.php node index.js`
4. Abrir `http://localhost:3000/?k=claveLarga` y escanear el QR desde WhatsApp → Dispositivos vinculados.
5. En el sistema: Integraciones → Proveedor "Bot propio vinculado por QR", URL del bot, la misma clave y modo Real.

## Rutas
- `GET  /?k=CLAVE`   estado de la conexión y QR para vincular
- `POST /send`       envía un texto (`Authorization: Bearer CLAVE`, cuerpo JSON `{"to":"59171572803","text":"..."}`)
- `GET  /salud`      estado público (conectado / esperando_qr)

La sesión se guarda en la carpeta `auth/` (no se comparte). Para desvincular, cierre la sesión desde el celular.
Solo se atienden los chats de propietarios registrados en el sistema.
