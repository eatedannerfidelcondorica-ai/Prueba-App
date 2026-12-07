<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Seguridad', 'Roles y permisos', 'fas fa-user-tag', 'Matriz de acceso por rol aplicada en cada ruta del sistema (RF03, RN13).') ?>
<section class="card card-custom data-card mb-4"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Rol</th><th>Descripción</th><th>Usuarios activos</th><th>Estado</th></tr></thead><tbody>
    <?php foreach ($roles as $r): ?><tr><td><strong><?= e($r['nombre_rol']) ?></strong></td><td><small><?= e($r['descripcion']) ?></small></td><td><?= (int)$r['usuarios'] ?></td><td><?= $r['activo'] ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">Inactivo</span>' ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<section class="card card-custom data-card"><div class="panel pb-0"><h3><i class="fas fa-th"></i>Matriz de acceso a módulos</h3></div>
<div class="table-responsive"><table class="table table-sm align-middle text-center mb-0">
    <?php $rs = ['Administrador', 'Veterinario', 'Recepcionista', 'Asistente', 'Peluquero', 'Laboratorista']; ?>
    <thead><tr><th class="text-start">Módulo</th><?php foreach ($rs as $r): ?><th><?= e($r) ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach (PERMISOS_MODULOS as $mod => $perm): ?><tr><td class="text-start"><?= e($mod === 'ia' ? 'Asistente IA' : ucfirst($mod)) ?></td>
        <?php foreach ($rs as $r): $ok = $r === 'Administrador' || in_array('*', $perm, true) || in_array($r, $perm, true); ?><td><?= $ok ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-minus text-muted"></i>' ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
