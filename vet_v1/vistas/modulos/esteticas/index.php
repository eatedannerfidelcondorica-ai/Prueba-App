<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Estética y peluquería', 'fas fa-cut', 'Servicios de estética realizados y materiales consumidos del inventario (HU19, HU20).',
    '<a href="' . url('estetica_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Registrar servicio</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaEst', 'Buscar mascota o servicio…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaEst">
        <thead><tr><th>Fecha</th><th>Mascota</th><th>Servicio</th><th>Materiales consumidos</th><th>Calificación</th><th>Precio</th></tr></thead><tbody>
        <?php foreach ($registros as $r): ?>
            <tr><td class="text-nowrap"><?= fmtFecha($r['fecha_servicio'], true) ?></td><td><strong><?= e($r['mascota']) ?></strong><br><small class="text-muted"><?= e($r['propietario']) ?></small></td>
            <td><?= e($r['tipo_servicio']) ?><br><small class="text-muted"><?= e($r['nombre_servicio']) ?></small></td>
            <td><small><?= e($r['materiales'] ?? $r['productos_utilizados'] ?? '—') ?></small></td><td><?= e($r['calificacion'] ?? '—') ?></td><td><?= bs($r['precio_base']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
