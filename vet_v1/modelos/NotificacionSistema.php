<?php
require_once __DIR__ . '/Modelo.php';

// Avisos internos (campanita): lo que el propietario confirmó, canceló o reprogramó por WhatsApp
class NotificacionSistema extends Modelo {
    public function crear(string $tipo, string $titulo, string $detalle = '', ?int $idCita = null): int {
        $this->ejecutar("INSERT INTO notificaciones_sistema (tipo, titulo, detalle, id_cita) VALUES (?,?,?,?)", [$tipo, mb_substr($titulo, 0, 150, 'UTF-8'), $detalle, $idCita]);
        return (int)$this->db->lastInsertId();
    }

    public function noLeidas(): int {
        return (int)$this->valor("SELECT COUNT(*) FROM notificaciones_sistema WHERE leida = 0");
    }

    public function desde(int $id): array {
        return $this->todos("SELECT id_aviso, tipo, titulo, detalle, id_cita, fecha FROM notificaciones_sistema WHERE id_aviso > ? ORDER BY id_aviso LIMIT 10", [$id]);
    }

    public function ultimoId(): int {
        return (int)$this->valor("SELECT COALESCE(MAX(id_aviso), 0) FROM notificaciones_sistema");
    }

    public function listar(int $limite = 100): array {
        return $this->todos("SELECT n.*, m.nombre AS mascota, c.fecha_cita, c.estado AS estado_cita FROM notificaciones_sistema n
            LEFT JOIN citas c ON c.id_cita = n.id_cita LEFT JOIN mascotas m ON m.id_mascota = c.id_mascota
            ORDER BY n.id_aviso DESC LIMIT " . (int)$limite);
    }

    public function marcarLeidas(): void {
        $this->ejecutar("UPDATE notificaciones_sistema SET leida = 1 WHERE leida = 0");
    }
}
