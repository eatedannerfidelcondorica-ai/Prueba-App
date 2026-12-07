<?php require_once __DIR__ . '/../inc/header.php'; ?>
<main class="auth-page">
    <section class="auth-card">
                <div class="auth-brand"><i class="fas fa-paw" aria-hidden="true"></i> Mundo Animal · DataMaster 3.0</div>
                <h1>Iniciar sesión</h1>
                <p class="auth-subtitle">Accede al panel de tu clínica veterinaria.</p>
                <?php if(isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="POST" action="<?= BASE_URL ?>index.php?action=login">
                    <div class="mb-3">
                        <label>Usuario</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-alt" aria-hidden="true"></i></span>
                            <input type="text" name="usuario" class="form-control" autocomplete="username" value="<?= e($_POST['usuario'] ?? '') ?>" required autofocus>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key" aria-hidden="true"></i></span>
                            <input type="password" id="login-password" name="contrasena" class="form-control" autocomplete="current-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="login-password" aria-label="Mostrar contraseña">
                                <i class="fa fa-eye-slash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accento w-100 mt-2"><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Ingresar</button>
                </form>
                <div class="text-center mt-3">
                    <a href="<?= BASE_URL ?>index.php?action=registro">Crear cuenta</a> · <a href="<?= BASE_URL ?>index.php?action=inicio">Volver al inicio</a>
                </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>