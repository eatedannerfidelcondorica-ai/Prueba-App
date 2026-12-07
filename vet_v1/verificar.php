<?php
/**
 * Verificación de la instalación de DataMaster 3.0
 * Abrir: http://localhost/vet_v1/verificar.php
 * Revisa que estén todos los archivos, las extensiones de PHP y las 30 tablas de la base de datos.
 */
define('DM_RAIZ', __DIR__);
$ARCHIVOS = ['instalar.php', 'config/config.php', 'config/database.php', 'config/helpers.php', 'controladores/CitaControlador.php', 'controladores/ClinicoControlador.php', 'controladores/ComercialControlador.php', 'controladores/ConsultaControlador.php', 'controladores/Controlador.php', 'controladores/GestionControlador.php', 'controladores/IntegracionControlador.php', 'cron/.htaccess', 'cron/recordatorios.php', 'db/actualizacion_hito4.sql', 'db/actualizacion_v6_whatsapp_ia.sql', 'db/clinica_veterinaria.sql', 'index.php', 'lib/fpdf/fpdf.php', 'lib/fpdf/makefont/makefont.php', 'lib/fpdf/makefont/ttfparser.php', 'lib/phpqrcode/index.php', 'lib/phpqrcode/phpqrcode.php', 'lib/phpqrcode/qrbitstream.php', 'lib/phpqrcode/qrconfig.php', 'lib/phpqrcode/qrconst.php', 'lib/phpqrcode/qrencode.php', 'lib/phpqrcode/qrimage.php', 'lib/phpqrcode/qrinput.php', 'lib/phpqrcode/qrlib.php', 'lib/phpqrcode/qrmask.php', 'lib/phpqrcode/qrrscode.php', 'lib/phpqrcode/qrspec.php', 'lib/phpqrcode/qrsplit.php', 'lib/phpqrcode/qrtools.php', 'lib/phpqrcode/qrvect.php', 'modelos/Adjunto.php', 'modelos/AsistenteIA.php', 'modelos/AsistenteSistema.php', 'modelos/Carnet.php', 'modelos/Catalogo.php', 'modelos/Cita.php', 'modelos/Configuracion.php', 'modelos/Consulta.php', 'modelos/Estetica.php', 'modelos/Factura.php', 'modelos/Historial.php', 'modelos/Inventario.php', 'modelos/Mascotas.php', 'modelos/Modelo.php', 'modelos/NotificacionSistema.php', 'modelos/Procedimiento.php', 'modelos/Propietario.php', 'modelos/Reporte.php', 'modelos/RespuestaWhatsApp.php', 'modelos/Usuario.php', 'modelos/Veterinario.php', 'modelos/WhatsApp.php', 'vistas/dist/css/style.css', 'vistas/dist/js/asistente.js', 'vistas/dist/js/notificaciones.js', 'vistas/inc/asistente_widget.php', 'vistas/inc/footer.php', 'vistas/inc/header.php', 'vistas/inc/layout_fin.php', 'vistas/inc/layout_inicio.php', 'vistas/inc/sidebar.php', 'vistas/modulos/400.php', 'vistas/modulos/403.php', 'vistas/modulos/404.php', 'vistas/modulos/405.php', 'vistas/modulos/500.php', 'vistas/modulos/asistente/index.php', 'vistas/modulos/carnet/publico.php', 'vistas/modulos/cirugias/form.php', 'vistas/modulos/cirugias/index.php', 'vistas/modulos/citas/calendario.php', 'vistas/modulos/citas/form.php', 'vistas/modulos/citas/index.php', 'vistas/modulos/consultas/form.php', 'vistas/modulos/consultas/index.php', 'vistas/modulos/consultas/ver.php', 'vistas/modulos/dashboard.php', 'vistas/modulos/desparasitaciones/form.php', 'vistas/modulos/desparasitaciones/index.php', 'vistas/modulos/error.php', 'vistas/modulos/esteticas/form.php', 'vistas/modulos/esteticas/index.php', 'vistas/modulos/facturas/form.php', 'vistas/modulos/facturas/index.php', 'vistas/modulos/facturas/ver.php', 'vistas/modulos/historial/index.php', 'vistas/modulos/historial/ver.php', 'vistas/modulos/hospitalizaciones/form.php', 'vistas/modulos/hospitalizaciones/index.php', 'vistas/modulos/ia/index.php', 'vistas/modulos/ia/ver.php', 'vistas/modulos/inicio.php', 'vistas/modulos/integraciones/index.php', 'vistas/modulos/inventario/form.php', 'vistas/modulos/inventario/index.php', 'vistas/modulos/inventario/kardex.php', 'vistas/modulos/login.php', 'vistas/modulos/mascotas/crear.php', 'vistas/modulos/mascotas/index.php', 'vistas/modulos/notificaciones/index.php', 'vistas/modulos/pagos/index.php', 'vistas/modulos/propietarios/crear.php', 'vistas/modulos/propietarios/index.php', 'vistas/modulos/propietarios/ver.php', 'vistas/modulos/registro.php', 'vistas/modulos/reportes/index.php', 'vistas/modulos/roles/index.php', 'vistas/modulos/servicios/index.php', 'vistas/modulos/usuarios/crear.php', 'vistas/modulos/usuarios/index.php', 'vistas/modulos/vacunas/form.php', 'vistas/modulos/vacunas/index.php', 'vistas/modulos/veterinarios/crear.php', 'vistas/modulos/veterinarios/index.php', 'vistas/modulos/whatsapp/index.php', 'vistas/plugins/bootstrap/bootstrap.bundle.min.js', 'vistas/plugins/bootstrap/bootstrap.min.css', 'vistas/plugins/chartjs/chart.umd.js', 'vistas/plugins/fontawesome/css/all.css', 'vistas/plugins/fontawesome/css/all.min.css', 'vistas/plugins/fontawesome/css/brands.css', 'vistas/plugins/fontawesome/css/brands.min.css', 'vistas/plugins/fontawesome/css/fontawesome.css', 'vistas/plugins/fontawesome/css/fontawesome.min.css', 'vistas/plugins/fontawesome/css/regular.css', 'vistas/plugins/fontawesome/css/regular.min.css', 'vistas/plugins/fontawesome/css/solid.css', 'vistas/plugins/fontawesome/css/solid.min.css', 'vistas/plugins/fontawesome/css/svg-with-js.css', 'vistas/plugins/fontawesome/css/svg-with-js.min.css', 'vistas/plugins/fontawesome/css/v4-shims.css', 'vistas/plugins/fontawesome/css/v4-shims.min.css', 'vistas/plugins/fullcalendar/es.min.js', 'vistas/plugins/fullcalendar/fullcalendar.min.js', 'whatsapp_webhook.php'];
$TABLAS = ['adjuntos_mascota', 'cirugias', 'citas', 'configuracion', 'consultas', 'desparacitaciones', 'detalle_factura', 'diagnosticos', 'esteticas', 'estetica_materiales', 'facturas', 'historial_clinico', 'hospitalizaciones', 'ia_consultas', 'mascotas', 'movimientos_inventario', 'notificaciones_sistema', 'notificaciones_whatsapp', 'pagos', 'personas', 'productos', 'propietarios', 'roles', 'servicios', 'tratamientos', 'usuarios', 'vacunas', 'veterinarios', 'whatsapp_flujos', 'whatsapp_mensajes'];
$ok = 0; $errores = 0; $filas = [];
function fila(array &$filas, string $grupo, string $item, bool $bien, string $detalle = '') { $filas[] = [$grupo, $item, $bien, $detalle]; }

// 1. PHP y extensiones
fila($filas, 'PHP', 'Versión de PHP ' . PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>='), 'Se necesita PHP 8 o superior (XAMPP 8.x).');
foreach (['pdo_mysql' => 'Obligatoria (base de datos)', 'mbstring' => 'Obligatoria (textos con tildes)', 'fileinfo' => 'Subir fotos y archivos', 'gd' => 'Miniaturas de las fotos', 'curl' => 'WhatsApp real y Google Gemini'] as $ext => $para) {
    fila($filas, 'PHP', 'Extensión ' . $ext, extension_loaded($ext), $para . (extension_loaded($ext) ? '' : ' → en C:\\xampp\\php\\php.ini quitar el ; de extension=' . $ext . ' y reiniciar Apache'));
}

// 2. Archivos del sistema
$faltan = array_values(array_filter($ARCHIVOS, static fn($f) => !is_file(DM_RAIZ . '/' . $f)));
fila($filas, 'Archivos', count($ARCHIVOS) . ' archivos del sistema', !$faltan, $faltan ? 'Faltan ' . count($faltan) . ': ' . implode(', ', array_slice($faltan, 0, 15)) . (count($faltan) > 15 ? '…' : '') . ' → borre la carpeta vet_v1 y vuelva a descomprimir el ZIP completo.' : 'Todos presentes.');
foreach (['uploads', 'uploads/mascotas', 'uploads/ia', 'uploads/whatsapp'] as $d) {
    fila($filas, 'Archivos', 'Carpeta ' . $d . ' con permiso de escritura', is_dir(DM_RAIZ . '/' . $d) && is_writable(DM_RAIZ . '/' . $d), 'Necesaria para guardar fotos.');
}

// 3. Base de datos
$cfg = @file_get_contents(DM_RAIZ . '/config/config.php') ?: '';
$dato = static function ($c) use ($cfg) { return preg_match("/define\\('" . $c . "',\\s*'([^']*)'\\)/", $cfg, $m) ? $m[1] : ''; };
$host = $dato('DB_HOST') ?: 'localhost'; $db = $dato('DB_NAME') ?: 'clinica_veterinaria'; $user = $dato('DB_USER') ?: 'root'; $pass = $dato('DB_PASS');
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    fila($filas, 'Base de datos', 'Conexión a MySQL', true, 'MySQL está encendido.');
    $existe = (bool)$pdo->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = " . $pdo->quote($db))->fetchColumn();
    fila($filas, 'Base de datos', 'Base ' . $db, $existe, $existe ? '' : 'No existe → use el botón «Instalar la base de datos automáticamente» (o importe db/clinica_veterinaria.sql en phpMyAdmin).');
    if ($existe) {
        $hay = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = " . $pdo->quote($db))->fetchAll(PDO::FETCH_COLUMN);
        $hay = array_map('strtolower', $hay);
        $faltanT = array_values(array_filter($TABLAS, static fn($t) => !in_array(strtolower($t), $hay, true)));
        fila($filas, 'Base de datos', count($TABLAS) . ' tablas', !$faltanT, $faltanT ? 'Faltan: ' . implode(', ', $faltanT) . ' → la base es de una versión anterior. Use el botón «Instalar la base de datos automáticamente».' : 'Todas presentes (versión 6.1).');
        if (!$faltanT) {
            $dexter = (int)$pdo->query("SELECT COUNT(*) FROM `$db`.mascotas WHERE nombre = 'Dexter'")->fetchColumn();
            fila($filas, 'Base de datos', 'Datos de prueba (Danner / Dexter)', $dexter > 0, $dexter ? 'Cargados.' : 'No encontrados → importe de nuevo la base.');
        }
    }
} catch (Throwable $e) {
    fila($filas, 'Base de datos', 'Conexión a MySQL', false, 'No se pudo conectar: encienda MySQL en el panel de XAMPP. (' . $e->getMessage() . ')');
}
foreach ($filas as $f) $f[2] ? $ok++ : $errores++;
$obligatorio = array_filter($filas, static fn($f) => !$f[2] && !in_array($f[1], ['Extensión gd', 'Extensión curl'], true));
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verificar instalación · DataMaster 3.0</title>
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f7f8;color:#192b3d;margin:0;padding:24px}
.c{max-width:900px;margin:0 auto;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.06);overflow:hidden}
.h{background:#1f3f48;color:#fff;padding:18px 24px}.h h1{margin:0;font-size:1.3rem}
.r{padding:14px 24px;font-weight:600}.r.bien{background:#e6f4ec;color:#22573c}.r.mal{background:#fde8e8;color:#8a1c1c}
table{width:100%;border-collapse:collapse;font-size:.92rem}td{padding:9px 24px;border-top:1px solid #edf1f2;vertical-align:top}
td.g{color:#718096;width:120px;font-size:.8rem;text-transform:uppercase}.i{font-weight:600}.d{color:#4a5568;font-size:.85rem}
.ok{color:#2f855a}.no{color:#c53030}a.b{display:inline-block;margin:16px 24px;padding:10px 18px;background:#276b78;color:#fff;border-radius:10px;text-decoration:none}
</style></head><body><div class="c">
<div class="h"><h1>🐾 Verificación de la instalación — DataMaster 3.0</h1></div>
<div class="r <?= $obligatorio ? 'mal' : 'bien' ?>"><?= $obligatorio ? '❌ Hay ' . count($obligatorio) . ' problema(s) que impiden que el sistema funcione. Corríjalos y recargue esta página.' : '✅ Todo listo: el sistema está completo y la base de datos actualizada.' ?></div>
<table><?php foreach ($filas as [$g, $i, $b, $d]): ?>
<tr><td class="g"><?= htmlspecialchars($g) ?></td><td><span class="<?= $b ? 'ok' : 'no' ?>"><?= $b ? '✔' : '✖' ?></span> <span class="i"><?= htmlspecialchars($i) ?></span><?php if ($d): ?><br><span class="d"><?= htmlspecialchars($d) ?></span><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php if (!$obligatorio): ?><a class="b" href="index.php">Entrar al sistema →</a><?php endif; ?>
<?php $faltaBD = (bool)array_filter($filas, static fn($f) => !$f[2] && $f[0] === 'Base de datos' && $f[1] !== 'Conexión a MySQL'); if ($faltaBD): ?><a class="b" href="instalar.php">Instalar la base de datos automáticamente →</a><?php endif; ?>
</div></body></html>
