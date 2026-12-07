<?php
require_once __DIR__ . '/Modelo.php';

// Inventario (RF19–RF21, RN10, RN11)
class Producto extends Modelo {
    public const CATEGORIAS = ['Medicamento','Vacuna','Antiparasitario','Material estético','Alimento','Accesorio','Insumo clínico','Otro'];

    public function listar(string $filtro = ''): array {
        $sql = "SELECT *, (stock <= stock_minimo) AS bajo FROM productos WHERE activo = 1";
        if ($filtro === 'bajo') $sql .= " AND stock <= stock_minimo";
        elseif (in_array($filtro, self::CATEGORIAS, true)) { return $this->todos($sql . " AND categoria = ? ORDER BY nombre", [$filtro]); }
        return $this->todos($sql . " ORDER BY bajo DESC, nombre");
    }
    public function obtener(int $id) { return $this->uno("SELECT * FROM productos WHERE id_producto = ? AND activo = 1", [$id]); }

    public function crear(array $d, int $usuario): int {
        return $this->transaccion(function () use ($d, $usuario) {
            $this->ejecutar("INSERT INTO productos (codigo, nombre, categoria, unidad_medida, stock, stock_minimo, precio_compra, precio_venta, proveedor, fecha_vencimiento)
                VALUES (?,?,?,?,?,?,?,?,?,?)", [$d['codigo'], $d['nombre'], $d['categoria'], $d['unidad_medida'], (int)$d['stock'], (int)$d['stock_minimo'],
                $d['precio_compra'], $d['precio_venta'], self::nulo($d['proveedor'] ?? ''), self::nulo($d['fecha_vencimiento'] ?? '')]);
            $id = (int)$this->db->lastInsertId();
            if ((int)$d['stock'] > 0) {
                $this->ejecutar("INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, stock_resultante, motivo, referencia, id_usuario) VALUES (?,?,?,?,?,?,?)",
                    [$id, 'Entrada', (int)$d['stock'], (int)$d['stock'], 'Stock inicial al registrar producto', 'ALTA', $usuario]);
            }
            return $id;
        });
    }

    public function actualizar(int $id, array $d): bool {
        return $this->ejecutar("UPDATE productos SET codigo=?, nombre=?, categoria=?, unidad_medida=?, stock_minimo=?, precio_compra=?, precio_venta=?, proveedor=?, fecha_vencimiento=? WHERE id_producto=?",
            [$d['codigo'], $d['nombre'], $d['categoria'], $d['unidad_medida'], (int)$d['stock_minimo'], $d['precio_compra'], $d['precio_venta'],
            self::nulo($d['proveedor'] ?? ''), self::nulo($d['fecha_vencimiento'] ?? ''), $id]);
    }

    public function desactivar(int $id): bool {
        return $this->ejecutar("UPDATE productos SET activo = 0 WHERE id_producto = ?", [$id]);
    }

    // RN10: el stock solo cambia mediante movimientos registrados (dentro de una transacción externa o propia)
    public function moverStock(int $id, string $tipo, int $cantidad, string $motivo, ?string $ref, ?int $usuario, bool $propiaTransaccion = true): int {
        $fn = function () use ($id, $tipo, $cantidad, $motivo, $ref, $usuario) {
            $actual = $this->valor("SELECT stock FROM productos WHERE id_producto = ? AND activo = 1 FOR UPDATE", [$id]);
            if ($actual === false) throw new RuntimeException('El producto no existe o está inactivo.');
            $actual = (int)$actual;
            if ($tipo === 'Entrada') $nuevo = $actual + $cantidad;
            elseif ($tipo === 'Salida') $nuevo = $actual - $cantidad;
            else $nuevo = $cantidad; // Ajuste: cantidad = conteo físico
            if ($nuevo < 0) {
                $nombre = $this->valor("SELECT nombre FROM productos WHERE id_producto = ?", [$id]);
                throw new DomainException("Stock insuficiente de \"$nombre\": disponible $actual, solicitado $cantidad.");
            }
            $this->ejecutar("UPDATE productos SET stock = ? WHERE id_producto = ?", [$nuevo, $id]);
            $this->ejecutar("INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, stock_resultante, motivo, referencia, id_usuario) VALUES (?,?,?,?,?,?,?)",
                [$id, $tipo, $cantidad, $nuevo, $motivo, $ref, $usuario]);
            return $nuevo;
        };
        return $propiaTransaccion ? $this->transaccion($fn) : $fn();
    }

    public function movimientos(?int $id = null, int $limite = 60): array {
        $sql = "SELECT mv.*, p.nombre AS producto, p.codigo, p.unidad_medida, u.nombre_usuario
                FROM movimientos_inventario mv JOIN productos p ON p.id_producto = mv.id_producto
                LEFT JOIN usuarios u ON u.id_usuario = mv.id_usuario";
        $p = [];
        if ($id) { $sql .= " WHERE mv.id_producto = ?"; $p[] = $id; }
        return $this->todos($sql . " ORDER BY mv.fecha_movimiento DESC, mv.id_movimiento DESC LIMIT " . (int)$limite, $p);
    }

    public function stockBajo(): array {
        return $this->todos("SELECT * FROM vista_stock_bajo ORDER BY faltante DESC");
    }

    public function valorizado(): float {
        return (float)$this->valor("SELECT COALESCE(SUM(stock * precio_compra),0) FROM productos WHERE activo = 1");
    }
}

class Servicio extends Modelo {
    public const CATEGORIAS = ['Consulta','Vacunación','Cirugía','Laboratorio','Estética','Hospitalización','Otro'];
    public function listar(): array { return $this->todos("SELECT s.*, (SELECT COUNT(*) FROM detalle_factura d WHERE d.id_servicio = s.id_servicio) AS veces_facturado FROM servicios s ORDER BY activo DESC, categoria, nombre_servicio"); }
    public function obtener(int $id) { return $this->uno("SELECT * FROM servicios WHERE id_servicio = ?", [$id]); }
    public function guardar(?int $id, array $d): bool {
        if ($id) {
            return $this->ejecutar("UPDATE servicios SET nombre_servicio=?, descripcion=?, precio_base=?, categoria=?, activo=? WHERE id_servicio=?",
                [$d['nombre_servicio'], self::nulo($d['descripcion'] ?? ''), $d['precio_base'], $d['categoria'], (int)($d['activo'] ?? 1), $id]);
        }
        return $this->ejecutar("INSERT INTO servicios (nombre_servicio, descripcion, precio_base, categoria) VALUES (?,?,?,?)",
            [$d['nombre_servicio'], self::nulo($d['descripcion'] ?? ''), $d['precio_base'], $d['categoria']]);
    }
}
