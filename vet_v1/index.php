<?php
// index.php
ob_start();
session_start();

// Rutas absolutas para evitar errores
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/modelos/Usuario.php';
require_once __DIR__ . '/modelos/Mascotas.php';
require_once __DIR__ . '/modelos/Veterinario.php';
require_once __DIR__ . '/modelos/Propietario.php';

function renderHttpErrorPage($statusCode) {
    $errors = [
        400 => ['Solicitud no válida', 'La solicitud enviada no es válida. Vuelve a intentarlo.'],
        403 => ['Acceso denegado', 'No tienes permiso para acceder a esta página.'],
        404 => ['Página no encontrada', 'La página solicitada no existe o ya no está disponible.'],
        405 => ['Método no permitido', 'La acción solicitada no está disponible para este tipo de solicitud.'],
        500 => ['Error del servidor', 'Ocurrió un error inesperado. Si acaba de instalar o actualizar el sistema, abra verificar.php (http://localhost/vet_v1/verificar.php) para revisar qué falta.'],
    ];
    if (!isset($errors[$statusCode])) {
        $statusCode = 500;
    }

    http_response_code($statusCode);
    [$errorTitle, $errorMessage] = $errors[$statusCode];
    require __DIR__ . '/vistas/modulos/' . $statusCode . '.php';
}

set_exception_handler(static function (Throwable $exception) {
    error_log((string)$exception);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    renderHttpErrorPage(500);
});

register_shutdown_function(static function () {
    $lastError = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if ($lastError !== null && in_array($lastError['type'], $fatalTypes, true) && !headers_sent()) {
        error_log(sprintf(
            'Fatal PHP error: %s in %s:%d',
            $lastError['message'],
            $lastError['file'],
            $lastError['line']
        ));
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        renderHttpErrorPage(500);
    }
});

// Si el token del formulario no es válido (sesión expirada, doble envío o pestaña antigua),
// se vuelve a la pantalla con un aviso en lugar de mostrar un error 400.
function tokenInvalidoVolver(): void {
    flash('El formulario expiró o se envió dos veces. Se recargó la pantalla: vuelva a intentarlo.', 'warning');
    $destino = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($destino, PHP_URL_HOST);
    if (!$destino || $host !== parse_url(BASE_URL, PHP_URL_HOST)) {
        $destino = BASE_URL . 'index.php?action=' . (isset($_SESSION['user_id']) ? 'dashboard' : 'login');
    }
    header('Location: ' . $destino);
    exit;
}

$requestedAction = $_GET['action'] ?? (isset($_SESSION['user_id']) ? 'dashboard' : 'inicio');
$action = is_string($requestedAction) ? $requestedAction : 'inicio';

// =============================================
// RUTAS MVC (Hito 4): acción => [Controlador, método, módulo, sóloPOST]
// =============================================
$rutas = [
    'inicio'                  => ['GestionControlador', 'inicio', null, false],
    'dashboard'               => ['GestionControlador', 'dashboard', 'dashboard', false],
    'reportes'                => ['GestionControlador', 'reportes', 'reportes', false],
    'roles'                   => ['GestionControlador', 'roles', 'roles', false],
    'propietario_ver'         => ['GestionControlador', 'propietarioVer', 'propietarios', false],
    'citas'                   => ['CitaControlador', 'index', 'citas', false],
    'cita_crear'              => ['CitaControlador', 'crear', 'citas', false],
    'cita_editar'             => ['CitaControlador', 'editar', 'citas', false],
    'cita_estado'             => ['CitaControlador', 'estado', 'citas', true],
    'consultas'               => ['ConsultaControlador', 'index', 'consultas', false],
    'consulta_crear'          => ['ConsultaControlador', 'crear', 'consultas', false],
    'consulta_ver'            => ['ConsultaControlador', 'ver', 'consultas', false],
    'consulta_diagnostico'    => ['ConsultaControlador', 'diagnostico', 'consultas', true],
    'consulta_tratamiento'    => ['ConsultaControlador', 'tratamiento', 'consultas', true],
    'historial'               => ['ClinicoControlador', 'historial', 'historial', false],
    'historial_ver'           => ['ClinicoControlador', 'historialVer', 'historial', false],
    'expediente'              => ['ClinicoControlador', 'expediente', 'historial', false],
    'vacunas'                 => ['ClinicoControlador', 'vacunas', 'vacunas', false],
    'vacuna_crear'            => ['ClinicoControlador', 'vacunaCrear', 'vacunas', false],
    'desparasitaciones'       => ['ClinicoControlador', 'desparasitaciones', 'desparasitaciones', false],
    'desparasitacion_crear'   => ['ClinicoControlador', 'desparasitacionCrear', 'desparasitaciones', false],
    'cirugias'                => ['ClinicoControlador', 'cirugias', 'cirugias', false],
    'cirugia_crear'           => ['ClinicoControlador', 'cirugiaCrear', 'cirugias', false],
    'cirugia_estado'          => ['ClinicoControlador', 'cirugiaEstado', 'cirugias', true],
    'hospitalizaciones'       => ['ClinicoControlador', 'hospitalizaciones', 'hospitalizaciones', false],
    'hospitalizacion_crear'   => ['ClinicoControlador', 'hospitalizacionCrear', 'hospitalizaciones', false],
    'hospitalizacion_evolucion' => ['ClinicoControlador', 'hospitalizacionEvolucion', 'hospitalizaciones', true],
    'hospitalizacion_alta'    => ['ClinicoControlador', 'hospitalizacionAlta', 'hospitalizaciones', true],
    'esteticas'               => ['ComercialControlador', 'esteticas', 'esteticas', false],
    'estetica_crear'          => ['ComercialControlador', 'esteticaCrear', 'esteticas', false],
    'inventario'              => ['ComercialControlador', 'inventario', 'inventario', false],
    'inventario_crear'        => ['ComercialControlador', 'inventarioCrear', 'inventario', false],
    'inventario_editar'       => ['ComercialControlador', 'inventarioEditar', 'inventario', false],
    'inventario_kardex'       => ['ComercialControlador', 'inventarioKardex', 'inventario', false],
    'inventario_movimiento'   => ['ComercialControlador', 'inventarioMovimiento', 'inventario', true],
    'inventario_eliminar'     => ['ComercialControlador', 'inventarioEliminar', 'inventario', true],
    'servicios'               => ['ComercialControlador', 'servicios', 'servicios', false],
    'facturas'                => ['ComercialControlador', 'facturas', 'facturas', false],
    'factura_crear'           => ['ComercialControlador', 'facturaCrear', 'facturas', false],
    'factura_ver'             => ['ComercialControlador', 'facturaVer', 'facturas', false],
    'factura_pagar'           => ['ComercialControlador', 'facturaPagar', 'pagos', true],
    'factura_anular'          => ['ComercialControlador', 'facturaAnular', 'facturas', true],
    'pagos'                   => ['ComercialControlador', 'pagos', 'pagos', false],
    // v6: calendario, WhatsApp, chatbot, asistente IA, adjuntos y carnet
    'calendario'              => ['CitaControlador', 'calendario', 'calendario', false],
    'cita_eventos'            => ['CitaControlador', 'eventos', 'calendario', false],
    'cita_mover'              => ['CitaControlador', 'mover', 'calendario', true],
    'cita_recordar'           => ['CitaControlador', 'recordar', 'citas', true],
    'notificaciones'          => ['IntegracionControlador', 'notificaciones', 'notificaciones', false],
    'notificaciones_nuevas'   => ['IntegracionControlador', 'notificacionesNuevas', 'notificaciones', false],
    'integraciones'           => ['IntegracionControlador', 'integraciones', 'integraciones', false],
    'integracion_probar_wa'   => ['IntegracionControlador', 'probarWhatsApp', 'integraciones', true],
    'integracion_probar_ia'   => ['IntegracionControlador', 'probarIA', 'integraciones', true],
    'whatsapp'                => ['IntegracionControlador', 'whatsapp', 'whatsapp', false],
    'whatsapp_recordatorios'  => ['IntegracionControlador', 'whatsappRecordatorios', 'whatsapp', true],
    'whatsapp_reintentar'     => ['IntegracionControlador', 'whatsappReintentar', 'whatsapp', true],
    'whatsapp_enviar'         => ['IntegracionControlador', 'whatsappEnviar', 'whatsapp', true],
    'asistente'               => ['IntegracionControlador', 'asistente', 'asistente', false],
    'asistente_mensaje'       => ['IntegracionControlador', 'asistenteMensaje', 'asistente', true],
    'ia'                      => ['IntegracionControlador', 'ia', 'ia', false],
    'ia_ver'                  => ['IntegracionControlador', 'iaVer', 'ia', false],
    'adjunto_subir'           => ['IntegracionControlador', 'adjuntoSubir', 'historial', true],
    'adjunto_eliminar'        => ['IntegracionControlador', 'adjuntoEliminar', 'historial', true],
    'adjunto_ver'             => ['IntegracionControlador', 'adjuntoVer', 'dashboard', false],
    'carnet'                  => ['IntegracionControlador', 'carnet', 'carnet', false],
    'carnet_publico'          => ['IntegracionControlador', 'carnetPublico', null, false],
];

// Recordatorios automáticos de WhatsApp (1 día antes): se revisan cada 10 minutos mientras se usa el sistema
if (isset($_SESSION['user_id']) && !in_array($action, ['adjunto_ver', 'cita_eventos', 'notificaciones_nuevas', 'asistente_mensaje'], true)) {
    require_once __DIR__ . '/modelos/WhatsApp.php';
    (new WhatsApp())->ejecutarSiCorresponde();
}

if (isset($rutas[$action])) {
    [$claseCtrl, $metodoCtrl, $moduloCtrl, $soloPost] = $rutas[$action];
    if ($moduloCtrl !== null && !isset($_SESSION['user_id'])) {
        flash('Inicie sesión para continuar.', 'warning');
        redirigir('login');
    }
    if ($moduloCtrl !== null && !puede($moduloCtrl)) {
        renderHttpErrorPage(403);
        exit;
    }
    if ($soloPost && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        renderHttpErrorPage(405);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValido()) {
        tokenInvalidoVolver();
        exit;
    }
    require_once __DIR__ . '/controladores/' . $claseCtrl . '.php';
    (new $claseCtrl())->$metodoCtrl();
    exit;
}

// Rutas protegidas (módulos originales)
$protegidas = [
    'mascotas', 'mascota_crear', 'mascota_editar', 'mascota_eliminar',
    'propietarios', 'propietario_crear', 'propietario_editar', 'propietario_eliminar',
    'veterinarios', 'veterinario_crear', 'veterinario_editar', 'veterinario_eliminar',
    'usuarios', 'usuario_crear', 'usuario_editar', 'usuario_eliminar'
];
if (in_array($action, $protegidas, true) && !isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "index.php?action=login");
    exit;
}
// Control de acceso por rol en módulos originales (RF03, RN13)
$moduloLegacy = null;
foreach (['mascota' => 'mascotas', 'propietario' => 'propietarios', 'veterinario' => 'veterinarios'] as $pref => $mod) {
    if (strpos($action, $pref) === 0) { $moduloLegacy = $mod; }
}
if ($moduloLegacy && !puede($moduloLegacy)) {
    renderHttpErrorPage(403);
    exit;
}
// Las operaciones de escritura sobre veterinarios son exclusivas del administrador
if (in_array($action, ['veterinario_crear', 'veterinario_editar', 'veterinario_eliminar'], true) && !esAdmin()) {
    renderHttpErrorPage(403);
    exit;
}
// Protección CSRF para formularios de los módulos originales
if ($moduloLegacy && $_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValido()) {
    tokenInvalidoVolver();
    exit;
}

$accionesUsuarios = ['usuarios', 'usuario_crear', 'usuario_editar', 'usuario_eliminar'];
$requiereAdministracion = in_array($action, $accionesUsuarios, true);
if (
    $requiereAdministracion &&
    (!isset($_SESSION['user_id']) || !(new Usuario())->tieneAccesoAdministracion($_SESSION['user_id']))
) {
    renderHttpErrorPage(403);
    exit;
}

if (in_array($action, $accionesUsuarios, true)) {
    $_SESSION['csrf_usuarios'] = csrfToken();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_usuarios'], $token)) {
            tokenInvalidoVolver();
            exit;
        }
    }
}

switch ($action) {
    // --- AUTH ---
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $u = new Usuario();
            $nombreLogin = trim((string)($_POST['usuario'] ?? ''));
            $passLogin = (string)($_POST['contrasena'] ?? '');
            $bloqueo = $nombreLogin !== '' ? $u->minutosBloqueo($nombreLogin) : 0;
            if ($nombreLogin === '' || $passLogin === '') {
                $error = 'Ingrese su usuario y contraseña.';
                require_once __DIR__ . '/vistas/modulos/login.php';
                break;
            }
            if ($bloqueo > 0) {
                $error = 'Cuenta bloqueada temporalmente por intentos fallidos. Intente nuevamente en ' . $bloqueo . ' minuto(s).';
                require_once __DIR__ . '/vistas/modulos/login.php';
                break;
            }
            $user = $u->login($nombreLogin, $passLogin);
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['user_name'] = trim($user['nombre'] . ' ' . $user['apellido']);
                $_SESSION['user_rol'] = $user['rol'];
                flash('Bienvenido(a), ' . $_SESSION['user_name'] . ' (' . $user['rol'] . ').');
                header("Location: " . BASE_URL . "index.php?action=dashboard");
                exit;
            } else {
                $restantes = $u->registrarIntentoFallido($nombreLogin);
                $error = 'Usuario o contraseña incorrectos.' . ($restantes !== null ? ($restantes > 0 ? ' Le quedan ' . $restantes . ' intento(s).' : ' La cuenta se bloqueó por ' . MINUTOS_BLOQUEO . ' minutos.') : '');
                require_once __DIR__ . '/vistas/modulos/login.php';
            }
        } else {
            require_once __DIR__ . '/vistas/modulos/login.php';
        }
        break;

    case 'registro':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $invalidInput = false;
            $getFormValue = static function ($key, $default = '') use (&$invalidInput) {
                $value = $_POST[$key] ?? $default;
                if (!is_string($value)) {
                    $invalidInput = true;
                    return $default;
                }

                return trim($value);
            };
            $formData = [
                'ci' => $getFormValue('ci'),
                'nombre' => $getFormValue('nombre'),
                'apellido' => $getFormValue('apellido'),
                'email' => $getFormValue('email'),
                'celular' => $getFormValue('celular'),
                'fecha_nacimiento' => $getFormValue('fecha_nacimiento'),
                'genero' => $getFormValue('genero', 'Prefiero no decir'),
                'direccion' => $getFormValue('direccion'),
                'ciudad' => $getFormValue('ciudad', 'Santa Cruz'),
                'pais' => $getFormValue('pais', 'Bolivia'),
                'usuario' => $getFormValue('usuario')
            ];
            $formData['contrasena'] = $getFormValue('contrasena');
            $formData['confirmar_contrasena'] = $getFormValue('confirmar_contrasena');

            $error = null;
            $maxLengths = [
                'ci' => 20, 'nombre' => 50, 'apellido' => 50, 'email' => 100,
                'celular' => 15, 'genero' => 30, 'ciudad' => 50,
                'pais' => 50, 'usuario' => 50
            ];

            if ($invalidInput) {
                $error = 'Los datos enviados no son válidos.';
            } elseif ($formData['nombre'] === '' || $formData['apellido'] === '' || $formData['usuario'] === '') {
                $error = 'Completa nombre, apellido y nombre de usuario.';
            } elseif (strlen($formData['email']) > $maxLengths['email'] || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Ingresa un correo electrónico válido.';
            } elseif (array_filter($maxLengths, static function ($maxLength, $field) use ($formData) {
                return strlen($formData[$field]) > $maxLength;
            }, ARRAY_FILTER_USE_BOTH)) {
                $error = 'Uno o más campos exceden el largo permitido.';
            } elseif (!in_array($formData['genero'], ['Masculino', 'Femenino', 'Otro', 'Prefiero no decir'], true)) {
                $error = 'Selecciona una opción válida para género.';
            } elseif ($formData['fecha_nacimiento'] !== '' && (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['fecha_nacimiento']) ||
                !checkdate(
                    (int)substr($formData['fecha_nacimiento'], 5, 2),
                    (int)substr($formData['fecha_nacimiento'], 8, 2),
                    (int)substr($formData['fecha_nacimiento'], 0, 4)
                )
            )) {
                $error = 'Ingresa una fecha de nacimiento válida.';
            } elseif (strlen($formData['direccion']) > 5000) {
                $error = 'La dirección excede el largo permitido.';
            } elseif (strlen($formData['contrasena']) < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres.';
            } elseif ($formData['contrasena'] !== $formData['confirmar_contrasena']) {
                $error = 'Las contraseñas no coinciden.';
            }

            if ($error !== null) {
                require_once __DIR__ . '/vistas/modulos/registro.php';
                break;
            }

            $u = new Usuario();
            try {
                $u->registrar($formData, $formData['usuario'], $formData['contrasena']);
                header("Location: " . BASE_URL . "index.php?action=login");
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }

                $error = 'No se pudo crear la cuenta. El usuario, correo o CI puede estar registrado.';
                require_once __DIR__ . '/vistas/modulos/registro.php';
            } catch (RuntimeException $e) {
                $error = 'No es posible completar el registro porque falta configurar el rol Recepcionista.';
                require_once __DIR__ . '/vistas/modulos/registro.php';
            }
        } else {
            $formData = [];
            require_once __DIR__ . '/vistas/modulos/registro.php';
        }
        break;

    case 'logout':
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('Sesión cerrada correctamente.');
        header("Location: " . BASE_URL . "index.php?action=login");
        exit;

    // --- MÓDULO USUARIOS (solo administradores) ---
    case 'usuarios':
        $u = new Usuario();
        $usuarios = $u->listarUsuarios();
        $mensaje = $_SESSION['usuarios_mensaje'] ?? null;
        unset($_SESSION['usuarios_mensaje']);
        require_once __DIR__ . '/vistas/modulos/usuarios/index.php';
        break;

    case 'usuario_crear':
    case 'usuario_editar':
        $u = new Usuario();
        $editing = $action === 'usuario_editar';
        $id = $editing ? filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) : null;
        if ($editing && (!$id || (int)$id === ADMIN_PROTECTED_USER_ID)) {
            $_SESSION['usuarios_mensaje'] = (int)$id === ADMIN_PROTECTED_USER_ID
                ? 'La cuenta administradora principal está protegida y no se puede editar.'
                : 'El usuario solicitado no existe.';
            header("Location: " . BASE_URL . "index.php?action=usuarios");
            exit;
        }

        $usuario = $editing ? $u->obtenerUsuarioPorId($id) : [];
        if ($editing && !$usuario) {
            $_SESSION['usuarios_mensaje'] = 'El usuario solicitado no existe.';
            header("Location: " . BASE_URL . "index.php?action=usuarios");
            exit;
        }
        $roles = $u->listarRolesActivos();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formData = [];
            $campos = [
                'ci', 'nombre', 'apellido', 'email', 'celular', 'fecha_nacimiento',
                'genero', 'direccion', 'ciudad', 'pais', 'nombre_usuario',
                'id_rol', 'activo', 'contrasena', 'confirmar_contrasena'
            ];
            $invalidInput = false;
            foreach ($campos as $campo) {
                $valor = $_POST[$campo] ?? '';
                if (!is_string($valor)) {
                    $invalidInput = true;
                    $formData[$campo] = '';
                } else {
                    $formData[$campo] = trim($valor);
                }
            }
            $formData['activo'] = $editing ? $formData['activo'] : '1';
            $longitudes = [
                'ci' => 20, 'nombre' => 50, 'apellido' => 50, 'email' => 100,
                'celular' => 15, 'ciudad' => 50, 'pais' => 50, 'nombre_usuario' => 50
            ];
            $rolValido = false;
            foreach ($roles as $rol) {
                if ((string)$rol['id_rol'] === $formData['id_rol']) {
                    $rolValido = true;
                    break;
                }
            }
            $error = null;
            if ($invalidInput) {
                $error = 'Los datos enviados no son válidos.';
            } elseif ($formData['nombre'] === '' || $formData['apellido'] === '' || $formData['nombre_usuario'] === '') {
                $error = 'Completa nombre, apellido y nombre de usuario.';
            } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Ingresa un correo electrónico válido.';
            } elseif (array_filter($longitudes, static function ($maximo, $campo) use ($formData) {
                return strlen($formData[$campo]) > $maximo;
            }, ARRAY_FILTER_USE_BOTH)) {
                $error = 'Uno o más campos exceden el largo permitido.';
            } elseif (!$rolValido) {
                $error = 'Selecciona un rol activo válido.';
            } elseif (!in_array($formData['genero'], ['Masculino', 'Femenino', 'Otro', 'Prefiero no decir'], true)) {
                $error = 'Selecciona una opción válida para género.';
            } elseif ($editing && !in_array($formData['activo'], ['0', '1'], true)) {
                $error = 'Selecciona un estado válido para el usuario.';
            } elseif (
                $editing &&
                (int)$id === (int)$_SESSION['user_id'] &&
                $formData['activo'] !== '1'
            ) {
                $error = 'No puedes desactivar la cuenta con la que tienes iniciada sesión.';
            } elseif ($formData['fecha_nacimiento'] !== '' && (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['fecha_nacimiento']) ||
                !checkdate(
                    (int)substr($formData['fecha_nacimiento'], 5, 2),
                    (int)substr($formData['fecha_nacimiento'], 8, 2),
                    (int)substr($formData['fecha_nacimiento'], 0, 4)
                )
            )) {
                $error = 'Ingresa una fecha de nacimiento válida.';
            } elseif (strlen($formData['direccion']) > 5000) {
                $error = 'La dirección excede el largo permitido.';
            } elseif (!$editing && strlen($formData['contrasena']) < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres.';
            } elseif (
                ($formData['contrasena'] !== '' || $formData['confirmar_contrasena'] !== '') &&
                (strlen($formData['contrasena']) < 8 || $formData['contrasena'] !== $formData['confirmar_contrasena'])
            ) {
                $error = 'Las contraseñas deben coincidir y tener al menos 8 caracteres.';
            }

            if ($error === null) {
                try {
                    if ($editing) {
                        $u->actualizarUsuarioAdministrativo($id, $formData, $formData['contrasena']);
                    } else {
                        $u->crearUsuarioAdministrativo($formData, $formData['contrasena']);
                    }

                    if ($editing && (int)$id === (int)$_SESSION['user_id']) {
                        $_SESSION['user_name'] = trim($formData['nombre'] . ' ' . $formData['apellido']);
                        foreach ($roles as $rol) {
                            if ((string)$rol['id_rol'] === $formData['id_rol']) {
                                $_SESSION['user_rol'] = $rol['nombre_rol'];
                                break;
                            }
                        }
                    }
                    if (
                        $editing &&
                        (int)$id === (int)$_SESSION['user_id'] &&
                        $_SESSION['user_rol'] !== 'Administrador'
                    ) {
                        header("Location: " . BASE_URL . "index.php?action=dashboard");
                        exit;
                    }
                    $_SESSION['usuarios_mensaje'] = $editing
                        ? 'Los datos del usuario se actualizaron correctamente.'
                        : 'El usuario se creó correctamente.';
                    header("Location: " . BASE_URL . "index.php?action=usuarios");
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $error = 'No se pudo guardar el usuario. Verifica que el nombre de usuario, correo y CI no estén registrados.';
                }
            }

            $usuario = array_merge($usuario, $formData);
        } else {
            $formData = $usuario;
        }

        require_once __DIR__ . '/vistas/modulos/usuarios/crear.php';
        break;

    case 'usuario_eliminar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "index.php?action=usuarios");
            exit;
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION['usuarios_mensaje'] = 'El usuario solicitado no existe.';
        } elseif ((int)$id === ADMIN_PROTECTED_USER_ID) {
            $_SESSION['usuarios_mensaje'] = 'La cuenta administradora principal está protegida y no se puede eliminar.';
        } elseif ((int)$id === (int)$_SESSION['user_id']) {
            $_SESSION['usuarios_mensaje'] = 'No puedes desactivar la cuenta con la que tienes iniciada sesión.';
        } else {
            (new Usuario())->eliminarUsuarioAdministrativo($id);
            $_SESSION['usuarios_mensaje'] = 'El usuario se desactivó correctamente.';
        }
        header("Location: " . BASE_URL . "index.php?action=usuarios");
        exit;

    // --- MÓDULO MASCOTAS (RF06, RF07, RN02, RN03) ---
    case 'mascotas':
        $m = new Mascota();
        $mascotas = $m->listarTodas();
        $tituloPagina = 'Mascotas';
        require_once __DIR__ . '/vistas/modulos/mascotas/index.php';
        break;

    case 'mascota_crear':
    case 'mascota_editar':
        $m = new Mascota();
        $editing = $action === 'mascota_editar';
        $mascota = [];
        if ($editing) {
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || !($mascota = $m->obtenerPorId($id))) {
                flash('La mascota solicitada no existe.', 'error');
                redirigir('mascotas');
            }
        } elseif (idGet('propietario')) {
            $mascota['id_propietario'] = idGet('propietario');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = requeridos(['id_propietario' => 'Propietario', 'nombre' => 'Nombre', 'especie' => 'Especie', 'sexo' => 'Sexo']);
            if (!$error && !in_array(post('especie'), ['Perro', 'Gato', 'Ave', 'Roedor', 'Reptil', 'Otro'], true)) $error = 'Seleccione una especie válida.';
            if (!$error && !in_array(post('sexo'), ['Macho', 'Hembra'], true)) $error = 'Seleccione el sexo de la mascota.';
            if (!$error && post('fecha_nacimiento') !== '' && (!fechaValida(post('fecha_nacimiento')) || post('fecha_nacimiento') > date('Y-m-d'))) $error = 'La fecha de nacimiento no puede ser futura.';
            if (!$error && post('peso') !== '' && (!is_numeric(post('peso')) || (float)post('peso') <= 0 || (float)post('peso') > 150)) $error = 'El peso debe estar entre 0.01 y 150 kg.';
            if (!$error) {
                try {
                    if ($editing) {
                        $m->actualizar($mascota['id_mascota'], $_POST);
                        flash('Los datos de ' . post('nombre') . ' se actualizaron correctamente.');
                    } else {
                        $m->crear($_POST);
                        flash('Mascota ' . post('nombre') . ' registrada y asociada a su propietario.');
                    }
                    redirigir('mascotas');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $error = 'No se pudo guardar la mascota. Verifique que el propietario exista y que el número de chip no esté registrado.';
                }
            }
            $mascota = array_merge($mascota, $_POST);
            $mascota['esterilizado'] = isset($_POST['esterilizado']);
        }
        $propietarios = $m->listarPropietariosActivos();
        $tituloPagina = $editing ? 'Editar mascota' : 'Registrar mascota';
        require_once __DIR__ . '/vistas/modulos/mascotas/crear.php';
        break;

    case 'mascota_eliminar':
        $id = idPost();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            redirigir('mascotas');
        }
        (new Mascota())->eliminar($id);
        flash('La mascota se desactivó. Su historial clínico se conserva.', 'warning');
        redirigir('mascotas');

    // --- MÓDULO PROPIETARIOS (RF04, RF05, RF08, RN01) ---
    case 'propietarios':
        $p = new Propietario();
        $propietarios = $p->listarConMascotas();
        $tituloPagina = 'Propietarios';
        require_once __DIR__ . '/vistas/modulos/propietarios/index.php';
        break;

    case 'propietario_crear':
    case 'propietario_editar':
        $p = new Propietario();
        $editing = $action === 'propietario_editar';
        $propietario = [];
        if ($editing) {
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || !($propietario = $p->obtenerPorId($id))) {
                flash('El propietario solicitado no existe.', 'error');
                redirigir('propietarios');
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = requeridos(['ci' => 'CI', 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'email' => 'Correo electrónico', 'celular' => 'Celular']);
            if (!$error && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $error = 'Ingrese un correo electrónico válido.';
            if (!$error && !preg_match('/^[0-9]{5,10}(\s?-?[0-9A-Z]{1,3})?(\s?[A-Z]{2})?$/i', post('ci'))) $error = 'El CI debe tener entre 5 y 10 dígitos (puede incluir complemento y extensión, ej. 1234567 LP).';
            if (!$error && !preg_match('/^[67][0-9]{7}$/', post('celular'))) $error = 'El celular debe tener 8 dígitos y comenzar con 6 o 7.';
            if (!$error && post('fecha_nacimiento') !== '' && (!fechaValida(post('fecha_nacimiento')) || post('fecha_nacimiento') > date('Y-m-d', strtotime('-18 years')))) $error = 'El propietario debe ser mayor de edad.';
            if (!$error && !in_array(post('genero', 'Prefiero no decir'), ['Masculino', 'Femenino', 'Otro', 'Prefiero no decir'], true)) $error = 'Seleccione un género válido.';
            if (!$error) {
                try {
                    if ($editing) {
                        $p->actualizar($propietario['id_propietario'], $_POST);
                        flash('Datos del propietario actualizados correctamente.');
                        redirigir('propietario_ver', ['id' => $propietario['id_propietario']]);
                    } else {
                        $p->crear($_POST);
                        flash('Propietario registrado. Ahora puede registrar y asociar sus mascotas.');
                    }
                    redirigir('propietarios');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $error = 'No se pudo guardar el propietario. El CI o el correo ya están registrados (RN01).';
                }
            }
            $propietario = array_merge($propietario, $_POST);
        }
        $tituloPagina = $editing ? 'Editar propietario' : 'Registrar propietario';
        require_once __DIR__ . '/vistas/modulos/propietarios/crear.php';
        break;

    case 'propietario_eliminar':
        $id = idPost();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            redirigir('propietarios');
        }
        $p = new Propietario();
        if ($p->tieneMascotasActivas($id)) {
            flash('No se puede desactivar: el propietario tiene mascotas activas asociadas (RN03).', 'error');
        } else {
            $p->eliminar($id);
            flash('Propietario desactivado correctamente.', 'warning');
        }
        redirigir('propietarios');

    // --- MÓDULO VETERINARIOS ---
    case 'veterinarios':
        $v = new Veterinario();
        $veterinarios = $v->listarTodos();
        $tituloPagina = 'Veterinarios';
        require_once __DIR__ . '/vistas/modulos/veterinarios/index.php';
        break;

    case 'veterinario_crear':
    case 'veterinario_editar':
        $v = new Veterinario();
        $editing = $action === 'veterinario_editar';
        $veterinario = [];
        if ($editing) {
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || !($veterinario = $v->obtenerPorId($id))) {
                flash('El veterinario solicitado no existe.', 'error');
                redirigir('veterinarios');
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = requeridos(['ci' => 'CI', 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'email' => 'Correo', 'especialidad' => 'Especialidad', 'matricula' => 'Matrícula profesional']);
            if (!$error && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $error = 'Ingrese un correo electrónico válido.';
            if (!$error && post('fecha_contratacion') !== '' && (!fechaValida(post('fecha_contratacion')) || post('fecha_contratacion') > date('Y-m-d'))) $error = 'La fecha de contratación no puede ser futura.';
            if (!$error) {
                try {
                    if ($editing) {
                        $v->actualizar($veterinario['id_veterinario'], $_POST);
                        flash('Datos del veterinario actualizados.');
                    } else {
                        $v->crear($_POST);
                        flash('Veterinario registrado correctamente.');
                    }
                    redirigir('veterinarios');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $error = 'No se pudo guardar el veterinario. Verifique que el CI, correo o matrícula no estén registrados.';
                }
            }
            $veterinario = array_merge($veterinario, $_POST);
        }
        $tituloPagina = $editing ? 'Editar veterinario' : 'Registrar veterinario';
        require_once __DIR__ . '/vistas/modulos/veterinarios/crear.php';
        break;

    case 'veterinario_eliminar':
        $id = idPost();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            redirigir('veterinarios');
        }
        (new Veterinario())->eliminar($id);
        flash('Veterinario desactivado.', 'warning');
        redirigir('veterinarios');

    default:
        renderHttpErrorPage(404);
        break;
}
?>