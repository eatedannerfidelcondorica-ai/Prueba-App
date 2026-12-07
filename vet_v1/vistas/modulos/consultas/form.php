<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Atención clínica', 'Registrar consulta', 'fas fa-notes-medical', $cita ? 'Atención de la cita #' . $cita['id_cita'] . ' — al guardar, la cita se marca como Completada.' : 'Paso 1 de 3: datos de la consulta y signos vitales. Luego registrará el diagnóstico y el tratamiento.') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e(url('consulta_crear')) ?>">
        <?= csrfCampo() ?>
        <input type="hidden" name="id_cita" value="<?= e($datos['id_cita'] ?? '') ?>">
        <div class="form-section-title"><i class="fas fa-paw"></i> Paciente</div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req" for="id_mascota">Mascota</label><select id="id_mascota" name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
            <div class="col-md-6 mb-3"><label class="req" for="id_veterinario">Veterinario que atiende</label><select id="id_veterinario" name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select></div>
        </div>
        <div class="mb-3"><label class="req" for="motivo_consulta">Motivo de la consulta</label><textarea id="motivo_consulta" name="motivo_consulta" class="form-control" rows="2" required><?= e($datos['motivo_consulta'] ?? '') ?></textarea></div>
        <div class="form-section-title mt-2"><i class="fas fa-heartbeat"></i> Signos vitales</div>
        <div class="row">
            <div class="col-md-4 mb-3"><label for="peso_actual">Peso (kg)</label><input id="peso_actual" type="number" step="0.01" min="0.01" max="150" name="peso_actual" class="form-control" value="<?= e($datos['peso_actual'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label for="temperatura">Temperatura (°C)</label><input id="temperatura" type="number" step="0.1" min="30" max="45" name="temperatura" class="form-control" value="<?= e($datos['temperatura'] ?? '') ?>"><div class="form-hint">Rango válido 30–45 °C</div></div>
            <div class="col-md-4 mb-3"><label for="frecuencia_cardiaca">Frec. cardiaca (lpm)</label><input id="frecuencia_cardiaca" type="number" min="10" max="500" name="frecuencia_cardiaca" class="form-control" value="<?= e($datos['frecuencia_cardiaca'] ?? '') ?>"></div>
        </div>
        <div class="row">
            <div class="col-md-8 mb-3"><label for="observaciones">Observaciones / examen físico</label><textarea id="observaciones" name="observaciones" class="form-control" rows="2"><?= e($datos['observaciones'] ?? '') ?></textarea></div>
            <div class="col-md-4 mb-3"><label for="fecha_proxima_revision">Próxima revisión</label><input id="fecha_proxima_revision" type="datetime-local" name="fecha_proxima_revision" class="form-control" value="<?= e($datos['fecha_proxima_revision'] ?? '') ?>"></div>
        </div>
        <div class="form-actions">
            <button class="btn btn-accento"><i class="fas fa-arrow-right"></i> Guardar y continuar al diagnóstico</button>
            <a href="<?= e(url('consultas')) ?>" class="btn btn-light"><i class="fas fa-times"></i> Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
