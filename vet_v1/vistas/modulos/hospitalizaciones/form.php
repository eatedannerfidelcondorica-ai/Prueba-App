<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Registrar hospitalización', 'fas fa-hospital') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('hospitalizacion_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req">Mascota</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Veterinario</label><select name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Fecha y hora de ingreso</label><input type="datetime-local" name="fecha_ingreso" class="form-control" required value="<?= e($datos['fecha_ingreso'] ?? '') ?>"></div>
        </div>
        <div class="mb-3"><label class="req">Motivo de ingreso</label><textarea name="motivo" class="form-control" rows="2" required><?= e($datos['motivo'] ?? '') ?></textarea></div>
        <div class="row"><div class="col-md-6 mb-3"><label>Diagnóstico</label><textarea name="diagnostico" class="form-control" rows="2"><?= e($datos['diagnostico'] ?? '') ?></textarea></div>
        <div class="col-md-6 mb-3"><label>Tratamiento / plan</label><textarea name="tratamiento" class="form-control" rows="2"><?= e($datos['tratamiento'] ?? '') ?></textarea></div></div>
        <div class="mb-3"><label>Observaciones</label><input name="observaciones" class="form-control" value="<?= e($datos['observaciones'] ?? '') ?>"></div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Registrar ingreso</button><a href="<?= e(url('hospitalizaciones')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
