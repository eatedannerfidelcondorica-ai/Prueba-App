<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Gestión', 'Reportes', 'fas fa-chart-pie', 'Indicadores clínicos y administrativos generados a partir de la información registrada (RF25, RN15).',
    '<button onclick="window.print()" class="btn btn-light"><i class="fas fa-print"></i> Imprimir / PDF</button>') ?>
<form method="GET" class="card card-custom panel mb-4 d-flex flex-row flex-wrap gap-2 align-items-end no-print"><input type="hidden" name="action" value="reportes">
    <div><label class="form-label small fw-semibold">Desde</label><input type="date" name="desde" class="form-control" value="<?= e($desde) ?>"></div>
    <div><label class="form-label small fw-semibold">Hasta</label><input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>"></div>
    <button class="btn btn-accento"><i class="fas fa-sync"></i> Generar</button>
    <span class="ms-auto text-muted small">Periodo: <?= fmtFecha($desde) ?> – <?= fmtFecha($hasta) ?></span>
</form>
<div class="row g-3 mb-4">
    <?php foreach ([['Ingresos cobrados', bs($tot['ingresos']), 'fa-coins', 'icon-green'], ['Facturas emitidas', $tot['facturas'], 'fa-file-invoice', 'icon-blue'], ['Consultas', $tot['consultas'], 'fa-stethoscope', 'icon-orange'], ['Citas', $tot['citas'], 'fa-calendar-check', 'icon-purple'], ['Por cobrar', bs($tot['por_cobrar']), 'fa-hourglass-half', 'icon-red']] as [$l, $v, $i, $c]): ?>
    <div class="col-sm-6 col-xl"><div class="stat-card"><span class="module-icon <?= $c ?>"><i class="fas <?= $i ?>"></i></span><div><span class="stat-value" style="font-size:21px"><?= e($v) ?></span><span class="stat-label"><?= e($l) ?></span></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-4">
    <div class="col-xl-7"><section class="card card-custom panel h-100"><h3><i class="fas fa-chart-line"></i>Ingresos por mes</h3><div style="position:relative;height:260px"><canvas id="chIngresos"></canvas></div></section></div>
    <div class="col-xl-5"><section class="card card-custom panel h-100"><h3><i class="fas fa-calendar-check"></i>Citas por estado</h3><div style="position:relative;height:260px"><canvas id="chCitas"></canvas></div></section></div>
    <div class="col-xl-7"><section class="card card-custom data-card h-100"><div class="panel pb-0"><h3><i class="fas fa-trophy"></i>Servicios y productos más demandados</h3></div>
        <table class="table align-middle mb-0"><thead><tr><th>#</th><th>Descripción</th><th>Cantidad</th><th class="text-end">Importe</th></tr></thead><tbody>
        <?php foreach ($servicios as $i => $s): ?><tr><td><?= $i + 1 ?></td><td><?= e($s['descripcion']) ?></td><td><?= (int)$s['cantidad'] ?></td><td class="text-end"><?= bs($s['importe']) ?></td></tr><?php endforeach; ?>
        <?php if (!$servicios): ?><tr><td colspan="4" class="empty-state">Sin datos en el periodo.</td></tr><?php endif; ?></tbody></table></section></div>
    <div class="col-xl-5"><section class="card card-custom panel h-100"><h3><i class="fas fa-wallet"></i>Ingresos por método de pago</h3><div style="position:relative;height:260px"><canvas id="chMetodos"></canvas></div></section></div>
    <div class="col-xl-6"><section class="card card-custom data-card h-100"><div class="panel pb-0"><h3><i class="fas fa-user-md"></i>Consultas por veterinario</h3></div>
        <table class="table mb-0"><tbody><?php foreach ($vets as $v): ?><tr><td><?= e($v['veterinario']) ?></td><td class="text-end"><strong><?= (int)$v['consultas'] ?></strong></td></tr><?php endforeach; ?></tbody></table></section></div>
    <div class="col-xl-6"><section class="card card-custom data-card h-100"><div class="panel pb-0"><h3><i class="fas fa-exclamation-triangle"></i>Inventario bajo stock mínimo</h3></div>
        <table class="table mb-0"><thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Faltante</th></tr></thead><tbody>
        <?php foreach ($stock as $s): ?><tr><td><?= e($s['nombre']) ?></td><td><?= (int)$s['stock'] ?></td><td><?= (int)$s['stock_minimo'] ?></td><td class="text-danger fw-bold"><?= max(0, (int)$s['faltante']) ?></td></tr><?php endforeach; ?>
        <?php if (!$stock): ?><tr><td colspan="4" class="empty-state">Todo el inventario está sobre el mínimo.</td></tr><?php endif; ?></tbody></table></section></div>
    <div class="col-12"><section class="card card-custom data-card"><div class="panel pb-0"><h3><i class="fas fa-hourglass-half"></i>Cuentas por cobrar</h3></div>
        <table class="table mb-0"><thead><tr><th>Factura</th><th>Propietario</th><th>Emisión</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th></tr></thead><tbody>
        <?php foreach ($cobrar as $c): ?><tr><td>N° <?= str_pad((string)$c['id_factura'], 6, '0', STR_PAD_LEFT) ?></td><td><?= e($c['propietario']) ?></td><td><?= fmtFecha($c['fecha_emision']) ?></td><td><?= bs($c['total']) ?></td><td><?= bs($c['pagado']) ?></td><td class="text-danger fw-bold"><?= bs($c['saldo']) ?></td><td><?= badgeEstado($c['estado_pago']) ?></td></tr><?php endforeach; ?>
        <?php if (!$cobrar): ?><tr><td colspan="7" class="empty-state">Sin saldos pendientes.</td></tr><?php endif; ?></tbody></table></section></div>
</div>
<?php
$scriptsExtra = '<script src="' . BASE_URL . 'vistas/plugins/chartjs/chart.umd.js"></script><script>
const D=' . json_encode(['im' => $ingresosMes, 'ci' => $citas, 'me' => $metodos], JSON_HEX_TAG) . ';
const pal=["#276b78","#4f8b6d","#e99a52","#6a5aa6","#bd5f58","#8aa9b0","#c9a227"];
Chart.defaults.font.family="Inter, Segoe UI, sans-serif";Chart.defaults.maintainAspectRatio=false;
new Chart(document.getElementById("chIngresos"),{type:"bar",data:{labels:D.im.map(r=>r.mes),datasets:[{label:"Bs cobrados",data:D.im.map(r=>+r.total),backgroundColor:"#276b78",borderRadius:6}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById("chCitas"),{type:"doughnut",data:{labels:D.ci.map(r=>r.estado),datasets:[{data:D.ci.map(r=>+r.total),backgroundColor:pal}]},options:{plugins:{legend:{position:"bottom"}}}});
new Chart(document.getElementById("chMetodos"),{type:"pie",data:{labels:D.me.map(r=>r.metodo_pago),datasets:[{data:D.me.map(r=>+r.total),backgroundColor:pal}]},options:{plugins:{legend:{position:"bottom"}}}});
</script>';
require __DIR__ . '/../../inc/layout_fin.php'; ?>
