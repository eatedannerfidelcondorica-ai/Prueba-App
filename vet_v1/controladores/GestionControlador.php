<?php
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Reporte.php';
require_once __DIR__ . '/../modelos/Factura.php';
require_once __DIR__ . '/../modelos/Inventario.php';
require_once __DIR__ . '/../modelos/Propietario.php';
require_once __DIR__ . '/../modelos/Historial.php';
require_once __DIR__ . '/../modelos/Cita.php';

class GestionControlador extends Controlador {
    // Pantalla de presentación del sistema (pública)
    public function inicio(): void {
        $this->vista('inicio', ['tituloPagina' => 'Bienvenido']);
    }

    public function dashboard(): void {
        $p = new Panel();
        $this->vista('dashboard', ['ind' => $p->indicadores(), 'citas' => $p->proximasCitas(), 'dosis' => $p->proximasDosis(),
            'stock' => (new Producto())->stockBajo(), 'urgentes' => (new Cita())->urgentesPendientes(), 'tituloPagina' => 'Panel principal']);
    }

    public function reportes(): void {
        $desde = get('desde', date('Y-01-01'));
        $hasta = get('hasta', date('Y-m-d'));
        if (!fechaValida($desde) || !fechaValida($hasta) || $desde > $hasta) {
            flash('Rango de fechas no válido; se muestra el año en curso.', 'warning');
            $desde = date('Y-01-01'); $hasta = date('Y-m-d');
        }
        $r = new Reporte();
        $this->vista('reportes/index', [
            'desde' => $desde, 'hasta' => $hasta, 'tot' => $r->totales($desde, $hasta),
            'ingresosMes' => $r->ingresosPorMes($desde, $hasta), 'metodos' => $r->ingresosPorMetodo($desde, $hasta),
            'servicios' => $r->serviciosDemandados($desde, $hasta), 'citas' => $r->citasPorEstado($desde, $hasta),
            'vets' => $r->atencionesPorVeterinario($desde, $hasta), 'especies' => $r->especies(),
            'cobrar' => $r->cuentasPorCobrar(), 'stock' => (new Producto())->stockBajo(), 'tituloPagina' => 'Reportes',
        ]);
    }

    public function roles(): void {
        $this->vista('roles/index', ['roles' => (new Rol())->listar(), 'tituloPagina' => 'Roles y permisos']);
    }

    // Ficha del propietario con sus mascotas asociadas y su historial de pagos (RF07, HU04, HU28)
    public function propietarioVer(): void {
        $id = idGet();
        $prop = $id ? (new Propietario())->obtenerPorId($id) : null;
        if (!$prop) { flash('El propietario no existe.', 'error'); redirigir('propietarios'); }
        $f = new Factura();
        $this->vista('propietarios/ver', ['p' => $prop, 'mascotas' => (new Propietario())->mascotasDe($id),
            'facturas' => $f->listar(['propietario' => $id]), 'pagos' => $f->listarPagos($id), 'tituloPagina' => 'Propietario']);
    }
}
