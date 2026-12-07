<?php require __DIR__ . '/../../inc/layout_inicio.php';
$acc = '<a href="' . url('inventario_kardex') . '" class="btn btn-outline-primary"><i class="fas fa-exchange-alt"></i> Movimientos</a>';
if (esAdmin()) $acc .= '<a href="' . url('inventario_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Nuevo producto</a>'; ?>
<?= encabezado('Comercial', 'Inventario', 'fas fa-boxes', 'Control de existencias de medicamentos, vacunas, materiales y productos de venta.', $acc) ?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><a href="<?= e(url('inventario')) ?>" class="stat-card"><span class="module-icon icon-blue"><i class="fas fa-cubes"></i></span><div><span class="stat-value"><?= count($productos) ?></span><span class="stat-label">Productos listados</span></div></a></div>
    <div class="col-md-4"><a href="<?= e(url('inventario', ['filtro' => 'bajo'])) ?>" class="stat-card"><span class="module-icon icon-red"><i class="fas fa-exclamation-triangle"></i></span><div><span class="stat-value"><?= (int)$bajos ?></span><span class="stat-label">Bajo stock mínimo (RN11)</span></div></a></div>
    <div class="col-md-4"><div class="stat-card"><span class="module-icon icon-green"><i class="fas fa-coins"></i></span><div><span class="stat-value"><?= bs($valorizado) ?></span><span class="stat-label">Inventario valorizado (costo)</span></div></div></div>
</div>
<section class="card card-custom data-card">
    <?php $sel = '<select class="form-select" onchange="location.href=\'' . e(url('inventario')) . '&filtro=\'+encodeURIComponent(this.value)">' . opcionesLista(array_merge(['bajo'], $categorias), $filtro, 'Todas las categorías') . '</select>'; ?>
    <?= buscador('tablaInv', 'Buscar producto, código o proveedor…', str_replace('>bajo<', '>⚠ Solo stock bajo<', $sel)) ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaInv">
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Stock</th><th>Mínimo</th><th>P. compra</th><th>P. venta</th><th>Vence</th><th class="text-end">Acciones</th></tr></thead><tbody>
        <?php foreach ($productos as $p): ?>
            <tr class="<?= $p['bajo'] ? 'table-danger' : '' ?>"><td><small class="text-muted"><?= e($p['codigo']) ?></small></td><td><strong><?= e($p['nombre']) ?></strong><br><small class="text-muted"><?= e($p['proveedor'] ?? '') ?></small></td>
            <td><?= e($p['categoria']) ?></td><td><strong><?= (int)$p['stock'] ?></strong> <small><?= e($p['unidad_medida']) ?></small> <?= $p['bajo'] ? '<span class="badge text-bg-danger">Reponer</span>' : '' ?></td>
            <td><?= (int)$p['stock_minimo'] ?></td><td><?= bs($p['precio_compra']) ?></td><td><?= (float)$p['precio_venta'] > 0 ? bs($p['precio_venta']) : '<small class="text-muted">Uso interno</small>' ?></td><td><small><?= fmtFecha($p['fecha_vencimiento']) ?></small></td>
            <td class="text-end text-nowrap">
                <a href="<?= e(url('inventario_kardex', ['id' => $p['id_producto']])) ?>" class="btn btn-sm btn-outline-success" title="Kardex / registrar movimiento"><i class="fas fa-exchange-alt"></i></a>
                <?php if (esAdmin()): ?><a href="<?= e(url('inventario_editar', ['id' => $p['id_producto']])) ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fas fa-edit"></i></a>
                <?= botonPost('inventario_eliminar', ['id' => $p['id_producto']], '<i class="fa fa-trash"></i>', 'btn btn-sm btn-outline-danger', '¿Desactivar el producto?', 'Desactivar') ?><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        <?php if (!$productos): ?><tr class="empty-row"><td colspan="9" class="empty-state">No hay productos para el filtro seleccionado.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
