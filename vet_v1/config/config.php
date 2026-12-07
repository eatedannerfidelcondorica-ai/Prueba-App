<?php
// =============================================
// DataMaster 3.0 — Configuración general
// =============================================

// URL base detectada automáticamente (funciona en XAMPP: http://localhost/vet_v1/)
if (!defined('BASE_URL')) {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/vet_v1/index.php'));
    $dir = rtrim($dir, '/') . '/';
    define('BASE_URL', ($esHttps ? 'https' : 'http') . '://' . $host . $dir);
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'clinica_veterinaria');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NOMBRE', 'DataMaster 3.0');
define('CLINICA_NOMBRE', 'Clínica Veterinaria "Mundo Animal"');
define('ADMIN_PROTECTED_USER_ID', 1);
define('IVA_PORCENTAJE', 0.13);          // IVA Bolivia 13 %
define('MAX_INTENTOS_LOGIN', 5);          // RNF de seguridad: bloqueo temporal
define('MINUTOS_BLOQUEO', 5);
define('HORA_APERTURA', '08:00');         // RN06: horario de atención
define('HORA_CIERRE', '19:00');

// =============================================
// Control de acceso por rol (RF03, RN13)
// módulo => roles autorizados (Administrador accede a todo)
// =============================================
define('PERMISOS_MODULOS', [
    'dashboard'          => ['*'],
    'propietarios'       => ['Recepcionista', 'Veterinario', 'Asistente'],
    'mascotas'           => ['Recepcionista', 'Veterinario', 'Asistente', 'Peluquero', 'Laboratorista'],
    'veterinarios'       => ['Recepcionista'],
    'citas'              => ['Recepcionista', 'Veterinario', 'Asistente'],
    'consultas'          => ['Veterinario', 'Laboratorista'],
    'historial'          => ['Recepcionista', 'Veterinario', 'Asistente', 'Laboratorista'],
    'vacunas'            => ['Veterinario', 'Asistente'],
    'desparasitaciones'  => ['Veterinario', 'Asistente'],
    'cirugias'           => ['Veterinario'],
    'hospitalizaciones'  => ['Veterinario', 'Asistente'],
    'esteticas'          => ['Peluquero', 'Asistente', 'Recepcionista'],
    'inventario'         => ['Peluquero', 'Asistente', 'Veterinario'],
    'servicios'          => ['Recepcionista'],
    'facturas'           => ['Recepcionista'],
    'pagos'              => ['Recepcionista'],
    'reportes'           => ['Veterinario', 'Laboratorista'],
    'calendario'         => ['Recepcionista', 'Veterinario', 'Asistente'],
    'ia'                 => ['Veterinario', 'Laboratorista', 'Asistente'],
    'whatsapp'           => ['Recepcionista'],
    'asistente'          => ['*'],
    'notificaciones'     => ['Recepcionista', 'Veterinario', 'Asistente'],
    'carnet'             => ['Recepcionista', 'Veterinario', 'Asistente'],
    'integraciones'      => [],
    'usuarios'           => [],
    'roles'              => [],
]);

// Menú lateral agrupado (se filtra según PERMISOS_MODULOS)
define('MENU_SISTEMA', [
    'Principal' => [
        ['dashboard', 'Resumen', 'fas fa-chart-line', 'dashboard'],
        ['asistente', 'Asistente virtual', 'fas fa-robot', 'asistente'],
    ],
    'Registro' => [
        ['propietarios', 'Propietarios', 'fas fa-users', 'propietario'],
        ['mascotas', 'Mascotas', 'fas fa-paw', 'mascota'],
        ['veterinarios', 'Veterinarios', 'fas fa-user-md', 'veterinario'],
    ],
    'Agenda' => [
        ['citas', 'Citas', 'fas fa-calendar-check', 'cita'],
        ['calendario', 'Calendario', 'fas fa-calendar-alt', 'calendario'],
    ],
    'Atención clínica' => [
        ['consultas', 'Consultas', 'fas fa-stethoscope', 'consulta'],
        ['historial', 'Historial clínico', 'fas fa-file-medical-alt', 'historial'],
        ['vacunas', 'Vacunas', 'fas fa-syringe', 'vacuna'],
        ['desparasitaciones', 'Desparasitaciones', 'fas fa-shield-alt', 'desparasitacion'],
        ['ia', 'Diagnóstico con IA', 'fas fa-brain', 'ia'],
    ],
    'Procedimientos' => [
        ['cirugias', 'Cirugías', 'fas fa-procedures', 'cirugia'],
        ['hospitalizaciones', 'Hospitalización', 'fas fa-hospital', 'hospitalizacion'],
        ['esteticas', 'Estética', 'fas fa-cut', 'estetica'],
    ],
    'Comercial' => [
        ['inventario', 'Inventario', 'fas fa-boxes', 'inventario'],
        ['servicios', 'Servicios y precios', 'fas fa-concierge-bell', 'servicio'],
        ['facturas', 'Facturación', 'fas fa-file-invoice-dollar', 'factura'],
        ['pagos', 'Pagos', 'fas fa-cash-register', 'pago'],
    ],
    'Comunicación' => [
        ['whatsapp', 'Avisos WhatsApp', 'fab fa-whatsapp', 'whatsapp'],
    ],
    'Gestión' => [
        ['reportes', 'Reportes', 'fas fa-chart-pie', 'reporte'],
        ['usuarios', 'Usuarios', 'fas fa-users-cog', 'usuario'],
        ['roles', 'Roles y permisos', 'fas fa-user-tag', 'roles'],
        ['integraciones', 'Integraciones', 'fas fa-plug', 'integracion'],
    ],
]);

date_default_timezone_set('America/La_Paz');
