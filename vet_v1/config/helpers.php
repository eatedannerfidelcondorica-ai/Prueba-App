<?php
// =============================================
// Funciones auxiliares compartidas por controladores y vistas
// =============================================

function e($valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $action, array $params = []): string {
    $q = array_merge(['action' => $action], $params);
    return BASE_URL . 'index.php?' . http_build_query($q);
}

function redirigir(string $action, array $params = []): void {
    header('Location: ' . url($action, $params));
    exit;
}

function flash(string $mensaje, string $tipo = 'success'): void {
    $_SESSION['flash'] = ['msg' => $mensaje, 'tipo' => $tipo];
}

function tomarFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfCampo(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrfValido(): bool {
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}

function rolActual(): string {
    return (string)($_SESSION['user_rol'] ?? '');
}

function esAdmin(): bool {
    return rolActual() === 'Administrador';
}

// RF03 / RN13: verifica si el rol actual puede usar un módulo
function puede(string $modulo): bool {
    if (!isset($_SESSION['user_id'])) return false;
    if (esAdmin()) return true;
    $roles = PERMISOS_MODULOS[$modulo] ?? [];
    return in_array('*', $roles, true) || in_array(rolActual(), $roles, true);
}

function post(string $clave, string $defecto = ''): string {
    $v = $_POST[$clave] ?? $defecto;
    return is_string($v) ? trim($v) : $defecto;
}

function get(string $clave, string $defecto = ''): string {
    $v = $_GET[$clave] ?? $defecto;
    return is_string($v) ? trim($v) : $defecto;
}

function idGet(string $clave = 'id'): ?int {
    $v = filter_var($_GET[$clave] ?? null, FILTER_VALIDATE_INT);
    return $v ? (int)$v : null;
}

function idPost(string $clave = 'id'): ?int {
    $v = filter_var($_POST[$clave] ?? null, FILTER_VALIDATE_INT);
    return $v ? (int)$v : null;
}

function fechaValida(string $f): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) return false;
    [$y, $m, $d] = array_map('intval', explode('-', $f));
    return checkdate($m, $d, $y);
}

function fechaHoraValida(string $f): bool {
    return (bool)DateTime::createFromFormat('Y-m-d\TH:i', $f) || (bool)DateTime::createFromFormat('Y-m-d H:i:s', $f);
}

function fmtFecha($f, bool $hora = false): string {
    if (empty($f)) return '—';
    $t = strtotime($f);
    return $t ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
}

function bs($monto): string {
    return 'Bs ' . number_format((float)$monto, 2, '.', ',');
}

function badgeEstado(string $estado): string {
    $mapa = [
        'Agendada' => 'secondary', 'Confirmada' => 'info', 'En curso' => 'warning', 'Completada' => 'success',
        'Cancelada' => 'danger', 'No asistió' => 'dark', 'Pagado' => 'success', 'Pendiente' => 'warning',
        'Parcial' => 'info', 'Anulado' => 'danger', 'Programada' => 'secondary', 'Complicaciones' => 'danger',
        'Activa' => 'warning', 'Finalizada' => 'success', 'Alta médica' => 'success',
        'Leve' => 'success', 'Moderada' => 'warning', 'Grave' => 'danger', 'Crítica' => 'dark',
        'Entrada' => 'success', 'Salida' => 'danger', 'Ajuste' => 'secondary',
    ];
    $c = $mapa[$estado] ?? 'secondary';
    return '<span class="badge rounded-pill text-bg-' . $c . '">' . e($estado) . '</span>';
}

// Valida campos obligatorios: devuelve mensaje de error o null (RN14)
function requeridos(array $campos): ?string {
    foreach ($campos as $clave => $etiqueta) {
        if (post($clave) === '') {
            return 'El campo "' . $etiqueta . '" es obligatorio.';
        }
    }
    return null;
}

// ---------- Componentes de vista reutilizables ----------
function opcionesMascotas(array $mascotas, $sel): string {
    $h = '<option value="">Seleccione una mascota…</option>';
    foreach ($mascotas as $m) {
        $h .= '<option value="' . (int)$m['id_mascota'] . '"' . ((string)$sel === (string)$m['id_mascota'] ? ' selected' : '') . '>'
            . e($m['nombre'] . ' (' . $m['especie'] . ') — ' . $m['propietario']) . '</option>';
    }
    return $h;
}

function opcionesVeterinarios(array $vets, $sel, string $vacio = 'Seleccione un veterinario…'): string {
    $h = '<option value="">' . e($vacio) . '</option>';
    foreach ($vets as $v) {
        $h .= '<option value="' . (int)$v['id_veterinario'] . '"' . ((string)$sel === (string)$v['id_veterinario'] ? ' selected' : '') . '>'
            . e($v['nombre'] . ($v['especialidad'] ? ' · ' . $v['especialidad'] : '')) . '</option>';
    }
    return $h;
}

function opcionesLista(array $lista, $sel, string $vacio = ''): string {
    $h = $vacio !== '' ? '<option value="">' . e($vacio) . '</option>' : '';
    foreach ($lista as $v) {
        $h .= '<option value="' . e($v) . '"' . ((string)$sel === (string)$v ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h;
}

function encabezado(string $eyebrow, string $titulo, string $icono, string $desc = '', string $acciones = ''): string {
    return '<div class="page-heading"><div><span class="eyebrow">' . e($eyebrow) . '</span><h1><i class="' . e($icono) . '" aria-hidden="true"></i> '
        . e($titulo) . '</h1>' . ($desc ? '<p>' . e($desc) . '</p>' : '') . '</div>' . ($acciones ? '<div class="d-flex gap-2 flex-wrap no-print">' . $acciones . '</div>' : '') . '</div>';
}

function alertaError(?string $error): string {
    return $error ? '<div class="alert alert-danger d-flex align-items-center gap-2" role="alert"><i class="fas fa-exclamation-triangle"></i><div>' . e($error) . '</div></div>' : '';
}

function buscador(string $tablaId, string $placeholder = 'Buscar…', string $extra = ''): string {
    return '<div class="toolbar no-print"><div class="search-box"><i class="fas fa-search"></i><input type="search" class="form-control" placeholder="' . e($placeholder)
        . '" data-table-search="#' . e($tablaId) . '" aria-label="Buscar"></div><div class="filters">' . $extra . '<span class="count-label" data-count-for="#' . e($tablaId) . '"></span></div></div>';
}

function botonPost(string $action, array $campos, string $html, string $clase, string $confirm = '', string $titulo = ''): string {
    $h = '<form method="POST" action="' . e(url($action)) . '" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrfCampo();
    foreach ($campos as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button type="submit" class="' . e($clase) . '"' . ($titulo ? ' title="' . e($titulo) . '" aria-label="' . e($titulo) . '"' : '') . '>' . $html . '</button></form>';
}


// Triaje de urgencias: Rojo (inmediato), Amarillo (prioritario), Verde (normal)
function badgeTriaje(string $t): string {
    $mapa = ['Rojo' => ['danger', 'Emergencia'], 'Amarillo' => ['warning', 'Urgente'], 'Verde' => ['success', 'Normal']];
    [$c, $txt] = $mapa[$t] ?? ['secondary', $t];
    return '<span class="badge rounded-pill text-bg-' . $c . '" title="Triaje ' . e($t) . '"><i class="fas fa-circle me-1" style="font-size:.55em;vertical-align:middle"></i>' . e($txt) . '</span>';
}

// Foto (miniatura) de la mascota o icono por defecto
function avatarMascota(?string $foto, int $tam = 36): string {
    $estilo = 'width:' . $tam . 'px;height:' . $tam . 'px;flex-basis:' . $tam . 'px';
    if ($foto) {
        return '<span class="pet-avatar me-1" style="' . $estilo . ';overflow:hidden;padding:0"><img src="' . e(url('adjunto_ver', ['f' => $foto, 'mini' => 1])) . '" alt="" style="width:100%;height:100%;object-fit:cover"></span>';
    }
    return '<span class="pet-avatar me-1" style="' . $estilo . '"><i class="fas fa-paw small"></i></span>';
}


// N° de expediente único de cada mascota (identifica al paciente en toda la clínica). Ej.: MA-00001
function codigoExpediente($id): string {
    return 'MA-' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
}

// Convierte "MA-00001", "ma 1" o "00001" en el id de la mascota (null si no es un código válido)
function idDesdeExpediente(string $codigo): ?int {
    $c = strtoupper(trim($codigo));
    if (preg_match('/^MA[\s-]*0*(\d{1,7})$/', $c, $m) || preg_match('/^0*(\d{1,5})$/', $c, $m)) return (int)$m[1] ?: null;
    return null;
}
