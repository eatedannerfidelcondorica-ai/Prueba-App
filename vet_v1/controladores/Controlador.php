<?php
// Clase base del Controlador (patrón MVC)
abstract class Controlador {
    protected function vista(string $__ruta, array $__variables = []): void {
        extract($__variables, EXTR_SKIP);
        require __DIR__ . '/../vistas/modulos/' . $__ruta . '.php';
    }

    protected function usuarioId(): int {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    protected function esPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // Datos del formulario enviados (para volver a mostrarlos si hay errores)
    protected function datosPost(array $campos): array {
        $d = [];
        foreach ($campos as $c) $d[$c] = post($c);
        return $d;
    }
}
