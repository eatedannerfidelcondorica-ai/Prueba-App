<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Registrar desparasitación', 'fas fa-shield-alt') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('desparasitacion_crear')) ?>"><?= csrfCampo() ?>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req">Mascota</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Veterinario</label><select name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req">Producto</label><input name="nombre_producto" class="form-control" required value="<?= e($datos['nombre_producto'] ?? '') ?>" placeholder="Ej. Drontal Plus"></div>
            <div class="col-md-6 mb-3"><label>Principio activo</label><input name="principio_activo" class="form-control" value="<?= e($datos['principio_activo'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="req">Tipo de parásito</label><select name="tipo_parasito" class="form-select"><?= opcionesLista(['Interno', 'Externo', 'Ambos'], $datos['tipo_parasito'] ?? 'Interno') ?></select></div>
            <div class="col-md-4 mb-3"><label>Vía</label><select name="via_administracion" class="form-select"><?= opcionesLista(['Oral', 'Tópica', 'Inyectable', 'Otro'], $datos['via_administracion'] ?? 'Oral') ?></select></div>
            <div class="col-md-4 mb-3"><label>Dosis</label><input name="dosis" class="form-control" value="<?= e($datos['dosis'] ?? '') ?>" placeholder="1 tableta"></div>
            <div class="col-md-4 mb-3"><label>Lote</label><input name="lote" class="form-control" value="<?= e($datos['lote'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="req">Fecha de aplicación</label><input type="date" name="fecha_aplicacion" max="<?= date('Y-m-d') ?>" class="form-control" required value="<?= e($datos['fecha_aplicacion'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label>Próxima dosis</label><input type="date" name="fecha_proxima_dosis" class="form-control" value="<?= e($datos['fecha_proxima_dosis'] ?? '') ?>"></div>
        </div>
        <div class="mb-3"><label>Observaciones</label><textarea name="observaciones" class="form-control" rows="2"><?= e($datos['observaciones'] ?? '') ?></textarea></div>
        <div class="form-actions"><button class="btn btn-accento"><i class="fas fa-save"></i> Registrar</button><a href="<?= e(url('desparasitaciones')) ?>" class="btn btn-light">Cancelar</a></div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
