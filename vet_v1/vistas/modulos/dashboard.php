<?php require __DIR__ . '/../inc/layout_inicio.php';
$hora = (int)date('H'); $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches'); ?>
<section class="welcome-banner">
    <div>
        <span class="eyebrow">Panel principal · <?= e(rolActual()) ?></span>
        <h1><?= $saludo ?>, <?= e(explode(' ', $_SESSION['user_name'] ?? '')[0]) ?></h1>
        <p>Resumen de la actividad de la Clínica Veterinaria "Mundo Animal" al <?= date('d/m/Y') ?>.</p>
        <div class="d-flex gap-2 flex-wrap mt-3">
            <?php if (puede('citas')): ?><a href="<?= e(url('cita_crear')) ?>" class="btn btn-accento"><i class="fas fa-calendar-plus"></i> Agendar cita</a><?php endif; ?>
            <?php if (puede('consultas')): ?><a href="<?= e(url('consulta_crear')) ?>" class="btn btn-outline-primary bg-white"><i class="fas fa-stethoscope"></i> Nueva consulta</a><?php endif; ?>
            <?php if (puede('calendario')): ?><a href="<?= e(url('calendario')) ?>" class="btn btn-outline-primary bg-white"><i class="fas fa-calendar-alt"></i> Calendario</a><?php endif; ?>
            <?php if (puede('ia')): ?><a href="<?= e(url('ia')) ?>" class="btn btn-outline-primary bg-white"><i class="fas fa-brain"></i> Diagnóstico IA</a><?php endif; ?>
            <?php if (puede('facturas')): ?><a href="<?= e(url('factura_crear')) ?>" class="btn btn-outline-primary bg-white"><i class="fas fa-file-invoice-dollar"></i> Facturar</a><?php endif; ?>
        </div>
    </div>
    <span class="welcome-icon"><i class="fas fa-clinic-medical"></i></span>
</section>
<?php if (!empty($urgentes) && puede('citas')): ?>
<div class="alert alert-danger triage-alert d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"><span><i class="fas fa-ambulance"></i> <strong><?= (int)$urgentes ?> cita(s) con triaje urgente o de emergencia</strong> pendientes de atención.</span><a class="btn btn-sm btn-danger" href="<?= e(url('citas', ['vista' => 'proximas'])) ?>">Ver por prioridad</a></div>
<?php endif; ?>
<div class="row g-3 mb-4">
    <?php $cards = [
        ['mascotas', 'Mascotas activas', $ind['mascotas'], 'fa-paw', 'icon-blue', 'mascotas'],
        ['propietarios', 'Propietarios', $ind['propietarios'], 'fa-users', 'icon-green', 'propietarios'],
        ['citas', 'Citas hoy / próximas', $ind['citas_hoy'] . ' / ' . $ind['citas_proximas'], 'fa-calendar-check', 'icon-orange', 'citas'],
        ['hospitalizaciones', 'Hospitalizados', $ind['hospitalizados'], 'fa-hospital', 'icon-purple', 'hospitalizaciones'],
        ['inventario', 'Productos con stock bajo', $ind['stock_bajo'], 'fa-exclamation-triangle', 'icon-red', 'inventario'],
        ['pagos', 'Ingresos del mes', bs($ind['ingresos_mes']), 'fa-coins', 'icon-green', 'pagos'],
        ['pagos', 'Saldo por cobrar', bs($ind['por_cobrar']), 'fa-hourglass-half', 'icon-orange', 'pagos'],
    ];
    foreach ($cards as [$mod, $l, $v, $i, $c, $a]): if (!puede($mod)) continue; ?>
    <div class="col-sm-6 col-xl-3"><a href="<?= e(url($a, $a === 'inventario' ? ['filtro' => 'bajo'] : [])) ?>" class="stat-card"><span class="module-icon <?= $c ?>"><i class="fas <?= $i ?>"></i></span><div><span class="stat-value"><?= e($v) ?></span><span class="stat-label"><?= e($l) ?></span></div></a></div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mb-4">
    <?php if (puede('citas')): ?>
    <div class="col-xl-6"><section class="card card-custom panel h-100"><h3><i class="fas fa-bell"></i>Recordatorio: próximas citas</h3>
        <ul class="list-compact">
        <?php foreach ($citas as $c): ?><li><span><strong><?= fmtFecha($c['fecha_cita'], true) ?></strong> · <?= e($c['mascota']) ?><br><small class="text-muted"><?= e($c['veterinario']) ?> · <?= e($c['motivo']) ?> · <i class="fas fa-mobile-alt"></i> <?= e($c['celular'] ?? '') ?></small></span><?= badgeEstado($c['estado']) ?></li><?php endforeach; ?>
        <?php if (!$citas): ?><li class="text-muted">No hay citas próximas.</li><?php endif; ?>
        </ul><a href="<?= e(url('citas')) ?>" class="small">Ver agenda completa →</a></section></div>
    <?php endif; ?>
    <?php if (puede('vacunas') || puede('historial')): ?>
    <div class="col-xl-6"><section class="card card-custom panel h-100"><h3><i class="fas fa-syringe"></i>Recordatorio: próximas dosis (30 días)</h3>
        <ul class="list-compact">
        <?php foreach ($dosis as $d): ?><li><span><strong><?= e($d['mascota']) ?></strong> — <?= e($d['tipo']) ?>: <?= e($d['producto']) ?><br><small class="text-muted">Contactar: <?= e($d['celular'] ?? '') ?></small></span><span class="badge text-bg-warning"><?= fmtFecha($d['fecha']) ?></span></li><?php endforeach; ?>
        <?php if (!$dosis): ?><li class="text-muted">Sin dosis pendientes en los próximos 30 días.</li><?php endif; ?>
        </ul></section></div>
    <?php endif; ?>
    <?php if (puede('inventario') && $stock): ?>
    <div class="col-12"><section class="card card-custom panel"><h3><i class="fas fa-exclamation-triangle text-danger"></i>Alerta de inventario (RN11)</h3>
        <div class="d-flex flex-wrap gap-2"><?php foreach ($stock as $s): ?><a class="badge text-bg-danger text-decoration-none p-2" href="<?= e(url('inventario_kardex', ['id' => $s['id_producto']])) ?>"><?= e($s['nombre']) ?>: <?= (int)$s['stock'] ?>/<?= (int)$s['stock_minimo'] ?></a><?php endforeach; ?></div></section></div>
    <?php endif; ?>
</div>
<div class="section-heading"><div><span class="eyebrow">Accesos rápidos</span><h2>Módulos del sistema</h2></div></div>
<div class="row g-3">
<?php foreach (MENU_SISTEMA as $grupo => $items): foreach ($items as [$mod, $txt, $ico]): if ($mod === 'dashboard' || !puede($mod)) continue; ?>
    <div class="col-sm-6 col-lg-4 col-xxl-3"><a href="<?= e(url($mod)) ?>" class="module-card" style="min-height:90px"><span class="module-icon icon-blue"><i class="<?= e($ico) ?>"></i></span><span class="module-copy"><strong><?= e($txt) ?></strong><small><?= e($grupo) ?></small></span><i class="fas fa-arrow-right module-arrow"></i></a></div>
<?php endforeach; endforeach; ?>
</div>
<?php require __DIR__ . '/../inc/layout_fin.php'; ?>
