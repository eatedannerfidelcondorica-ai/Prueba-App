<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $db;
    
    public function __construct() { 
        $this->db = Database::getInstance()->getConnection(); 
    }

    public function login($usuario, $pass) {
        $stmt = $this->db->prepare("
            SELECT u.*, r.nombre_rol AS rol, p.nombre, p.apellido
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            INNER JOIN personas p ON p.id_persona = u.id_persona
            WHERE u.nombre_usuario = :u
              AND u.activo = 1
              AND p.activo = 1
              AND r.activo = 1
        ");
        $stmt->execute([':u' => $usuario]);
        $user = $stmt->fetch();

        $passwordIsValid = $user && (
            password_verify($pass, $user['contrasena']) ||
            $pass === $user['contrasena']
        );

        if ($passwordIsValid) {
            if (!password_get_info($user['contrasena'])['algo']) {
                $passwordHash = password_hash($pass, PASSWORD_DEFAULT);
                $rehash = $this->db->prepare("
                    UPDATE usuarios
                    SET contrasena = :password, contrasena_confirmada = :confirmed_password
                    WHERE id_usuario = :id
                ");
                $rehash->execute([
                    ':password' => $passwordHash,
                    ':confirmed_password' => $passwordHash,
                    ':id' => $user['id_usuario']
                ]);
            }

            $update = $this->db->prepare("
                UPDATE usuarios
                SET ultimo_acceso = CURRENT_TIMESTAMP, intentos_fallidos = 0, bloqueado_hasta = NULL
                WHERE id_usuario = :id
            ");
            $update->execute([':id' => $user['id_usuario']]);
            return $user;
        }

        return false;
    }

    public function registrar($datos, $usuario, $pass) {
        $roleQuery = $this->db->prepare("SELECT id_rol FROM roles WHERE nombre_rol = 'Recepcionista' AND activo = 1");
        $roleQuery->execute();
        $roleId = $roleQuery->fetchColumn();

        if ($roleId === false) {
            throw new RuntimeException("No existe un rol Recepcionista activo.");
        }

        $passwordHash = password_hash($pass, PASSWORD_DEFAULT);
        $this->db->beginTransaction();

        try {
            $persona = $this->db->prepare("
                INSERT INTO personas
                    (ci, nombre, apellido, email, celular, fecha_nacimiento,
                     genero, direccion, ciudad, pais)
                VALUES
                    (:ci, :nombre, :apellido, :email, :celular, :fecha_nacimiento,
                     :genero, :direccion, :ciudad, :pais)
            ");
            $persona->execute([
                ':ci' => $datos['ci'] !== '' ? $datos['ci'] : null,
                ':nombre' => $datos['nombre'],
                ':apellido' => $datos['apellido'],
                ':email' => $datos['email'],
                ':celular' => $datos['celular'] !== '' ? $datos['celular'] : null,
                ':fecha_nacimiento' => $datos['fecha_nacimiento'] !== '' ? $datos['fecha_nacimiento'] : null,
                ':genero' => $datos['genero'],
                ':direccion' => $datos['direccion'] !== '' ? $datos['direccion'] : null,
                ':ciudad' => $datos['ciudad'] !== '' ? $datos['ciudad'] : 'Santa Cruz',
                ':pais' => $datos['pais'] !== '' ? $datos['pais'] : 'Bolivia'
            ]);
            $personaId = $this->db->lastInsertId();

            $usuarioInsert = $this->db->prepare("
                INSERT INTO usuarios
                    (id_persona, id_rol, nombre_usuario, contrasena, contrasena_confirmada)
                VALUES
                    (:persona_id, :role_id, :username, :password, :confirmed_password)
            ");
            $usuarioInsert->execute([
                ':persona_id' => $personaId,
                ':role_id' => $roleId,
                ':username' => $usuario,
                ':password' => $passwordHash,
                ':confirmed_password' => $passwordHash
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function listarUsuarios() {
        $stmt = $this->db->query("
            SELECT u.id_usuario, u.id_persona, u.nombre_usuario, u.activo,
                   u.ultimo_acceso, u.fecha_creacion, u.id_rol,
                   r.nombre_rol AS rol, p.ci, p.nombre, p.apellido,
                   p.email, p.celular
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            INNER JOIN personas p ON p.id_persona = u.id_persona
            ORDER BY u.id_usuario
        ");

        return $stmt->fetchAll();
    }

    public function tieneAccesoAdministracion($id) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            INNER JOIN personas p ON p.id_persona = u.id_persona
            WHERE u.id_usuario = :id
              AND u.activo = 1
              AND r.activo = 1
              AND r.nombre_rol = 'Administrador'
              AND p.activo = 1
        ");
        $stmt->execute([':id' => $id]);

        return (int)$stmt->fetchColumn() === 1;
    }

    public function listarRolesActivos() {
        $stmt = $this->db->query("
            SELECT id_rol, nombre_rol
            FROM roles
            WHERE activo = 1
            ORDER BY nombre_rol
        ");

        return $stmt->fetchAll();
    }

    public function obtenerUsuarioPorId($id) {
        $stmt = $this->db->prepare("
            SELECT u.id_usuario, u.id_persona, u.id_rol, u.nombre_usuario,
                   u.activo, r.nombre_rol AS rol, p.ci, p.nombre, p.apellido,
                   p.email, p.celular, p.fecha_nacimiento, p.genero,
                   p.direccion, p.ciudad, p.pais
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            INNER JOIN personas p ON p.id_persona = u.id_persona
            WHERE u.id_usuario = :id
        ");
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    public function crearUsuarioAdministrativo($datos, $contrasena) {
        $this->db->beginTransaction();

        try {
            $persona = $this->db->prepare("
                INSERT INTO personas
                    (ci, nombre, apellido, email, celular, fecha_nacimiento,
                     genero, direccion, ciudad, pais)
                VALUES
                    (:ci, :nombre, :apellido, :email, :celular, :fecha_nacimiento,
                     :genero, :direccion, :ciudad, :pais)
            ");
            $persona->execute($this->datosPersonaUsuario($datos));

            $passwordHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $usuario = $this->db->prepare("
                INSERT INTO usuarios
                    (id_persona, id_rol, nombre_usuario, contrasena, contrasena_confirmada)
                VALUES
                    (:persona_id, :role_id, :username, :password, :confirmed_password)
            ");
            $usuario->execute([
                ':persona_id' => $this->db->lastInsertId(),
                ':role_id' => $datos['id_rol'],
                ':username' => trim($datos['nombre_usuario']),
                ':password' => $passwordHash,
                ':confirmed_password' => $passwordHash
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarUsuarioAdministrativo($id, $datos, $nuevaContrasena = '') {
        $this->assertUsuarioEditable($id);
        $this->db->beginTransaction();

        try {
            $lookup = $this->db->prepare("
                SELECT id_persona
                FROM usuarios
                WHERE id_usuario = :id
                FOR UPDATE
            ");
            $lookup->execute([':id' => $id]);
            $personaId = $lookup->fetchColumn();
            if ($personaId === false) {
                throw new RuntimeException('El usuario solicitado no existe.');
            }

            $personaParams = $this->datosPersonaUsuario($datos);
            $personaParams[':id_persona'] = $personaId;
            $persona = $this->db->prepare("
                UPDATE personas
                SET ci = :ci, nombre = :nombre, apellido = :apellido,
                    email = :email, celular = :celular,
                    fecha_nacimiento = :fecha_nacimiento, genero = :genero,
                    direccion = :direccion, ciudad = :ciudad, pais = :pais
                WHERE id_persona = :id_persona
            ");
            $persona->execute($personaParams);

            $usuarioParams = [
                ':id_rol' => $datos['id_rol'],
                ':nombre_usuario' => trim($datos['nombre_usuario']),
                ':activo' => (int)$datos['activo'],
                ':id' => $id
            ];
            $sql = "
                UPDATE usuarios
                SET id_rol = :id_rol, nombre_usuario = :nombre_usuario, activo = :activo
            ";
            if ($nuevaContrasena !== '') {
                $passwordHash = password_hash($nuevaContrasena, PASSWORD_DEFAULT);
                $sql .= ", contrasena = :contrasena, contrasena_confirmada = :contrasena_confirmada";
                $usuarioParams[':contrasena'] = $passwordHash;
                $usuarioParams[':contrasena_confirmada'] = $passwordHash;
            }
            $sql .= " WHERE id_usuario = :id";
            $this->db->prepare($sql)->execute($usuarioParams);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function eliminarUsuarioAdministrativo($id) {
        $this->assertUsuarioEditable($id);
        $stmt = $this->db->prepare("
            UPDATE usuarios
            SET activo = 0
            WHERE id_usuario = :id AND activo = 1
        ");

        return $stmt->execute([':id' => $id]);
    }

    private function datosPersonaUsuario($datos) {
        return [
            ':ci' => !empty($datos['ci']) ? trim($datos['ci']) : null,
            ':nombre' => trim($datos['nombre']),
            ':apellido' => trim($datos['apellido']),
            ':email' => trim($datos['email']),
            ':celular' => !empty($datos['celular']) ? trim($datos['celular']) : null,
            ':fecha_nacimiento' => !empty($datos['fecha_nacimiento']) ? $datos['fecha_nacimiento'] : null,
            ':genero' => $datos['genero'],
            ':direccion' => !empty($datos['direccion']) ? trim($datos['direccion']) : null,
            ':ciudad' => !empty($datos['ciudad']) ? trim($datos['ciudad']) : 'Santa Cruz',
            ':pais' => !empty($datos['pais']) ? trim($datos['pais']) : 'Bolivia'
        ];
    }

    private function assertUsuarioEditable($id) {
        if ((int)$id === ADMIN_PROTECTED_USER_ID) {
            throw new RuntimeException('La cuenta administradora principal no se puede modificar ni eliminar.');
        }
    }

    // RNF de seguridad: bloqueo temporal tras intentos fallidos
    public function minutosBloqueo($usuario) {
        $stmt = $this->db->prepare("SELECT CEIL(TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta) / 60) FROM usuarios WHERE nombre_usuario = :u AND bloqueado_hasta > NOW()");
        $stmt->execute([':u' => $usuario]);
        return (int)$stmt->fetchColumn();
    }

    public function registrarIntentoFallido($usuario) {
        $stmt = $this->db->prepare("SELECT intentos_fallidos FROM usuarios WHERE nombre_usuario = :u");
        $stmt->execute([':u' => $usuario]);
        $actual = $stmt->fetchColumn();
        if ($actual === false) {
            return null;
        }
        $nuevos = (int)$actual + 1;
        if ($nuevos >= MAX_INTENTOS_LOGIN) {
            $this->db->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL " . (int)MINUTOS_BLOQUEO . " MINUTE) WHERE nombre_usuario = :u")->execute([':u' => $usuario]);
            return 0;
        }
        $this->db->prepare("UPDATE usuarios SET intentos_fallidos = :n WHERE nombre_usuario = :u")->execute([':n' => $nuevos, ':u' => $usuario]);
        return MAX_INTENTOS_LOGIN - $nuevos;
    }
}
