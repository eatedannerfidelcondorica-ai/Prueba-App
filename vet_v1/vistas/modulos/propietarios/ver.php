<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Ficha del propietario', $p['nombre'] . ' ' . $p['apellido'], 'fas fa-id-card', 'Datos de contacto, mascotas asociadas e historial de pagos.',
    '<a href="' . url('mascota_crear', ['propietario' => $p['id_propietario']]) . '" class="btn btn-accento"><i class="fas fa-paw"></i> Agregar mascota</a>'
    . '<a href="' . url('propietario_editar', ['id' => $p['id_propietario']]) . '" class="btn btn-outline-primary"><i class="fas fa-edit"></i> Editar</a>'
    . '<a href="' . url('propietarios') . '" class="btn btn-light"><i class="fas fa-arrow-left"></i> Volver</a>') ?>
<section class="card card-custom panel mb-4">
    <div class="info-grid">
        <div><small>CI</small><span><?= e($p['ci'] ?? '—') ?></span></div>
        <div><small>Celular</small><span><?= e($p['celular'] ?? '—') ?></span></div>
        <div><small>Correo</small><span><?= e($p['email']) ?></span></div>
        <div><small>Ciudad</small><span><?= e($p['ciudad'] ?? '—') ?></span></div>
        <div><small>Dirección</small><span><?= e($p['direccion'] ?? '—') ?></span></div>
    </div>
</section>
<div class="row g-4">
    <div class="col-xl-6">
        <section class="card card-custom data-card h-100">
            <div class="panel pb-0"><h3><i class="fas fa-paw"></i>Mascotas asociadas (<?= count($mascotas) ?>)</h3></div>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Nombre</th><th>Especie</th><th>Raza</th><th></th></tr></thead><tbody>
                <?php foreach ($mascotas as $m): ?>
                <tr><td><strong><?= e($m['nombre']) ?></strong></td><td><?= e($m['especie']) ?></td><td><?= e($m['raza'] ?? '—') ?></td>
                    <td class="text-end"><?php if (puede('historial')): ?><a class="btn btn-sm btn-outline-success" href="<?= e(url('historial_ver', ['id' => $m['id_mascota']])) ?>"><i class="fas fa-file-medical-alt"></i> Historial</a><?php endif; ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$mascotas): ?><tr><td colspan="4" class="empty-state">Sin mascotas registradas.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="card card-custom data-card h-100">
            <div class="panel pb-0"><h3><i class="fas fa-receipt"></i>Historial de pagos</h3></div>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Fecha</th><th>Factura</th><th>Método</th><th class="text-end">Monto</th></tr></thead><tbody>
                <?php foreach ($pagos as $pg): ?>
                <tr><td><?= fmtFecha($pg['fecha_pago']) ?></td><td><a href="<?= e(url('factura_ver', ['id' => $pg['id_factura']])) ?>">N° <?= str_pad((string)$pg['id_factura'], 6, '0', STR_PAD_LEFT) ?></a></td><td><?= e($pg['metodo_pago']) ?></td><td class="text-end"><?= bs($pg['monto']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$pagos): ?><tr><td colspan="4" class="empty-state">Sin pagos registrados.</td></tr><?php endif; ?>
            </tbody></table></div>
            <?php $saldo = array_sum(array_map(static fn($f) => $f['estado_pago'] === 'Anulado' ? 0 : $f['total'] - $f['pagado'], $facturas)); ?>
            <div class="panel border-top"><strong>Saldo pendiente:</strong> <span class="<?= $saldo > 0 ? 'text-danger' : 'text-success' ?> fw-bold"><?= bs($saldo) ?></span></div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
