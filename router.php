<?php
// Router para el servidor embebido de PHP en Vercel: bloquea carpetas internas
$p = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (preg_match('#^/(db|cron|config|modelos|controladores|lib|tests)(/|$)#i', $p)
    || preg_match('#^/vistas/.*\.php$#i', $p)
    || preg_match('#\.(sql|md|sh|htaccess|gitkeep)$#i', $p)
    || preg_match('#^/instalar\.php$#i', $p)) {
    http_response_code(403);
    echo 'Acceso denegado';
    return true;
}
return false;
