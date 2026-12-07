<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', 'Facturación', 'fas fa-file-invoice-dollar', 'Facturas emitidas con cálculo automático de subtotal, IVA (13 %) y total.',
    '<a href="' . url('factura_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Emitir factura</a>') ?>
<section class="card card-custom data-card">
    <?php $sel = '<select class="form-select" onchange="location.href=\'' . e(url('facturas')) . '&estado=\'+encodeURIComponent(this.value)">' . opcionesLista(['Pagado', 'Pendiente', 'Parcial', 'Anulado'], $estado, 'Todos los estados') . '</select>'; ?>
    <?= buscador('tablaFac', 'Buscar por N°, propietario, mascota o NIT…', $sel) ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaFac">
        <thead><tr><th>N°</th><th>Fecha</th><th>Propietario</th><th>Mascota</th><th>NIT/CI</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th><th></th></tr></thead><tbody>
        <?php foreach ($facturas as $f): $saldo = $f['estado_pago'] === 'Anulado' ? 0 : $f['total'] - $f['pagado']; ?>
            <tr><td><strong><?= str_pad((string)$f['id_factura'], 6, '0', STR_PAD_LEFT) ?></strong></td><td class="text-nowrap"><?= fmtFecha($f['fecha_emision']) ?></td><td><?= e($f['propietario']) ?></td><td><?= e($f['mascota']) ?></td>
            <td><small><?= e($f['nit_factura'] ?? '—') ?></small></td><td><?= bs($f['total']) ?></td><td><?= bs($f['pagado']) ?></td><td class="<?= $saldo > 0 ? 'text-danger fw-semibold' : '' ?>"><?= bs($saldo) ?></td><td><?= badgeEstado($f['estado_pago']) ?></td>
            <td class="text-end"><a href="<?= e(url('factura_ver', ['id' => $f['id_factura']])) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td></tr>
        <?php endforeach; ?>
        <?php if (!$facturas): ?><tr class="empty-row"><td colspan="10" class="empty-state">Sin facturas.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
