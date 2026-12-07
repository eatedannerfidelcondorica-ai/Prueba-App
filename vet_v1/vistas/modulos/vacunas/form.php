<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Registrar vacuna', 'fas fa-syringe', 'La vacuna se registra en el historial de la mascota y genera un recordatorio de próxima dosis.') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('vacuna_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req">Mascota</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Veterinario</label><select name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Vacuna</label><input name="nombre_vacuna" class="form-control" list="listaVacunas" required maxlength="100" value="<?= e($datos['nombre_vacuna'] ?? '') ?>" placeholder="Ej. Antirrábica">
                <datalist id="listaVacunas"><option value="Antirrábica"><option value="Quíntuple canina"><option value="Séxtuple canina"><option value="Triple felina"><option value="Leucemia felina"><?php foreach ($productos as $p): ?><option value="<?= e($p['nombre']) ?>"><?php endforeach; ?></datalist></div>
            <div class="col-md-6 mb-3"><label>Lote</label><input name="lote" class="form-control" maxlength="50" value="<?= e($datos['lote'] ?? '') ?>"></div>
            <div class="col-md-6 mb-3"><label class="req">Fecha de aplicación</label><input type="date" name="fecha_aplicacion" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= e($datos['fecha_aplicacion'] ?? '') ?>"></div>
            <div class="col-md-6 mb-3"><label>Próxima dosis</label><input type="date" name="fecha_proxima_dosis" class="form-control" value="<?= e($datos['fecha_proxima_dosis'] ?? '') ?>"></div>
        </div>
        <div class="mb-3"><label>Observaciones</label><textarea name="observaciones" class="form-control" rows="2"><?= e($datos['observaciones'] ?? '') ?></textarea></div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Registrar vacuna</button><a href="<?= e(url('vacunas')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
