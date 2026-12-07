<?php require __DIR__ . '/../../inc/layout_inicio.php';
$ico = ['Confirmó' => ['fa-check-circle', 'icon-green'], 'Canceló' => ['fa-times-circle', 'icon-red'], 'Reprogramó' => ['fa-sync-alt', 'icon-blue'], 'Mensaje' => ['fa-comment-dots', 'icon-orange']];
?>
<?= encabezado('Comunicación', 'Notificaciones', 'fas fa-bell', 'Respuestas de los propietarios por WhatsApp: citas confirmadas, canceladas o reprogramadas por ellos mismos, y mensajes que necesitan atención de recepción.',
    '<a class="btn btn-outline-primary" href="' . url('calendario') . '"><i class="fas fa-calendar-alt"></i> Calendario</a><a class="btn btn-light" href="' . url('whatsapp') . '"><i class="fab fa-whatsapp"></i> Avisos WhatsApp</a>') ?>
<section class="card card-custom panel">
    <ul class="list-compact">
    <?php foreach ($avisos as $a): [$i, $c] = $ico[$a['tipo']] ?? ['fa-bell', 'icon-blue']; ?>
        <li class="d-flex gap-3 align-items-start">
            <span class="module-icon <?= $c ?>" style="flex:0 0 42px;width:42px;height:42px"><i class="fas <?= $i ?>"></i></span>
            <span class="flex-grow-1">
                <strong><?= e($a['titulo']) ?></strong> <?= $a['leida'] ? '' : '<span class="badge text-bg-danger">Nuevo</span>' ?><br>
                <small class="text-muted"><?= e($a['detalle'] ?? '') ?></small><br>
                <small class="text-muted"><i class="far fa-clock"></i> <?= date('d/m/Y H:i', strtotime($a['fecha'])) ?>
                <?php if ($a['id_cita']): ?> · Cita #<?= (int)$a['id_cita'] ?> <?= $a['estado_cita'] ? badgeEstado($a['estado_cita']) : '' ?><?php endif; ?></small>
            </span>
            <?php if ($a['id_cita'] && $a['estado_cita'] && in_array($a['estado_cita'], ['Agendada', 'Confirmada'], true) && puede('citas')): ?>
                <a class="btn btn-sm btn-outline-primary text-nowrap" href="<?= e(url('cita_editar', ['id' => $a['id_cita']])) ?>"><i class="fas fa-eye"></i> Ver cita</a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
    <?php if (!$avisos): ?><li class="text-muted">Todavía no hay notificaciones. Aparecen aquí cuando un propietario toca <em>Confirmo</em>, <em>Cancelar</em> o <em>Reprogramar</em> en WhatsApp.</li><?php endif; ?>
    </ul>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
