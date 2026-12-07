<?php require_once __DIR__ . '/../inc/header.php'; ?>
<main class="auth-page">
    <section class="auth-card auth-card-wide">
                <div class="auth-brand"><i class="fas fa-paw" aria-hidden="true"></i> Mundo Animal</div>
                <h1><i class="fas fa-user-plus" aria-hidden="true"></i> Crear cuenta</h1>
                <p class="auth-subtitle">Completa tus datos para registrarte en la clínica.</p>
                <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="POST" action="<?= BASE_URL ?>index.php?action=registro">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombre">Nombre <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user" aria-hidden="true"></i></span>
                                <input id="nombre" type="text" name="nombre" class="form-control" maxlength="50" value="<?= htmlspecialchars($formData['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="given-name" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="apellido">Apellido <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user" aria-hidden="true"></i></span>
                                <input id="apellido" type="text" name="apellido" class="form-control" maxlength="50" value="<?= htmlspecialchars($formData['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="family-name" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ci">Cédula de identidad</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card" aria-hidden="true"></i></span>
                                <input id="ci" type="text" name="ci" class="form-control" maxlength="20" value="<?= htmlspecialchars($formData['ci'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email">Correo electrónico <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                                <input id="email" type="email" name="email" class="form-control" maxlength="100" value="<?= htmlspecialchars($formData['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="celular">Celular</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-mobile-alt" aria-hidden="true"></i></span>
                                <input id="celular" type="tel" name="celular" class="form-control" maxlength="15" value="<?= htmlspecialchars($formData['celular'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_nacimiento">Fecha de nacimiento</label>
                            <input id="fecha_nacimiento" type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($formData['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="bday">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="genero">Género</label>
                            <select id="genero" name="genero" class="form-select">
                                <?php foreach (['Prefiero no decir', 'Femenino', 'Masculino', 'Otro'] as $genero): ?>
                                    <option value="<?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?>" <?= ($formData['genero'] ?? 'Prefiero no decir') === $genero ? 'selected' : '' ?>><?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="direccion">Dirección</label>
                        <textarea id="direccion" name="direccion" class="form-control" rows="2" autocomplete="street-address"><?= htmlspecialchars($formData['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ciudad">Ciudad</label>
                            <input id="ciudad" type="text" name="ciudad" class="form-control" maxlength="50" value="<?= htmlspecialchars($formData['ciudad'] ?? 'Santa Cruz', ENT_QUOTES, 'UTF-8') ?>" autocomplete="address-level2">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="pais">País</label>
                            <input id="pais" type="text" name="pais" class="form-control" maxlength="50" value="<?= htmlspecialchars($formData['pais'] ?? 'Bolivia', ENT_QUOTES, 'UTF-8') ?>" autocomplete="country-name">
                        </div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label for="usuario">Nombre de usuario <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-alt" aria-hidden="true"></i></span>
                            <input id="usuario" type="text" name="usuario" class="form-control" maxlength="50" value="<?= htmlspecialchars($formData['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="register-password">Contraseña <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key" aria-hidden="true"></i></span>
                                <input type="password" id="register-password" name="contrasena" class="form-control" minlength="8" autocomplete="new-password" required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="register-password" aria-label="Mostrar contraseña">
                                    <i class="fa fa-eye-slash" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small class="text-muted">Debe tener al menos 8 caracteres.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm-password">Confirmar contraseña <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key" aria-hidden="true"></i></span>
                                <input type="password" id="confirm-password" name="confirmar_contrasena" class="form-control" minlength="8" autocomplete="new-password" required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="confirm-password" aria-label="Mostrar contraseña">
                                    <i class="fa fa-eye-slash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accento w-100"><i class="fa fa-plus" aria-hidden="true"></i> Crear cuenta</button>
                </form>
                <div class="text-center mt-3">
                    <a href="<?= BASE_URL ?>index.php?action=login" style="color: var(--azul-medico);">Volver al Login</a>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>