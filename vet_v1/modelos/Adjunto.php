<?php
require_once __DIR__ . '/Modelo.php';

// Fotos y archivos clínicos (rayos X, análisis, recetas) de cada mascota
class Adjunto extends Modelo {
    public const TIPOS = ['Foto', 'Rayos X', 'Ecografía', 'Análisis de laboratorio', 'Receta', 'Otro'];
    public const PERMITIDOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    public const MAX_BYTES = 5 * 1024 * 1024;

    public static function carpeta(): string {
        return dirname(__DIR__) . '/uploads';
    }

    public function listar(int $idMascota): array {
        return $this->todos("SELECT a.*, u.nombre_usuario FROM adjuntos_mascota a LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario WHERE a.id_mascota = ? ORDER BY a.id_adjunto DESC", [$idMascota]);
    }

    public function obtener(int $id) {
        return $this->uno("SELECT * FROM adjuntos_mascota WHERE id_adjunto = ?", [$id]);
    }

    /** Valida y guarda un archivo subido. Devuelve la ruta relativa (mascotas/xxx.jpg). */
    public static function guardarArchivo(array $f, string $subcarpeta = 'mascotas'): array {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new DomainException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE ? 'El archivo supera el tamaño permitido.' : 'Seleccione un archivo para subir.');
        }
        if ($f['size'] > self::MAX_BYTES) throw new DomainException('El archivo supera los 5 MB permitidos.');
        $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) : ($f['type'] ?? '');
        if (!isset(self::PERMITIDOS[$mime])) throw new DomainException('Formato no permitido. Use JPG, PNG, WEBP o PDF.');
        $dir = self::carpeta() . '/' . $subcarpeta;
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $nombre = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . self::PERMITIDOS[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre) && !rename($f['tmp_name'], $dir . '/' . $nombre)) {
            throw new DomainException('No se pudo guardar el archivo en el servidor.');
        }
        // Miniatura JPG (se usa en listados y en el carnet PDF)
        if (strpos($mime, 'image/') === 0 && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring((string)file_get_contents($dir . '/' . $nombre));
            if ($img) {
                $w = imagesx($img); $h = imagesy($img); $lado = min($w, $h);
                $mini = imagecreatetruecolor(320, 320);
                imagefill($mini, 0, 0, imagecolorallocate($mini, 255, 255, 255));
                imagecopyresampled($mini, $img, 0, 0, (int)(($w - $lado) / 2), (int)(($h - $lado) / 2), 320, 320, $lado, $lado);
                imagejpeg($mini, $dir . '/' . pathinfo($nombre, PATHINFO_FILENAME) . '_mini.jpg', 85);
                imagedestroy($img); imagedestroy($mini);
            }
        }
        return ['ruta' => $subcarpeta . '/' . $nombre, 'mime' => $mime, 'tamano' => (int)$f['size']];
    }

    public function subir(int $idMascota, string $tipo, string $titulo, array $archivo, int $usuario, bool $perfil): int {
        $g = self::guardarArchivo($archivo, 'mascotas');
        $this->ejecutar("INSERT INTO adjuntos_mascota (id_mascota, tipo, titulo, archivo, mime, tamano, id_usuario) VALUES (?,?,?,?,?,?,?)",
            [$idMascota, $tipo, $titulo, $g['ruta'], $g['mime'], $g['tamano'], $usuario]);
        $id = (int)$this->db->lastInsertId();
        if ($perfil && strpos($g['mime'], 'image/') === 0) $this->ejecutar("UPDATE mascotas SET foto = ? WHERE id_mascota = ?", [$g['ruta'], $idMascota]);
        $this->ejecutar("INSERT INTO historial_clinico (id_mascota, tipo_evento, descripcion, id_referencia) VALUES (?, 'Examen', ?, ?)",
            [$idMascota, 'Archivo adjunto (' . $tipo . '): ' . $titulo, $id]);
        return $id;
    }

    public function eliminar(int $id): ?array {
        $a = $this->obtener($id);
        if (!$a) return null;
        $this->ejecutar("DELETE FROM adjuntos_mascota WHERE id_adjunto = ?", [$id]);
        $this->ejecutar("UPDATE mascotas SET foto = NULL WHERE id_mascota = ? AND foto = ?", [$a['id_mascota'], $a['archivo']]);
        foreach ([$a['archivo'], self::miniatura($a['archivo'])] as $r) {
            $p = self::carpeta() . '/' . $r;
            if ($r && is_file($p)) @unlink($p);
        }
        return $a;
    }

    public static function miniatura(?string $ruta): ?string {
        if (!$ruta) return null;
        $m = preg_replace('/\.(jpe?g|png|webp)$/i', '_mini.jpg', $ruta);
        return ($m !== $ruta && is_file(self::carpeta() . '/' . $m)) ? $m : null;
    }

    // Ruta segura dentro de uploads/ (evita ../)
    public static function rutaSegura(string $rel): ?string {
        $base = realpath(self::carpeta());
        $p = realpath(self::carpeta() . '/' . $rel);
        return ($base && $p && strpos($p, $base . DIRECTORY_SEPARATOR) === 0 && is_file($p)) ? $p : null;
    }
}
