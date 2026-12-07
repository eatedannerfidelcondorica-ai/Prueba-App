<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Agenda de la clínica', 'Citas', 'fas fa-calendar-check', 'Agenda, confirma, reprograma o cancela citas. El sistema evita cruces de horario por veterinario (RN06).',
    '<a href="' . url('calendario') . '" class="btn btn-outline-primary"><i class="fas fa-calendar-alt"></i> Ver calendario</a><a href="' . url('cita_crear') . '" class="btn btn-accento"><i class="fa fa-calendar-plus"></i> Agendar cita</a>') ?>
<ul class="nav nav-pills mb-3 no-print">
    <li class="nav-item"><a class="nav-link <?= $filtros['vista'] === 'proximas' ? 'active' : '' ?>" href="<?= e(url('citas', ['vista' => 'proximas'])) ?>"><i class="fas fa-clock"></i> Próximas</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtros['vista'] === 'todas' ? 'active' : '' ?>" href="<?= e(url('citas', ['vista' => 'todas'])) ?>"><i class="fas fa-list"></i> Todas</a></li>
</ul>
<section class="card card-custom data-card">
    <form method="GET" class="toolbar no-print">
        <input type="hidden" name="action" value="citas"><input type="hidden" name="vista" value="<?= e($filtros['vista']) ?>">
        <div class="search-box"><i class="fas fa-search"></i><input type="search" class="form-control" placeholder="Buscar mascota, propietario o motivo…" data-table-search="#tablaCitas"></div>
        <div class="filters">
            <input type="date" name="fecha" class="form-control" value="<?= e($filtros['fecha']) ?>" aria-label="Fecha">
            <select name="veterinario" class="form-select" aria-label="Veterinario"><?= opcionesVeterinarios($veterinarios, $filtros['veterinario'], 'Todos los veterinarios') ?></select>
            <select name="estado" class="form-select" aria-label="Estado"><?= opcionesLista($estados, $filtros['estado'], 'Todos los estados') ?></select>
            <select name="triaje" class="form-select" aria-label="Triaje"><?= opcionesLista(['Rojo', 'Amarillo', 'Verde'], $filtros['triaje'] ?? '', 'Todo triaje') ?></select>
            <button class="btn btn-outline-primary"><i class="fas fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('citas')) ?>" class="btn btn-light">Limpiar</a>
        </div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="tablaCitas">
        <thead><tr><th>#</th><th>Fecha y hora</th><th>Mascota</th><th>Propietario</th><th>Veterinario</th><th>Motivo</th><th>Triaje</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($citas as $c): $activa = in_array($c['estado'], ['Agendada', 'Confirmada', 'En curso'], true); ?>
            <tr>
                <td class="text-muted">#<?= (int)$c['id_cita'] ?></td>
                <td class="text-nowrap"><strong><?= fmtFecha($c['fecha_cita']) ?></strong><br><small class="text-muted"><?= date('H:i', strtotime($c['fecha_cita'])) ?> · <?= (int)$c['duracion'] ?> min</small></td>
                <td><?= avatarMascota($c['foto'] ?? null, 28) ?><?= e($c['mascota']) ?></td>
                <td><?= e($c['propietario']) ?><br><small class="text-muted"><?= e($c['celular'] ?? '') ?></small></td>
                <td><?= e($c['veterinario']) ?></td>
                <td><small><?= e($c['motivo']) ?></small></td>
                <td><?= badgeTriaje($c['triaje'] ?? 'Verde') ?></td>
                <td><?= badgeEstado($c['estado']) ?></td>
                <td class="text-end text-nowrap">
                    <?php if ($activa): ?>
                        <?php if ($c['estado'] === 'Agendada'): ?><?= botonPost('cita_estado', ['id' => $c['id_cita'], 'estado' => 'Confirmada', 'vista' => $filtros['vista']], '<i class="fas fa-check"></i>', 'btn btn-sm btn-outline-success', '', 'Confirmar') ?><?php endif; ?>
                        <?= botonPost('cita_recordar', ['id' => $c['id_cita'], 'vista' => $filtros['vista']], '<i class="fab fa-whatsapp"></i>', 'btn btn-sm btn-outline-success', '¿Enviar el recordatorio por WhatsApp a ' . ($c['propietario'] ?? 'el propietario') . '?', 'Enviar recordatorio por WhatsApp') ?>
                        <?php if (puede('consultas')): ?><a class="btn btn-sm btn-outline-primary" title="Atender (registrar consulta)" href="<?= e(url('consulta_crear', ['cita' => $c['id_cita']])) ?>"><i class="fas fa-stethoscope"></i></a><?php endif; ?>
                        <a class="btn btn-sm btn-outline-secondary" title="Reprogramar" href="<?= e(url('cita_editar', ['id' => $c['id_cita']])) ?>"><i class="fas fa-calendar-alt"></i></a>
                        <?= botonPost('cita_estado', ['id' => $c['id_cita'], 'estado' => 'Cancelada', 'vista' => $filtros['vista']], '<i class="fas fa-ban"></i>', 'btn btn-sm btn-outline-danger', '¿Cancelar la cita #' . $c['id_cita'] . ' de ' . $c['mascota'] . '?', 'Cancelar') ?>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($citas)): ?><tr class="empty-row"><td colspan="9" class="empty-state"><i class="fas fa-calendar"></i> No hay citas con los filtros seleccionados.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
