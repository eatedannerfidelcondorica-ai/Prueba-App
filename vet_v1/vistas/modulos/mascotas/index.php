<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Pacientes de la clínica', 'Mascotas', 'fas fa-paw', 'Consulta, busca y administra las mascotas atendidas y su propietario.',
    '<a href="' . url('mascota_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Nueva mascota</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaMascotas', 'Buscar por nombre, especie, raza o propietario…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaMascotas">
        <thead><tr><th>N° expediente</th><th>Mascota</th><th>Especie / Raza</th><th>Sexo</th><th>Peso</th><th>Propietario</th><th>Contacto</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($mascotas as $m): ?>
            <tr>
                <td class="text-nowrap"><strong><?= e(codigoExpediente($m['id_mascota'])) ?></strong></td>
                <td class="person-cell"><span class="pet-avatar"><i class="fas fa-paw"></i></span><strong><?= e($m['nombre_mascota']) ?></strong></td>
                <td><?= e($m['especie']) ?><br><small class="text-muted"><?= e($m['raza'] ?? '—') ?></small></td>
                <td><?= e($m['sexo']) ?></td>
                <td><?= $m['peso'] !== null ? e($m['peso']) . ' kg' : '—' ?></td>
                <td><?= e($m['nombre_propietario'] . ' ' . $m['apellido_propietario']) ?></td>
                <td><small><?= e($m['celular'] ?? '') ?></small></td>
                <td class="text-end text-nowrap">
                    <?php if (puede('historial')): ?><a href="<?= e(url('historial_ver', ['id' => $m['id_mascota']])) ?>" class="btn btn-sm btn-outline-success" title="Historial clínico"><i class="fas fa-file-medical-alt"></i></a><?php endif; ?>
                    <?php if (puede('citas')): ?><a href="<?= e(url('cita_crear', ['mascota' => $m['id_mascota']])) ?>" class="btn btn-sm btn-outline-secondary" title="Agendar cita"><i class="fas fa-calendar-plus"></i></a><?php endif; ?>
                    <a href="<?= e(url('mascota_editar', ['id' => $m['id_mascota']])) ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fas fa-edit"></i></a>
                    <?= botonPost('mascota_eliminar', ['id' => $m['id_mascota']], '<i class="fa fa-trash"></i>', 'btn btn-sm btn-outline-danger', '¿Desactivar la mascota ' . $m['nombre_mascota'] . '? Su historial se conservará.', 'Desactivar') ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($mascotas)): ?><tr class="empty-row"><td colspan="8" class="empty-state">Aún no hay mascotas registradas.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
