// Bot de WhatsApp de DataMaster 3.0 (Clínica Veterinaria "Mundo Animal").
// Se vincula a un número de WhatsApp escaneando un QR (WhatsApp > Dispositivos vinculados)
// y hace de puente con el sistema PHP: envía los avisos y reenvía las respuestas al webhook.
import http from 'node:http';
import { rmSync } from 'node:fs';
import makeWASocket, { useMultiFileAuthState, DisconnectReason, fetchLatestBaileysVersion, Browsers } from '@whiskeysockets/baileys';
import QRCode from 'qrcode';
import pino from 'pino';

const PORT = Number(process.env.PORT || 3000);
const SECRET = process.env.BOT_SECRET || '';
const WEBHOOK = process.env.WEBHOOK_URL || '';
const AUTH_DIR = process.env.AUTH_DIR || './auth';
const log = pino({ level: 'warn' });

let sock = null;
let qrActual = null;
let estado = 'iniciando';
let numero = null;
const recientes = new Set();
const enviadosPorBot = new Set(); // ids de lo que manda el bot, para no responderse a sí mismo

async function conectar() {
  const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
  let version;
  try { ({ version } = await fetchLatestBaileysVersion()); } catch { /* usa la versión incluida */ }
  sock = makeWASocket({ auth: state, logger: log, browser: Browsers.ubuntu('DataMaster Veterinaria'), markOnlineOnConnect: false, ...(version ? { version } : {}) });
  sock.ev.on('creds.update', saveCreds);
  sock.ev.on('connection.update', (u) => {
    if (u.qr) { qrActual = u.qr; estado = 'esperando_qr'; }
    if (u.connection === 'open') {
      qrActual = null; estado = 'conectado';
      numero = (sock.user?.id || '').split(':')[0].split('@')[0];
      console.log('WhatsApp conectado como +' + numero);
    }
    if (u.connection === 'close') {
      const code = u.lastDisconnect?.error?.output?.statusCode;
      estado = 'desconectado';
      if (code === DisconnectReason.loggedOut) {
        console.log('Sesión cerrada desde el celular: se pedirá un QR nuevo.');
        try { rmSync(AUTH_DIR, { recursive: true, force: true }); } catch {}
      }
      setTimeout(() => conectar().catch(e => console.error(e)), 3000);
    }
  });
  sock.ev.on('messages.upsert', async ({ messages, type }) => {
    if (type !== 'notify' && type !== 'append') return;
    for (const m of messages) {
      try {
        if (!m.message || enviadosPorBot.has(m.key.id)) continue;
        let jid = m.key.remoteJid || '';
        if (jid.endsWith('@g.us') || jid === 'status@broadcast' || jid.endsWith('@newsletter')) continue;
        if (jid.endsWith('@lid')) jid = m.key.remoteJidAlt || m.key.senderPn || jid;
        const tel = jid.split('@')[0].split(':')[0];
        // Los mensajes propios solo se procesan en el chat "Tú" (mensajes a uno mismo), útil para probar con un solo celular
        if (m.key.fromMe && tel !== numero) continue;
        if (type === 'append' && !m.key.fromMe) continue;
        if (Number(m.messageTimestamp || 0) < Date.now() / 1000 - 120) continue; // ignora historial antiguo
        if (!/^\d{8,15}$/.test(tel)) continue;
        const msg = m.message.ephemeralMessage?.message || m.message;
        const texto = msg.conversation || msg.extendedTextMessage?.text
          || msg.buttonsResponseMessage?.selectedDisplayText || msg.listResponseMessage?.title || '';
        if (!texto.trim() || recientes.has(m.key.id)) continue;
        recientes.add(m.key.id); if (recientes.size > 500) recientes.clear();
        await reenviar(tel, texto, m.key.id);
      } catch (e) { console.error('Error procesando mensaje', e.message); }
    }
  });
}

async function reenviar(tel, texto, id) {
  if (!WEBHOOK) return;
  const cuerpo = new URLSearchParams({ From: 'whatsapp:+' + tel, Body: texto, MessageSid: 'bot-' + id });
  const r = await fetch(WEBHOOK, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Bot-Key': SECRET }, body: cuerpo });
  if (!r.ok) console.error('Webhook respondió HTTP ' + r.status);
}

function autorizado(req, url) {
  if (!SECRET) return false;
  return (req.headers.authorization || '') === 'Bearer ' + SECRET || url.searchParams.get('k') === SECRET;
}

function leerJson(req) {
  return new Promise((ok, mal) => {
    let d = '';
    req.on('data', c => { d += c; if (d.length > 20000) req.destroy(); });
    req.on('end', () => { try { ok(JSON.parse(d || '{}')); } catch (e) { mal(e); } });
  });
}

function enviarJson(res, code, obj) {
  res.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(JSON.stringify(obj));
}

http.createServer(async (req, res) => {
  const url = new URL(req.url, 'http://x');
  try {
    if (url.pathname === '/salud') return enviarJson(res, 200, { estado, numero });
    if (!autorizado(req, url)) { res.writeHead(401, { 'Content-Type': 'text/plain; charset=utf-8' }); return res.end('No autorizado'); }

    if (req.method === 'GET' && url.pathname === '/') {
      let cuerpo;
      if (estado === 'conectado') cuerpo = `<h2>✅ WhatsApp conectado</h2><p>Número vinculado: <b>+${numero}</b></p><p>El sistema ya puede enviar avisos y recibir respuestas.</p>`;
      else if (qrActual) cuerpo = `<h2>Vincule el WhatsApp de la clínica</h2><ol><li>En el celular abra WhatsApp → ⋮ → <b>Dispositivos vinculados</b> → <b>Vincular un dispositivo</b>.</li><li>Escanee este código:</li></ol><img alt="QR" src="${await QRCode.toDataURL(qrActual, { width: 320, margin: 1 })}"><p><small>El código cambia cada ~20 s; la página se actualiza sola.</small></p>`;
      else cuerpo = `<h2>Conectando…</h2><p>Estado: ${estado}</p>`;
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
      return res.end(`<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="refresh" content="${estado === 'conectado' ? 30 : 6}"><title>Bot WhatsApp · Mundo Animal</title><style>body{font-family:system-ui,Arial;max-width:520px;margin:40px auto;padding:0 16px;color:#1f2d3d}img{border:1px solid #ddd;border-radius:8px}</style></head><body><p>DataMaster 3.0 · Clínica Veterinaria "Mundo Animal"</p>${cuerpo}</body></html>`);
    }

    if (req.method === 'POST' && url.pathname === '/send') {
      if (estado !== 'conectado') return enviarJson(res, 503, { ok: false, error: 'El bot de WhatsApp no está vinculado (escanee el QR).' });
      const { to, text } = await leerJson(req);
      const tel = String(to || '').replace(/\D/g, '');
      if (!/^\d{8,15}$/.test(tel) || !text) return enviarJson(res, 400, { ok: false, error: 'Número o texto inválido.' });
      const [existe] = await sock.onWhatsApp(tel);
      if (!existe?.exists) return enviarJson(res, 404, { ok: false, error: 'El número +' + tel + ' no tiene WhatsApp.' });
      const r = await sock.sendMessage(existe.jid, { text: String(text).slice(0, 4000) });
      if (r?.key?.id) { enviadosPorBot.add(r.key.id); if (enviadosPorBot.size > 1000) enviadosPorBot.clear(); }
      return enviarJson(res, 200, { ok: true, id: r?.key?.id || null });
    }
    res.writeHead(404); res.end();
  } catch (e) {
    console.error(e);
    enviarJson(res, 500, { ok: false, error: e.message });
  }
}).listen(PORT, '0.0.0.0', () => console.log('Bot escuchando en el puerto ' + PORT));

conectar().catch(e => { console.error(e); process.exit(1); });
