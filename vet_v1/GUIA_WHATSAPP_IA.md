# Guía de configuración: avisos por WhatsApp (Cloud API) + IA

El sistema funciona **sin configurar nada**:
- WhatsApp trabaja en **modo simulación**: los mensajes se generan igual y se ven en *Comunicación → Avisos WhatsApp*, pero no salen al celular.
- El asistente virtual funciona siempre; para síntomas usa la **base de conocimiento local** (19 cuadros clínicos frecuentes de perros y gatos).

Para que los mensajes lleguen de verdad al celular del dueño y la IA analice fotos, siga estos pasos.
Todo se guarda desde **Gestión → Integraciones** (solo el Administrador lo ve).

---

## Requisito previo en XAMPP
Abrir `C:\xampp\php\php.ini`, buscar `;extension=curl` y quitar el punto y coma → `extension=curl`.
Hacer lo mismo con `extension=gd` y `extension=fileinfo`. Reiniciar Apache.
En *Integraciones* debe aparecer **cURL OK · GD OK**.

---

## 0. Opción rápida y gratis: bot propio vinculado por QR (la que usamos en la defensa)

Meta no nos dejó registrar el número de prueba y Twilio no da cuentas de prueba en Bolivia, por eso el proyecto incluye un bot propio en la carpeta `wa-bot/` (Node.js 22 + Baileys). Se vincula igual que WhatsApp Web.

1. Instalar Node.js 22 o superior. En la carpeta `wa-bot` ejecutar `npm install`.
2. Iniciar el bot con estas variables:
   - `BOT_SECRET`: una clave larga inventada por ustedes.
   - `WEBHOOK_URL`: la dirección pública de `whatsapp_webhook.php`.
   - `PORT`: el puerto, por defecto 3000.

   Ejemplo: `BOT_SECRET=miClaveLarga WEBHOOK_URL=https://.../whatsapp_webhook.php node index.js`
3. En el sistema, ir a **Integraciones** y completar:
   - Proveedor: **Bot propio vinculado por QR**.
   - URL del bot (por ejemplo `http://localhost:3000`) y la misma clave.
   - Modo: **Real**.
   - Clic en **Guardar**.
4. Clic en **Vincular WhatsApp (ver QR / estado)**. En el celular de la clínica abrir WhatsApp → ⋮ → **Dispositivos vinculados** → **Vincular un dispositivo** y escanear el código.
5. Cuando la página diga "WhatsApp conectado", los avisos salen de verdad. El propietario responde con el número de la opción y el chatbot le contesta.

**Mensajes que entiende el chatbot:** *hola*, *cita*, *1 / 2 / 3* (confirmar, cancelar, reprogramar), *horario*, *dirección* y síntomas de la mascota. Por ejemplo, ante *mi perro vomita y no come* responde con una orientación y el nivel de urgencia.

**Notas:**
- Solo se atienden los chats de propietarios registrados; los demás contactos del número no reciben respuestas automáticas.
- Para probar con un solo celular, escriba en el chat **"Tú"** (mensajes a uno mismo).
- Es una solución para demostración: WhatsApp no la reconoce como canal oficial. Para el uso diario se recomienda la Cloud API de Meta (punto 1).

**Versión publicada:** https://datamaster-veterinaria.vercel.app (usuario `admin`, contraseña `admin123`).

## 1. WhatsApp Cloud API (Meta) — gratis para pruebas

1. Entrar a **https://developers.facebook.com** con una cuenta de Facebook → *Mis apps* → **Crear app**.
2. Caso de uso: **Conectarte con clientes a través de WhatsApp** (tipo *Negocios*). Ponerle nombre, p. ej. `DataMaster Vet`.
3. En el menú de la app: **WhatsApp → Configuración de la API** (*API Setup*). Ahí aparecen:
   - **Token de acceso temporal** (dura 24 horas) → copiarlo.
   - **Identificador del número de teléfono** (*Phone number ID*) → copiarlo.
   - Un **número de prueba** de Meta, que es el que enviará los mensajes.
4. En **Para** (*To*) → *Administrar lista de números* → agregar el celular de prueba **`+591 71572803`** (Danner, dueño de Dexter)
   y confirmar el código que llega por WhatsApp. Con el número de prueba se pueden agregar **hasta 5 celulares**.
5. En DataMaster → **Integraciones**:
   - Modo de envío: **Real**
   - Phone number ID: el copiado
   - Token de acceso: el copiado
   - Versión API: la que muestra Meta en los ejemplos (ej. `v23.0`)
   - Prefijo país: `591` (Bolivia). Los celulares de 8 dígitos se completan solos.
   - **Guardar** → **Probar WhatsApp** con su número.

> **Importante (regla de Meta):** un negocio solo puede enviar texto libre a alguien que le escribió en las
> últimas 24 horas. Para la demostración, desde el celular de prueba envíe primero "hola" al número de Meta.
> Para producción se usan **plantillas** (punto 3).

### Token permanente (para que no venza cada 24 h)
*business.facebook.com → Configuración del negocio → Usuarios del sistema → Agregar* (rol administrador) →
**Generar token** para la app, con permisos `whatsapp_business_messaging` y `whatsapp_business_management`.
Pegarlo en Integraciones en lugar del temporal.

---

## 2. Webhook: para que funcionen los botones (Confirmo / Cancelar / Reprogramar)

Cuando el dueño toca un botón en WhatsApp, Meta se lo avisa al sistema por el **webhook**. El sistema entonces
confirma o cancela la cita, o le muestra los **horarios libres reales** del veterinario para reprogramar,
vuelve a verificar que el horario siga libre, mueve la cita y avisa a recepción con la **campanita 🔔**.

Meta necesita una dirección **HTTPS pública**; en XAMPP se usa **ngrok**:

1. Descargar ngrok (https://ngrok.com), crear cuenta gratis y ejecutar: `ngrok http 80`
2. En Meta → **WhatsApp → Configuración → Webhook → Editar**:
   - URL: `https://xxxx.ngrok-free.app/vet_v1/whatsapp_webhook.php`
   - Token de verificación: el de Integraciones (por defecto `datamaster_vet_2026`)
   - **Verificar y guardar** → en *Campos del webhook* suscribirse a **messages**.
3. La PC debe quedar encendida con XAMPP (Apache y MySQL) y ngrok abiertos.

> Si se cierra ngrok, al volver a abrirlo la URL cambia (en la cuenta gratis): hay que actualizarla en Meta.

---

## Prueba con tu celular (Danner · 71572803 · Dexter)

La base de datos ya trae al propietario **Danner Fidel Condori Candia** (celular **71572803**) y su perro **Dexter**
(expediente MA-00011) con una **cita para mañana a las 10:30** y una vacuna antirrábica que vence en 3 días.

1. Configure los puntos 1 y 2 (token, Phone number ID, modo **Real**, webhook con ngrok) y agregue 71572803 como destinatario de prueba.
2. Desde el celular 71572803 escriba **hola** al número de prueba de Meta (esto abre la ventana de 24 h).
   El sistema responde con los datos de la próxima cita de Dexter y los botones **✅ Confirmo · ❌ Cancelar · 🔄 Reprogramar**.
3. Toque **Reprogramar** → **Ver horarios** → elija un horario. La cita se mueve sola, le llega la confirmación
   con los nuevos datos y en el sistema aparece la notificación en la campanita 🔔 (y en el calendario).
4. También puede probar desde el sistema: *Citas* → botón verde de WhatsApp en la cita de Dexter
   (**Enviar recordatorio por WhatsApp**) → le llega el recordatorio con los tres botones.

Si el dueño no toca los botones también puede escribir: *confirmo*, *cancelar*, *reprogramar* o el número del horario.

---

## 3. Plantillas con botones (avisos fuera de la ventana de 24 h)

Meta solo deja enviar mensajes con botones libres a quien escribió en las últimas 24 horas. Para que el recordatorio
del día anterior le llegue a **cualquier** dueño, se crean plantillas aprobadas con **botones de respuesta rápida**.

En **WhatsApp Manager → Plantillas de mensajes → Crear plantilla**, categoría **Utilidad**, idioma **Español**:

**`recordatorio_cita`**
```
Hola {{1}}, le recordamos que mañana {{2}} tiene su cita en Clínica Veterinaria Mundo Animal el {{3}} a las {{4}} con {{5}}. ¿Podrá asistir?
```
Botones (respuesta rápida, **en este orden**): `Confirmo` · `Cancelar` · `Reprogramar`

**`cita_confirmada`**
```
Hola {{1}}, la cita de {{2}} en Clínica Veterinaria Mundo Animal quedó reservada para el {{3}} a las {{4}} con {{5}}.
```
Botones (**en este orden**): `Reprogramar` · `Cancelar`

Variables que envía el sistema: {{1}} dueño · {{2}} mascota · {{3}} fecha · {{4}} hora · {{5}} veterinario.
Cuando Meta las apruebe, activar **Usar plantillas aprobadas** en Integraciones. Los botones funcionan igual.

---

## 4. Recordatorios automáticos (1 día antes)

- El sistema revisa **cada 10 minutos mientras alguien lo está usando** y envía los recordatorios de las citas
  de mañana (y de vacunas cuya próxima dosis es en 3 días). Nunca envía dos veces el mismo aviso.
- También hay un botón **Enviar recordatorios ahora** en *Comunicación → WhatsApp*.
- Para que se envíen aunque nadie abra el sistema: **Programador de tareas de Windows → Crear tarea básica** →
  Diariamente, repetir cada 1 hora → Acción *Iniciar un programa*:
  - Programa: `C:\xampp\php\php.exe`
  - Argumentos: `C:\xampp\htdocs\vet_v1\cron\recordatorios.php`

---

## 5. Asistente IA con Google Gemini

1. Entrar a **https://aistudio.google.com** con una cuenta de Google → **Get API key → Crear clave de API**.
2. Pegar la clave en **Integraciones → API key** y guardar. Modelo: `gemini-2.5-flash`
   (si Google lo retira, poner el que aparezca en AI Studio).
3. **Probar asistente IA**: debe decir *fuente "Gemini"*.

Con Gemini el asistente también **analiza fotos** (lesiones de piel, ojos, heridas, radiografías).
Si no hay internet o la clave falla, el sistema usa automáticamente la base local y lo indica en pantalla.

La IA se usa en **Diagnóstico con IA** y en el **Asistente virtual** (al describir síntomas o enviar una foto).
Solo la usan los roles clínicos (veterinario, laboratorista, asistente y administrador).

---

## 6. Carnet de vacunas con QR

*Historial clínico → Carnet de vacunas (QR)* genera el PDF. El QR abre una página pública de verificación.
El QR usa la dirección con la que se abrió el sistema: para escanearlo con un celular, abra DataMaster con la IP
de la PC en la red (ej. `http://192.168.1.10/vet_v1`) o con la URL de ngrok antes de generar el carnet.

---

## Errores frecuentes de WhatsApp

| Mensaje | Causa | Solución |
|---|---|---|
| `190` / token inválido | El token temporal venció (24 h) | Generar otro o usar token permanente |
| `131030` | El celular no está en la lista de destinatarios de prueba | Agregarlo en *API Setup → Para* |
| `131047` | Pasaron más de 24 h desde el último mensaje del dueño | Que el dueño escriba "hola" o usar plantillas (punto 3) |
| Los botones no hacen nada | Webhook no configurado o ngrok cerrado | Revisar el punto 2 |
| `132001` | La plantilla no existe o no está aprobada | Revisar nombre e idioma en Integraciones |
| Sin conexión | cURL deshabilitado o sin internet | Habilitar `extension=curl` |
