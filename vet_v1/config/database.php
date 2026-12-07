<?php
require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            // Modo SQL uniforme (XAMPP/MariaDB y MySQL 8) y zona horaria de Bolivia
            $this->conn->exec("SET NAMES utf8mb4, SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION', time_zone = '-04:00'");
        } catch (PDOException $e) {
            http_response_code(500);
            die('<div style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:24px;border:1px solid #e0b4b4;border-radius:12px;background:#fff6f6">'
                . '<h2>No se pudo conectar a la base de datos</h2><p>Verifique que <b>MySQL</b> esté iniciado en XAMPP y que la base <b>' . DB_NAME . '</b> haya sido importada desde <code>db/clinica_veterinaria.sql</code>.</p>'
                . '<small>Detalle técnico: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></div>');
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }
}