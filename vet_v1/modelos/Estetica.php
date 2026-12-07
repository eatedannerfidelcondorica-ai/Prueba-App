<?php
require_once __DIR__ . '/Inventario.php';

// Servicios de estética con consumo de materiales (RF18, HU19, HU20)
class Estetica extends Modelo {
    public const TIPOS = ['Baño','Corte de pelo','Corte de uñas','Limpieza de oídos','Cepillado dental','Peinado','Deslanado','Otro'];
    public function listar(): array {
        return $this->todos("SELECT e.*, m.nombre AS mascota, m.especie, CONCAT(pp.nombre,' ',pp.apellido) AS propietario, s.nombre_servicio, s.precio_base,
                (SELECT GROUP_CONCAT(CONCAT(p.nombre,' x',em.cantidad) SEPARATOR ', ') FROM estetica_materiales em JOIN productos p ON p.id_producto = em.id_producto WHERE em.id_estetica = e.id_estetica) AS materiales
            FROM esteticas e JOIN mascotas m ON m.id_mascota = e.id_mascota
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN servicios s ON s.id_servicio = e.id_servicio ORDER BY e.fecha_servicio DESC");
    }

    public function crear(array $d, array $materiales, int $usuario): int {
        return $this->transaccion(function () use ($d, $materiales, $usuario) {
            $this->ejecutar("INSERT INTO esteticas (id_mascota, id_servicio, fecha_servicio, tipo_servicio, nivel_pelaje, productos_utilizados, duracion_estimada, observaciones, calificacion)
                VALUES (?,?,?,?,?,?,?,?,?)", [$d['id_mascota'], $d['id_servicio'], $d['fecha_servicio'], $d['tipo_servicio'], self::nulo($d['nivel_pelaje'] ?? ''),
                self::nulo($d['productos_utilizados'] ?? ''), self::nulo($d['duracion_estimada'] ?? ''), self::nulo($d['observaciones'] ?? ''), self::nulo($d['calificacion'] ?? '')]);
            $id = (int)$this->db->lastInsertId();
            $inv = new Producto();
            foreach ($materiales as $idProd => $cant) {
                $this->ejecutar("INSERT INTO estetica_materiales (id_estetica, id_producto, cantidad) VALUES (?,?,?)", [$id, $idProd, $cant]);
                $inv->moverStock($idProd, 'Salida', $cant, 'Consumo en servicio de estética', 'EST-' . $id, $usuario, false);
            }
            return $id;
        });
    }
}
