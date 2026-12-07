<?php
$sinFlotante = true;
$scriptsExtra = '<script>window.iniciarAsistente(document.querySelector(".as-pagina"));</script>';
require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Principal', 'Asistente virtual', 'fas fa-robot', 'Chatbot interno del sistema: pregunte en lenguaje natural por citas, urgencias, vacunas, stock o una mascota, o describa síntomas / envíe una foto para un análisis con IA.') ?>
<div class="row g-4">
    <div class="col-xl-8"><?php $asModo = 'pagina'; require __DIR__ . '/../../inc/asistente_widget.php'; ?></div>
    <div class="col-xl-4">
        <section class="card card-custom panel mb-4"><h3><i class="fas fa-lightbulb"></i>Ejemplos de preguntas</h3>
            <ul class="small mb-0">
                <li><em>¿Qué citas hay hoy?</em> · <em>citas de mañana</em></li>
                <li><em>urgencias</em> (triaje rojo y amarillo)</li>
                <li><em>vacunas pendientes</em></li>
                <li><em>stock bajo</em></li>
                <li><em>buscar Luna</em> · <em>María Quispe</em> · <em>71234567</em></li>
                <li><em>resumen del día</em></li>
                <li><em>Gato con vómitos y no come desde ayer</em> → análisis IA</li>
                <li>📷 Enviar foto de una lesión para analizarla</li>
            </ul>
        </section>
        <section class="card card-custom panel"><h3><i class="fas fa-user-shield"></i>Permisos</h3>
            <p class="small mb-0">El asistente responde según el rol de quien inició sesión: por ejemplo, el peluquero no ve facturación ni el análisis clínico. Los análisis con IA quedan guardados en <em>Diagnóstico con IA</em>.</p>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../../inc/layout_fin.php'; ?>
