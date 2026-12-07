<?php require_once __DIR__ . '/../inc/header.php'; ?>
<?php if (isset($_SESSION['user_id'])): ?>
<div class="app-layout">
    <?php require_once __DIR__ . '/../inc/sidebar.php'; ?>
    <main class="app-main">
        <section class="error-card card-custom">
            <span class="error-code"><?= (int)$statusCode ?></span>
            <h1><i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?= htmlspecialchars($errorTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <a class="btn btn-accento" href="<?= BASE_URL ?>index.php?action=dashboard"><i class="fas fa-home" aria-hidden="true"></i> Volver al inicio</a>
        </section>
    </main>
</div>
<?php else: ?>
<main class="auth-page">
    <section class="auth-card error-card">
        <div class="auth-brand"><i class="fas fa-paw" aria-hidden="true"></i> Mundo Animal</div>
        <span class="error-code"><?= (int)$statusCode ?></span>
        <h1><i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?= htmlspecialchars($errorTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <a class="btn btn-accento" href="<?= BASE_URL ?>index.php?action=login"><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Ir al inicio de sesión</a>
    </section>
</main>
<?php endif; ?>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>
