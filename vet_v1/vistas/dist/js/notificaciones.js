// Revisa cada 20 segundos si un propietario confirmó, canceló o reprogramó por WhatsApp
(function () {
    var link = document.getElementById('notifLink');
    if (!link) return;
    var badge = document.getElementById('notifBadge'), url = link.getAttribute('data-url'), ultimo = parseInt(link.getAttribute('data-ultimo'), 10) || 0;
    var colores = { 'Confirmó': 'success', 'Canceló': 'danger', 'Reprogramó': 'primary', 'Mensaje': 'warning' };
    function esc(s) { return String(s || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function aviso(a) {
        var cont = document.getElementById('notifToasts');
        if (!cont) { cont = document.createElement('div'); cont.id = 'notifToasts'; cont.className = 'toast-container position-fixed top-0 end-0 p-3'; cont.style.zIndex = 1090; document.body.appendChild(cont); }
        var t = document.createElement('div');
        t.className = 'toast show border-0 shadow text-bg-' + (colores[a.tipo] || 'primary');
        t.innerHTML = '<div class="toast-body"><div class="d-flex gap-2"><i class="fas fa-bell mt-1"></i><div class="flex-grow-1"><strong>' + esc(a.titulo) + '</strong><br><small>' + esc(a.detalle) +
            '</small><br><a class="text-white fw-semibold small" href="' + esc(a.url) + '">Ver</a></div><button type="button" class="btn-close btn-close-white" aria-label="Cerrar"></button></div></div>';
        t.querySelector('.btn-close').addEventListener('click', function () { t.remove(); });
        cont.appendChild(t);
        setTimeout(function () { t.remove(); }, 15000);
    }
    function revisar() {
        fetch(url + '&desde=' + ultimo, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            badge.textContent = d.total; badge.hidden = !d.total;
            (d.nuevas || []).forEach(aviso);
            if (d.ultimo > ultimo) ultimo = d.ultimo;
        }).catch(function () { });
    }
    setInterval(revisar, 20000);
})();
