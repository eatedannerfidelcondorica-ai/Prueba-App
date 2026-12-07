<?php
require_once __DIR__ . '/Modelo.php';

// Parámetros de integración editables desde la pantalla "Integraciones"
class Configuracion extends Modelo {
    private static $cache = null;

    public function todas(): array {
        if (self::$cache === null) {
            self::$cache = [];
            foreach ($this->todos("SELECT clave, valor FROM configuracion") as $r) self::$cache[$r['clave']] = (string)$r['valor'];
        }
        return self::$cache;
    }

    public function obtener(string $clave, string $defecto = ''): string {
        $t = $this->todas();
        return isset($t[$clave]) && $t[$clave] !== '' ? $t[$clave] : $defecto;
    }

    public function guardar(string $clave, ?string $valor): void {
        $this->ejecutar("INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)", [$clave, $valor]);
        self::$cache = null;
    }

    public function listado(): array {
        return $this->todos("SELECT * FROM configuracion ORDER BY clave");
    }
}
