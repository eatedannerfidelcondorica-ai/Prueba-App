<?php
/**
 * Envía los recordatorios automáticos de WhatsApp:
 *  - Citas de MAÑANA (1 día antes) con nombre de la mascota, fecha, hora y veterinario.
 *  - Vacunas cuya próxima dosis es en 3 días.
 *
 * Programar en Windows (Programador de tareas), cada hora:
 *   Programa:   C:\xampp\php\php.exe
 *   Argumentos: C:\xampp\htdocs\vet_v1\cron\recordatorios.php
 * El sistema además lo ejecuta solo (cada 10 minutos) mientras alguien lo está usando.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo desde la línea de comandos'); }
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/vet_v1/index.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/WhatsApp.php';
$r = (new WhatsApp())->procesarRecordatorios(100);
echo date('Y-m-d H:i:s') . " | Recordatorios de citas: {$r['citas']} | Vacunas: {$r['vacunas']} | Errores: {$r['errores']}\n";
