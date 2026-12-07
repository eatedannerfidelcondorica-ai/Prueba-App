<?php $currentAction = is_string($_GET['action'] ?? null) ? $_GET['action'] : ''; ?>
<button class="sidebar-toggle d-lg-none" type="button" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Abrir menú"><i class="fas fa-bars"></i></button>
<aside class="sidebar">
    <a class="brand" href="<?= BASE_URL ?>index.php?action=dashboard"><span class="brand-mark"><i class="fas fa-paw" aria-hidden="true"></i></span><span>Mundo Animal<small>DataMaster 3.0</small></span></a>
    <ul class="nav flex-column mb-auto sidebar-nav">
        <?php foreach (MENU_SISTEMA as $grupo => $items): ?>
            <?php $visibles = array_filter($items, static fn($i) => puede($i[0])); ?>
            <?php if (!$visibles) continue; ?>
            <li class="sidebar-label"><?= e($grupo) ?></li>
            <?php foreach ($visibles as [$modulo, $texto, $icono, $prefijo]): ?>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>index.php?action=<?= e($modulo) ?>" class="nav-link <?= (strpos($currentAction, $prefijo) === 0) ? 'active' : '' ?>"><i class="<?= e($icono) ?> fa-fw" aria-hidden="true"></i> <?= e($texto) ?></a>
            </li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
    <div class="sidebar-bottom">
        <?php
        // Campanita: si faltara el archivo o la tabla, el menú sigue funcionando
        $__okNotif = false; $__nuevas = 0; $__ultimo = 0;
        if (puede('notificaciones') && is_file(__DIR__ . '/../../modelos/NotificacionSistema.php')) {
            try {
                require_once __DIR__ . '/../../modelos/NotificacionSistema.php';
                $__notif = new NotificacionSistema(); $__nuevas = $__notif->noLeidas(); $__ultimo = $__notif->ultimoId(); $__okNotif = true;
            } catch (Throwable $__e) { $__okNotif = false; }
        }
        if ($__okNotif): ?>
        <a href="<?= BASE_URL ?>index.php?action=notificaciones" class="nav-link notif-link <?= $currentAction === 'notificaciones' ? 'active' : '' ?>" id="notifLink" data-url="<?= e(url('notificaciones_nuevas')) ?>" data-ultimo="<?= (int)$__ultimo ?>">
            <i class="fas fa-bell fa-fw" aria-hidden="true"></i> Notificaciones <span class="badge rounded-pill text-bg-danger ms-auto" id="notifBadge" <?= $__nuevas ? '' : 'hidden' ?>><?= (int)$__nuevas ?></span>
        </a>
        <?php endif; ?>
        <div class="signed-in"><span class="signed-avatar"><i class="fas fa-user" aria-hidden="true"></i></span><span><?= e($_SESSION['user_name'] ?? '') ?><small><?= e($_SESSION['user_rol'] ?? '') ?></small></span></div>
        <a href="<?= BASE_URL ?>index.php?action=logout" class="nav-link logout-link"><i class="fas fa-sign-out-alt fa-fw" aria-hidden="true"></i> Cerrar sesión</a>
    </div>
</aside>
