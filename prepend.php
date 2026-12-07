<?php
// Detrás de un proxy (Vercel): respetar HTTPS y el dominio público
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') { $_SERVER['HTTPS'] = 'on'; }
if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) { $_SERVER['HTTP_HOST'] = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0]); }
$publico = getenv('DM_PUBLIC_HOST');
if ($publico) { $_SERVER['HTTP_HOST'] = $publico; $_SERVER['HTTPS'] = 'on'; }
date_default_timezone_set('America/La_Paz');
