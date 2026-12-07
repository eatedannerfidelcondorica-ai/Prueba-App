<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Agenda de la clínica', $cita ? 'Reprogramar cita #' . $cita['id_cita'] : 'Agendar cita', 'fas fa-calendar-plus', 'Seleccione mascota, profesional, fecha y hora. El sistema valida la disponibilidad del veterinario.') ?>
<?= alertaError($error) ?>
<section class="card card-custom form-card">
    <form method="POST" class="needs-validation" novalidate action="<?= e($cita ? url('cita_editar', ['id' => $cita['id_cita']]) : url('cita_crear')) ?>">
        <?= csrfCampo() ?>
        <div class="form-section-title"><i class="fas fa-paw"></i> Paciente y profesional</div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="req" for="id_mascota">Mascota</label><select id="id_mascota" name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select><div class="invalid-feedback">Seleccione la mascota.</div></div>
            <div class="col-md-6 mb-3"><label class="req" for="id_veterinario">Veterinario</label><select id="id_veterinario" name="id_veterinario" class="form-select" required><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '') ?></select><div class="invalid-feedback">Seleccione el profesional.</div></div>
        </div>
        <div class="form-section-title mt-2"><i class="fas fa-clock"></i> Fecha y horario</div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="req" for="fecha">Fecha</label><input id="fecha" type="date" name="fecha" class="form-control" value="<?= e($datos['fecha'] ?? '') ?>" <?= $cita ? '' : 'min="' . date('Y-m-d') . '"' ?> required></div>
            <div class="col-md-4 mb-3"><label class="req" for="hora">Hora</label><input id="hora" type="time" name="hora" class="form-control" value="<?= e($datos['hora'] ?? '') ?>" min="<?= HORA_APERTURA ?>" max="<?= HORA_CIERRE ?>" step="900" required><div class="form-hint">Horario: <?= HORA_APERTURA ?> a <?= HORA_CIERRE ?></div></div>
            <div class="col-md-4 mb-3"><label class="req" for="duracion">Duración (min)</label><select id="duracion" name="duracion" class="form-select"><?php foreach ([15, 20, 30, 45, 60, 90, 120] as $d): ?><option value="<?= $d ?>" <?= (int)($datos['duracion'] ?? 30) === $d ? 'selected' : '' ?>><?= $d ?> minutos</option><?php endforeach; ?></select></div>
        </div>
        <div class="mb-3"><label class="req" for="motivo">Motivo</label><textarea id="motivo" name="motivo" class="form-control" rows="2" maxlength="500" required placeholder="Ej. Control anual y vacunación"><?= e($datos['motivo'] ?? '') ?></textarea><div class="invalid-feedback">Indique el motivo de la cita.</div></div>
        <div class="row">
            <?php if ($cita): ?><div class="col-md-4 mb-3"><label for="estado">Estado</label><select id="estado" name="estado" class="form-select"><?= opcionesLista(array_diff($estados, ['Completada']), $datos['estado'] ?? 'Agendada') ?></select></div><?php else: ?><input type="hidden" name="estado" value="Agendada"><?php endif; ?>
            <div class="col-md-4 mb-3"><label for="triaje">Triaje (prioridad)</label><select id="triaje" name="triaje" class="form-select">
                <?php foreach (Cita::TRIAJE as $k => $t): ?><option value="<?= e($k) ?>" <?= ($datos['triaje'] ?? 'Verde') === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select><small class="text-muted">Rojo = urgencia, se atiende primero.</small></div>
            <div class="col mb-3"><label for="notas_previas">Notas previas</label><input id="notas_previas" name="notas_previas" class="form-control" maxlength="255" value="<?= e($datos['notas_previas'] ?? '') ?>" placeholder="Ayuno, documentos a traer, etc."></div>
        </div>
        <div class="form-actions">
            <button class="btn btn-accento"><i class="fas fa-save"></i> <?= $cita ? 'Guardar reprogramación' : 'Agendar cita' ?></button>
            <a href="<?= e(url('citas')) ?>" class="btn btn-light"><i class="fas fa-times"></i> Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
