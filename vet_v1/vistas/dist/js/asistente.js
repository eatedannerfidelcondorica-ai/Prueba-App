// Asistente virtual de DataMaster 3.0 (chat interno del sistema)
(function () {
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function formato(s) { return esc(s).replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>').replace(/(^|\s)_([^_\n]+)_/g, '$1<em>$2</em>').replace(/\n/g, '<br>'); }
    function hora() { var d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }
    var CLAVE = 'dm_asistente_historial';
    function leer() { try { return JSON.parse(sessionStorage.getItem(CLAVE) || '[]'); } catch (e) { return []; } }
    function guardar(h) { try { sessionStorage.setItem(CLAVE, JSON.stringify(h.slice(-40))); } catch (e) { } }

    window.iniciarAsistente = function (root) {
        var chat = root.querySelector('.as-chat'), form = root.querySelector('.as-form'), txt = root.querySelector('.as-texto'),
            foto = root.querySelector('.as-foto'), info = root.querySelector('.as-foto-nombre'), sug = root.querySelector('.as-sug');
        var url = root.getAttribute('data-url'), csrf = root.getAttribute('data-csrf');
        var historial = leer();

        function burbuja(m, guardarla) {
            var d = document.createElement('div');
            d.className = 'as-msg ' + (m.lado === 'yo' ? 'yo' : 'bot');
            var html = (m.img ? '<img class="as-img" src="' + esc(m.img) + '" alt="">' : '') + formato(m.texto || '');
            if (m.acciones && m.acciones.length) {
                html += '<div class="as-acciones">' + m.acciones.map(function (a) { return '<a class="btn btn-sm btn-outline-primary" href="' + esc(a[1]) + '">' + esc(a[0]) + '</a>'; }).join('') + '</div>';
            }
            d.innerHTML = html + '<span class="as-hora">' + (m.hora || hora()) + '</span>';
            chat.appendChild(d); chat.scrollTop = chat.scrollHeight;
            if (guardarla) { m.hora = m.hora || hora(); if (m.img && m.img.indexOf('blob:') === 0) m.img = null; historial.push(m); guardar(historial); }
            return d;
        }
        function sugerencias(lista) {
            sug.innerHTML = '';
            (lista || []).forEach(function (s) {
                var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-light'; b.textContent = s;
                b.addEventListener('click', function () { enviar(s); }); sug.appendChild(b);
            });
        }
        function enviar(texto) {
            var f = foto.files[0];
            if (!texto && !f) return;
            burbuja({ lado: 'yo', texto: texto || '📷 Foto para analizar', img: f ? URL.createObjectURL(f) : null }, true);
            var fd = new FormData(); fd.append('texto', texto); fd.append('csrf_token', csrf); if (f) fd.append('imagen', f);
            foto.value = ''; info.textContent = ''; txt.value = ''; sugerencias([]);
            var escribiendo = burbuja({ lado: 'bot', texto: '_escribiendo…_' }, false);
            fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
                escribiendo.remove();
                burbuja({ lado: 'bot', texto: r.texto, acciones: r.acciones }, true);
                sugerencias(r.sugerencias);
            }).catch(function () { escribiendo.remove(); burbuja({ lado: 'bot', texto: '⚠️ No se pudo conectar con el servidor. Intente de nuevo.' }, false); });
        }
        form.addEventListener('submit', function (e) { e.preventDefault(); enviar(txt.value.trim()); txt.focus(); });
        foto.addEventListener('change', function () { info.textContent = foto.files[0] ? '📎 ' + foto.files[0].name : ''; });
        var limpiar = root.querySelector('.as-limpiar');
        if (limpiar) limpiar.addEventListener('click', function () { historial = []; guardar(historial); chat.innerHTML = ''; enviar('hola'); });

        if (historial.length) historial.forEach(function (m) { burbuja(m, false); });
        else enviar('hola');
        return { enviar: enviar };
    };

    // Botón flotante
    var flot = document.getElementById('asistenteFlotante');
    if (flot) {
        var iniciado = false;
        document.getElementById('asistenteBoton').addEventListener('click', function () {
            flot.classList.toggle('abierto');
            if (!iniciado) { iniciado = true; window.iniciarAsistente(flot.querySelector('[data-url]')); }
            if (flot.classList.contains('abierto')) setTimeout(function () { flot.querySelector('.as-texto').focus(); }, 100);
        });
        flot.querySelector('.as-cerrar').addEventListener('click', function () { flot.classList.remove('abierto'); });
    }
})();
