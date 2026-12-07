<?php
require_once __DIR__ . '/../config/database.php';

class Mascota {
    private $db;
    
    public function __construct() { 
        $this->db = Database::getInstance()->getConnection(); 
    }

    public function listarTodas() {
        $stmt = $this->db->query("SELECT * FROM vista_mascotas_completo");
        return $stmt->fetchAll();
    }

    public function listarPropietariosActivos() {
        $stmt = $this->db->query("
            SELECT pr.id_propietario, p.nombre, p.apellido, p.ci, p.celular
            FROM propietarios pr
            INNER JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 AND p.activo = 1
            ORDER BY p.apellido, p.nombre
        ");

        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT * FROM mascotas WHERE id_mascota = :id AND activo = 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function crear($datos) {
        $sql = "INSERT INTO mascotas
                    (id_propietario, nombre, especie, raza, sexo, fecha_nacimiento, color, peso, esterilizado, numero_chip)
                VALUES
                    (:id_prop, :nombre, :especie, :raza, :sexo, :fecha_nacimiento, :color, :peso, :esterilizado, :numero_chip)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($this->datosMascota($datos));
    }

    public function actualizar($id, $datos) {
        $sql = "UPDATE mascotas
                SET id_propietario = :id_prop, nombre = :nombre, especie = :especie,
                    raza = :raza, sexo = :sexo, fecha_nacimiento = :fecha_nacimiento,
                    color = :color, peso = :peso, esterilizado = :esterilizado, numero_chip = :numero_chip
                WHERE id_mascota = :id AND activo = 1";
        $params = $this->datosMascota($datos);
        $params[':id'] = $id;

        return $this->db->prepare($sql)->execute($params);
    }

    public function eliminar($id) {
        $stmt = $this->db->prepare("UPDATE mascotas SET activo = 0 WHERE id_mascota = :id");
        return $stmt->execute([':id' => $id]);
    }

    private function datosMascota($datos) {
        return [
            ':id_prop' => $datos['id_propietario'] ?? null,
            ':nombre' => trim($datos['nombre'] ?? ''),
            ':especie' => $datos['especie'] ?? null,
            ':raza' => !empty($datos['raza']) ? trim($datos['raza']) : null,
            ':sexo' => $datos['sexo'] ?? null,
            ':fecha_nacimiento' => !empty($datos['fecha_nacimiento']) ? $datos['fecha_nacimiento'] : null,
            ':color' => !empty($datos['color']) ? trim($datos['color']) : null,
            ':peso' => ($datos['peso'] ?? '') !== '' ? $datos['peso'] : null,
            ':esterilizado' => isset($datos['esterilizado']) ? 1 : 0,
            ':numero_chip' => !empty($datos['numero_chip']) ? trim($datos['numero_chip']) : null
        ];
    }
}