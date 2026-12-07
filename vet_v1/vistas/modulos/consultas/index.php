<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Consultas veterinarias', 'fas fa-stethoscope', 'Cada consulta registra signos vitales, diagnósticos y los tratamientos que derivan de ellos.',
    '<a href="' . url('consulta_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Nueva consulta</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaConsultas', 'Buscar por mascota, motivo o veterinario…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaConsultas">
        <thead><tr><th>#</th><th>Fecha</th><th>Mascota</th><th>Motivo</th><th>Veterinario</th><th>Signos</th><th>Dx / Tx</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($consultas as $c): ?>
            <tr>
                <td class="text-muted">#<?= (int)$c['id_consulta'] ?></td>
                <td class="text-nowrap"><?= fmtFecha($c['fecha_consulta'], true) ?></td>
                <td><strong><?= e($c['mascota']) ?></strong><br><small class="text-muted"><?= e($c['especie']) ?></small></td>
                <td><small><?= e($c['motivo_consulta']) ?></small></td>
                <td><?= e($c['veterinario']) ?></td>
                <td class="text-nowrap"><small><?= $c['temperatura'] ? e($c['temperatura']) . ' °C' : '—' ?> · <?= $c['peso_actual'] ? e($c['peso_actual']) . ' kg' : '—' ?></small></td>
                <td><span class="badge text-bg-warning"><?= (int)$c['n_diag'] ?> Dx</span> <span class="badge text-bg-success"><?= (int)$c['n_trat'] ?> Tx</span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('consulta_ver', ['id' => $c['id_consulta']])) ?>"><i class="fas fa-eye"></i> Abrir</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($consultas)): ?><tr class="empty-row"><td colspan="8" class="empty-state">No hay consultas registradas.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
