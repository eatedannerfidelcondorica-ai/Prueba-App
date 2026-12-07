<?php
require_once __DIR__ . '/Historial.php';
require_once __DIR__ . '/Adjunto.php';
require_once __DIR__ . '/Configuracion.php';
require_once dirname(__DIR__) . '/lib/fpdf/fpdf.php';

// Carnet digital de vacunación en PDF con código QR de verificación
class Carnet extends Modelo {
    public function porCodigo(string $codigo) {
        if (!preg_match('/^[a-f0-9]{16,32}$/', $codigo)) return null;
        return $this->uno("SELECT m.*, CONCAT(p.nombre, ' ', p.apellido) AS propietario FROM mascotas m
            JOIN propietarios pr ON pr.id_propietario = m.id_propietario JOIN personas p ON p.id_persona = pr.id_persona
            WHERE m.codigo_carnet = ? AND m.activo = 1", [$codigo]);
    }

    public static function urlVerificacion(string $codigo): string {
        return BASE_URL . 'index.php?action=carnet_publico&codigo=' . $codigo;
    }

    private static function t(string $s): string {
        $r = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $r === false ? utf8_decode($s) : $r;
    }

    // Matriz QR (1 = módulo oscuro) usando phpqrcode, sin necesidad de GD
    public static function matrizQR(string $texto): array {
        $nivel = error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
        if (!class_exists('QRcode')) require_once dirname(__DIR__) . '/lib/phpqrcode/qrlib.php';
        $m = QRcode::text($texto, false, QR_ECLEVEL_M, 1, 0);
        error_reporting($nivel);
        return $m;
    }

    public function generarPDF(int $idMascota): ?string {
        $h = new Historial();
        $m = $h->mascota($idMascota);
        if (!$m) return null;
        $vac = $h->vacunas($idMascota);
        $desp = $h->desparasitaciones($idMascota);
        $cfg = new Configuracion();
        $t = [self::class, 't'];

        $pdf = new FPDF('P', 'mm', 'Letter');
        $pdf->SetTitle(self::t('Carnet de vacunación - ' . $m['nombre']));
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();
        // Encabezado
        $pdf->SetFillColor(25, 59, 70);
        $pdf->Rect(0, 0, 216, 34, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->SetXY(14, 8);
        $pdf->Cell(0, 9, $t('CARNET DIGITAL DE VACUNACIÓN'), 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetX(14);
        $pdf->Cell(0, 6, $t('Clínica Veterinaria "Mundo Animal" · ' . $cfg->obtener('clinica_direccion') . ' · Tel. ' . $cfg->obtener('clinica_telefono')), 0, 1);
        $pdf->SetX(14);
        $pdf->Cell(0, 5, $t('DataMaster 3.0 · Emitido el ' . date('d/m/Y H:i')), 0, 1);

        // Foto
        $pdf->SetTextColor(0, 0, 0);
        $y = 42;
        $mini = Adjunto::miniatura($m['foto'] ?? null);
        $foto = $mini ? Adjunto::rutaSegura($mini) : null;
        if ($foto) { $pdf->Image($foto, 14, $y, 38, 38, 'JPG'); }
        else {
            $pdf->SetDrawColor(180, 180, 180); $pdf->Rect(14, $y, 38, 38);
            $pdf->SetFont('Helvetica', '', 8); $pdf->SetXY(14, $y + 16); $pdf->Cell(38, 5, $t('Sin fotografía'), 0, 0, 'C');
        }
        // Datos
        $edad = $m['fecha_nacimiento'] ? (new DateTime($m['fecha_nacimiento']))->diff(new DateTime())->y . ' año(s)' : '-';
        $filas = [['Nombre', $m['nombre']], ['Especie / raza', $m['especie'] . ' / ' . ($m['raza'] ?: '-')], ['Sexo', $m['sexo'] . ($m['esterilizado'] ? ' (esterilizado/a)' : '')],
                  ['Nacimiento', ($m['fecha_nacimiento'] ? date('d/m/Y', strtotime($m['fecha_nacimiento'])) : '-') . '   Edad: ' . $edad],
                  ['Peso', $m['peso'] ? $m['peso'] . ' kg' : '-'], ['N° expediente', codigoExpediente($m['id_mascota'])], ['Propietario', $m['propietario']], ['Celular', $m['celular'] ?: '-']];
        $pdf->SetXY(58, $y);
        foreach ($filas as [$k, $v]) {
            $pdf->SetX(58); $pdf->SetFont('Helvetica', 'B', 9.5); $pdf->Cell(30, 5.6, $t($k . ':'));
            $pdf->SetFont('Helvetica', '', 9.5); $pdf->Cell(78, 5.6, $t((string)$v), 0, 1);
        }
        // QR de verificación
        $url = self::urlVerificacion($m['codigo_carnet']);
        $qr = self::matrizQR($url);
        $n = count($qr); $tam = 40; $mod = $tam / $n; $qx = 162; $qy = $y - 2;
        $pdf->SetFillColor(0, 0, 0);
        foreach ($qr as $fy => $fila) for ($fx = 0, $l = strlen($fila); $fx < $l; $fx++) if ($fila[$fx] === '1') $pdf->Rect($qx + $fx * $mod, $qy + $fy * $mod, $mod + 0.02, $mod + 0.02, 'F');
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->SetXY($qx - 4, $qy + $tam + 1); $pdf->MultiCell($tam + 8, 3.2, $t("Escanee para verificar\nExpediente " . codigoExpediente($m["id_mascota"])), 0, 'C');

        // Tablas
        $tabla = function (string $titulo, array $cab, array $anchos, array $filas) use ($pdf, $t) {
            $pdf->Ln(4);
            $pdf->SetFont('Helvetica', 'B', 11.5); $pdf->SetTextColor(25, 59, 70); $pdf->Cell(0, 8, $t($titulo), 0, 1); $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('Helvetica', 'B', 9); $pdf->SetFillColor(230, 238, 239); $pdf->SetDrawColor(0, 0, 0);
            foreach ($cab as $i => $c) $pdf->Cell($anchos[$i], 7, $t($c), 1, 0, 'C', true);
            $pdf->Ln(); $pdf->SetFont('Helvetica', '', 9);
            if (!$filas) { $pdf->Cell(array_sum($anchos), 7, $t('Sin registros'), 1, 1, 'C'); return; }
            foreach ($filas as $f) { foreach ($f as $i => $v) $pdf->Cell($anchos[$i], 6.5, $t((string)$v), 1, 0, $i === 1 ? 'L' : 'C'); $pdf->Ln(); }
        };
        $fmt = static fn($d) => $d ? date('d/m/Y', strtotime($d)) : '-';
        $pdf->SetY(92);
        $tabla('Vacunas aplicadas', ['Fecha', 'Vacuna', 'Lote', 'Próxima dosis'], [32, 82, 36, 38],
            array_map(static fn($v) => [$fmt($v['fecha_aplicacion']), $v['nombre_vacuna'], $v['lote'] ?: '-', $fmt($v['fecha_proxima_dosis'])], $vac));
        $tabla('Desparasitaciones', ['Fecha', 'Producto', 'Tipo', 'Próxima dosis'], [32, 82, 36, 38],
            array_map(static fn($d) => [$fmt($d['fecha_aplicacion']), $d['nombre_producto'], $d['tipo_parasito'], $fmt($d['fecha_proxima_dosis'])], $desp));
        $pdf->Ln(14);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(95, 5, '______________________________', 0, 0, 'C'); $pdf->Cell(95, 5, '______________________________', 0, 1, 'C');
        $pdf->Cell(95, 5, $t('Médico veterinario'), 0, 0, 'C'); $pdf->Cell(95, 5, $t('Sello de la clínica'), 0, 1, 'C');
        $pdf->SetAutoPageBreak(false); $pdf->SetY(-16); $pdf->SetFont('Helvetica', 'I', 7.5); $pdf->SetTextColor(110, 110, 110);
        $pdf->Cell(0, 5, $t('Documento generado por DataMaster 3.0. La autenticidad puede verificarse escaneando el código QR.'), 0, 0, 'C');
        return $pdf->Output('S');
    }
}
