# DataMaster 3.0 (vet_v1 ACTUALIZADO) — Sistema de Gestión para la Clínica Veterinaria "Mundo Animal"

Proyecto Integrador · Ingeniería de Software II · UNIFRANZ El Alto 2026
Arquitectura **MVC** en PHP 8 + MySQL/MariaDB + Bootstrap 5 (librerías incluidas localmente: funciona sin internet).

## Instalación (XAMPP)
1. **Borrar** la carpeta anterior `C:\xampp\htdocs\vet_v1` (si existe) y descomprimir el ZIP en `C:\xampp\htdocs\`.
   Debe quedar `C:\xampp\htdocs\vet_v1\index.php` (no `vet_v1\vet_v1`).
2. Iniciar **Apache** y **MySQL** en el panel de XAMPP.
3. Abrir **http://localhost/vet_v1/instalar.php** → botón **Instalar base de datos ahora**
   (crea la base `clinica_veterinaria` con 30 tablas, vistas, procedimientos, triggers y datos de prueba).
   *También se puede importar `db/clinica_veterinaria.sql` desde phpMyAdmin; el resultado es idéntico.*
4. Abrir **http://localhost/vet_v1/verificar.php**: debe decir **✅ Todo listo** (revisa archivos, extensiones de PHP y tablas).
5. Entrar a **http://localhost/vet_v1** con `admin` / `admin123`.
6. (Opcional) WhatsApp real y Google Gemini: ver **GUIA_WHATSAPP_IA.md**.

## Usuarios de prueba
| Usuario | Contraseña | Rol |
|---|---|---|
| admin | admin123 | Administrador (acceso total) |
| recepcion1 | recep123 | Recepcionista |
| peluquero1 | pelo123 | Peluquero / estilista |
| lab1 | lab123 | Laboratorista |
| dannercondori, jhamylaguilar, ramiromamani, alejandrolimachi, limberttudela | 123456 | Administrador |

Las contraseñas se convierten automáticamente a hash seguro (`password_hash`) en el primer inicio de sesión.

## Estructura MVC
```
index.php              Front controller / enrutador (rutas, sesión, roles, CSRF)
config/                config.php (BD, permisos por rol, menú) · database.php (PDO Singleton) · helpers.php
controladores/         Cita, Consulta, Clinico, Comercial, Gestion, Integracion (+ Controlador base)
modelos/               Modelo base + Usuario, Propietario, Mascotas, Veterinario, Cita, Consulta,
                       Historial, Procedimiento, Estetica, Inventario, Factura, Reporte, Catalogo,
                       WhatsApp, AsistenteSistema (chatbot), AsistenteIA, Adjunto, Carnet, Configuracion
whatsapp_webhook.php   (Opcional) Recibe las respuestas de los dueños a los avisos de WhatsApp
cron/recordatorios.php Envío de recordatorios desde el Programador de tareas de Windows
lib/                   FPDF (carnet PDF) y phpqrcode (código QR)
uploads/               Fotos, radiografías y archivos (protegido: solo se ven con sesión)
vistas/inc/            header, sidebar, footer, layout
vistas/modulos/        una carpeta por módulo (index = listado, form = registro, ver = detalle)
vistas/plugins/        Bootstrap 5.3, Font Awesome 5, Chart.js, FullCalendar 6 (locales)
db/                    clinica_veterinaria.sql (completo v6) · actualizacion_v6_whatsapp_ia.sql
```

## Módulos (25)
Usuarios · Roles y permisos · Propietarios · Mascotas · Veterinarios · Citas · Calendario ·
Consultas · Diagnósticos · Tratamientos · Historial clínico (con fotos y archivos) · Vacunas ·
Carnet digital con QR · Desparasitaciones · Cirugías · Hospitalización · Estética · Inventario ·
Servicios y precios · Facturación · Pagos · Reportes · Asistente virtual (chatbot) · Diagnóstico con IA ·
Avisos por WhatsApp · Integraciones.

## Novedades v6 (WhatsApp + IA)
- **WhatsApp automático al propietario**: confirmación al reservar la cita, recordatorio **1 día antes**,
  aviso de reprogramación y de cancelación, y recordatorio de vacunas 3 días antes (mascota, fecha, hora,
  veterinario, motivo, dirección y teléfono). Centro de mensajes con estados Enviado / Simulado / Error y reintento.
- **Asistente virtual (chatbot interno)**: botón 🤖 en todas las pantallas. El personal pregunta en lenguaje
  natural ("citas de hoy", "urgencias", "vacunas pendientes", "stock bajo", "buscar Luna", "resumen del día")
  y responde con datos reales de la base de datos, según los permisos de su rol. Si se describen síntomas o se
  envía una foto, hace el análisis con IA y ofrece agendar la cita con el triaje sugerido.
- **Asistente IA de diagnóstico** (Google Gemini o base local de 19 cuadros): posibles diagnósticos con
  probabilidad, análisis de foto, exámenes, si requiere cirugía, tratamiento e inyectables orientativos.
  El resultado se puede pasar a la consulta como diagnóstico presuntivo o agendar la cita con su triaje.
- **El propietario responde desde WhatsApp**: el recordatorio llega con los botones **Confirmo / Cancelar /
  Reprogramar**. Al reprogramar, el sistema le muestra los horarios libres reales del veterinario (sin cruces,
  dentro del horario de atención), verifica de nuevo al elegir, mueve la cita y le envía los nuevos datos.
  Recepción ve todo al instante en la **campanita 🔔 Notificaciones**. Datos de prueba: Danner (71572803) y su perro Dexter.
- **N° de expediente único** por mascota (MA-00001…), se genera solo; sirve para abrir el historial al instante.
- **Triaje de urgencias** (Rojo / Amarillo / Verde): las citas urgentes salen primero y hay alerta en el panel.
- **Calendario visual**: mes, 7 días, día y agenda; arrastrar una cita la reprograma validando cruces y avisa por WhatsApp.
- **Fotos y archivos clínicos** por mascota (foto de perfil, rayos X, ecografías, análisis en PDF).
- **Carnet digital de vacunas en PDF con QR** que abre una página pública de verificación.

## Guion rápido de demostración
1. Inicio → Login (probar contraseña errónea) → Dashboard con recordatorios y alertas.
2. Propietarios → Nuevo → Agregar mascota desde la ficha.
3. Citas → Agendar (probar cruce de horario: veterinario Carmen López, mañana 09:15) → Confirmar → Atender.
4. Consulta → Diagnóstico → Tratamiento derivado → Historial clínico.
5. Estética con consumo de materiales → Inventario (stock bajo, kardex).
6. Facturar (servicios + producto, pago parcial) → Registrar pago → Reportes.
7. Cerrar sesión → entrar como `peluquero1` para mostrar el menú filtrado por rol.
8. Agendar una cita → Avisos WhatsApp → ver la confirmación → en Citas, botón verde "Enviar recordatorio por WhatsApp".
   Con WhatsApp real: el dueño toca Reprogramar, elige horario y aparece la notificación en la campanita 🔔.
9. Botón 🤖 (asistente virtual) → "citas de mañana" → "buscar Luna" → describir síntomas o enviar una foto.
10. Consulta → Asistente IA → "Usar como diagnóstico presuntivo". Calendario → arrastrar una cita.
11. Historial → subir foto → Carnet de vacunas (QR) → escanear el QR con el celular.

## Verificación
Probado con 41 pruebas funcionales, 54 pruebas en navegador real (todos los formularios y menús de cada rol) y 40 pruebas de la v6 (WhatsApp con respuestas del propietario, asistente virtual, IA, triaje, calendario, adjuntos y carnet): 100 % aprobadas. Ver carpeta `tests/`.

## Si aparece un aviso “El formulario expiró”
Significa que la sesión se reinició (por ejemplo, se reinició XAMPP o se abrió el formulario en otra pestaña antes de iniciar sesión). La pantalla se recarga sola: vuelva a enviar el formulario.
