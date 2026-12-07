<?php
// Panel del asistente virtual. $asModo = 'flotante' | 'pagina'
$asModo = $asModo ?? 'flotante';
?>
<div class="as-panel <?= $asModo === 'pagina' ? 'as-pagina' : '' ?>" data-url="<?= e(url('asistente_mensaje')) ?>" data-csrf="<?= e(csrfToken()) ?>">
    <div class="as-head">
        <span class="as-avatar"><i class="fas fa-robot"></i></span>
        <div class="flex-grow-1"><strong>Asistente virtual</strong><br><small><?= $asModo === "pagina" ? "DataMaster 3.0 · responde con datos del sistema" : "En línea" ?></small></div>
        <button type="button" class="btn btn-sm text-white as-limpiar" title="Nueva conversación"><i class="fas fa-redo"></i></button>
        <?php if ($asModo === 'flotante'): ?>
            <a class="btn btn-sm text-white" href="<?= e(url('asistente')) ?>" title="Abrir en pantalla completa"><i class="fas fa-expand"></i></a>
            <button type="button" class="btn btn-sm text-white as-cerrar" title="Cerrar"><i class="fas fa-times"></i></button>
        <?php endif; ?>
    </div>
    <div class="as-chat"></div>
    <div class="as-sug"></div>
    <form class="as-form">
        <label class="btn btn-light btn-sm rounded-circle mb-0" title="Adjuntar foto para análisis"><i class="fas fa-camera"></i><input type="file" class="as-foto" accept="image/jpeg,image/png,image/webp" hidden></label>
        <input type="text" class="form-control as-texto" placeholder="Pregunte algo o describa síntomas…" autocomplete="off" maxlength="1500">
        <button class="btn btn-accento rounded-circle" title="Enviar"><i class="fas fa-paper-plane"></i></button>
    </form>
    <div class="as-foto-nombre small text-muted px-3"></div>
</div>
