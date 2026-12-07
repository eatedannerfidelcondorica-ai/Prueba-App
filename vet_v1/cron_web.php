<?php
/**
 * Recordatorios automáticos de WhatsApp desde un servidor web (tarea programada de Vercel).
 * Vercel llama a esta dirección una vez al día y envía la cabecera
 * "Authorization: Bearer <CRON_SECRET>" cuando la variable CRON_SECRET está configurada.
 */
$secreto = getenv('CRON_SECRET');
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$agente = $_SERVER['HTTP_USER_AGENT'] ?? '';
$permitido = $secreto ? hash_equals('Bearer ' . $secreto, $auth) : (stripos($agente, 'vercel-cron') !== false);
if (!$permitido) { http_response_code(401); exit('No autorizado'); }
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/modelos/WhatsApp.php';
$r = (new WhatsApp())->procesarRecordatorios(100);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['fecha' => date('Y-m-d H:i:s'), 'citas' => $r['citas'], 'vacunas' => $r['vacunas'], 'errores' => $r['errores']]);
