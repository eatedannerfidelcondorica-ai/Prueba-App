    <?php $flashMsg = function_exists('tomarFlash') ? tomarFlash() : null; ?>
    <?php if ($flashMsg): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080">
        <div class="toast align-items-center text-bg-<?= e($flashMsg['tipo'] === 'error' ? 'danger' : $flashMsg['tipo']) ?> border-0 show" role="alert" aria-live="assertive" data-autohide="1">
            <div class="d-flex">
                <div class="toast-body"><i class="fas <?= $flashMsg['tipo'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> me-2"></i><?= e($flashMsg['msg']) ?></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['user_id']) && function_exists('puede') && puede('asistente') && empty($sinFlotante) && empty($sinLayout)): ?>
    <div id="asistenteFlotante" class="no-print">
        <?php $asModo = 'flotante'; if (is_file(__DIR__ . '/asistente_widget.php')) require __DIR__ . '/asistente_widget.php'; ?>
        <button type="button" id="asistenteBoton" class="as-boton" title="Asistente virtual" aria-label="Abrir asistente virtual"><i class="fas fa-robot"></i></button>
    </div>
    <?php endif; ?>
    <script src="<?= BASE_URL ?>vistas/plugins/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar / ocultar contraseña
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                const icon = button.querySelector('i');
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                icon.classList.toggle('fa-eye', isHidden);
                icon.classList.toggle('fa-eye-slash', !isHidden);
            });
        });
        // Toast automático (mensajes de confirmación y error)
        document.querySelectorAll('.toast[data-autohide]').forEach(function (t) {
            setTimeout(function () { t.classList.remove('show'); }, 4500);
        });
        // Búsqueda instantánea en tablas (RF08)
        document.querySelectorAll('[data-table-search]').forEach(function (input) {
            const tabla = document.querySelector(input.getAttribute('data-table-search'));
            if (!tabla) return;
            input.addEventListener('input', function () {
                const q = input.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
                let visibles = 0;
                tabla.querySelectorAll('tbody tr:not(.empty-row)').forEach(function (tr) {
                    const txt = tr.textContent.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
                    const ok = txt.indexOf(q) !== -1;
                    tr.style.display = ok ? '' : 'none';
                    if (ok) visibles++;
                });
                const contador = document.querySelector('[data-count-for="' + input.getAttribute('data-table-search') + '"]');
                if (contador) contador.textContent = visibles + ' registro(s)';
            });
        });
        // Confirmación antes de acciones destructivas
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (ev) {
                if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
            });
        });
        // Validación visual de formularios (Bootstrap)
        document.querySelectorAll('form.needs-validation').forEach(function (f) {
            f.addEventListener('submit', function (ev) {
                if (!f.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
                f.classList.add('was-validated');
            });
        });
    </script>
    <?php if (isset($_SESSION['user_id'])): ?><script src="<?= BASE_URL ?>vistas/dist/js/asistente.js?v=1"></script><script src="<?= BASE_URL ?>vistas/dist/js/notificaciones.js?v=1"></script><?php endif; ?>
    <?php if (!empty($scriptsExtra)) echo $scriptsExtra; ?>
</body>
</html>
