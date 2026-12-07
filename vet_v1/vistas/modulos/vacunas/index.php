<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Vacunas', 'fas fa-syringe', 'Registro de inmunizaciones y recordatorio de próximas dosis (HU29).',
    '<a href="' . url('vacuna_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Registrar vacuna</a>') ?>
<ul class="nav nav-pills mb-3 no-print">
    <li class="nav-item"><a class="nav-link <?= $filtro === '' ? 'active' : '' ?>" href="<?= e(url('vacunas')) ?>">Todas</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtro === 'proximas' ? 'active' : '' ?>" href="<?= e(url('vacunas', ['filtro' => 'proximas'])) ?>"><i class="fas fa-bell"></i> Próximas dosis (30 días)</a></li>
</ul>
<section class="card card-custom data-card">
    <?= buscador('tablaVac', 'Buscar mascota, vacuna o lote…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaVac">
        <thead><tr><th>Mascota</th><th>Vacuna</th><th>Lote</th><th>Aplicación</th><th>Próxima dosis</th><th>Veterinario</th><th>Contacto</th></tr></thead><tbody>
        <?php foreach ($vacunas as $v): $d = $v['dias_restantes']; ?>
            <tr><td><strong><?= e($v['mascota']) ?></strong> <small class="text-muted"><?= e($v['especie']) ?></small></td><td><?= e($v['nombre_vacuna']) ?></td><td><small><?= e($v['lote'] ?? '—') ?></small></td>
            <td><?= fmtFecha($v['fecha_aplicacion']) ?></td>
            <td><?= fmtFecha($v['fecha_proxima_dosis']) ?> <?php if ($d !== null && $d >= 0 && $d <= 30): ?><span class="badge text-bg-warning">en <?= (int)$d ?> días</span><?php elseif ($d !== null && $d < 0): ?><span class="badge text-bg-danger">vencida</span><?php endif; ?></td>
            <td><?= e($v['veterinario']) ?></td><td><small><?= e($v['propietario']) ?><br><?= e($v['celular'] ?? '') ?></small></td></tr>
        <?php endforeach; ?>
        <?php if (!$vacunas): ?><tr class="empty-row"><td colspan="7" class="empty-state">Sin registros.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
