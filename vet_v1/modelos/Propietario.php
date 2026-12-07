<?php
require_once __DIR__ . '/../config/database.php';

class Propietario {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function listarTodos() {
        $stmt = $this->db->query("
            SELECT pr.id_propietario, pr.id_persona, p.ci, p.nombre, p.apellido,
                   p.email, p.celular, p.ciudad
            FROM propietarios pr
            INNER JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND p.activo = 1
            ORDER BY p.apellido, p.nombre
        ");

        return $stmt->fetchAll();
    }

    public function listarActivos() {
        return $this->listarTodos();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("
            SELECT pr.id_propietario, pr.id_persona, p.ci, p.nombre, p.apellido,
                   p.email, p.celular, p.fecha_nacimiento, p.genero,
                   p.direccion, p.ciudad, p.pais
            FROM propietarios pr
            INNER JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.id_propietario = :id AND pr.activo = 1 AND p.activo = 1
        ");
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    public function crear($datos) {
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
            $persona->execute($this->datosPersona($datos));

            $propietario = $this->db->prepare("INSERT INTO propietarios (id_persona) VALUES (:id_persona)");
            $propietario->execute([':id_persona' => $this->db->lastInsertId()]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizar($id, $datos) {
        $this->db->beginTransaction();

        try {
            $lookup = $this->db->prepare("
                SELECT id_persona FROM propietarios
                WHERE id_propietario = :id AND activo = 1
                FOR UPDATE
            ");
            $lookup->execute([':id' => $id]);
            $personaId = $lookup->fetchColumn();
            if ($personaId === false) {
                throw new RuntimeException('El propietario solicitado no está activo.');
            }

            $params = $this->datosPersona($datos);
            $params[':id_persona'] = $personaId;
            $update = $this->db->prepare("
                UPDATE personas
                SET ci = :ci, nombre = :nombre, apellido = :apellido, email = :email,
                    celular = :celular, fecha_nacimiento = :fecha_nacimiento,
                    genero = :genero, direccion = :direccion, ciudad = :ciudad, pais = :pais
                WHERE id_persona = :id_persona
            ");
            $update->execute($params);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function eliminar($id) {
        $stmt = $this->db->prepare("UPDATE propietarios SET activo = 0 WHERE id_propietario = :id");
        return $stmt->execute([':id' => $id]);
    }

    private function datosPersona($datos) {
        return [
            ':ci' => !empty($datos['ci']) ? trim($datos['ci']) : null,
            ':nombre' => trim($datos['nombre'] ?? ''),
            ':apellido' => trim($datos['apellido'] ?? ''),
            ':email' => trim($datos['email'] ?? ''),
            ':celular' => !empty($datos['celular']) ? trim($datos['celular']) : null,
            ':fecha_nacimiento' => !empty($datos['fecha_nacimiento']) ? $datos['fecha_nacimiento'] : null,
            ':genero' => $datos['genero'] ?? 'Prefiero no decir',
            ':direccion' => !empty($datos['direccion']) ? trim($datos['direccion']) : null,
            ':ciudad' => !empty($datos['ciudad']) ? trim($datos['ciudad']) : 'Santa Cruz',
            ':pais' => !empty($datos['pais']) ? trim($datos['pais']) : 'Bolivia'
        ];
    }

    public function mascotasDe($id) {
        $stmt = $this->db->prepare("SELECT * FROM mascotas WHERE id_propietario = :id AND activo = 1 ORDER BY nombre");
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    public function listarConMascotas() {
        return $this->db->query("
            SELECT pr.id_propietario, p.ci, p.nombre, p.apellido, p.email, p.celular, p.ciudad,
                   (SELECT COUNT(*) FROM mascotas m WHERE m.id_propietario = pr.id_propietario AND m.activo = 1) AS n_mascotas,
                   (SELECT GROUP_CONCAT(m.nombre SEPARATOR ', ') FROM mascotas m WHERE m.id_propietario = pr.id_propietario AND m.activo = 1) AS mascotas
            FROM propietarios pr INNER JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND p.activo = 1 ORDER BY p.apellido, p.nombre")->fetchAll();
    }

    public function tieneMascotasActivas($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM mascotas WHERE id_propietario = :id AND activo = 1");
        $stmt->execute([':id' => $id]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
