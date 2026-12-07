<?php
require_once __DIR__ . '/../config/database.php';

class Veterinario {
    private $db;
    
    public function __construct() { 
        $this->db = Database::getInstance()->getConnection(); 
    }

    public function listarTodos() {
        $stmt = $this->db->query("
            SELECT
                v.id_veterinario,
                v.id_persona,
                v.especialidad,
                v.matricula_profesional,
                v.fecha_contratacion,
                p.ci,
                p.nombre,
                p.apellido,
                p.email,
                p.celular,
                p.ciudad
            FROM veterinarios v
            INNER JOIN personas p ON p.id_persona = v.id_persona
            WHERE v.activo = 1 AND p.activo = 1
            ORDER BY p.apellido, p.nombre
        ");
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("
            SELECT v.*, p.ci, p.nombre, p.apellido, p.email, p.celular,
                   p.fecha_nacimiento, p.genero, p.direccion, p.ciudad, p.pais
            FROM veterinarios v
            INNER JOIN personas p ON p.id_persona = v.id_persona
            WHERE v.id_veterinario = :id AND v.activo = 1 AND p.activo = 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function crear($datos) {
        $this->db->beginTransaction();

        try {
            $personaId = $this->crearPersona($datos);
            $stmt = $this->db->prepare("
                INSERT INTO veterinarios (id_persona, especialidad, matricula_profesional, fecha_contratacion)
                VALUES (:id_persona, :especialidad, :matricula, :fecha_contratacion)
            ");
            $stmt->execute([
                ':id_persona' => $personaId,
                ':especialidad' => !empty($datos['especialidad']) ? trim($datos['especialidad']) : null,
                ':matricula' => !empty($datos['matricula']) ? trim($datos['matricula']) : null,
                ':fecha_contratacion' => !empty($datos['fecha_contratacion']) ? $datos['fecha_contratacion'] : null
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

    public function actualizar($id, $datos) {
        $this->db->beginTransaction();

        try {
            $veterinario = $this->db->prepare("
                SELECT id_persona FROM veterinarios
                WHERE id_veterinario = :id AND activo = 1
                FOR UPDATE
            ");
            $veterinario->execute([':id' => $id]);
            $personaId = $veterinario->fetchColumn();
            if ($personaId === false) {
                throw new RuntimeException('El veterinario solicitado no está activo.');
            }

            $this->actualizarPersona($personaId, $datos);
            $stmt = $this->db->prepare("
                UPDATE veterinarios
                SET especialidad = :especialidad,
                    matricula_profesional = :matricula,
                    fecha_contratacion = :fecha_contratacion
                WHERE id_veterinario = :id AND activo = 1
            ");
            $stmt->execute([
                ':especialidad' => !empty($datos['especialidad']) ? trim($datos['especialidad']) : null,
                ':matricula' => !empty($datos['matricula']) ? trim($datos['matricula']) : null,
                ':fecha_contratacion' => !empty($datos['fecha_contratacion']) ? $datos['fecha_contratacion'] : null,
                ':id' => $id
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

    private function crearPersona($datos) {
        $stmt = $this->db->prepare("
            INSERT INTO personas
                (ci, nombre, apellido, email, celular, fecha_nacimiento,
                 genero, direccion, ciudad, pais)
            VALUES
                (:ci, :nombre, :apellido, :email, :celular, :fecha_nacimiento,
                 :genero, :direccion, :ciudad, :pais)
        ");
        $stmt->execute($this->datosPersona($datos));
        return $this->db->lastInsertId();
    }

    private function actualizarPersona($id, $datos) {
        $params = $this->datosPersona($datos);
        $params[':id_persona'] = $id;
        $stmt = $this->db->prepare("
            UPDATE personas
            SET ci = :ci, nombre = :nombre, apellido = :apellido, email = :email,
                celular = :celular, fecha_nacimiento = :fecha_nacimiento,
                genero = :genero, direccion = :direccion, ciudad = :ciudad, pais = :pais
            WHERE id_persona = :id_persona
        ");
        $stmt->execute($params);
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

    public function eliminar($id) {
        $stmt = $this->db->prepare("UPDATE veterinarios SET activo = 0 WHERE id_veterinario = :id");
        return $stmt->execute([':id' => $id]);
    }
}