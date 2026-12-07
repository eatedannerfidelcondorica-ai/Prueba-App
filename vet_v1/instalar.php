<?php
/**
 * Instalador de la base de datos de DataMaster 3.0
 * Ejecuta db/clinica_veterinaria.sql completo (crea la base, 30 tablas, vistas, procedimientos, triggers y datos de prueba).
 * Solo funciona desde la misma computadora (localhost) y pide confirmación.
 */
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$cfg = @file_get_contents(__DIR__ . '/config/config.php') ?: '';
$dato = static function ($c) use ($cfg) { return preg_match("/define\\('" . $c . "',\\s*'([^']*)'\\)/", $cfg, $m) ? $m[1] : ''; };
$host = $dato('DB_HOST') ?: 'localhost'; $user = $dato('DB_USER') ?: 'root'; $pass = $dato('DB_PASS');
$resultado = null; $error = null; $n = 0;

// Divide el script respetando DELIMITER // de los procedimientos y triggers
function sentencias(string $sql): array {
    $out = []; $buf = ''; $delim = ';';
    foreach (preg_split('/\r\n|\n|\r/', $sql) as $linea) {
        $t = trim($linea);
        if ($buf === '' && ($t === '' || strpos($t, '--') === 0)) continue;
        if (preg_match('/^DELIMITER\s+(\S+)/i', $t, $m)) { $delim = $m[1]; continue; }
        $buf .= $linea . "\n";
        if (substr(rtrim($t), -strlen($delim)) === $delim) {
            $s = trim(substr(rtrim($buf), 0, -strlen($delim)));
            if ($s !== '') $out[] = $s;
            $buf = '';
        }
    }
    if (trim($buf) !== '') $out[] = trim($buf);
    return $out;
}

if ($local && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirmar'] ?? '') === 'SI') {
    @set_time_limit(300);
    try {
        $archivo = __DIR__ . '/db/clinica_veterinaria.sql';
        if (!is_file($archivo)) throw new RuntimeException('No se encontró db/clinica_veterinaria.sql: vuelva a descomprimir el ZIP completo.');
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]);
        foreach (sentencias((string)file_get_contents($archivo)) as $s) {
            $st = $pdo->query($s);
            if ($st) { while ($st->nextRowset()) {} $st->closeCursor(); }
            $n++;
        }
        $tablas = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'clinica_veterinaria' AND table_type = 'BASE TABLE'")->fetchColumn();
        $resultado = "Base de datos instalada: {$n} instrucciones ejecutadas, {$tablas} tablas creadas.";
    } catch (Throwable $e) {
        $error = 'Error en la instrucción ' . ($n + 1) . ': ' . $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Instalar base de datos · DataMaster 3.0</title>
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f7f8;color:#192b3d;margin:0;padding:24px}
.c{max-width:720px;margin:0 auto;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.06);overflow:hidden}
.h{background:#1f3f48;color:#fff;padding:18px 24px}.h h1{margin:0;font-size:1.3rem}.b{padding:20px 24px;line-height:1.55}
.ok{background:#e6f4ec;color:#22573c;padding:12px 16px;border-radius:10px}.mal{background:#fde8e8;color:#8a1c1c;padding:12px 16px;border-radius:10px}
.av{background:#fff4dc;color:#7a5300;padding:12px 16px;border-radius:10px}
button,a.btn{display:inline-block;margin-top:14px;padding:11px 20px;background:#276b78;color:#fff;border:0;border-radius:10px;font-size:1rem;text-decoration:none;cursor:pointer}
</style></head><body><div class="c"><div class="h"><h1>🐾 Instalar base de datos — DataMaster 3.0</h1></div><div class="b">
<?php if (!$local): ?>
    <div class="mal">Por seguridad, el instalador solo funciona desde la misma computadora: abra <b>http://localhost/vet_v1/instalar.php</b>.</div>
<?php elseif ($resultado): ?>
    <div class="ok">✅ <?= htmlspecialchars($resultado) ?></div>
    <a class="btn" href="verificar.php">Verificar instalación →</a>
<?php else: ?>
    <?php if ($error): ?><div class="mal">❌ <?= htmlspecialchars($error) ?><br><br>Revise que <b>MySQL</b> esté encendido en el panel de XAMPP y vuelva a intentar.</div><br><?php endif; ?>
    <p>Esto crea la base <b>clinica_veterinaria</b> completa (30 tablas, procedimientos, triggers y datos de prueba, incluidos Danner y Dexter).</p>
    <div class="av">⚠️ Si la base ya existe, <b>se borra y se crea de nuevo</b> (se pierden los datos registrados).</div>
    <form method="POST"><input type="hidden" name="confirmar" value="SI"><button onclick="this.disabled=true;this.textContent='Instalando…';this.form.submit()">Instalar base de datos ahora</button></form>
<?php endif; ?>
</div></div></body></html>
