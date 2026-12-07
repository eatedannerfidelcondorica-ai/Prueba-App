<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', $prod ? 'Kardex: ' . $prod['nombre'] : 'Movimientos de inventario', 'fas fa-exchange-alt', $prod ? 'Stock actual: ' . $prod['stock'] . ' ' . $prod['unidad_medida'] . ' · Mínimo: ' . $prod['stock_minimo'] : 'Últimos movimientos de entrada, salida y ajuste.',
    '<a href="' . url('inventario') . '" class="btn btn-light"><i class="fas fa-arrow-left"></i> Inventario</a>') ?>
<div class="row g-4">
    <?php if ($prod): ?>
    <div class="col-xl-4 no-print"><section class="card card-custom panel">
        <h3><i class="fas fa-plus-circle"></i>Registrar movimiento</h3>
        <form method="POST" action="<?= e(url('inventario_movimiento')) ?>" class="needs-validation" novalidate><?= csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$prod['id_producto'] ?>">
            <div class="mb-2"><label class="form-label small fw-semibold req">Tipo</label><select name="tipo" class="form-select"><option>Entrada</option><option>Salida</option><option value="Ajuste">Ajuste (conteo físico)</option></select></div>
            <div class="mb-2"><label class="form-label small fw-semibold req">Cantidad</label><input type="number" name="cantidad" min="0" class="form-control" required></div>
            <div class="mb-2"><label class="form-label small fw-semibold req">Motivo</label><input name="motivo" class="form-control" required placeholder="Compra a proveedor, uso en consulta…"></div>
            <div class="mb-3"><label class="form-label small fw-semibold">Referencia</label><input name="referencia" class="form-control" placeholder="N° de nota / factura de compra"></div>
            <button class="btn btn-accento w-100"><i class="fas fa-save"></i> Registrar</button>
        </form>
    </section></div>
    <?php endif; ?>
    <div class="<?= $prod ? 'col-xl-8' : 'col-12' ?>"><section class="card card-custom data-card">
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Fecha</th><?php if (!$prod): ?><th>Producto</th><?php endif; ?><th>Tipo</th><th>Cantidad</th><th>Saldo</th><th>Motivo</th><th>Ref.</th><th>Usuario</th></tr></thead><tbody>
            <?php foreach ($movimientos as $mv): ?>
                <tr><td class="text-nowrap"><small><?= fmtFecha($mv['fecha_movimiento'], true) ?></small></td><?php if (!$prod): ?><td><a href="<?= e(url('inventario_kardex', ['id' => $mv['id_producto']])) ?>"><?= e($mv['producto']) ?></a></td><?php endif; ?>
                <td><?= badgeEstado($mv['tipo']) ?></td><td><?= ($mv['tipo'] === 'Salida' ? '−' : ($mv['tipo'] === 'Entrada' ? '+' : '=')) . (int)$mv['cantidad'] ?></td><td><strong><?= (int)$mv['stock_resultante'] ?></strong></td>
                <td><small><?= e($mv['motivo']) ?></small></td><td><small><?= e($mv['referencia'] ?? '') ?></small></td><td><small><?= e($mv['nombre_usuario'] ?? '') ?></small></td></tr>
            <?php endforeach; ?>
            <?php if (!$movimientos): ?><tr><td colspan="8" class="empty-state">Sin movimientos.</td></tr><?php endif; ?>
            </tbody></table></div>
    </section></div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
