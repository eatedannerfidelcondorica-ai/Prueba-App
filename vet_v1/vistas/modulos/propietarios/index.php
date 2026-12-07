<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Directorio de clientes', 'Propietarios', 'fas fa-users', 'Registra a los propietarios y consulta las mascotas asociadas a cada uno.',
    '<a href="' . url('propietario_crear') . '" class="btn btn-accento"><i class="fas fa-user-plus"></i> Nuevo propietario</a>') ?>
<section class="card card-custom data-card">
    <?= buscador('tablaPropietarios', 'Buscar por nombre, CI, celular o mascota…') ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaPropietarios">
        <thead><tr><th>Propietario</th><th>CI</th><th>Contacto</th><th>Ciudad</th><th>Mascotas</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($propietarios as $p): ?>
            <tr>
                <td class="person-cell"><span class="person-avatar"><i class="fas fa-user"></i></span><a href="<?= e(url('propietario_ver', ['id' => $p['id_propietario']])) ?>" class="fw-semibold text-decoration-none"><?= e($p['nombre'] . ' ' . $p['apellido']) ?></a></td>
                <td><?= e($p['ci'] ?? '—') ?></td>
                <td><small><i class="fas fa-mobile-alt text-muted"></i> <?= e($p['celular'] ?? '—') ?><br><i class="fas fa-envelope text-muted"></i> <?= e($p['email']) ?></small></td>
                <td><?= e($p['ciudad'] ?? '') ?></td>
                <td><span class="badge text-bg-light border"><?= (int)$p['n_mascotas'] ?></span> <small class="text-muted"><?= e($p['mascotas'] ?? '') ?></small></td>
                <td class="text-end text-nowrap">
                    <a href="<?= e(url('propietario_ver', ['id' => $p['id_propietario']])) ?>" class="btn btn-sm btn-outline-success" title="Ver ficha"><i class="fas fa-eye"></i></a>
                    <a href="<?= e(url('mascota_crear', ['propietario' => $p['id_propietario']])) ?>" class="btn btn-sm btn-outline-secondary" title="Agregar mascota"><i class="fas fa-paw"></i></a>
                    <a href="<?= e(url('propietario_editar', ['id' => $p['id_propietario']])) ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fas fa-edit"></i></a>
                    <?= botonPost('propietario_eliminar', ['id' => $p['id_propietario']], '<i class="fa fa-trash"></i>', 'btn btn-sm btn-outline-danger', '¿Desactivar este propietario?', 'Desactivar') ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($propietarios)): ?><tr class="empty-row"><td colspan="6" class="empty-state">Aún no hay propietarios registrados.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
