<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Registrar servicio de estética', 'fas fa-cut', 'Los materiales usados se descuentan automáticamente del inventario (RN10).') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card wide">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('estetica_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-lg-7">
                <div class="form-section-title"><i class="fas fa-paw"></i> Servicio</div>
                <div class="row">
                    <div class="col-md-12 mb-3"><label class="req">Mascota</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
                    <div class="col-md-6 mb-3"><label class="req">Servicio (tarifa)</label><select name="id_servicio" class="form-select" required><option value="">Seleccione…</option>
                        <?php foreach ($servicios as $s): ?><option value="<?= (int)$s['id_servicio'] ?>" <?= ($datos['id_servicio'] ?? '') == $s['id_servicio'] ? 'selected' : '' ?>><?= e($s['nombre_servicio'] . ' — ' . bs($s['precio_base'])) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6 mb-3"><label class="req">Tipo</label><select name="tipo_servicio" class="form-select" required><?= opcionesLista($tipos, $datos['tipo_servicio'] ?? '', 'Seleccione…') ?></select></div>
                    <div class="col-md-6 mb-3"><label class="req">Fecha y hora</label><input type="datetime-local" name="fecha_servicio" class="form-control" required value="<?= e($datos['fecha_servicio'] ?? '') ?>"></div>
                    <div class="col-md-3 mb-3"><label>Pelaje</label><select name="nivel_pelaje" class="form-select"><?= opcionesLista(['Corto', 'Medio', 'Largo', 'Muy largo'], $datos['nivel_pelaje'] ?? '', '—') ?></select></div>
                    <div class="col-md-3 mb-3"><label>Duración (min)</label><input type="number" min="5" name="duracion_estimada" class="form-control" value="<?= e($datos['duracion_estimada'] ?? '') ?>"></div>
                    <div class="col-md-6 mb-3"><label>Calificación del cliente</label><select name="calificacion" class="form-select"><?= opcionesLista(['Excelente', 'Bueno', 'Regular', 'Malo'], $datos['calificacion'] ?? '', '—') ?></select></div>
                    <div class="col-md-12 mb-3"><label>Observaciones</label><textarea name="observaciones" class="form-control" rows="2"><?= e($datos['observaciones'] ?? '') ?></textarea></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="form-section-title"><i class="fas fa-boxes"></i> Materiales utilizados</div>
                <table class="table table-sm align-middle"><thead><tr><th>Material</th><th>Stock</th><th style="width:90px">Cant.</th></tr></thead><tbody>
                <?php foreach ($productos as $p): ?>
                    <tr><td><small><?= e($p['nombre']) ?></small></td><td><span class="badge <?= $p['stock'] <= $p['stock_minimo'] ? 'text-bg-danger' : 'text-bg-light border' ?>"><?= (int)$p['stock'] ?> <?= e($p['unidad_medida']) ?></span></td>
                    <td><input type="number" min="0" max="<?= (int)$p['stock'] ?>" name="material[<?= (int)$p['id_producto'] ?>]" class="form-control form-control-sm" value="<?= (int)($materiales[$p['id_producto']] ?? 0) ?>"></td></tr>
                <?php endforeach; ?>
                </tbody></table>
                <div class="form-hint">Si la cantidad supera el stock disponible, el sistema rechazará el registro.</div>
            </div>
        </div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Registrar servicio</button><a href="<?= e(url('esteticas')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
