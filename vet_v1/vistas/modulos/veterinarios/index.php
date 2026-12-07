<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Personal médico', 'Veterinarios', 'fas fa-user-md', 'Profesionales de la clínica y sus especialidades.',
    esAdmin() ? '<a href="' . url('veterinario_crear') . '" class="btn btn-accento"><i class="fa fa-plus"></i> Nuevo veterinario</a>' : '') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaVets', 'Buscar por nombre, especialidad o matrícula…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaVets">
        <thead><tr><th>Veterinario</th><th>Especialidad</th><th>Matrícula</th><th>Contacto</th><th>Contratación</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($veterinarios as $v): ?>
            <tr>
                <td class="person-cell"><span class="person-avatar"><i class="fas fa-user-md"></i></span><strong><?= e($v['nombre'] . ' ' . $v['apellido']) ?></strong></td>
                <td><span class="specialty-name"><i class="fas fa-stethoscope"></i><?= e($v['especialidad'] ?? '—') ?></span></td>
                <td><?= e($v['matricula_profesional'] ?? '—') ?></td>
                <td><small><?= e($v['celular'] ?? '') ?><br><?= e($v['email']) ?></small></td>
                <td><?= fmtFecha($v['fecha_contratacion']) ?></td>
                <td class="text-end text-nowrap">
                    <?php if (puede('citas')): ?><a href="<?= e(url('citas', ['veterinario' => $v['id_veterinario'], 'vista' => 'proximas'])) ?>" class="btn btn-sm btn-outline-secondary" title="Ver agenda"><i class="fas fa-calendar-alt"></i></a><?php endif; ?>
                    <?php if (esAdmin()): ?>
                    <a href="<?= e(url('veterinario_editar', ['id' => $v['id_veterinario']])) ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fas fa-edit"></i></a>
                    <?= botonPost('veterinario_eliminar', ['id' => $v['id_veterinario']], '<i class="fa fa-trash"></i>', 'btn btn-sm btn-outline-danger', '¿Desactivar veterinario?', 'Desactivar') ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($veterinarios)): ?><tr class="empty-row"><td colspan="6" class="empty-state">No hay veterinarios registrados.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
