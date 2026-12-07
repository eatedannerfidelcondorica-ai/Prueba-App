<?php
require_once __DIR__ . '/../config/database.php';

// Compatibilidad con PHP 7.4 (XAMPP antiguos)
if (!function_exists('str_contains')) {
    function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; }
}

// Clase base del Modelo (patrón MVC): conexión PDO compartida y utilidades
abstract class Modelo {
    protected $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    protected function todos(string $sql, array $p = []): array {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    protected function uno(string $sql, array $p = []) {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetch();
    }

    protected function valor(string $sql, array $p = []) {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchColumn();
    }

    protected function ejecutar(string $sql, array $p = []): bool {
        return $this->db->prepare($sql)->execute($p);
    }

    protected function transaccion(callable $fn) {
        $this->db->beginTransaction();
        try {
            $r = $fn();
            $this->db->commit();
            return $r;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public static function nulo($v) {
        return ($v === '' || $v === null) ? null : $v;
    }
}
