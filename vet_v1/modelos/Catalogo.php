<?php
require_once __DIR__ . '/Modelo.php';

// Listas reutilizables para los formularios (selects)
class Catalogo extends Modelo {
    public function mascotas(): array {
        return $this->todos("
            SELECT m.id_mascota, m.nombre, m.especie, CONCAT(p.nombre, ' ', p.apellido) AS propietario
            FROM mascotas m
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario
            JOIN personas p ON p.id_persona = pr.id_persona
            WHERE m.activo = 1 ORDER BY m.nombre");
    }

    public function veterinarios(): array {
        return $this->todos("
            SELECT v.id_veterinario, CONCAT(p.nombre, ' ', p.apellido) AS nombre, v.especialidad
            FROM veterinarios v JOIN personas p ON p.id_persona = v.id_persona
            WHERE v.activo = 1 ORDER BY p.apellido");
    }

    public function propietarios(): array {
        return $this->todos("
            SELECT pr.id_propietario, CONCAT(p.nombre, ' ', p.apellido) AS nombre, p.ci
            FROM propietarios pr JOIN personas p ON p.id_persona = pr.id_persona
            WHERE pr.activo = 1 ORDER BY p.apellido");
    }

    public function servicios(?string $categoria = null): array {
        if ($categoria) {
            return $this->todos("SELECT * FROM servicios WHERE activo = 1 AND categoria = ? ORDER BY nombre_servicio", [$categoria]);
        }
        return $this->todos("SELECT * FROM servicios WHERE activo = 1 ORDER BY categoria, nombre_servicio");
    }

    public function productos(?string $categoria = null): array {
        if ($categoria) {
            return $this->todos("SELECT * FROM productos WHERE activo = 1 AND categoria = ? ORDER BY nombre", [$categoria]);
        }
        return $this->todos("SELECT * FROM productos WHERE activo = 1 ORDER BY nombre");
    }

    public function veterinarioDeUsuario(int $idUsuario): ?int {
        $v = $this->valor("SELECT id_veterinario FROM usuarios WHERE id_usuario = ?", [$idUsuario]);
        return $v ? (int)$v : null;
    }

    public function valorPropietarioDeMascota(int $idMascota): ?int {
        $v = $this->valor("SELECT m.id_propietario FROM mascotas m JOIN propietarios pr ON pr.id_propietario = m.id_propietario WHERE m.id_mascota = ? AND m.activo = 1 AND pr.activo = 1", [$idMascota]);
        return $v ? (int)$v : null;
    }
}
