<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Hospitalización', 'fas fa-hospital', 'Pacientes internados, evolución y alta médica.',
    '<a href="' . url('hospitalizacion_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Registrar ingreso</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaHosp', 'Buscar mascota o motivo…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaHosp">
        <thead><tr><th>Mascota</th><th>Ingreso</th><th>Salida</th><th>Tiempo</th><th>Motivo / tratamiento</th><th>Veterinario</th><th>Estado</th><th class="text-end"></th></tr></thead><tbody>
        <?php foreach ($registros as $h): ?>
            <tr><td><strong><?= e($h['mascota']) ?></strong></td><td class="text-nowrap"><?= fmtFecha($h['fecha_ingreso'], true) ?></td><td class="text-nowrap"><?= fmtFecha($h['fecha_salida'], true) ?></td>
            <td><?= (int)$h['horas'] ?> h</td><td><small><?= e($h['motivo']) ?><br><span class="text-muted"><?= e($h['tratamiento'] ?? '') ?></span><?php if ($h['observaciones']): ?><br><span class="text-success"><i class="fas fa-notes-medical"></i> <?= nl2br(e($h['observaciones'])) ?></span><?php endif; ?></small></td><td><?= e($h['veterinario']) ?></td><td><?= badgeEstado($h['estado']) ?></td>
            <td class="text-end"><?php if ($h['estado'] === 'Activa'): ?>
                <form method="POST" action="<?= e(url('hospitalizacion_evolucion')) ?>" class="d-flex gap-1 justify-content-end mb-1"><?= csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$h['id_hospitalizacion'] ?>">
                <input name="nota" class="form-control form-control-sm" style="min-height:32px;width:150px" placeholder="Evolución del día" required><button class="btn btn-sm btn-outline-primary" title="Registrar evolución"><i class="fas fa-plus"></i></button></form>
                <form method="POST" action="<?= e(url('hospitalizacion_alta')) ?>" class="d-flex gap-1 justify-content-end" data-confirm="¿Registrar alta médica de <?= e($h['mascota']) ?>?"><?= csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$h['id_hospitalizacion'] ?>">
                <input name="observaciones" class="form-control form-control-sm" style="min-height:32px;width:150px" placeholder="Indicaciones de alta"><button class="btn btn-sm btn-success"><i class="fas fa-sign-out-alt"></i> Alta</button></form>
            <?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
