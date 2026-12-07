<?php require __DIR__ . '/../../inc/layout_inicio.php';
$tri = $res['triaje'] ?? 'Amarillo';
$icoTri = ['Rojo' => 'fa-ambulance', 'Amarillo' => 'fa-exclamation-triangle', 'Verde' => 'fa-check-circle'][$tri] ?? 'fa-info-circle';
$txtTri = ['Rojo' => 'Atención inmediata (triaje rojo)', 'Amarillo' => 'Atención prioritaria en el día (triaje amarillo)', 'Verde' => 'Puede agendarse una cita normal (triaje verde)'][$tri] ?? '';
$pct = ['Alta' => 85, 'Media' => 55, 'Baja' => 25];
$dx1 = $res['posibles_diagnosticos'][0]['nombre'] ?? '';
$acc = '<button onclick="window.print()" class="btn btn-light"><i class="fas fa-print"></i> Imprimir</button><a href="' . url('ia') . '" class="btn btn-outline-primary"><i class="fas fa-plus"></i> Nuevo análisis</a>';
if ($r['id_mascota'] && puede('citas')) $acc .= '<a class="btn btn-accento" href="' . e(url('cita_crear', ['mascota' => $r['id_mascota'], 'triaje' => $tri, 'motivo' => 'Evaluación: ' . $dx1])) . '"><i class="fas fa-calendar-plus"></i> Agendar con triaje ' . e($tri) . '</a>';
$lista = static function (array $items, string $vacio = '—'): string {
    if (!$items) return '<p class="text-muted small mb-0">' . e($vacio) . '</p>';
    return '<ul class="small mb-0">' . implode('', array_map(static fn($x) => '<li>' . e($x) . '</li>', $items)) . '</ul>';
};
?>
<?= encabezado('Asistente IA · análisis #' . (int)$r['id_ia'] . ' · ' . date('d/m/Y H:i', strtotime($r['fecha'])), $r['mascota'] ?: ('Paciente ' . ($r['especie'] ?: 'sin registro')), 'fas fa-robot', 'Fuente: ' . ($res['fuente'] ?? '') . ' · Origen: ' . $r['origen'], $acc) ?>
<div class="ia-urg <?= e($tri) ?> mb-4"><i class="fas <?= $icoTri ?>"></i><div><strong>Urgencia <?= e($res['urgencia'] ?? '') ?> — <?= e($txtTri) ?></strong><br><span class="small"><?= e($res['resumen'] ?? '') ?></span></div></div>
<?php if (!empty($res['aviso_tecnico'])): ?><div class="alert alert-warning small"><i class="fas fa-plug"></i> <?= e($res['aviso_tecnico']) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-xl-7">
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-notes-medical"></i>Síntomas descritos</h3>
            <p class="small mb-0"><?= nl2br(e($r['sintomas'] ?: '(solo se envió una foto)')) ?></p>
            <?php if ($r['imagen_ruta']): ?><div class="mt-3 d-flex gap-3 align-items-start flex-wrap"><a href="<?= e(url('adjunto_ver', ['f' => $r['imagen_ruta']])) ?>" target="_blank"><img src="<?= e(url('adjunto_ver', ['f' => $r['imagen_ruta']])) ?>" alt="Foto analizada" style="max-width:240px;border-radius:12px"></a>
                <div class="small flex-grow-1" style="min-width:220px"><strong><i class="fas fa-eye"></i> Análisis de la imagen</strong><br><?= e($res['analisis_imagen'] ?? 'Sin análisis visual.') ?></div></div><?php endif; ?>
        </section>
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-diagnoses"></i>Posibles diagnósticos</h3>
            <?php foreach ($res['posibles_diagnosticos'] ?? [] as $i => $d): ?>
            <div class="ia-dx"><div class="d-flex justify-content-between gap-2 flex-wrap"><strong><?= $i + 1 ?>. <?= e($d['nombre']) ?></strong><span class="badge text-bg-light">Probabilidad <?= e($d['probabilidad']) ?></span></div>
                <div class="barra"><span style="width:<?= (int)($pct[$d['probabilidad']] ?? 50) ?>%"></span></div>
                <?php if ($d['justificacion']): ?><small class="text-muted d-block mt-1"><?= e($d['justificacion']) ?></small><?php endif; ?>
                <?php if ($r['id_consulta'] && puede('consultas')): ?><a class="btn btn-sm btn-outline-primary mt-2" href="<?= e(url('consulta_ver', ['id' => $r['id_consulta'], 'dx' => $d['nombre'], 'dx_ref' => $r['id_ia']])) ?>#nuevoDx"><i class="fas fa-file-medical"></i> Usar como diagnóstico presuntivo</a><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </section>
        <section class="card card-custom panel"><h3><i class="fas fa-vial"></i>Exámenes recomendados</h3><?= $lista($res['examenes_recomendados'] ?? []) ?></section>
    </div>
    <div class="col-xl-5">
        <?php $cir = $res['requiere_cirugia'] ?? ['valor' => 'No', 'motivo' => '']; $cc = ['Sí' => 'danger', 'Posible' => 'warning'][$cir['valor']] ?? 'success'; ?>
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-procedures"></i>¿Requiere cirugía?</h3>
            <span class="badge text-bg-<?= $cc ?> fs-6 mb-2"><?= e($cir['valor']) ?></span><p class="small mb-0"><?= e($cir['motivo'] ?: 'No se identifica indicación quirúrgica con los datos disponibles.') ?></p></section>
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-prescription-bottle-alt"></i>Tratamiento orientativo</h3><?= $lista($res['tratamiento_orientativo'] ?? []) ?></section>
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-syringe"></i>Inyectables posibles</h3><?= $lista($res['inyectables_posibles'] ?? [], 'No se sugieren inyectables.') ?><small class="text-muted d-block mt-2">Dosis según peso y criterio del médico veterinario.</small></section>
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-home"></i>Cuidados en casa</h3><?= $lista($res['cuidados_en_casa'] ?? []) ?></section>
        <section class="card card-custom panel"><h3><i class="fas fa-bell"></i>Signos de alarma</h3><?= $lista($res['signos_de_alarma'] ?? []) ?></section>
    </div>
</div>
<div class="alert alert-light border small mt-4"><i class="fas fa-shield-alt"></i> <?= e($res['advertencia'] ?? '') ?></div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
