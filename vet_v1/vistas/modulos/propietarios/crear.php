<?php require_once __DIR__ . '/../../inc/header.php'; ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../../inc/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-heading">
            <div>
                <span class="eyebrow">Directorio de clientes</span>
                <h1><i class="fas fa-user-plus" aria-hidden="true"></i> <?= $editing ? 'Editar propietario' : 'Nuevo propietario' ?></h1>
                <p>Los datos personales se guardan en el perfil de persona vinculado al propietario.</p>
            </div>
        </div>
        <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <section class="card card-custom form-card">
            <form class="needs-validation" novalidate method="POST" action="<?= BASE_URL ?>index.php?action=<?= $editing ? 'propietario_editar&id=' . (int)$propietario['id_propietario'] : 'propietario_crear' ?>">
                <?= csrfCampo() ?>
                <div class="form-section-title"><i class="fas fa-id-card" aria-hidden="true"></i> Datos personales</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre">Nombre <span class="text-danger">*</span></label>
                        <input id="nombre" name="nombre" class="form-control" maxlength="50" value="<?= htmlspecialchars($propietario['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="apellido">Apellido <span class="text-danger">*</span></label>
                        <input id="apellido" name="apellido" class="form-control" maxlength="50" value="<?= htmlspecialchars($propietario['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="ci">Cédula de identidad <span class="text-danger">*</span></label>
                        <input id="ci" name="ci" class="form-control" maxlength="20" required placeholder="Ej. 8765432 LP" value="<?= htmlspecialchars($propietario['ci'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email">Correo electrónico <span class="text-danger">*</span></label>
                        <input id="email" type="email" name="email" class="form-control" maxlength="100" value="<?= htmlspecialchars($propietario['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="celular">Celular <span class="text-danger">*</span></label>
                        <input id="celular" type="tel" name="celular" class="form-control" maxlength="8" pattern="[67][0-9]{7}" required placeholder="Ej. 71234567" value="<?= htmlspecialchars($propietario['celular'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input id="fecha_nacimiento" type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($propietario['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="genero">Género</label>
                        <select id="genero" name="genero" class="form-select">
                            <?php foreach (['Prefiero no decir', 'Femenino', 'Masculino', 'Otro'] as $genero): ?>
                            <option value="<?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?>" <?= ($propietario['genero'] ?? 'Prefiero no decir') === $genero ? 'selected' : '' ?>><?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-section-title mt-3"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Ubicación</div>
                <div class="mb-3">
                    <label for="direccion">Dirección</label>
                    <textarea id="direccion" name="direccion" class="form-control" rows="2"><?= htmlspecialchars($propietario['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="ciudad">Ciudad</label>
                        <input id="ciudad" name="ciudad" class="form-control" maxlength="50" value="<?= htmlspecialchars($propietario['ciudad'] ?? 'El Alto', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="pais">País</label>
                        <input id="pais" name="pais" class="form-control" maxlength="50" value="<?= htmlspecialchars($propietario['pais'] ?? 'Bolivia', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-accento"><i class="fas fa-save" aria-hidden="true"></i> <?= $editing ? 'Guardar cambios' : 'Registrar propietario' ?></button>
                    <a href="<?= BASE_URL ?>index.php?action=propietarios" class="btn btn-light"><i class="fas fa-times" aria-hidden="true"></i> Cancelar</a>
                </div>
            </form>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
