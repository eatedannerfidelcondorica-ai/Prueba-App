<?php require __DIR__ . '/../../inc/layout_inicio.php';
$badgeWa = static function (string $e): string {
    $c = ['Enviado' => 'success', 'Simulado' => 'info', 'Error' => 'danger', 'Pendiente' => 'warning'][$e] ?? 'secondary';
    return '<span class="badge rounded-pill text-bg-' . $c . '">' . e($e) . '</span>';
};
?>
<?= encabezado('Comunicación', 'Avisos WhatsApp', 'fab fa-whatsapp', 'Avisos automáticos al propietario: confirmación al reservar, recordatorio 1 día antes, reprogramación, cancelación y próximas vacunas.',
    botonPost('whatsapp_recordatorios', [], '<i class="fas fa-bell"></i> Enviar recordatorios ahora', 'btn btn-accento')) ?>
<?php if (!$modoReal): ?>
<div class="alert alert-info d-flex gap-2 align-items-start"><i class="fas fa-info-circle mt-1"></i><div><strong>Modo simulación.</strong> Los mensajes se generan y se guardan aquí. Con el botón verde <i class="fab fa-whatsapp"></i> de cada mensaje se abre WhatsApp con el texto listo para enviarlo al propietario. <?= esAdmin() ? 'Configure el token y el Phone number ID en <a href="' . e(url('integraciones')) . '">Integraciones</a> para enviarlos de verdad.' : 'El administrador puede activarlo en Integraciones.' ?></div></div>
<?php endif; ?>
<div class="row g-3 mb-4">
    <?php foreach ([['Enviado', 'Enviados', 'fa-check-double', 'icon-green'], ['Simulado', 'Simulados', 'fa-flask', 'icon-blue'], ['Error', 'Con error', 'fa-exclamation-circle', 'icon-red']] as [$k, $l, $i, $c]): ?>
    <div class="col-6 col-xl-3"><a class="stat-card" href="<?= e(url('whatsapp', ['estado' => $k])) ?>"><span class="module-icon <?= $c ?>"><i class="fas <?= $i ?>"></i></span><div><span class="stat-value"><?= (int)$resumen[$k] ?></span><span class="stat-label"><?= $l ?></span></div></a></div>
    <?php endforeach; ?>
    <div class="col-6 col-xl-3"><div class="stat-card"><span class="module-icon icon-orange"><i class="fas fa-calendar-day"></i></span><div><span class="stat-value"><?= (int)$manana ?></span><span class="stat-label">Citas mañana · última revisión <?= $ultimaEjecucion ? date('H:i', strtotime($ultimaEjecucion)) : '—' ?></span></div></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="card card-custom data-card">
            <form method="GET" class="toolbar no-print">
                <input type="hidden" name="action" value="whatsapp">
                <div class="search-box"><i class="fas fa-search"></i><input type="search" class="form-control" placeholder="Buscar número, mascota o texto…" data-table-search="#tablaWa"></div>
                <div class="filters">
                    <select name="tipo" class="form-select" aria-label="Tipo"><?= opcionesLista($tipos, $f['tipo'], 'Todos los tipos') ?></select>
                    <select name="estado" class="form-select" aria-label="Estado"><?= opcionesLista(['Enviado', 'Simulado', 'Error', 'Pendiente'], $f['estado'], 'Todos los estados') ?></select>
                    <button class="btn btn-outline-primary"><i class="fas fa-filter"></i></button><a class="btn btn-light" href="<?= e(url('whatsapp')) ?>">Limpiar</a>
                </div>
            </form>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaWa">
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Destino</th><th>Mensaje</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($notificaciones as $n): ?>
                    <tr>
                        <td class="text-nowrap small"><?= date('d/m/Y H:i', strtotime($n['fecha_creacion'])) ?></td>
                        <td class="small"><?= e($n['tipo']) ?><?= $n['id_cita'] ? '<br><span class="text-muted">Cita #' . (int)$n['id_cita'] . '</span>' : '' ?></td>
                        <td class="small text-nowrap">+<?= e($n['telefono']) ?><br><span class="text-muted"><?= e($n['mascota'] ?? '') ?></span></td>
                        <td><details><summary class="small"><?= e(mb_strimwidth(preg_replace('/[*_]/', '', str_replace("\n", ' ', $n['mensaje'])), 0, 70, '…')) ?></summary><div class="wa-bubble mt-2"><?= nl2br(e($n['mensaje'])) ?></div>
                            <?php if ($n['respuesta']): ?><small class="text-muted d-block mt-1"><?= e(mb_strimwidth($n['respuesta'], 0, 160, '…')) ?></small><?php endif; ?></details></td>
                        <td><?= $badgeWa($n['estado']) ?></td>
                        <td class="text-end text-nowrap"><a class="btn btn-sm btn-success" target="_blank" rel="noopener" title="Abrir en WhatsApp y enviar" href="https://wa.me/<?= e($n['telefono']) ?>?text=<?= rawurlencode($n['mensaje']) ?>"><i class="fab fa-whatsapp"></i></a> <?php if ($n['estado'] === 'Error'): ?><?= botonPost('whatsapp_reintentar', ['id' => $n['id_notificacion']], '<i class="fas fa-redo"></i>', 'btn btn-sm btn-outline-warning', '', 'Reintentar') ?><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$notificaciones): ?><tr class="empty-row"><td colspan="6" class="empty-state"><i class="fab fa-whatsapp"></i> Todavía no hay mensajes. Agende una cita para ver la confirmación automática.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-paper-plane"></i>Mensaje manual</h3>
            <form method="POST" action="<?= e(url('whatsapp_enviar')) ?>"><?= csrfCampo() ?><input type="hidden" name="tel" value="<?= e($tel) ?>">
                <input name="telefono" class="form-control mb-2" placeholder="Celular, ej. 71234567" value="<?= e($tel) ?>" required>
                <textarea name="mensaje" class="form-control mb-2" rows="3" maxlength="900" placeholder="Escriba el mensaje para el propietario" required></textarea>
                <button class="btn btn-outline-primary w-100"><i class="fab fa-whatsapp"></i> Enviar</button></form>
        </section>
        <section class="card card-custom panel"><h3><i class="fas fa-comments"></i>Conversaciones por WhatsApp</h3>
            <ul class="list-compact">
                <?php foreach ($conversaciones as $c): ?>
                <li><a href="<?= e(url('whatsapp', ['tel' => $c['telefono']])) ?>" class="text-decoration-none"><strong><?= e($c['nombre'] ?: '+' . $c['telefono']) ?></strong><br><small class="text-muted">+<?= e($c['telefono']) ?> · <?= (int)$c['mensajes'] ?> mensajes · <?= date('d/m H:i', strtotime($c['ultima'])) ?></small></a></li>
                <?php endforeach; ?>
                <?php if (!$conversaciones): ?><li class="text-muted">Sin conversaciones todavía.</li><?php endif; ?>
            </ul>
        </section>
    </div>
</div>
<?php if ($tel !== ''): ?>
<section class="card card-custom panel mt-4"><h3><i class="fas fa-user"></i>Conversación con +<?= e($tel) ?></h3>
    <div class="wa-chat" style="max-height:460px">
        <?php foreach ($mensajes as $m): ?>
        <div class="wa-msg <?= $m['direccion'] === 'Entrante' ? 'in' : 'out' ?>">
            <?php if ($m['media_ruta']): ?><img src="<?= e(url('adjunto_ver', ['f' => $m['media_ruta']])) ?>" alt="Foto enviada" class="wa-img"><?php endif; ?>
            <?= nl2br(e($m['contenido'])) ?><span class="wa-time"><?= date('d/m H:i', strtotime($m['fecha'])) ?> · <?= e($m['canal']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
