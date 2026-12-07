<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Consulta #' . $c['id_consulta'] . ' · ' . fmtFecha($c['fecha_consulta'], true), $c['mascota'] . ' (' . $c['especie'] . ')', 'fas fa-notes-medical', 'Flujo clínico: Consulta → Diagnóstico → Tratamiento derivado.',
    (puede('ia') ? '<a href="' . url('ia', ['consulta' => $c['id_consulta']]) . '" class="btn btn-accento"><i class="fas fa-brain"></i> Diagnóstico IA</a>' : '')
    . '<a href="' . url('historial_ver', ['id' => $c['id_mascota']]) . '" class="btn btn-outline-success"><i class="fas fa-file-medical-alt"></i> Historial</a>'
    . (puede('facturas') ? '<a href="' . url('factura_crear', ['mascota' => $c['id_mascota']]) . '" class="btn btn-outline-primary"><i class="fas fa-file-invoice-dollar"></i> Facturar</a>' : '')
    . '<button onclick="window.print()" class="btn btn-light"><i class="fas fa-print"></i> Imprimir</button>') ?>
<section class="card card-custom panel mb-4">
    <div class="info-grid">
        <div><small>Propietario</small><span><?= e($c['propietario']) ?></span></div>
        <div><small>Veterinario</small><span><?= e($c['veterinario']) ?></span></div>
        <div><small>Peso</small><span><?= $c['peso_actual'] ? e($c['peso_actual']) . ' kg' : '—' ?></span></div>
        <div><small>Temperatura</small><span><?= $c['temperatura'] ? e($c['temperatura']) . ' °C' : '—' ?></span></div>
        <div><small>Frec. cardiaca</small><span><?= $c['frecuencia_cardiaca'] ? e($c['frecuencia_cardiaca']) . ' lpm' : '—' ?></span></div>
        <div><small>Próxima revisión</small><span><?= fmtFecha($c['fecha_proxima_revision'], true) ?></span></div>
    </div>
    <hr><div><small class="text-muted fw-bold text-uppercase">Motivo</small><p class="mb-1"><?= e($c['motivo_consulta']) ?></p>
    <?php if ($c['observaciones']): ?><small class="text-muted fw-bold text-uppercase">Observaciones</small><p class="mb-0"><?= e($c['observaciones']) ?></p><?php endif; ?></div>
</section>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="card card-custom panel">
            <h3><i class="fas fa-file-medical"></i>Diagnósticos y tratamientos derivados</h3>
            <?php foreach ($diagnosticos as $d): ?>
                <div class="dx-card">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong><i class="fas fa-diagnoses text-warning"></i> Dx #<?= (int)$d['id_diagnostico'] ?> — <?= e($d['descripcion']) ?></strong>
                        <span><?= badgeEstado($d['gravedad']) ?> <span class="badge text-bg-light border"><?= e($d['tipo_diagnostico']) ?></span></span>
                    </div>
                    <?php if ($d['codigo_cie']): ?><small class="text-muted">Código: <?= e($d['codigo_cie']) ?></small><?php endif; ?>
                    <?php if ($d['observaciones']): ?><div class="small text-muted"><?= e($d['observaciones']) ?></div><?php endif; ?>
                    <?php foreach ($tratamientos[$d['id_diagnostico']] ?? [] as $t): ?>
                        <div class="tx"><i class="fas fa-prescription-bottle-alt text-success"></i> <strong><?= e($t['nombre_medicamento']) ?></strong>
                            <?= e(trim(($t['dosis'] ?? '') . ' · ' . ($t['frecuencia'] ?? '') . ' · ' . ($t['duracion'] ?? ''), ' ·')) ?> (<?= e($t['via_administracion'] ?? '') ?>)
                            <br><small class="text-muted"><?= fmtFecha($t['fecha_inicio']) ?> al <?= fmtFecha($t['fecha_fin']) ?><?= $t['instrucciones'] ? ' — ' . e($t['instrucciones']) : '' ?></small></div>
                    <?php endforeach; ?>
                    <?php if (empty($tratamientos[$d['id_diagnostico']])): ?><div class="tx text-muted"><i class="fas fa-info-circle"></i> Sin tratamiento asignado aún.</div><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$diagnosticos): ?><div class="alert alert-warning mb-0"><i class="fas fa-info-circle"></i> Registre primero el diagnóstico; los tratamientos se vinculan a un diagnóstico (RN08).</div><?php endif; ?>
        </section>
    </div>
    <div class="col-xl-5 no-print">
        <section class="card card-custom panel mb-4" id="nuevoDx">
            <h3><i class="fas fa-diagnoses"></i>Paso 2 · Registrar diagnóstico</h3>
            <?php if (get('dx') !== ''): ?><div class="alert alert-info small py-2"><i class="fas fa-robot"></i> Diagnóstico sugerido por el asistente IA. Revíselo antes de guardar.</div><?php endif; ?>
            <form method="POST" action="<?= e(url('consulta_diagnostico')) ?>" class="needs-validation" novalidate>
                <?= csrfCampo() ?><input type="hidden" name="id_consulta" value="<?= (int)$c['id_consulta'] ?>">
                <div class="mb-2"><label class="req form-label small fw-semibold">Descripción</label><textarea name="descripcion" class="form-control" rows="2" required placeholder="Ej. Dermatitis alérgica por pulgas"><?= e(get('dx')) ?></textarea></div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><label class="form-label small fw-semibold">Código</label><input name="codigo_cie" class="form-control" maxlength="20" placeholder="VET-DER-03"></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Tipo</label><select name="tipo_diagnostico" class="form-select"><?= opcionesLista(['Presuntivo', 'Definitivo', 'Diferencial'], 'Presuntivo') ?></select></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Gravedad</label><select name="gravedad" class="form-select"><?= opcionesLista(['Leve', 'Moderada', 'Grave', 'Crítica'], 'Leve') ?></select></div>
                </div>
                <div class="mb-3"><input name="observaciones" class="form-control" placeholder="Observaciones (opcional)" value="<?= get('dx') !== '' ? e('Sugerido por el asistente IA (análisis #' . (int)get('dx_ref') . '), confirmado por el veterinario.') : '' ?>"></div>
                <button class="btn btn-accento w-100"><i class="fas fa-plus"></i> Agregar diagnóstico</button>
            </form>
        </section>
        <section class="card card-custom panel">
            <h3><i class="fas fa-prescription"></i>Paso 3 · Tratamiento derivado</h3>
            <form method="POST" action="<?= e(url('consulta_tratamiento')) ?>" class="needs-validation" novalidate>
                <?= csrfCampo() ?><input type="hidden" name="id_consulta" value="<?= (int)$c['id_consulta'] ?>">
                <div class="mb-2"><label class="req form-label small fw-semibold">Diagnóstico que origina el tratamiento</label>
                    <select name="id_diagnostico" class="form-select" required <?= $diagnosticos ? '' : 'disabled' ?>><option value="">Seleccione…</option>
                    <?php foreach ($diagnosticos as $d): ?><option value="<?= (int)$d['id_diagnostico'] ?>">Dx #<?= (int)$d['id_diagnostico'] ?> — <?= e(mb_strimwidth($d['descripcion'], 0, 50, '…')) ?></option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="req form-label small fw-semibold">Medicamento / indicación</label><input name="nombre_medicamento" class="form-control" required maxlength="100"></div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><input name="dosis" class="form-control" placeholder="Dosis"></div>
                    <div class="col-4"><input name="frecuencia" class="form-control" placeholder="Cada 12h"></div>
                    <div class="col-4"><input name="duracion" class="form-control" placeholder="7 días"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><select name="via_administracion" class="form-select"><?= opcionesLista(['Oral', 'Inyectable', 'Tópica', 'Oftálmica', 'Ótica', 'Otra'], 'Oral') ?></select></div>
                    <div class="col-4"><input type="date" name="fecha_inicio" class="form-control" value="<?= date('Y-m-d') ?>" required title="Inicio"></div>
                    <div class="col-4"><input type="date" name="fecha_fin" class="form-control" title="Fin"></div>
                </div>
                <div class="mb-3"><input name="instrucciones" class="form-control" placeholder="Instrucciones para el propietario"></div>
                <button class="btn btn-success w-100" <?= $diagnosticos ? '' : 'disabled' ?>><i class="fas fa-plus"></i> Agregar tratamiento</button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
