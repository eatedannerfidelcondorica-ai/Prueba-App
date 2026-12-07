<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', 'Pagos', 'fas fa-cash-register', 'Consulta de pagos registrados y cuentas por cobrar (RF23, RF24, HU28).') ?>
<div class="row g-4">
    <div class="col-xl-8"><section class="card card-custom data-card">
        <form method="GET" class="toolbar no-print"><input type="hidden" name="action" value="pagos">
            <div class="search-box"><i class="fas fa-search"></i><input type="search" class="form-control" placeholder="Buscar…" data-table-search="#tablaPagos"></div>
            <div class="filters"><select name="propietario" class="form-select" onchange="this.form.submit()"><option value="">Todos los propietarios</option>
                <?php foreach ($propietarios as $p): ?><option value="<?= (int)$p['id_propietario'] ?>" <?= $propietario === (int)$p['id_propietario'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
        </form>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaPagos">
            <thead><tr><th>Fecha</th><th>Factura</th><th>Propietario</th><th>Método</th><th>Referencia</th><th class="text-end">Monto</th></tr></thead><tbody>
            <?php $suma = 0; foreach ($pagos as $p): $suma += $p['monto']; ?>
                <tr><td class="text-nowrap"><?= fmtFecha($p['fecha_pago'], true) ?></td><td><a href="<?= e(url('factura_ver', ['id' => $p['id_factura']])) ?>">N° <?= str_pad((string)$p['id_factura'], 6, '0', STR_PAD_LEFT) ?></a></td>
                <td><?= e($p['propietario']) ?><br><small class="text-muted"><?= e($p['mascota']) ?></small></td><td><?= e($p['metodo_pago']) ?></td><td><small><?= e($p['referencia'] ?? '') ?></small></td><td class="text-end fw-semibold"><?= bs($p['monto']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$pagos): ?><tr class="empty-row"><td colspan="6" class="empty-state">Sin pagos.</td></tr><?php endif; ?>
            </tbody><tfoot><tr><td colspan="5" class="text-end fw-bold">Total</td><td class="text-end fw-bold"><?= bs($suma) ?></td></tr></tfoot></table></div>
    </section></div>
    <div class="col-xl-4"><section class="card card-custom panel">
        <h3><i class="fas fa-hourglass-half"></i>Cuentas por cobrar</h3>
        <ul class="list-compact">
        <?php foreach ($pendientes as $f): ?><li><span><a href="<?= e(url('factura_ver', ['id' => $f['id_factura']])) ?>">N° <?= str_pad((string)$f['id_factura'], 6, '0', STR_PAD_LEFT) ?></a> · <?= e($f['propietario']) ?><br><?= badgeEstado($f['estado_pago']) ?></span><strong class="text-danger"><?= bs($f['total'] - $f['pagado']) ?></strong></li><?php endforeach; ?>
        <?php if (!$pendientes): ?><li class="text-muted">No hay saldos pendientes.</li><?php endif; ?>
        </ul>
    </section></div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
