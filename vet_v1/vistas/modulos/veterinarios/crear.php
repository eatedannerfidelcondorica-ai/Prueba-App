<?php require_once __DIR__ . '/../../inc/header.php'; ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../../inc/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-heading">
            <div><span class="eyebrow">Equipo clínico</span><h1><i class="fas fa-user-md" aria-hidden="true"></i> <?= $editing ? 'Editar veterinario' : 'Registrar veterinario' ?></h1><p>Actualiza los datos personales y profesionales.</p></div>
        </div>
        <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <div class="card card-custom p-4 mt-3 form-card">
            <form class="needs-validation" novalidate method="POST" action="<?= BASE_URL ?>index.php?action=<?= $editing ? 'veterinario_editar&id=' . (int)$veterinario['id_veterinario'] : 'veterinario_crear' ?>">
                <?= csrfCampo() ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="ci">Cédula de identidad</label>
                        <input id="ci" type="text" name="ci" maxlength="20" class="form-control" value="<?= htmlspecialchars($veterinario['ci'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="matricula">Matrícula profesional</label>
                        <input id="matricula" type="text" name="matricula" maxlength="30" class="form-control" value="<?= htmlspecialchars($veterinario['matricula_profesional'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" type="text" name="nombre" maxlength="50" class="form-control" value="<?= htmlspecialchars($veterinario['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="apellido">Apellido</label>
                        <input id="apellido" type="text" name="apellido" maxlength="50" class="form-control" value="<?= htmlspecialchars($veterinario['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="email">Correo electrónico</label>
                        <input id="email" type="email" name="email" maxlength="100" class="form-control" value="<?= htmlspecialchars($veterinario['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="especialidad">Especialidad</label>
                        <input id="especialidad" type="text" name="especialidad" maxlength="50" class="form-control" value="<?= htmlspecialchars($veterinario['especialidad'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="celular">Celular</label>
                        <input id="celular" type="tel" name="celular" maxlength="15" class="form-control" value="<?= htmlspecialchars($veterinario['celular'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input id="fecha_nacimiento" type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($veterinario['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="genero">Género</label>
                        <select id="genero" name="genero" class="form-select">
                            <?php foreach (['Prefiero no decir', 'Femenino', 'Masculino', 'Otro'] as $genero): ?>
                                <option value="<?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?>" <?= ($veterinario['genero'] ?? 'Prefiero no decir') === $genero ? 'selected' : '' ?>><?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="direccion">Dirección</label>
                    <textarea id="direccion" name="direccion" class="form-control" rows="2"><?= htmlspecialchars($veterinario['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="ciudad">Ciudad</label>
                        <input id="ciudad" type="text" name="ciudad" maxlength="50" class="form-control" value="<?= htmlspecialchars($veterinario['ciudad'] ?? 'Santa Cruz', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="pais">País</label>
                        <input id="pais" type="text" name="pais" maxlength="50" class="form-control" value="<?= htmlspecialchars($veterinario['pais'] ?? 'Bolivia', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="fecha_contratacion">Fecha de contratación</label>
                        <input id="fecha_contratacion" type="date" name="fecha_contratacion" class="form-control" value="<?= htmlspecialchars($veterinario['fecha_contratacion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-accento"><i class="fas fa-save" aria-hidden="true"></i> <?= $editing ? 'Guardar cambios' : 'Registrar veterinario' ?></button>
                <a href="<?= BASE_URL ?>index.php?action=veterinarios" class="btn btn-secondary"><i class="fas fa-times" aria-hidden="true"></i> Cancelar</a>
            </form>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../../inc/footer.php'; ?>