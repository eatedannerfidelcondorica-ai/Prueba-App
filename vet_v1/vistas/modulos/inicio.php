<?php require __DIR__ . '/../inc/header.php'; ?>
<div class="landing">
    <nav class="landing-nav">
        <div class="d-flex align-items-center gap-2 fw-bold fs-5"><span class="brand-mark"><i class="fas fa-paw"></i></span> Mundo Animal <small class="fw-normal opacity-75 ms-2">DataMaster 3.0</small></div>
        <a href="<?= e(url(isset($_SESSION['user_id']) ? 'dashboard' : 'login')) ?>" class="btn btn-light-cta"><i class="fas fa-sign-in-alt"></i> <?= isset($_SESSION['user_id']) ? 'Ir al panel' : 'Iniciar sesión' ?></a>
    </nav>
    <section class="landing-hero">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge rounded-pill bg-light text-dark mb-3"><i class="fas fa-clinic-medical"></i> Clínica Veterinaria "Mundo Animal" · El Alto</span>
                <h1>Gestión clínica y administrativa en un solo lugar.</h1>
                <p class="lead mt-3">DataMaster 3.0 centraliza propietarios, mascotas, citas, historial clínico, procedimientos, estética, inventario, facturación y reportes, reemplazando fichas de papel y hojas de cálculo dispersas.</p>
                <div class="d-flex gap-2 flex-wrap mt-4">
                    <a href="<?= e(url('login')) ?>" class="btn btn-light-cta btn-lg"><i class="fas fa-sign-in-alt"></i> Ingresar al sistema</a>
                </div>
                <p class="small mt-4 opacity-75">Proyecto Integrador · Ingeniería de Software II · UNIFRANZ 2026</p>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <?php foreach ([['fa-calendar-check', 'Agenda sin cruces', 'Valida la disponibilidad del veterinario antes de agendar.'], ['fa-file-medical-alt', 'Historial único', 'Consulta → diagnóstico → tratamiento en el expediente.'], ['fa-boxes', 'Inventario con alertas', 'Movimientos registrados y aviso de stock mínimo.'], ['fa-file-invoice-dollar', 'Facturación y pagos', 'IVA automático, pagos parciales y saldos.'], ['fa-chart-pie', 'Reportes', 'Ingresos, servicios demandados y citas por estado.'], ['fa-user-shield', 'Acceso por roles', 'Cada usuario ve solo lo que su rol permite.']] as [$i, $t, $d]): ?>
                    <div class="col-sm-6"><div class="landing-feature"><i class="fas <?= $i ?>"></i><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
