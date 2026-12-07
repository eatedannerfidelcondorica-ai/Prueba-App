<?php
$scriptsExtra = <<<'JS'
<script>
document.getElementById('imagen').addEventListener('change', function () {
    const p = document.getElementById('prev'); const f = this.files[0];
    if (f) { p.src = URL.createObjectURL(f); p.hidden = false; } else p.hidden = true;
});
document.getElementById('formIA').addEventListener('submit', function () {
    const b = this.querySelector('button[type=submit]'); b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Analizando…';
});
document.querySelectorAll('[data-ej]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById('sintomas').value = b.getAttribute('data-ej'); }); });
</script>
JS;
require __DIR__ . '/../../inc/layout_inicio.php';
$urgCol = ['Emergencia' => 'danger', 'Alta' => 'danger', 'Media' => 'warning', 'Baja' => 'success'];
?>
<?= encabezado('Atención clínica', 'Diagnóstico con IA', 'fas fa-brain', 'Describa los síntomas y/o suba una foto (lesión, piel, ojo, herida, radiografía). La IA sugiere diagnósticos probables, exámenes, si podría requerir cirugía y un tratamiento orientativo.') ?>
<?php if (!$iaActiva): ?><div class="alert alert-info small"><i class="fas fa-info-circle"></i> Motor actual: <strong>base de conocimiento local</strong>. <?= esAdmin() ? 'Agregue una API key de Google Gemini en <a href="' . e(url('integraciones')) . '">Integraciones</a> para análisis avanzado y de imágenes.' : 'El administrador puede activar Google Gemini en Integraciones.' ?></div><?php endif; ?>
<?= alertaError($error) ?>
<div class="row g-4">
    <div class="col-xl-7">
        <section class="card card-custom form-card">
            <form method="POST" enctype="multipart/form-data" action="<?= e(url('ia')) ?>" id="formIA">
                <?= csrfCampo() ?><input type="hidden" name="id_consulta" value="<?= e($datos['id_consulta'] ?? '') ?>">
                <?php if ($consulta): ?><div class="alert alert-light border small"><i class="fas fa-link"></i> Vinculado a la <strong>consulta #<?= (int)$consulta['id_consulta'] ?></strong> de <?= e($consulta['mascota']) ?>.</div><?php endif; ?>
                <div class="form-section-title"><i class="fas fa-paw"></i> Paciente</div>
                <div class="row">
                    <div class="col-md-7 mb-3"><label for="id_mascota">Mascota registrada</label><select id="id_mascota" name="id_mascota" class="form-select"><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select><small class="text-muted">Usa especie, raza, edad y peso en el análisis.</small></div>
                    <div class="col-md-5 mb-3"><label for="especie_libre">o especie (si no está registrada)</label><select id="especie_libre" name="especie_libre" class="form-select"><?= opcionesLista(['Perro', 'Gato', 'Conejo', 'Ave', 'Hámster', 'Otro'], $datos['especie_libre'] ?? '', 'Seleccione…') ?></select></div>
                </div>
                <div class="form-section-title"><i class="fas fa-notes-medical"></i> Síntomas</div>
                <textarea id="sintomas" name="sintomas" class="form-control mb-2" rows="5" maxlength="2000" placeholder="Ej. Desde hace 2 días vomita, tiene diarrea con sangre, no come y está muy decaído. No tiene vacunas al día."><?= e($datos['sintomas'] ?? '') ?></textarea>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-light" data-ej="Cachorro de 4 meses con vómitos, diarrea con sangre y olor fuerte, decaído, no come. Sin vacunas completas.">Ej. digestivo</button>
                    <button type="button" class="btn btn-sm btn-light" data-ej="Gato macho entra al arenero muchas veces, hace fuerza y no orina, maúlla de dolor.">Ej. urinario</button>
                    <button type="button" class="btn btn-sm btn-light" data-ej="Se rasca mucho, tiene costras, zonas sin pelo y la piel roja.">Ej. piel</button>
                    <button type="button" class="btn btn-sm btn-light" data-ej="Lo atropelló un auto, cojea y no apoya la pata trasera, tiene la pata hinchada.">Ej. trauma</button>
                </div>
                <div class="form-section-title"><i class="fas fa-camera"></i> Foto (opcional)</div>
                <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" class="form-control mb-2">
                <img id="prev" hidden alt="Vista previa" style="max-height:180px;border-radius:12px" class="mb-2">
                <small class="text-muted d-block mb-3">JPG, PNG o WEBP hasta 5 MB. El análisis visual detallado requiere Gemini.</small>
                <div class="form-actions"><button type="submit" class="btn btn-accento"><i class="fas fa-brain"></i> Analizar con IA</button></div>
            </form>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-shield-alt"></i>Uso responsable</h3>
            <p class="small mb-2">El asistente es una <strong>herramienta de apoyo</strong> para el veterinario. Sus resultados son probabilísticos y deben confirmarse con examen físico y pruebas.</p>
            <ul class="small mb-0"><li>Clasifica la urgencia y la vincula al <strong>triaje</strong> de citas.</li><li>Las dosis son referenciales: ajústelas al peso y estado del paciente.</li><li>Puede pasar el diagnóstico sugerido a la consulta como <em>presuntivo</em>.</li></ul>
        </section>
        <section class="card card-custom data-card"><div class="panel pb-0"><h3><i class="fas fa-history"></i>Análisis recientes</h3></div>
            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><tbody>
            <?php foreach ($historial as $h): ?>
                <tr><td class="small text-nowrap"><?= date('d/m H:i', strtotime($h['fecha'])) ?><br><span class="text-muted"><?= e($h['origen']) ?></span></td>
                    <td class="small"><strong><?= e($h['mascota'] ?? 'Sin registro') ?></strong><?= $h['imagen_ruta'] ? ' <i class="fas fa-camera text-muted"></i>' : '' ?><br><span class="text-muted"><?= e(mb_strimwidth($h['sintomas'], 0, 55, '…')) ?></span></td>
                    <td><span class="badge text-bg-<?= $urgCol[$h['urgencia']] ?? 'secondary' ?>"><?= e($h['urgencia']) ?></span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('ia_ver', ['id' => $h['id_ia']])) ?>" title="Ver"><i class="fas fa-eye"></i></a></td></tr>
            <?php endforeach; ?>
            <?php if (!$historial): ?><tr class="empty-row"><td class="empty-state small">Sin análisis todavía.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
