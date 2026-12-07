<?php require_once __DIR__ . '/../../inc/header.php'; ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../../inc/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-heading">
            <div>
                <span class="eyebrow">Administración del sistema</span>
                <h1><i class="fas fa-users-cog" aria-hidden="true"></i> Usuarios</h1>
                <p>Administra las cuentas, sus roles y el acceso al sistema.</p>
            </div>
            <a href="<?= BASE_URL ?>index.php?action=usuario_crear" class="btn btn-accento">
                <i class="fa fa-plus" aria-hidden="true"></i> Nuevo usuario
            </a>
        </div>

        <?php if ($mensaje !== null): ?>
            <div class="alert alert-info"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="card card-custom data-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Cuenta</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Último acceso</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $item): ?>
                        <?php $esPrincipal = (int)$item['id_usuario'] === ADMIN_PROTECTED_USER_ID; ?>
                        <tr>
                            <td class="person-cell">
                                <span class="person-avatar"><i class="fas fa-user" aria-hidden="true"></i></span>
                                <span>
                                    <strong><?= htmlspecialchars(trim($item['nombre'] . ' ' . ($item['apellido'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small class="d-block text-muted"><?= htmlspecialchars($item['email'], ENT_QUOTES, 'UTF-8') ?></small>
                                </span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($item['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($esPrincipal): ?><small class="d-block text-muted">Cuenta principal</small><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($item['rol'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ((int)$item['activo'] === 1): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $item['ultimo_acceso'] ? htmlspecialchars($item['ultimo_acceso'], ENT_QUOTES, 'UTF-8') : 'Sin acceso' ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($esPrincipal): ?>
                                    <span class="text-muted" title="La cuenta administradora principal está protegida">
                                        <i class="fas fa-lock" aria-hidden="true"></i>
                                        <span class="visually-hidden">Cuenta protegida</span>
                                    </span>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>index.php?action=usuario_editar&id=<?= (int)$item['id_usuario'] ?>" class="btn btn-sm btn-outline-primary" aria-label="Editar usuario">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <?php if ((int)$item['id_usuario'] !== (int)$_SESSION['user_id'] && (int)$item['activo'] === 1): ?>
                                        <form method="POST" action="<?= BASE_URL ?>index.php?action=usuario_eliminar" class="d-inline" onsubmit="return confirm('¿Desactivar esta cuenta de usuario?')">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_usuarios'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id" value="<?= (int)$item['id_usuario'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Desactivar usuario">
                                                <i class="fa fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($usuarios)): ?>
                        <tr><td colspan="6" class="empty-state">Aún no hay usuarios registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
