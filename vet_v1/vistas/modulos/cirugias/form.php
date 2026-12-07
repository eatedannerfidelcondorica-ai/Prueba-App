<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Procedimientos', 'Programar cirugía', 'fas fa-procedures') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('cirugia_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req">Mascota</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Veterinario responsable</label><select name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Procedimiento</label><input name="nombre_procedimiento" class="form-control" required value="<?= e($datos['nombre_procedimiento'] ?? '') ?>" placeholder="Ej. Ovariohisterectomía"></div>
            <div class="col-md-6 mb-3"><label class="req">Tipo</label><select name="tipo_cirugia" class="form-select" required><?= opcionesLista($tipos, $datos['tipo_cirugia'] ?? '', 'Seleccione…') ?></select></div>
            <div class="col-md-3 mb-3"><label class="req">Fecha</label><input type="date" name="fecha" class="form-control" required value="<?= e($datos['fecha'] ?? '') ?>"></div>
            <div class="col-md-3 mb-3"><label class="req">Hora</label><input type="time" name="hora" class="form-control" required value="<?= e($datos['hora'] ?? '') ?>"></div>
            <div class="col-md-3 mb-3"><label>Duración (min)</label><input type="number" min="10" name="duracion_estimada" class="form-control" value="<?= e($datos['duracion_estimada'] ?? '') ?>"></div>
            <div class="col-md-3 mb-3"><label>Riesgo</label><select name="nivel_riesgo" class="form-select"><?= opcionesLista(['Bajo', 'Medio', 'Alto'], $datos['nivel_riesgo'] ?? 'Medio') ?></select></div>
            <div class="col-md-4 mb-3"><label>Anestesia</label><input name="anestesia_utilizada" class="form-control" value="<?= e($datos['anestesia_utilizada'] ?? '') ?>" placeholder="Isoflurano"></div>
            <div class="col-md-4 mb-3"><label>Cirujano principal</label><input name="cirujano_principal" class="form-control" value="<?= e($datos['cirujano_principal'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label>Cirujano asistente</label><input name="cirujano_asistente" class="form-control" value="<?= e($datos['cirujano_asistente'] ?? '') ?>"></div>
        </div>
        <div class="mb-3"><label>Descripción</label><textarea name="descripcion" class="form-control" rows="2"><?= e($datos['descripcion'] ?? '') ?></textarea></div>
        <div class="mb-3"><label>Indicaciones preoperatorias</label><textarea name="observaciones_preoperatorias" class="form-control" rows="2" placeholder="Ayuno de 12 horas…"><?= e($datos['observaciones_preoperatorias'] ?? '') ?></textarea></div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Programar</button><a href="<?= e(url('cirugias')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
