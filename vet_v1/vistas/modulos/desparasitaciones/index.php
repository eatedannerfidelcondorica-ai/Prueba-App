<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Desparasitaciones', 'fas fa-shield-alt', 'Control antiparasitario interno y externo de cada mascota.',
    '<a href="' . url('desparasitacion_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Registrar desparasitación</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaDesp', 'Buscar mascota o producto…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaDesp">
        <thead><tr><th>Mascota</th><th>Producto</th><th>Tipo</th><th>Vía / dosis</th><th>Aplicación</th><th>Próxima</th><th>Veterinario</th></tr></thead><tbody>
        <?php foreach ($registros as $r): ?>
            <tr><td><strong><?= e($r['mascota']) ?></strong></td><td><?= e($r['nombre_producto']) ?><br><small class="text-muted"><?= e($r['principio_activo'] ?? '') ?></small></td>
            <td><span class="badge text-bg-light border"><?= e($r['tipo_parasito']) ?></span></td><td><small><?= e($r['via_administracion'] . ' · ' . ($r['dosis'] ?? '')) ?></small></td>
            <td><?= fmtFecha($r['fecha_aplicacion']) ?></td><td><?= fmtFecha($r['fecha_proxima_dosis']) ?></td><td><?= e($r['veterinario']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
