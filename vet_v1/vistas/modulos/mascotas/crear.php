<?php require_once __DIR__ . '/../../inc/header.php'; ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../../inc/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-heading">
            <div><span class="eyebrow">Pacientes de la clínica</span><h1><i class="fas fa-paw" aria-hidden="true"></i> <?= $editing ? 'Editar mascota' : 'Registrar mascota' ?></h1><p>Completa la información de identificación. Toda mascota debe estar asociada a un propietario (RN03).</p></div>
        </div>
        <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <div class="card card-custom form-card">
            <form class="needs-validation" novalidate method="POST" action="<?= BASE_URL ?>index.php?action=<?= $editing ? 'mascota_editar&id=' . (int)$mascota['id_mascota'] : 'mascota_crear' ?>">
                <?= csrfCampo() ?>
                <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_propietario">Propietario <span class="text-danger">*</span></label>
                    <select id="id_propietario" name="id_propietario" class="form-select" required>
                        <option value="">Seleccione propietario</option>
                        <?php foreach ($propietarios as $propietario): ?>
                            <option value="<?= (int)$propietario['id_propietario'] ?>" <?= (int)($mascota['id_propietario'] ?? 0) === (int)$propietario['id_propietario'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($propietario['apellido'] . ', ' . $propietario['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="nombre">Nombre de la mascota <span class="text-danger">*</span></label>
                    <input id="nombre" type="text" name="nombre" class="form-control" maxlength="50" value="<?= htmlspecialchars($mascota['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="especie">Especie</label>
                    <select id="especie" name="especie" class="form-select" required>
                        <?php foreach (['Perro', 'Gato', 'Ave', 'Roedor', 'Reptil', 'Otro'] as $especie): ?>
                            <option value="<?= $especie ?>" <?= ($mascota['especie'] ?? '') === $especie ? 'selected' : '' ?>><?= $especie ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="raza">Raza</label>
                    <input id="raza" type="text" name="raza" class="form-control" maxlength="50" value="<?= htmlspecialchars($mascota['raza'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sexo">Sexo</label>
                    <select id="sexo" name="sexo" class="form-select" required>
                        <option value="Macho" <?= ($mascota['sexo'] ?? '') === 'Macho' ? 'selected' : '' ?>>Macho</option>
                        <option value="Hembra" <?= ($mascota['sexo'] ?? '') === 'Hembra' ? 'selected' : '' ?>>Hembra</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="fecha_nacimiento">Fecha de nacimiento</label>
                    <input id="fecha_nacimiento" type="date" name="fecha_nacimiento" max="<?= date('Y-m-d') ?>" class="form-control" value="<?= htmlspecialchars($mascota['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="color">Color</label>
                    <input id="color" type="text" name="color" class="form-control" maxlength="30" value="<?= htmlspecialchars($mascota['color'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="peso">Peso (kg)</label>
                    <input id="peso" type="number" min="0" step="0.01" name="peso" max="150" class="form-control" value="<?= htmlspecialchars($mascota['peso'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="numero_chip">Número de chip</label>
                    <input id="numero_chip" type="text" name="numero_chip" maxlength="20" class="form-control" value="<?= htmlspecialchars($mascota['numero_chip'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                </div>
                <div class="form-check mb-3">
                    <input id="esterilizado" type="checkbox" name="esterilizado" class="form-check-input" value="1" <?= !empty($mascota['esterilizado']) ? 'checked' : '' ?>>
                    <label for="esterilizado" class="form-check-label">Esterilizado</label>
                </div>
                <button type="submit" class="btn btn-accento"><i class="fas fa-save" aria-hidden="true"></i> <?= $editing ? 'Guardar cambios' : 'Registrar mascota' ?></button>
                <a href="<?= BASE_URL ?>index.php?action=mascotas" class="btn btn-secondary"><i class="fas fa-times" aria-hidden="true"></i> Cancelar</a>
            </form>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../../inc/footer.php'; ?>