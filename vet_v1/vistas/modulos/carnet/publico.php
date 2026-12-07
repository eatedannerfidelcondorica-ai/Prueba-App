<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carnet de vacunación<?= $m ? ' · ' . e($m['nombre']) : '' ?> | Mundo Animal</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐾</text></svg>">
    <link href="<?= BASE_URL ?>vistas/plugins/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>vistas/plugins/fontawesome/css/all.min.css">
    <style>
        body { background: #f4f7f8; color: #192b3d; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .carnet { max-width: 720px; margin: 2rem auto; background: #fff; border-radius: 18px; box-shadow: 0 12px 36px rgba(31,63,72,.08); overflow: hidden; }
        .carnet-head { background: #276b78; color: #fff; padding: 1.2rem 1.5rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .ok { background: #e6f4ec; color: #22573c; border-radius: 12px; padding: .7rem 1rem; }
        .foto { width: 96px; height: 96px; border-radius: 16px; object-fit: cover; background: #e8f3f3; display: grid; place-items: center; color: #276b78; font-size: 2rem; }
        table th { font-size: .78rem; text-transform: uppercase; color: #718096; }
    </style>
</head>
<body>
<div class="carnet">
    <div class="carnet-head"><div><strong><i class="fas fa-paw"></i> Clínica Veterinaria Mundo Animal</strong><br><small>Verificación de carnet de vacunación</small></div><small class="text-end"><?= e($cfg['clinica_telefono'] ?? '') ?></small></div>
    <div class="p-4">
    <?php if (!$m): ?>
        <div class="alert alert-danger mb-0"><i class="fas fa-times-circle"></i> El código del carnet no es válido o la mascota ya no está registrada.</div>
    <?php else: ?>
        <div class="ok mb-4"><i class="fas fa-check-circle"></i> <strong>Carnet auténtico.</strong> Datos consultados en línea el <?= date('d/m/Y H:i') ?>.</div>
        <div class="d-flex gap-3 align-items-center mb-4">
            <span class="foto"><i class="fas fa-paw"></i></span>
            <div><h1 class="h4 mb-1"><?= e($m['nombre']) ?> <span class="badge text-bg-dark align-middle fs-6"><?= e(codigoExpediente($m['id_mascota'])) ?></span></h1>
                <div class="text-muted small"><?= e($m['especie']) ?> · <?= e($m['raza'] ?: 'Sin raza definida') ?> · <?= e($m['sexo']) ?></div>
                <div class="small">Propietario: <strong><?= e($m['propietario']) ?></strong></div></div>
        </div>
        <h2 class="h6"><i class="fas fa-syringe text-success"></i> Vacunas</h2>
        <div class="table-responsive mb-4"><table class="table table-sm align-middle">
            <thead><tr><th>Vacuna</th><th>Aplicada</th><th>Próxima dosis</th><th>Lote</th></tr></thead><tbody>
            <?php foreach ($vacunas as $v): $vence = $v['fecha_proxima_dosis'] && $v['fecha_proxima_dosis'] < date('Y-m-d'); ?>
                <tr><td><?= e($v['nombre_vacuna']) ?></td><td><?= date('d/m/Y', strtotime($v['fecha_aplicacion'])) ?></td>
                    <td><?= $v['fecha_proxima_dosis'] ? date('d/m/Y', strtotime($v['fecha_proxima_dosis'])) . ($vence ? ' <span class="badge text-bg-danger">Vencida</span>' : ' <span class="badge text-bg-success">Vigente</span>') : '—' ?></td>
                    <td class="text-muted small"><?= e($v['lote'] ?? '—') ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$vacunas): ?><tr><td colspan="4" class="text-muted small">Sin vacunas registradas.</td></tr><?php endif; ?>
        </tbody></table></div>
        <h2 class="h6"><i class="fas fa-shield-alt text-primary"></i> Desparasitaciones</h2>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Producto</th><th>Tipo</th><th>Aplicada</th><th>Próxima</th></tr></thead><tbody>
            <?php foreach ($desparasitaciones as $d): ?>
                <tr><td><?= e($d['nombre_producto'] ?? '—') ?></td><td><?= e($d['tipo_parasito'] ?? '—') ?></td><td><?= !empty($d['fecha_aplicacion']) ? date('d/m/Y', strtotime($d['fecha_aplicacion'])) : '—' ?></td><td><?= !empty($d['fecha_proxima_dosis']) ? date('d/m/Y', strtotime($d['fecha_proxima_dosis'])) : '—' ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$desparasitaciones): ?><tr><td colspan="4" class="text-muted small">Sin desparasitaciones registradas.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php endif; ?>
    </div>
    <div class="px-4 pb-4 small text-muted"><?= e($cfg['clinica_direccion'] ?? '') ?> · <?= e($cfg['clinica_horario'] ?? '') ?><br>Generado por DataMaster 3.0</div>
</div>
</body>
</html>
