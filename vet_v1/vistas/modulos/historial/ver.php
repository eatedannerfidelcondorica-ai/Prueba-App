<?php require __DIR__ . '/../../inc/layout_inicio.php';
$edad = $m['fecha_nacimiento'] ? (new DateTime($m['fecha_nacimiento']))->diff(new DateTime())->y : null;
$tipos = ['Consulta', 'Diagnóstico', 'Tratamiento', 'Vacuna', 'Desparasitación', 'Cirugía', 'Hospitalización', 'Estética'];
$iconos = ['Consulta' => 'fa-stethoscope', 'Diagnóstico' => 'fa-diagnoses', 'Tratamiento' => 'fa-prescription-bottle-alt', 'Vacuna' => 'fa-syringe', 'Desparasitación' => 'fa-shield-alt', 'Cirugía' => 'fa-procedures', 'Hospitalización' => 'fa-hospital', 'Estética' => 'fa-cut', 'Examen' => 'fa-vial'];
$acc = '';
if (puede('consultas')) $acc .= '<a href="' . url('consulta_crear', ['mascota' => $m['id_mascota']]) . '" class="btn btn-accento"><i class="fas fa-plus"></i> Nueva consulta</a>';
if (puede('vacunas')) $acc .= '<a href="' . url('vacuna_crear', ['mascota' => $m['id_mascota']]) . '" class="btn btn-outline-primary"><i class="fas fa-syringe"></i> Vacuna</a>';
if (puede('carnet')) $acc .= '<a href="' . url('carnet', ['id' => $m['id_mascota']]) . '" target="_blank" class="btn btn-outline-success"><i class="fas fa-id-card"></i> Carnet de vacunas (QR)</a>';
if (puede('ia')) $acc .= '<a href="' . url('ia', ['mascota' => $m['id_mascota']]) . '" class="btn btn-outline-primary"><i class="fas fa-brain"></i> Diagnóstico IA</a>';
$acc .= '<button onclick="window.print()" class="btn btn-light"><i class="fas fa-print"></i> Imprimir</button>';
?>
<?= encabezado('Historial clínico · Expediente ' . codigoExpediente($m['id_mascota']), $m['nombre'], 'fas fa-file-medical-alt', 'Expediente único de la mascota: consultas, diagnósticos, tratamientos y procedimientos (RN04).', $acc) ?>
<section class="card card-custom panel mb-4">
    <div class="d-flex gap-4 align-items-center flex-wrap">
    <?php if ($m['foto']): ?><img src="<?= e(url('adjunto_ver', ['f' => $m['foto'], 'mini' => 1])) ?>" alt="Foto de <?= e($m['nombre']) ?>" class="pet-photo-lg"><?php else: ?><span class="pet-photo-lg d-grid" style="place-items:center;background:var(--blue-pale);color:var(--blue);font-size:2.4rem"><i class="fas fa-paw"></i></span><?php endif; ?>
    <div class="info-grid flex-grow-1">
        <div><small>Especie / raza</small><span><?= e($m['especie'] . ' · ' . ($m['raza'] ?? '—')) ?></span></div>
        <div><small>Sexo</small><span><?= e($m['sexo']) ?><?= $m['esterilizado'] ? ' (esterilizado/a)' : '' ?></span></div>
        <div><small>Edad</small><span><?= $edad !== null ? $edad . ' año(s)' : '—' ?></span></div>
        <div><small>Peso actual</small><span><?= $m['peso'] ? e($m['peso']) . ' kg' : '—' ?></span></div>
        <div><small>N° de expediente</small><span><strong style="font-size:1.15em;letter-spacing:.5px"><?= e(codigoExpediente($m['id_mascota'])) ?></strong></span></div>
        <div><small>Propietario</small><span><?= e($m['propietario']) ?> · <?= e($m['celular'] ?? '') ?></span></div>
    </div>
    </div>
</section>
<div class="row g-4">
    <div class="col-xl-5">
        <section class="card card-custom panel">
            <h3><i class="fas fa-stream"></i>Línea de tiempo</h3>
            <form method="GET" class="mb-3 no-print"><input type="hidden" name="action" value="historial_ver"><input type="hidden" name="id" value="<?= (int)$m['id_mascota'] ?>">
                <select name="tipo" class="form-select form-select-sm" onchange="this.form.submit()"><?= opcionesLista($tipos, $tipo, 'Todos los eventos') ?></select></form>
            <ul class="timeline">
            <?php foreach ($eventos as $ev): ?>
                <li><div class="t-type"><i class="fas <?= $iconos[$ev['tipo_evento']] ?? 'fa-circle' ?>"></i> <?= e($ev['tipo_evento']) ?></div>
                    <div><?= e($ev['descripcion']) ?></div><div class="t-date"><?= fmtFecha($ev['fecha_evento'], true) ?></div></li>
            <?php endforeach; ?>
            <?php if (!$eventos): ?><li><div class="text-muted">Sin eventos registrados.</div></li><?php endif; ?>
            </ul>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="card card-custom data-card mb-4"><div class="panel pb-0"><h3><i class="fas fa-diagnoses"></i>Diagnósticos y tratamientos derivados</h3></div>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Fecha</th><th>Diagnóstico</th><th>Gravedad</th><th>Tratamiento</th></tr></thead><tbody>
            <?php foreach ($dx as $d): ?><tr><td class="text-nowrap"><?= fmtFecha($d['fecha_diagnostico']) ?></td><td><?= e($d['descripcion']) ?></td><td><?= badgeEstado($d['gravedad']) ?></td><td><small><?= e($d['tratamientos'] ?? '—') ?></small></td></tr><?php endforeach; ?>
            <?php if (!$dx): ?><tr><td colspan="4" class="empty-state">Sin diagnósticos.</td></tr><?php endif; ?>
            </tbody></table></div></section>
        <section class="card card-custom data-card mb-4"><div class="panel pb-0"><h3><i class="fas fa-syringe"></i>Vacunas y desparasitaciones</h3></div>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Tipo</th><th>Producto</th><th>Aplicación</th><th>Próxima dosis</th></tr></thead><tbody>
            <?php foreach ($vacunas as $v): ?><tr><td><span class="badge text-bg-info">Vacuna</span></td><td><?= e($v['nombre_vacuna']) ?></td><td><?= fmtFecha($v['fecha_aplicacion']) ?></td><td><?= fmtFecha($v['fecha_proxima_dosis']) ?></td></tr><?php endforeach; ?>
            <?php foreach ($desparasitaciones as $v): ?><tr><td><span class="badge text-bg-secondary">Desparasit.</span></td><td><?= e($v['nombre_producto']) ?> (<?= e($v['tipo_parasito']) ?>)</td><td><?= fmtFecha($v['fecha_aplicacion']) ?></td><td><?= fmtFecha($v['fecha_proxima_dosis']) ?></td></tr><?php endforeach; ?>
            <?php if (!$vacunas && !$desparasitaciones): ?><tr><td colspan="4" class="empty-state">Sin registros.</td></tr><?php endif; ?>
            </tbody></table></div></section>
        <section class="card card-custom data-card"><div class="panel pb-0"><h3><i class="fas fa-procedures"></i>Cirugías, hospitalizaciones y consultas</h3></div>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Fecha</th><th>Tipo</th><th>Detalle</th><th>Estado</th></tr></thead><tbody>
            <?php foreach ($cirugias as $c): ?><tr><td><?= fmtFecha($c['fecha_cirugia']) ?></td><td>Cirugía</td><td><?= e($c['nombre_procedimiento']) ?></td><td><?= badgeEstado($c['estado']) ?></td></tr><?php endforeach; ?>
            <?php foreach ($hospitalizaciones as $h): ?><tr><td><?= fmtFecha($h['fecha_ingreso']) ?></td><td>Hospitalización</td><td><?= e($h['motivo']) ?></td><td><?= badgeEstado($h['estado']) ?></td></tr><?php endforeach; ?>
            <?php foreach ($consultas as $c): ?><tr><td><?= fmtFecha($c['fecha_consulta']) ?></td><td>Consulta</td><td><a href="<?= e(url('consulta_ver', ['id' => $c['id_consulta']])) ?>"><?= e($c['motivo_consulta']) ?></a> <small class="text-muted">· <?= e($c['veterinario']) ?></small></td><td>—</td></tr><?php endforeach; ?>
            </tbody></table></div></section>
    </div>
</div>
<section class="card card-custom panel mt-4" id="adjuntos"><h3><i class="fas fa-paperclip"></i>Fotos y archivos clínicos</h3>
    <form method="POST" enctype="multipart/form-data" action="<?= e(url('adjunto_subir')) ?>" class="row g-2 align-items-end mb-3 no-print">
        <?= csrfCampo() ?><input type="hidden" name="id_mascota" value="<?= (int)$m['id_mascota'] ?>">
        <div class="col-md-3"><label class="form-label small fw-semibold">Tipo</label><select name="tipo" class="form-select"><?= opcionesLista(Adjunto::TIPOS, 'Foto') ?></select></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Título</label><input name="titulo" class="form-control" maxlength="120" placeholder="Ej. Radiografía tórax"></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Archivo (JPG, PNG, WEBP o PDF · 5 MB)</label><input type="file" name="archivo" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
        <div class="col-md-3 d-flex gap-2 align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="perfil" id="perfil" value="1"><label class="form-check-label small" for="perfil">Usar como foto de perfil</label></div><button class="btn btn-accento"><i class="fas fa-upload"></i> Subir</button></div>
    </form>
    <div class="adj-grid">
        <?php foreach ($adjuntos as $a): $img = strpos($a['mime'], 'image/') === 0; ?>
        <div class="adj-item">
            <a class="thumb" href="<?= e(url('adjunto_ver', ['f' => $a['archivo']])) ?>" target="_blank" title="<?= e($a['titulo']) ?>"><?php if ($img): ?><img src="<?= e(url('adjunto_ver', ['f' => $a['archivo'], 'mini' => 1])) ?>" alt=""><?php else: ?><i class="fas fa-file-pdf"></i><?php endif; ?></a>
            <div class="cap"><span><strong><?= e(mb_strimwidth($a['titulo'], 0, 22, '…')) ?></strong><br><span class="text-muted"><?= e($a['tipo']) ?> · <?= date('d/m/Y', strtotime($a['fecha'])) ?></span></span>
                <?= botonPost('adjunto_eliminar', ['id' => $a['id_adjunto']], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-link text-danger p-0 no-print', '¿Eliminar este archivo?', 'Eliminar') ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (!$adjuntos): ?><p class="text-muted small mb-0">Sin archivos. Suba fotos, radiografías, ecografías o resultados de laboratorio.</p><?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
