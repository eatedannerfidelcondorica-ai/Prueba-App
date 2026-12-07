<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Historial clínico', 'fas fa-file-medical-alt', 'Cada mascota tiene un N° de expediente único (ej. MA-00001). Escríbalo para abrir su historial al instante, o búsquela en la lista.') ?>
<section class="card card-custom panel mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="hidden" name="action" value="expediente">
        <label for="codigo" class="fw-semibold me-1"><i class="fas fa-id-card"></i> N° de expediente</label>
        <input id="codigo" name="codigo" class="form-control" style="max-width:260px;text-transform:uppercase" placeholder="MA-00001" required autofocus>
        <button class="btn btn-accento"><i class="fas fa-folder-open"></i> Abrir expediente</button>
    </form>
</section>
<section class="card card-custom data-card">
    <?= buscador('tablaHist', 'Buscar por expediente, mascota o propietario…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaHist">
        <thead><tr><th>N° expediente</th><th>Mascota</th><th>Especie</th><th>Propietario</th><th class="text-end"></th></tr></thead><tbody>
        <?php foreach ($mascotas as $m): ?>
            <tr><td class="text-nowrap"><strong><?= e(codigoExpediente($m['id_mascota'])) ?></strong></td><td class="person-cell"><span class="pet-avatar"><i class="fas fa-paw"></i></span><strong><?= e($m['nombre']) ?></strong></td><td><?= e($m['especie']) ?></td><td><?= e($m['propietario']) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-accento" href="<?= e(url('historial_ver', ['id' => $m['id_mascota']])) ?>"><i class="fas fa-folder-open"></i> Ver historial</a></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
