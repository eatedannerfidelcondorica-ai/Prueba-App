<?php
require_once __DIR__ . '/Controlador.php';
require_once __DIR__ . '/../modelos/Inventario.php';
require_once __DIR__ . '/../modelos/Estetica.php';
require_once __DIR__ . '/../modelos/Factura.php';
require_once __DIR__ . '/../modelos/Catalogo.php';

// Estética, inventario, servicios, facturación y pagos
class ComercialControlador extends Controlador {

    // ---------- ESTÉTICA (RF18, HU20) ----------
    public function esteticas(): void {
        $this->vista('esteticas/index', ['registros' => (new Estetica())->listar(), 'tituloPagina' => 'Estética']);
    }

    public function esteticaCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['id_mascota' => get('mascota'), 'fecha_servicio' => date('Y-m-d\TH:i')];
        $materiales = [];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_servicio', 'fecha_servicio', 'tipo_servicio', 'nivel_pelaje', 'productos_utilizados', 'duracion_estimada', 'observaciones', 'calificacion']);
            $error = requeridos(['id_mascota' => 'Mascota', 'id_servicio' => 'Servicio', 'tipo_servicio' => 'Tipo de servicio', 'fecha_servicio' => 'Fecha']);
            if (!$error && !in_array($datos['tipo_servicio'], Estetica::TIPOS, true)) $error = 'Tipo de servicio no válido.';
            foreach ((array)($_POST['material'] ?? []) as $idProd => $cant) {
                $c = (int)$cant;
                if ($c < 0) $error = 'Las cantidades de materiales no pueden ser negativas.';
                if ($c > 0) $materiales[(int)$idProd] = $c;
            }
            if (!$error) {
                try {
                    $datos['fecha_servicio'] = str_replace('T', ' ', $datos['fecha_servicio']);
                    (new Estetica())->crear($datos, $materiales, $this->usuarioId());
                    flash('Servicio de estética registrado' . ($materiales ? ' y materiales descontados del inventario.' : '.'));
                    redirigir('esteticas');
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        $this->vista('esteticas/form', ['datos' => $datos, 'error' => $error, 'materiales' => $materiales, 'mascotas' => $cat->mascotas(),
            'servicios' => $cat->servicios('Estética'), 'productos' => $cat->productos('Material estético'), 'tipos' => Estetica::TIPOS, 'tituloPagina' => 'Registrar servicio de estética']);
    }

    // ---------- INVENTARIO (RF19–RF21) ----------
    public function inventario(): void {
        $p = new Producto();
        $this->vista('inventario/index', ['productos' => $p->listar(get('filtro')), 'filtro' => get('filtro'), 'bajos' => count($p->stockBajo()),
            'valorizado' => $p->valorizado(), 'categorias' => Producto::CATEGORIAS, 'tituloPagina' => 'Inventario']);
    }

    public function inventarioCrear(): void { $this->productoForm(null); }
    public function inventarioEditar(): void {
        $id = idGet();
        $prod = $id ? (new Producto())->obtener($id) : null;
        if (!$prod) { flash('El producto no existe.', 'error'); redirigir('inventario'); }
        $this->productoForm($prod);
    }

    private function productoForm(?array $prod): void {
        $error = null;
        $datos = $prod ?: ['unidad_medida' => 'Unidad', 'stock' => 0, 'stock_minimo' => 5, 'precio_compra' => '0.00', 'precio_venta' => '0.00'];
        if ($this->esPost()) {
            $datos = $this->datosPost(['codigo', 'nombre', 'categoria', 'unidad_medida', 'stock', 'stock_minimo', 'precio_compra', 'precio_venta', 'proveedor', 'fecha_vencimiento']);
            $error = requeridos(['codigo' => 'Código', 'nombre' => 'Nombre', 'categoria' => 'Categoría', 'unidad_medida' => 'Unidad']);
            if (!$error && !in_array($datos['categoria'], Producto::CATEGORIAS, true)) $error = 'Categoría no válida.';
            if (!$error && (!is_numeric($datos['stock_minimo']) || (int)$datos['stock_minimo'] < 0 || (!$prod && (!is_numeric($datos['stock']) || (int)$datos['stock'] < 0)))) $error = 'Stock y stock mínimo deben ser números mayores o iguales a 0.';
            if (!$error && (!is_numeric($datos['precio_compra']) || !is_numeric($datos['precio_venta']) || $datos['precio_compra'] < 0 || $datos['precio_venta'] < 0)) $error = 'Los precios deben ser valores numéricos positivos.';
            if (!$error && $datos['fecha_vencimiento'] !== '' && !fechaValida($datos['fecha_vencimiento'])) $error = 'Fecha de vencimiento no válida.';
            if (!$error) {
                try {
                    $m = new Producto();
                    if ($prod) { $m->actualizar((int)$prod['id_producto'], $datos); flash('Producto actualizado correctamente.'); }
                    else { $m->crear($datos, $this->usuarioId()); flash('Producto registrado en el inventario.'); }
                    redirigir('inventario');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $error = 'El código "' . $datos['codigo'] . '" ya está registrado.';
                }
            }
        }
        $this->vista('inventario/form', ['prod' => $prod, 'datos' => $datos, 'error' => $error, 'categorias' => Producto::CATEGORIAS, 'tituloPagina' => $prod ? 'Editar producto' : 'Nuevo producto']);
    }

    public function inventarioMovimiento(): void {
        $id = idPost();
        $tipo = post('tipo');
        $cant = (int)post('cantidad');
        $motivo = post('motivo');
        if (!$id || !in_array($tipo, ['Entrada', 'Salida', 'Ajuste'], true) || $cant < ($tipo === 'Ajuste' ? 0 : 1) || $motivo === '') {
            flash('Complete tipo, cantidad (mayor a 0) y motivo del movimiento.', 'error');
            redirigir('inventario_kardex', ['id' => (int)$id]);
        }
        try {
            $nuevo = (new Producto())->moverStock($id, $tipo, $cant, $motivo, post('referencia') ?: null, $this->usuarioId());
            flash('Movimiento registrado. Stock actual: ' . $nuevo . '.');
        } catch (DomainException | RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
        redirigir('inventario_kardex', ['id' => $id]);
    }

    public function inventarioKardex(): void {
        $id = idGet();
        $m = new Producto();
        $prod = $id ? $m->obtener($id) : null;
        $this->vista('inventario/kardex', ['prod' => $prod, 'movimientos' => $m->movimientos($id ?: null, $id ? 200 : 80), 'tituloPagina' => 'Movimientos de inventario']);
    }

    public function inventarioEliminar(): void {
        $id = idPost();
        if ($id) { (new Producto())->desactivar($id); flash('Producto desactivado del inventario.', 'warning'); }
        redirigir('inventario');
    }

    // ---------- SERVICIOS ----------
    public function servicios(): void {
        $s = new Servicio();
        $editar = idGet() ? $s->obtener(idGet()) : null;
        $error = null;
        if ($this->esPost()) {
            $d = $this->datosPost(['nombre_servicio', 'descripcion', 'precio_base', 'categoria', 'activo']);
            $id = idPost();
            if (!esAdmin()) $error = 'Solo el administrador puede modificar precios.';
            elseif ($d['nombre_servicio'] === '' || !is_numeric($d['precio_base']) || (float)$d['precio_base'] <= 0) $error = 'Nombre y precio (mayor a 0) son obligatorios.';
            elseif (!in_array($d['categoria'], Servicio::CATEGORIAS, true)) $error = 'Categoría no válida.';
            if (!$error) { $s->guardar($id, $d); flash($id ? 'Servicio actualizado.' : 'Servicio registrado.'); redirigir('servicios'); }
            $editar = $d + ['id_servicio' => $id];
        }
        $this->vista('servicios/index', ['servicios' => $s->listar(), 'editar' => $editar, 'error' => $error, 'categorias' => Servicio::CATEGORIAS, 'tituloPagina' => 'Servicios y precios']);
    }

    // ---------- FACTURACIÓN (RF22) ----------
    public function facturas(): void {
        $this->vista('facturas/index', ['facturas' => (new Factura())->listar(['estado' => get('estado')]), 'estado' => get('estado'), 'tituloPagina' => 'Facturación']);
    }

    public function facturaCrear(): void {
        $cat = new Catalogo();
        $error = null;
        $datos = ['metodo_pago' => 'Efectivo', 'id_mascota' => get('mascota')];
        if ($this->esPost()) {
            $datos = $this->datosPost(['id_mascota', 'id_veterinario', 'nit_factura', 'razon_social', 'metodo_pago', 'observaciones', 'pago_inicial', 'referencia']);
            $items = [];
            $tipos = (array)($_POST['item_tipo'] ?? []);
            foreach ($tipos as $i => $tipo) {
                $idItem = (int)($_POST['item_id'][$i] ?? 0);
                $cant = (int)($_POST['item_cantidad'][$i] ?? 0);
                $desc = (float)($_POST['item_descuento'][$i] ?? 0);
                if (!$idItem) continue;
                if (!in_array($tipo, ['servicio', 'producto'], true) || $cant < 1 || $desc < 0) { $error = 'Revise los ítems: la cantidad debe ser al menos 1 y el descuento no puede ser negativo.'; break; }
                $items[] = ['tipo' => $tipo, 'id' => $idItem, 'cantidad' => $cant, 'descuento' => $desc];
            }
            $error = $error ?? requeridos(['id_mascota' => 'Mascota', 'metodo_pago' => 'Método de pago']);
            if (!$error && !$items) $error = 'Agregue al menos un servicio o producto a la factura.';
            if (!$error && !in_array($datos['metodo_pago'], Factura::METODOS, true)) $error = 'Método de pago no válido.';
            if (!$error && $datos['nit_factura'] !== '' && !preg_match('/^\d{4,15}$/', $datos['nit_factura'])) $error = 'El NIT/CI debe contener solo números (4 a 15 dígitos).';
            if (!$error && $datos['pago_inicial'] !== '' && (!is_numeric($datos['pago_inicial']) || (float)$datos['pago_inicial'] < 0)) $error = 'El pago inicial no es válido.';
            if (!$error) {
                $prop = (new Catalogo())->valorPropietarioDeMascota((int)$datos['id_mascota']);
                if (!$prop) $error = 'La mascota seleccionada no tiene propietario activo.';
            }
            if (!$error) {
                try {
                    $datos['id_propietario'] = $prop;
                    $pago = $datos['pago_inicial'] !== '' ? ['monto' => (float)$datos['pago_inicial'], 'referencia' => $datos['referencia']] : null;
                    $id = (new Factura())->emitir($datos, $items, $pago, $this->usuarioId());
                    flash('Factura N° ' . str_pad((string)$id, 6, '0', STR_PAD_LEFT) . ' emitida correctamente.');
                    redirigir('factura_ver', ['id' => $id]);
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        $this->vista('facturas/form', ['datos' => $datos, 'error' => $error, 'mascotas' => $cat->mascotas(), 'veterinarios' => $cat->veterinarios(),
            'servicios' => $cat->servicios(), 'productos' => array_filter($cat->productos(), static fn($p) => (float)$p['precio_venta'] > 0),
            'metodos' => Factura::METODOS, 'tituloPagina' => 'Emitir factura', 'scriptsExtra' => '']);
    }

    public function facturaVer(): void {
        $id = idGet();
        $f = new Factura();
        $fac = $id ? $f->obtener($id) : null;
        if (!$fac) { flash('La factura no existe.', 'error'); redirigir('facturas'); }
        $this->vista('facturas/ver', ['f' => $fac, 'detalle' => $f->detalle($id), 'pagos' => $f->pagos($id), 'metodos' => Factura::METODOS, 'tituloPagina' => 'Factura N° ' . $id]);
    }

    public function facturaPagar(): void {
        $id = idPost();
        $monto = post('monto');
        $metodo = post('metodo_pago');
        if (!$id || !is_numeric($monto) || (float)$monto <= 0 || !in_array($metodo, Factura::METODOS, true)) {
            flash('Ingrese un monto mayor a 0 y un método de pago válido.', 'error');
            redirigir('factura_ver', ['id' => (int)$id]);
        }
        try {
            (new Factura())->registrarPago($id, round((float)$monto, 2), $metodo, post('referencia'), post('observaciones'), $this->usuarioId());
            flash('Pago de ' . bs($monto) . ' registrado correctamente.');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirigir('factura_ver', ['id' => $id]);
    }

    public function facturaAnular(): void {
        $id = idPost();
        try {
            (new Factura())->anular((int)$id, $this->usuarioId());
            flash('Factura anulada. Los productos se devolvieron al inventario.', 'warning');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirigir('factura_ver', ['id' => (int)$id]);
    }

    // ---------- PAGOS (RF23, RF24, HU28) ----------
    public function pagos(): void {
        $prop = get('propietario') !== '' ? (int)get('propietario') : null;
        $f = new Factura();
        $this->vista('pagos/index', ['pagos' => $f->listarPagos($prop), 'propietario' => $prop, 'propietarios' => (new Catalogo())->propietarios(),
            'pendientes' => array_merge($f->listar(['estado' => 'Pendiente']), $f->listar(['estado' => 'Parcial'])), 'tituloPagina' => 'Pagos']);
    }
}
