<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', $prod ? 'Editar producto' : 'Nuevo producto', 'fas fa-box-open', $prod ? 'El stock solo cambia mediante movimientos registrados (RN10).' : 'El stock inicial se registra como un movimiento de entrada.') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e($prod ? url('inventario_editar', ['id' => $prod['id_producto']]) : url('inventario_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="req">Código</label><input name="codigo" class="form-control" required maxlength="20" value="<?= e($datos['codigo'] ?? '') ?>" placeholder="MED-010"></div>
            <div class="col-md-8 mb-3"><label class="req">Nombre</label><input name="nombre" class="form-control" required maxlength="100" value="<?= e($datos['nombre'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="req">Categoría</label><select name="categoria" class="form-select" required><?= opcionesLista($categorias, $datos['categoria'] ?? '', 'Seleccione…') ?></select></div>
            <div class="col-md-4 mb-3"><label class="req">Unidad</label><input name="unidad_medida" class="form-control" required value="<?= e($datos['unidad_medida'] ?? 'Unidad') ?>"></div>
            <div class="col-md-4 mb-3"><label>Proveedor</label><input name="proveedor" class="form-control" value="<?= e($datos['proveedor'] ?? '') ?>"></div>
            <?php if (!$prod): ?><div class="col-md-3 mb-3"><label class="req">Stock inicial</label><input type="number" min="0" name="stock" class="form-control" required value="<?= e($datos['stock'] ?? 0) ?>"></div><?php endif; ?>
            <div class="col-md-3 mb-3"><label class="req">Stock mínimo</label><input type="number" min="0" name="stock_minimo" class="form-control" required value="<?= e($datos['stock_minimo'] ?? 5) ?>"></div>
            <div class="col-md-3 mb-3"><label>Precio compra (Bs)</label><input type="number" step="0.01" min="0" name="precio_compra" class="form-control" value="<?= e($datos['precio_compra'] ?? '0') ?>"></div>
            <div class="col-md-3 mb-3"><label>Precio venta (Bs)</label><input type="number" step="0.01" min="0" name="precio_venta" class="form-control" value="<?= e($datos['precio_venta'] ?? '0') ?>"><div class="form-hint">0 = uso interno</div></div>
            <div class="col-md-4 mb-3"><label>Vencimiento</label><input type="date" name="fecha_vencimiento" class="form-control" value="<?= e($datos['fecha_vencimiento'] ?? '') ?>"></div>
        </div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Guardar</button><a href="<?= e(url('inventario')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
