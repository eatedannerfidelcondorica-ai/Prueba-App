<?php require __DIR__ . '/../../inc/layout_inicio.php';
$num = str_pad((string)$f['id_factura'], 6, '0', STR_PAD_LEFT);
$saldo = $f['estado_pago'] === 'Anulado' ? 0 : round($f['total'] - $f['pagado'], 2); ?>
<?= encabezado('Comercial', 'Factura N° ' . $num, 'fas fa-file-invoice', '',
    '<button onclick="window.print()" class="btn btn-light"><i class="fas fa-print"></i> Imprimir</button><a href="' . url('facturas') . '" class="btn btn-light"><i class="fas fa-arrow-left"></i> Volver</a>') ?>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="card card-custom invoice">
            <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
                <div><h4 class="fw-bold mb-0"><i class="fas fa-paw text-success"></i> Clínica Veterinaria "Mundo Animal"</h4><small class="text-muted">El Alto – Bolivia · DataMaster 3.0</small></div>
                <div class="text-end"><div class="fs-5 fw-bold">FACTURA N° <?= $num ?></div><div><?= fmtFecha($f['fecha_emision'], true) ?></div><?= badgeEstado($f['estado_pago']) ?></div>
            </div>
            <div class="info-grid mb-4">
                <div><small>Señor(es)</small><span><?= e($f['razon_social'] ?: $f['propietario']) ?></span></div>
                <div><small>NIT / CI</small><span><?= e($f['nit_factura'] ?: ($f['ci'] ?? '—')) ?></span></div>
                <div><small>Mascota</small><span><?= e($f['mascota'] . ' (' . $f['especie'] . ')') ?></span></div>
                <div><small>Atendido por</small><span><?= e($f['veterinario'] ?? '—') ?></span></div>
            </div>
            <table class="table"><thead class="table-light"><tr><th>Cant.</th><th>Descripción</th><th class="text-end">P. unit.</th><th class="text-end">Desc.</th><th class="text-end">Importe</th></tr></thead><tbody>
                <?php foreach ($detalle as $d): ?><tr><td><?= (int)$d['cantidad'] ?></td><td><?= e($d['descripcion']) ?> <?= $d['id_producto'] ? '<span class="badge text-bg-light border">producto</span>' : '' ?></td><td class="text-end"><?= bs($d['precio_unitario']) ?></td><td class="text-end"><?= bs($d['descuento']) ?></td><td class="text-end"><?= bs($d['total_item']) ?></td></tr><?php endforeach; ?>
            </tbody><tfoot>
                <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end"><?= bs($f['subtotal']) ?></td></tr>
                <tr><td colspan="4" class="text-end">IVA 13 %</td><td class="text-end"><?= bs($f['iva']) ?></td></tr>
                <tr class="fw-bold fs-5"><td colspan="4" class="text-end">TOTAL</td><td class="text-end"><?= bs($f['total']) ?></td></tr>
                <tr><td colspan="4" class="text-end">Pagado</td><td class="text-end text-success"><?= bs($f['pagado']) ?></td></tr>
                <tr><td colspan="4" class="text-end">Saldo</td><td class="text-end <?= $saldo > 0 ? 'text-danger fw-bold' : '' ?>"><?= bs($saldo) ?></td></tr>
            </tfoot></table>
            <?php if ($f['observaciones']): ?><small class="text-muted">Obs.: <?= e($f['observaciones']) ?></small><?php endif; ?>
        </section>
    </div>
    <div class="col-xl-4 no-print">
        <?php if ($saldo > 0 && puede('pagos')): ?>
        <section class="card card-custom panel mb-4">
            <h3><i class="fas fa-cash-register"></i>Registrar pago</h3>
            <form method="POST" action="<?= e(url('factura_pagar')) ?>" class="needs-validation" novalidate><?= csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$f['id_factura'] ?>">
                <div class="mb-2"><label class="form-label small fw-semibold req">Monto (máx. <?= bs($saldo) ?>)</label><input type="number" step="0.01" min="0.01" max="<?= $saldo ?>" name="monto" class="form-control" value="<?= $saldo ?>" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold req">Método</label><select name="metodo_pago" class="form-select"><?= opcionesLista($metodos, 'Efectivo') ?></select></div>
                <div class="mb-2"><input name="referencia" class="form-control" placeholder="Referencia"></div>
                <div class="mb-3"><input name="observaciones" class="form-control" placeholder="Observaciones"></div>
                <button class="btn btn-success w-100"><i class="fas fa-check"></i> Registrar pago</button>
            </form>
        </section>
        <?php endif; ?>
        <section class="card card-custom panel mb-4">
            <h3><i class="fas fa-history"></i>Pagos registrados</h3>
            <ul class="list-compact">
            <?php foreach ($pagos as $p): ?><li><span><?= fmtFecha($p['fecha_pago'], true) ?><br><small class="text-muted"><?= e($p['metodo_pago']) ?> · <?= e($p['nombre_usuario'] ?? '') ?></small></span><strong><?= bs($p['monto']) ?></strong></li><?php endforeach; ?>
            <?php if (!$pagos): ?><li class="text-muted">Aún no hay pagos.</li><?php endif; ?>
            </ul>
        </section>
        <?php if ($f['estado_pago'] !== 'Anulado' && (float)$f['pagado'] == 0.0): ?>
            <?= botonPost('factura_anular', ['id' => $f['id_factura']], '<i class="fas fa-ban"></i> Anular factura', 'btn btn-outline-danger w-100', '¿Anular la factura N° ' . $num . '? Los productos volverán al inventario.') ?>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
