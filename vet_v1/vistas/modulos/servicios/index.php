<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', 'Servicios y precios', 'fas fa-concierge-bell', 'Catálogo de servicios facturables de la clínica.') ?>
<div class="row g-4">
    <?php if (esAdmin()): ?>
    <div class="col-xl-4"><section class="card card-custom panel">
        <h3><i class="fas fa-<?= !empty($editar['id_servicio']) ? 'edit' : 'plus' ?>"></i><?= !empty($editar['id_servicio']) ? 'Editar servicio' : 'Nuevo servicio' ?></h3>
        <?= alertaError($error) ?>
        <form method="POST" action="<?= e(url('servicios')) ?>" class="needs-validation" novalidate><?= csrfCampo() ?><input type="hidden" name="id" value="<?= e($editar['id_servicio'] ?? '') ?>">
            <div class="mb-2"><label class="form-label small fw-semibold req">Nombre</label><input name="nombre_servicio" class="form-control" required value="<?= e($editar['nombre_servicio'] ?? '') ?>"></div>
            <div class="mb-2"><label class="form-label small fw-semibold req">Categoría</label><select name="categoria" class="form-select" required><?= opcionesLista($categorias, $editar['categoria'] ?? '', 'Seleccione…') ?></select></div>
            <div class="mb-2"><label class="form-label small fw-semibold req">Precio (Bs)</label><input type="number" step="0.01" min="0.01" name="precio_base" class="form-control" required value="<?= e($editar['precio_base'] ?? '') ?>"></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Descripción</label><input name="descripcion" class="form-control" value="<?= e($editar['descripcion'] ?? '') ?>"></div>
            <?php if (!empty($editar['id_servicio'])): ?><div class="mb-2"><label class="form-label small fw-semibold">Estado</label><select name="activo" class="form-select"><option value="1" <?= ($editar['activo'] ?? 1) ? 'selected' : '' ?>>Activo</option><option value="0" <?= !($editar['activo'] ?? 1) ? 'selected' : '' ?>>Inactivo</option></select></div><?php endif; ?>
            <div class="d-flex gap-2 mt-3"><button class="btn btn-accento flex-fill"><i class="fas fa-save"></i> Guardar</button><?php if (!empty($editar['id_servicio'])): ?><a href="<?= e(url('servicios')) ?>" class="btn btn-light">Cancelar</a><?php endif; ?></div>
        </form>
    </section></div>
    <?php endif; ?>
    <div class="<?= esAdmin() ? 'col-xl-8' : 'col-12' ?>"><section class="card card-custom data-card">
        <?= buscador('tablaServ', 'Buscar servicio…') ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaServ">
            <thead><tr><th>Servicio</th><th>Categoría</th><th>Precio</th><th>Facturado</th><th>Estado</th><?php if (esAdmin()): ?><th></th><?php endif; ?></tr></thead><tbody>
            <?php foreach ($servicios as $s): ?>
                <tr><td><strong><?= e($s['nombre_servicio']) ?></strong><br><small class="text-muted"><?= e($s['descripcion'] ?? '') ?></small></td><td><?= e($s['categoria']) ?></td><td><?= bs($s['precio_base']) ?></td><td><?= (int)$s['veces_facturado'] ?> vez/veces</td>
                <td><?= $s['activo'] ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">Inactivo</span>' ?></td>
                <?php if (esAdmin()): ?><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('servicios', ['id' => $s['id_servicio']])) ?>"><i class="fas fa-edit"></i></a></td><?php endif; ?></tr>
            <?php endforeach; ?>
            </tbody></table></div>
    </section></div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
