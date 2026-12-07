<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Cirugías', 'fas fa-procedures', 'Programación y seguimiento quirúrgico con estados y observaciones postoperatorias.',
    '<a href="' . url('cirugia_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Programar cirugía</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaCir', 'Buscar mascota o procedimiento…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaCir">
        <thead><tr><th>#</th><th>Fecha</th><th>Mascota</th><th>Procedimiento</th><th>Riesgo</th><th>Veterinario</th><th>Estado</th><th class="text-end">Actualizar estado</th></tr></thead><tbody>
        <?php foreach ($cirugias as $c): ?>
            <tr><td class="text-muted">#<?= (int)$c['id_cirugia'] ?></td><td class="text-nowrap"><?= fmtFecha($c['fecha_cirugia'], true) ?></td><td><strong><?= e($c['mascota']) ?></strong></td>
            <td><?= e($c['nombre_procedimiento']) ?><br><small class="text-muted"><?= e($c['tipo_cirugia']) ?> · <?= e($c['anestesia_utilizada'] ?? '') ?></small></td>
            <td><?= e($c['nivel_riesgo']) ?></td><td><?= e($c['veterinario']) ?></td><td><?= badgeEstado($c['estado']) ?></td>
            <td class="text-end">
                <?php if (!in_array($c['estado'], ['Completada', 'Cancelada'], true)): ?>
                <form method="POST" action="<?= e(url('cirugia_estado')) ?>" class="d-flex gap-1 justify-content-end"><?= csrfCampo() ?><input type="hidden" name="id" value="<?= (int)$c['id_cirugia'] ?>">
                    <select name="estado" class="form-select form-select-sm" style="width:auto;min-height:32px"><?= opcionesLista($estados, $c['estado']) ?></select>
                    <input name="observaciones_postoperatorias" class="form-control form-control-sm" style="min-height:32px;width:150px" placeholder="Obs. postoperatoria">
                    <button class="btn btn-sm btn-outline-primary" title="Guardar"><i class="fas fa-save"></i></button></form>
                <?php else: ?><small class="text-muted"><?= e($c['observaciones_postoperatorias'] ?? '') ?></small><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
