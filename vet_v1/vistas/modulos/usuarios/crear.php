<?php require_once __DIR__ . '/../../inc/header.php'; ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../../inc/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-heading">
            <div>
                <span class="eyebrow">Administración del sistema</span>
                <h1><i class="fas fa-user-cog" aria-hidden="true"></i> <?= $editing ? 'Editar usuario' : 'Crear usuario' ?></h1>
                <p>Completa los datos de la persona y configura su cuenta de acceso.</p>
            </div>
        </div>
        <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <section class="card card-custom form-card">
            <form method="POST" action="<?= BASE_URL ?>index.php?action=<?= $editing ? 'usuario_editar&id=' . (int)$usuario['id_usuario'] : 'usuario_crear' ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_usuarios'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-section-title"><i class="fas fa-id-card" aria-hidden="true"></i> Datos personales</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre">Nombre <span class="text-danger">*</span></label>
                        <input id="nombre" name="nombre" class="form-control" maxlength="50" value="<?= htmlspecialchars($usuario['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="apellido">Apellido <span class="text-danger">*</span></label>
                        <input id="apellido" name="apellido" class="form-control" maxlength="50" value="<?= htmlspecialchars($usuario['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="ci">Cédula de identidad</label>
                        <input id="ci" name="ci" class="form-control" maxlength="20" value="<?= htmlspecialchars($usuario['ci'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email">Correo electrónico <span class="text-danger">*</span></label>
                        <input id="email" type="email" name="email" class="form-control" maxlength="100" value="<?= htmlspecialchars($usuario['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="celular">Celular</label>
                        <input id="celular" type="tel" name="celular" class="form-control" maxlength="15" value="<?= htmlspecialchars($usuario['celular'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input id="fecha_nacimiento" type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($usuario['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="genero">Género</label>
                        <select id="genero" name="genero" class="form-select">
                            <?php foreach (['Prefiero no decir', 'Femenino', 'Masculino', 'Otro'] as $genero): ?>
                                <option value="<?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?>" <?= ($usuario['genero'] ?? 'Prefiero no decir') === $genero ? 'selected' : '' ?>><?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="direccion">Dirección</label>
                    <textarea id="direccion" name="direccion" class="form-control" rows="2"><?= htmlspecialchars($usuario['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="ciudad">Ciudad</label>
                        <input id="ciudad" name="ciudad" class="form-control" maxlength="50" value="<?= htmlspecialchars($usuario['ciudad'] ?? 'Santa Cruz', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="pais">País</label>
                        <input id="pais" name="pais" class="form-control" maxlength="50" value="<?= htmlspecialchars($usuario['pais'] ?? 'Bolivia', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-section-title mt-3"><i class="fas fa-key" aria-hidden="true"></i> Acceso y permisos</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre_usuario">Nombre de usuario <span class="text-danger">*</span></label>
                        <input id="nombre_usuario" name="nombre_usuario" class="form-control" maxlength="50" autocomplete="username" value="<?= htmlspecialchars($usuario['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="id_rol">Rol <span class="text-danger">*</span></label>
                        <select id="id_rol" name="id_rol" class="form-select" required>
                            <option value="">Selecciona un rol</option>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?= (int)$rol['id_rol'] ?>" <?= (string)($usuario['id_rol'] ?? '') === (string)$rol['id_rol'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($rol['nombre_rol'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($editing): ?>
                    <div class="col-md-6 mb-3">
                        <label for="activo">Estado de la cuenta</label>
                        <select id="activo" name="activo" class="form-select">
                            <option value="1" <?= (int)($usuario['activo'] ?? 1) === 1 ? 'selected' : '' ?>>Activo</option>
                            <option value="0" <?= (int)($usuario['activo'] ?? 1) === 0 ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6 mb-3">
                        <label for="contrasena"><?= $editing ? 'Nueva contraseña' : 'Contraseña' ?><?= $editing ? '' : ' *' ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key" aria-hidden="true"></i></span>
                            <input id="contrasena" type="password" name="contrasena" class="form-control" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="contrasena" aria-label="Mostrar contraseña">
                                <i class="fa fa-eye-slash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <small class="text-muted"><?= $editing ? 'Déjala vacía para conservar la contraseña actual.' : 'Debe tener al menos 8 caracteres.' ?></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="confirmar_contrasena"><?= $editing ? 'Confirmar nueva contraseña' : 'Confirmar contraseña' ?><?= $editing ? '' : ' *' ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key" aria-hidden="true"></i></span>
                            <input id="confirmar_contrasena" type="password" name="confirmar_contrasena" class="form-control" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="confirmar_contrasena" aria-label="Mostrar contraseña">
                                <i class="fa fa-eye-slash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-accento"><i class="fas fa-save" aria-hidden="true"></i> <?= $editing ? 'Guardar cambios' : 'Crear usuario' ?></button>
                    <a href="<?= BASE_URL ?>index.php?action=usuarios" class="btn btn-light"><i class="fas fa-times" aria-hidden="true"></i> Cancelar</a>
                </div>
            </form>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
