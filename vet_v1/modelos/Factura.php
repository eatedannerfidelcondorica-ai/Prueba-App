<?php
require_once __DIR__ . '/Inventario.php';

// Facturación y pagos (RF22–RF24, RN12)
class Factura extends Modelo {
    public const METODOS = ['Efectivo','QR Simple','Transferencia','Tarjeta Débito','Tarjeta Crédito','Cheque','Otro'];

    public function listar(array $f = []): array {
        $sql = "SELECT f.*, CONCAT(pp.nombre,' ',pp.apellido) AS propietario, m.nombre AS mascota,
                       COALESCE((SELECT SUM(pg.monto) FROM pagos pg WHERE pg.id_factura = f.id_factura),0) AS pagado
                FROM facturas f JOIN propietarios pr ON pr.id_propietario = f.id_propietario
                JOIN personas pp ON pp.id_persona = pr.id_persona JOIN mascotas m ON m.id_mascota = f.id_mascota WHERE 1=1";
        $p = [];
        if (!empty($f['estado'])) { $sql .= " AND f.estado_pago = ?"; $p[] = $f['estado']; }
        if (!empty($f['propietario'])) { $sql .= " AND f.id_propietario = ?"; $p[] = $f['propietario']; }
        return $this->todos($sql . " ORDER BY f.fecha_emision DESC, f.id_factura DESC", $p);
    }

    public function obtener(int $id) {
        return $this->uno("SELECT f.*, CONCAT(pp.nombre,' ',pp.apellido) AS propietario, pp.ci, pp.celular, pp.direccion, m.nombre AS mascota, m.especie,
                CONCAT(pv.nombre,' ',pv.apellido) AS veterinario,
                COALESCE((SELECT SUM(pg.monto) FROM pagos pg WHERE pg.id_factura = f.id_factura),0) AS pagado
            FROM facturas f JOIN propietarios pr ON pr.id_propietario = f.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN mascotas m ON m.id_mascota = f.id_mascota
            LEFT JOIN veterinarios v ON v.id_veterinario = f.id_veterinario LEFT JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE f.id_factura = ?", [$id]);
    }

    public function detalle(int $id): array {
        return $this->todos("SELECT * FROM detalle_factura WHERE id_factura = ? ORDER BY id_detalle", [$id]);
    }

    public function pagos(int $id): array {
        return $this->todos("SELECT pg.*, u.nombre_usuario FROM pagos pg LEFT JOIN usuarios u ON u.id_usuario = pg.id_usuario WHERE pg.id_factura = ? ORDER BY pg.fecha_pago", [$id]);
    }

    /**
     * Emite la factura. $items = [['tipo'=>'servicio'|'producto','id'=>int,'cantidad'=>int,'descuento'=>float], ...]
     * Los precios se toman de la BD (no del navegador). Los productos descuentan stock (RN10).
     */
    public function emitir(array $cab, array $items, ?array $pagoInicial, int $usuario): int {
        return $this->transaccion(function () use ($cab, $items, $pagoInicial, $usuario) {
            $lineas = [];
            $subtotal = 0.0;
            foreach ($items as $it) {
                if ($it['tipo'] === 'servicio') {
                    $s = $this->uno("SELECT nombre_servicio AS nombre, precio_base AS precio FROM servicios WHERE id_servicio = ? AND activo = 1", [$it['id']]);
                } else {
                    $s = $this->uno("SELECT nombre, precio_venta AS precio FROM productos WHERE id_producto = ? AND activo = 1", [$it['id']]);
                }
                if (!$s) throw new DomainException('Uno de los ítems seleccionados ya no está disponible.');
                $bruto = $it['cantidad'] * (float)$s['precio'];
                if ($it['descuento'] > $bruto) throw new DomainException('El descuento de "' . $s['nombre'] . '" supera el importe del ítem.');
                $lineas[] = $it + ['nombre' => $s['nombre'], 'precio' => (float)$s['precio']];
                $subtotal += $bruto - $it['descuento'];
            }
            $iva = round($subtotal * IVA_PORCENTAJE, 2);
            $total = round($subtotal + $iva, 2);

            $this->ejecutar("INSERT INTO facturas (id_mascota, id_propietario, id_veterinario, nit_factura, razon_social, subtotal, iva, total, metodo_pago, estado_pago, observaciones)
                VALUES (?,?,?,?,?,?,?,?,?,'Pendiente',?)", [$cab['id_mascota'], $cab['id_propietario'], self::nulo($cab['id_veterinario'] ?? ''),
                self::nulo($cab['nit_factura'] ?? ''), self::nulo($cab['razon_social'] ?? ''), round($subtotal, 2), $iva, $total, $cab['metodo_pago'], self::nulo($cab['observaciones'] ?? '')]);
            $idF = (int)$this->db->lastInsertId();

            $inv = new Producto();
            foreach ($lineas as $l) {
                $this->ejecutar("INSERT INTO detalle_factura (id_factura, id_servicio, id_producto, descripcion, cantidad, precio_unitario, descuento, total_item) VALUES (?,?,?,?,?,?,?,0)",
                    [$idF, $l['tipo'] === 'servicio' ? $l['id'] : null, $l['tipo'] === 'producto' ? $l['id'] : null, $l['nombre'], $l['cantidad'], $l['precio'], $l['descuento']]);
                if ($l['tipo'] === 'producto') {
                    $inv->moverStock($l['id'], 'Salida', $l['cantidad'], 'Venta facturada', 'FAC-' . $idF, $usuario, false);
                }
            }
            if ($pagoInicial && $pagoInicial['monto'] > 0) {
                $this->registrarPagoInterno($idF, $pagoInicial['monto'], $cab['metodo_pago'], $pagoInicial['referencia'] ?? null, 'Pago al emitir', $usuario);
            }
            return $idF;
        });
    }

    public function registrarPago(int $idF, float $monto, string $metodo, ?string $ref, ?string $obs, int $usuario): void {
        $this->transaccion(function () use ($idF, $monto, $metodo, $ref, $obs, $usuario) {
            $this->registrarPagoInterno($idF, $monto, $metodo, $ref, $obs, $usuario);
        });
    }

    private function registrarPagoInterno(int $idF, float $monto, string $metodo, ?string $ref, ?string $obs, int $usuario): void {
        $f = $this->uno("SELECT total, estado_pago, COALESCE((SELECT SUM(monto) FROM pagos WHERE id_factura = ?),0) AS pagado FROM facturas WHERE id_factura = ? FOR UPDATE", [$idF, $idF]);
        if (!$f) throw new DomainException('La factura no existe.');
        if ($f['estado_pago'] === 'Anulado') throw new DomainException('No se pueden registrar pagos en una factura anulada.');
        $saldo = round((float)$f['total'] - (float)$f['pagado'], 2);
        if ($saldo <= 0) throw new DomainException('La factura ya está pagada en su totalidad.');
        if ($monto > $saldo + 0.001) throw new DomainException('El monto (' . bs($monto) . ') supera el saldo pendiente (' . bs($saldo) . ').');
        $this->ejecutar("INSERT INTO pagos (id_factura, monto, metodo_pago, referencia, observaciones, id_usuario) VALUES (?,?,?,?,?,?)",
            [$idF, $monto, $metodo, self::nulo((string)$ref), self::nulo((string)$obs), $usuario]);
        $nuevoPagado = (float)$f['pagado'] + $monto;
        $estado = $nuevoPagado + 0.001 >= (float)$f['total'] ? 'Pagado' : 'Parcial';
        $this->ejecutar("UPDATE facturas SET estado_pago = ? WHERE id_factura = ?", [$estado, $idF]);
    }

    public function anular(int $idF, int $usuario): void {
        $this->transaccion(function () use ($idF, $usuario) {
            $f = $this->uno("SELECT estado_pago FROM facturas WHERE id_factura = ? FOR UPDATE", [$idF]);
            if (!$f) throw new DomainException('La factura no existe.');
            if ($f['estado_pago'] === 'Anulado') throw new DomainException('La factura ya estaba anulada.');
            if ((float)$this->valor("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE id_factura = ?", [$idF]) > 0) {
                throw new DomainException('No se puede anular: la factura tiene pagos registrados.');
            }
            $inv = new Producto();
            foreach ($this->todos("SELECT id_producto, cantidad FROM detalle_factura WHERE id_factura = ? AND id_producto IS NOT NULL", [$idF]) as $d) {
                $inv->moverStock((int)$d['id_producto'], 'Entrada', (int)$d['cantidad'], 'Devolución por anulación de factura', 'FAC-' . $idF, $usuario, false);
            }
            $this->ejecutar("UPDATE facturas SET estado_pago = 'Anulado' WHERE id_factura = ?", [$idF]);
        });
    }

    public function listarPagos(?int $propietario = null): array {
        $sql = "SELECT pg.*, f.total, f.estado_pago, CONCAT(pp.nombre,' ',pp.apellido) AS propietario, m.nombre AS mascota, u.nombre_usuario
                FROM pagos pg JOIN facturas f ON f.id_factura = pg.id_factura
                JOIN propietarios pr ON pr.id_propietario = f.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                JOIN mascotas m ON m.id_mascota = f.id_mascota LEFT JOIN usuarios u ON u.id_usuario = pg.id_usuario";
        $p = [];
        if ($propietario) { $sql .= " WHERE f.id_propietario = ?"; $p[] = $propietario; }
        return $this->todos($sql . " ORDER BY pg.fecha_pago DESC, pg.id_pago DESC", $p);
    }

    public function pendientes(): array {
        return $this->listar(['estado' => 'Pendiente']) + [];
    }
}
