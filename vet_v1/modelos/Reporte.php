<?php
require_once __DIR__ . '/Modelo.php';

// Reportes y consultas (RF25, RN15: solo lectura)
class Reporte extends Modelo {
    public function ingresosPorMes(string $desde, string $hasta): array {
        return $this->todos("SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS mes, SUM(monto) AS total, COUNT(*) AS pagos
            FROM pagos WHERE DATE(fecha_pago) BETWEEN ? AND ? GROUP BY mes ORDER BY mes", [$desde, $hasta]);
    }
    public function ingresosPorMetodo(string $desde, string $hasta): array {
        return $this->todos("SELECT metodo_pago, SUM(monto) AS total, COUNT(*) AS n FROM pagos WHERE DATE(fecha_pago) BETWEEN ? AND ? GROUP BY metodo_pago ORDER BY total DESC", [$desde, $hasta]);
    }
    public function serviciosDemandados(string $desde, string $hasta): array {
        return $this->todos("SELECT d.descripcion, SUM(d.cantidad) AS cantidad, SUM(d.total_item) AS importe
            FROM detalle_factura d JOIN facturas f ON f.id_factura = d.id_factura
            WHERE f.estado_pago <> 'Anulado' AND DATE(f.fecha_emision) BETWEEN ? AND ?
            GROUP BY d.descripcion ORDER BY cantidad DESC, importe DESC LIMIT 10", [$desde, $hasta]);
    }
    public function citasPorEstado(string $desde, string $hasta): array {
        return $this->todos("SELECT estado, COUNT(*) AS total FROM citas WHERE DATE(fecha_cita) BETWEEN ? AND ? GROUP BY estado ORDER BY total DESC", [$desde, $hasta]);
    }
    public function atencionesPorVeterinario(string $desde, string $hasta): array {
        return $this->todos("SELECT CONCAT(p.nombre,' ',p.apellido) AS veterinario, COUNT(c.id_consulta) AS consultas
            FROM veterinarios v JOIN personas p ON p.id_persona = v.id_persona
            LEFT JOIN consultas c ON c.id_veterinario = v.id_veterinario AND DATE(c.fecha_consulta) BETWEEN ? AND ?
            WHERE v.activo = 1 GROUP BY v.id_veterinario ORDER BY consultas DESC", [$desde, $hasta]);
    }
    public function especies(): array {
        return $this->todos("SELECT especie, COUNT(*) AS total FROM mascotas WHERE activo = 1 GROUP BY especie ORDER BY total DESC");
    }
    public function cuentasPorCobrar(): array {
        return $this->todos("SELECT f.id_factura, CONCAT(p.nombre,' ',p.apellido) AS propietario, f.total, v.pagado, v.saldo, f.estado_pago, f.fecha_emision
            FROM vista_saldo_facturas v JOIN facturas f ON f.id_factura = v.id_factura
            JOIN propietarios pr ON pr.id_propietario = f.id_propietario JOIN personas p ON p.id_persona = pr.id_persona
            WHERE f.estado_pago IN ('Pendiente','Parcial') ORDER BY v.saldo DESC");
    }
    public function totales(string $desde, string $hasta): array {
        return [
            'ingresos'  => (float)$this->valor("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE DATE(fecha_pago) BETWEEN ? AND ?", [$desde, $hasta]),
            'facturas'  => (int)$this->valor("SELECT COUNT(*) FROM facturas WHERE estado_pago <> 'Anulado' AND DATE(fecha_emision) BETWEEN ? AND ?", [$desde, $hasta]),
            'consultas' => (int)$this->valor("SELECT COUNT(*) FROM consultas WHERE DATE(fecha_consulta) BETWEEN ? AND ?", [$desde, $hasta]),
            'citas'     => (int)$this->valor("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) BETWEEN ? AND ?", [$desde, $hasta]),
            'por_cobrar'=> (float)$this->valor("SELECT COALESCE(SUM(saldo),0) FROM vista_saldo_facturas WHERE estado_pago IN ('Pendiente','Parcial')"),
        ];
    }
}

class Panel extends Modelo {
    public function indicadores(): array {
        return [
            'mascotas'      => (int)$this->valor("SELECT COUNT(*) FROM mascotas WHERE activo = 1"),
            'propietarios'  => (int)$this->valor("SELECT COUNT(*) FROM propietarios WHERE activo = 1"),
            'citas_hoy'     => (int)$this->valor("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = CURDATE() AND estado NOT IN ('Cancelada')"),
            'citas_proximas'=> (int)$this->valor("SELECT COUNT(*) FROM citas WHERE fecha_cita >= NOW() AND estado IN ('Agendada','Confirmada')"),
            'hospitalizados'=> (int)$this->valor("SELECT COUNT(*) FROM hospitalizaciones WHERE estado = 'Activa'"),
            'stock_bajo'    => (int)$this->valor("SELECT COUNT(*) FROM vista_stock_bajo"),
            'por_cobrar'    => (float)$this->valor("SELECT COALESCE(SUM(saldo),0) FROM vista_saldo_facturas WHERE estado_pago IN ('Pendiente','Parcial')"),
            'ingresos_mes'  => (float)$this->valor("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE DATE_FORMAT(fecha_pago,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')"),
        ];
    }
    // RF26 / HU29 / HU30: recordatorios
    public function proximasCitas(int $limite = 6): array {
        return $this->todos("SELECT c.id_cita, c.fecha_cita, c.estado, c.motivo, m.nombre AS mascota, CONCAT(pv.nombre,' ',pv.apellido) AS veterinario, pp.celular
            FROM citas c JOIN mascotas m ON m.id_mascota = c.id_mascota
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
            JOIN veterinarios v ON v.id_veterinario = c.id_veterinario JOIN personas pv ON pv.id_persona = v.id_persona
            WHERE c.fecha_cita >= CURDATE() AND c.estado IN ('Agendada','Confirmada') ORDER BY c.fecha_cita LIMIT " . (int)$limite);
    }
    public function proximasDosis(int $dias = 30): array {
        return $this->todos("SELECT 'Vacuna' AS tipo, va.nombre_vacuna AS producto, va.fecha_proxima_dosis AS fecha, m.nombre AS mascota, m.id_mascota, pp.celular
                FROM vacunas va JOIN mascotas m ON m.id_mascota = va.id_mascota JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                WHERE va.fecha_proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            UNION ALL
            SELECT 'Desparasitación', d.nombre_producto, d.fecha_proxima_dosis, m.nombre, m.id_mascota, pp.celular
                FROM desparacitaciones d JOIN mascotas m ON m.id_mascota = d.id_mascota JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas pp ON pp.id_persona = pr.id_persona
                WHERE d.fecha_proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY fecha LIMIT 8", [$dias, $dias]);
    }
}

class Rol extends Modelo {
    public function listar(): array {
        return $this->todos("SELECT r.*, (SELECT COUNT(*) FROM usuarios u WHERE u.id_rol = r.id_rol AND u.activo = 1) AS usuarios FROM roles r ORDER BY r.id_rol");
    }
}
