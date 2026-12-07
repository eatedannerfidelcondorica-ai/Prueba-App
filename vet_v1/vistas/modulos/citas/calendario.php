<?php
$scriptsExtra = '<script src="' . BASE_URL . 'vistas/plugins/fullcalendar/fullcalendar.min.js"></script><script src="' . BASE_URL . 'vistas/plugins/fullcalendar/es.min.js"></script>'
    . '<script>window.CAL = ' . json_encode([
        'eventos' => url('cita_eventos'), 'mover' => url('cita_mover'), 'crear' => url('cita_crear'), 'csrf' => csrfToken(),
        'apertura' => HORA_APERTURA, 'cierre' => HORA_CIERRE,
    ], JSON_UNESCAPED_SLASHES) . ';</script>'
    . <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const aviso = document.getElementById('calAviso');
    function mostrar(msg, ok) {
        aviso.className = 'alert py-2 small mb-3 ' + (ok ? 'alert-success' : 'alert-danger');
        aviso.textContent = msg; aviso.hidden = false;
        clearTimeout(window.__t); window.__t = setTimeout(function () { aviso.hidden = true; }, 7000);
    }
    const filtroVet = document.getElementById('calVet');
    const cal = new FullCalendar.Calendar(document.getElementById('calendario'), {
        locale: 'es', initialView: window.innerWidth < 768 ? 'listWeek' : 'proximos7',
        views: { proximos7: { type: 'timeGrid', duration: { days: 7 }, buttonText: '7 días' } }, height: 'auto', nowIndicator: true,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,proximos7,timeGridDay,listWeek' },
        slotMinTime: CAL.apertura + ':00', slotMaxTime: CAL.cierre + ':00', slotDuration: '00:30:00', snapDuration: '00:15:00', expandRows: true, allDaySlot: false,
        businessHours: { daysOfWeek: [1, 2, 3, 4, 5, 6], startTime: CAL.apertura, endTime: CAL.cierre },
        eventDurationEditable: false, editable: true,
        events: function (info, ok, fail) {
            const u = CAL.eventos + '&start=' + info.startStr.substring(0, 10) + '&end=' + info.endStr.substring(0, 10) + (filtroVet.value ? '&veterinario=' + filtroVet.value : '');
            fetch(u, { credentials: 'same-origin' }).then(r => r.json()).then(ok).catch(fail);
        },
        eventDidMount: function (a) {
            const p = a.event.extendedProps;
            a.el.title = a.event.title + '\n' + p.veterinario + ' · ' + p.estado + ' · Triaje ' + p.triaje;
            if (p.triaje !== 'Verde') a.el.style.borderLeft = '5px solid ' + a.event.borderColor;
        },
        dateClick: function (i) {
            if (i.view.type === 'dayGridMonth') return;
            const d = i.date; if (d < new Date()) return;
            const f = d.toISOString().substring(0, 10);
            location.href = CAL.crear + '&fecha=' + f + '&hora=' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        },
        eventDrop: function (i) {
            const d = i.event.start;
            const local = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') + 'T' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':00';
            if (!confirm('¿Reprogramar la cita de ' + i.event.title + ' al ' + d.toLocaleString('es-BO', { dateStyle: 'full', timeStyle: 'short' }) + '?\nSe avisará al propietario por WhatsApp.')) { i.revert(); return; }
            const fd = new FormData(); fd.append('id', i.event.id); fd.append('inicio', local); fd.append('csrf_token', CAL.csrf);
            fetch(CAL.mover, { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json()).then(function (r) {
                mostrar(r.msg, r.ok); if (!r.ok) i.revert(); else cal.refetchEvents();
            }).catch(function () { mostrar('No se pudo reprogramar la cita.', false); i.revert(); });
        }
    });
    cal.render();
    filtroVet.addEventListener('change', function () { cal.refetchEvents(); });
});
</script>
JS;
require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Agenda de la clínica', 'Calendario de citas', 'fas fa-calendar-alt', 'Vista por mes, semana o día. Arrastre una cita para reprogramarla (se validan cruces y horario, y se avisa por WhatsApp). Haga clic en un horario libre para agendar.',
    '<a href="' . url('citas') . '" class="btn btn-light"><i class="fas fa-list"></i> Ver lista</a><a href="' . url('cita_crear') . '" class="btn btn-accento"><i class="fa fa-calendar-plus"></i> Agendar cita</a>') ?>
<section class="card card-custom panel">
    <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-3">
        <div style="min-width:240px"><select id="calVet" class="form-select" aria-label="Veterinario"><?= opcionesVeterinarios($veterinarios, '', 'Todos los veterinarios') ?></select></div>
        <div class="d-flex flex-wrap gap-3 small text-muted">
            <span><i class="fas fa-square" style="color:#5d7f87"></i> Agendada</span>
            <span><i class="fas fa-square" style="color:#276b78"></i> Confirmada</span>
            <span><i class="fas fa-square" style="color:#c98a2e"></i> En curso</span>
            <span><i class="fas fa-square" style="color:#4f8b6d"></i> Completada</span>
            <span><i class="fas fa-square" style="color:#b9b9b9"></i> Cancelada</span>
            <span>🔴 Emergencia</span><span>🟡 Urgente</span>
        </div>
    </div>
    <div id="calAviso" class="alert" hidden></div>
    <div id="calendario"></div>
</section>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
