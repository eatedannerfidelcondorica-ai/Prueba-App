<?php
require_once __DIR__ . '/Configuracion.php';

/**
 * Asistente veterinario con IA.
 * 1) Si hay clave de Google Gemini: analiza síntomas (y foto) y devuelve un JSON estructurado.
 * 2) Si no hay clave o no hay internet: usa la base de conocimiento local (reglas por síntomas).
 * El resultado es ORIENTATIVO: apoya la decisión del veterinario, no la reemplaza.
 */
class AsistenteIA extends Modelo {
    public const ADVERTENCIA = 'Resultado orientativo generado por IA. No reemplaza el examen clínico: el diagnóstico y el tratamiento los define el médico veterinario.';
    private $cfg;

    public function __construct() {
        parent::__construct();
        $this->cfg = new Configuracion();
    }

    public function geminiConfigurado(): bool {
        return $this->cfg->obtener('gemini_api_key') !== '';
    }

    /**
     * $modo: 'profesional' (veterinario: incluye tratamiento e inyectables) | 'propietario' (chatbot: solo orientación segura)
     * $imagen: ['mime' => 'image/jpeg', 'base64' => '...'] o null
     */
    public function analizar(string $sintomas, array $mascota = [], ?array $imagen = null, string $modo = 'profesional'): array {
        $error = null;
        if ($this->geminiConfigurado()) {
            try {
                $r = $this->consultarGemini($sintomas, $mascota, $imagen, $modo);
                $r['fuente'] = 'Gemini';
                return $this->normalizar($r);
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
        $r = $this->baseLocal($sintomas, $mascota['especie'] ?? '');
        $r['fuente'] = 'Base de conocimiento local';
        if ($imagen) {
            $r['analisis_imagen'] = $this->geminiConfigurado()
                ? 'No se pudo analizar la imagen en este momento (' . $error . ').'
                : 'Para analizar fotografías configure la clave de Google Gemini en Integraciones.';
        }
        if ($error) $r['aviso_tecnico'] = 'Gemini no respondió (' . $error . '); se usó la base de conocimiento local.';
        if ($modo === 'propietario') { $r['tratamiento_orientativo'] = []; $r['inyectables_posibles'] = []; }
        return $this->normalizar($r);
    }

    // ---------------- Google Gemini ----------------
    private function consultarGemini(string $sintomas, array $m, ?array $imagen, string $modo): array {
        $datos = trim(sprintf('Especie: %s. Raza: %s. Sexo: %s. Edad: %s. Peso: %s kg. Esterilizado: %s.',
            $m['especie'] ?? 'no indicada', $m['raza'] ?? '-', $m['sexo'] ?? '-', $m['edad'] ?? '-', $m['peso'] ?? '-', !empty($m['esterilizado']) ? 'sí' : 'no'));
        $publico = $modo === 'propietario'
            ? 'Quien pregunta es el PROPIETARIO por WhatsApp: no indiques medicamentos, dosis ni inyecciones; deja "tratamiento_orientativo" e "inyectables_posibles" vacíos, da cuidados seguros en casa y recomienda acudir a la clínica.'
            : 'Quien pregunta es un MÉDICO VETERINARIO de la clínica: puedes sugerir familias de fármacos e inyectables habituales, sin dosis exactas (la dosis se calcula según el peso y criterio clínico).';
        $prompt = "Eres un asistente clínico veterinario para la Clínica Veterinaria Mundo Animal (El Alto, Bolivia). {$publico}\n"
            . "Paciente: {$datos}\nSíntomas o motivo descrito: {$sintomas}\n"
            . ($imagen ? "Se adjunta una fotografía: descríbela clínicamente y úsala en el análisis.\n" : '')
            . "Responde SOLO con un objeto JSON válido en español con esta estructura exacta:\n"
            . '{"resumen": "texto breve", "urgencia": "Emergencia|Alta|Media|Baja", "posibles_diagnosticos": [{"nombre": "", "probabilidad": "Alta|Media|Baja", "justificacion": ""}], '
            . '"analisis_imagen": "texto o null", "examenes_recomendados": [""], "requiere_cirugia": {"valor": "Sí|No|Posible", "motivo": ""}, '
            . '"tratamiento_orientativo": [""], "inyectables_posibles": [""], "cuidados_en_casa": [""], "signos_de_alarma": [""]}'
            . "\nIncluye de 2 a 4 posibles diagnósticos ordenados de mayor a menor probabilidad.";
        $partes = [['text' => $prompt]];
        if ($imagen) $partes[] = ['inline_data' => ['mime_type' => $imagen['mime'], 'data' => $imagen['base64']]];
        $body = ['contents' => [['role' => 'user', 'parts' => $partes]],
                 'generationConfig' => ['temperature' => 0.3, 'responseMimeType' => 'application/json']];
        $modelo = $this->cfg->obtener('gemini_modelo', 'gemini-2.5-flash');
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
        if (!function_exists('curl_init')) throw new RuntimeException('cURL no está habilitado en PHP');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $this->cfg->obtener('gemini_api_key')],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE)]);
        $resp = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) throw new RuntimeException('sin conexión: ' . $err);
        $j = json_decode((string)$resp, true);
        if ($http !== 200) throw new RuntimeException('HTTP ' . $http . ' ' . ($j['error']['message'] ?? ''));
        $texto = '';
        foreach ($j['candidates'][0]['content']['parts'] ?? [] as $p) $texto .= $p['text'] ?? '';
        $texto = trim(preg_replace('/^```(json)?|```$/m', '', $texto));
        $obj = json_decode($texto, true);
        if (!is_array($obj)) throw new RuntimeException('respuesta no válida del modelo');
        return $obj;
    }

    // ---------------- Base de conocimiento local ----------------
    private static function sinTildes(string $t): string {
        $t = mb_strtolower($t, 'UTF-8');
        return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    private static function base(): array {
        // [nombre, especies, palabras clave, urgencia, cirugía, motivo cirugía, exámenes, tratamiento, inyectables, cuidados]
        return [
            ['Parvovirosis canina', ['perro'], ['vomit', 'diarrea con sangre', 'sangre en las heces', 'heces con sangre', 'decaido', 'no come', 'cachorro', 'sin vacuna', 'olor fuerte'], 'Emergencia', 'No', '',
                ['Test rápido de parvovirus (antígeno en heces)', 'Hemograma completo', 'Electrolitos y glucosa'], ['Hospitalización y aislamiento', 'Fluidoterapia intravenosa', 'Antieméticos y protectores gástricos', 'Antibióticos de amplio espectro'], ['Antiemético inyectable', 'Antibiótico de amplio espectro inyectable', 'Soluciones intravenosas'], ['Aislar de otros perros', 'No dar comida hasta que lo valore el veterinario', 'Acudir de inmediato']],
            ['Gastroenteritis aguda', ['perro', 'gato'], ['vomit', 'diarrea', 'no come', 'dolor de barriga', 'comio basura', 'gases'], 'Media', 'No', '',
                ['Examen coproparasitológico', 'Hemograma si persiste más de 24 h'], ['Dieta blanda fraccionada', 'Hidratación oral o subcutánea', 'Antiemético y probióticos según evaluación'], ['Antiemético inyectable', 'Fluidos subcutáneos'], ['Ofrecer agua en pequeñas cantidades', 'Dieta blanda (arroz con pollo sin sal)', 'Acudir si vomita sangre o no tolera agua']],
            ['Cuerpo extraño u obstrucción intestinal', ['perro', 'gato'], ['vomit', 'trago', 'se comio', 'juguete', 'hueso', 'hilo', 'no defeca', 'abdomen duro', 'dolor abdominal', 'arcadas'], 'Alta', 'Posible', 'Si la radiografía o ecografía confirma obstrucción se requiere enterotomía o gastrotomía.',
                ['Radiografía abdominal', 'Ecografía abdominal', 'Hemograma y bioquímica'], ['Ayuno', 'Fluidoterapia', 'Valoración quirúrgica'], ['Analgésico inyectable', 'Soluciones intravenosas'], ['No inducir el vómito en casa', 'No dar comida', 'Acudir de inmediato']],
            ['Dilatación-torsión gástrica', ['perro'], ['abdomen hinchado', 'barriga hinchada', 'arcadas sin vomitar', 'intenta vomitar', 'inquieto', 'saliva', 'raza grande'], 'Emergencia', 'Sí', 'La torsión gástrica requiere cirugía de urgencia (gastropexia).',
                ['Radiografía abdominal', 'Electrocardiograma', 'Lactato y gases sanguíneos'], ['Estabilización inmediata', 'Descompresión gástrica', 'Cirugía urgente'], ['Analgésico opioide', 'Soluciones intravenosas de choque'], ['Es una emergencia: acudir de inmediato', 'No dar agua ni comida']],
            ['Moquillo canino (distemper)', ['perro'], ['tos', 'secrecion nasal', 'moco', 'lagaña', 'ojos con pus', 'fiebre', 'convulsion', 'tics', 'sin vacuna', 'almohadillas duras'], 'Alta', 'No', '',
                ['Test rápido de moquillo', 'Hemograma', 'Radiografía de tórax'], ['Tratamiento de soporte', 'Antibióticos para infecciones secundarias', 'Nebulizaciones', 'Anticonvulsivos si hay signos neurológicos'], ['Antibiótico inyectable', 'Vitaminas del complejo B'], ['Aislar de otros perros', 'Mantenerlo abrigado e hidratado']],
            ['Traqueobronquitis infecciosa (tos de las perreras)', ['perro'], ['tos', 'tos seca', 'como si se ahogara', 'arcadas', 'guarderia', 'contacto con otros perros'], 'Baja', 'No', '',
                ['Auscultación', 'Radiografía de tórax si hay fiebre o decaimiento'], ['Antitusivo', 'Antibiótico si hay fiebre o secreción', 'Reposo'], ['Antiinflamatorio inyectable según evaluación'], ['Evitar collar en el cuello (usar arnés)', 'Ambiente húmedo y sin humo', 'Aislar de otros perros 10 días']],
            ['Dermatitis alérgica o por pulgas', ['perro', 'gato'], ['picazon', 'se rasca', 'rasca', 'pulgas', 'caida de pelo', 'enrojecimiento', 'ronchas', 'se lame', 'costras'], 'Baja', 'No', '',
                ['Raspado de piel', 'Tricograma', 'Citología cutánea'], ['Control de pulgas en la mascota y el hogar', 'Antipruriginoso', 'Champú medicado'], ['Antiinflamatorio/antialérgico inyectable según evaluación'], ['Aplicar antipulgas vigente', 'Lavar la cama de la mascota', 'Evitar que se lama las heridas']],
            ['Sarna (demodécica o sarcóptica)', ['perro', 'gato'], ['sarna', 'calvas', 'perdida de pelo', 'costras', 'picazon intensa', 'orejas con costras', 'piel gruesa'], 'Media', 'No', '',
                ['Raspado profundo de piel', 'Tricograma'], ['Acaricida sistémico', 'Baños medicados', 'Antibiótico si hay infección secundaria'], ['Acaricida inyectable según especie y raza'], ['Separar de otras mascotas', 'Desinfectar camas y collares']],
            ['Otitis externa', ['perro', 'gato'], ['oreja', 'oido', 'sacude la cabeza', 'mal olor de oreja', 'secrecion en el oido', 'se rasca la oreja', 'cerumen'], 'Baja', 'No', '',
                ['Otoscopía', 'Citología de oído'], ['Limpieza ótica', 'Gotas óticas con antibiótico/antifúngico'], [], ['No introducir hisopos en el oído', 'Mantener las orejas secas']],
            ['Conjuntivitis o úlcera corneal', ['perro', 'gato'], ['ojo', 'ojos rojos', 'lagrimeo', 'lagaña', 'parpadea', 'ojo cerrado', 'ojo opaco', 'mancha en el ojo'], 'Media', 'Posible', 'Las úlceras corneales profundas pueden requerir cirugía (colgajo conjuntival).',
                ['Prueba de fluoresceína', 'Test de Schirmer'], ['Colirio antibiótico', 'Collar isabelino'], [], ['No usar gotas humanas', 'Evitar que se frote el ojo']],
            ['Fractura o traumatismo', ['perro', 'gato'], ['atropell', 'cojea', 'no apoya la pata', 'cayo', 'golpe', 'pata hinchada', 'herida', 'mordida', 'hueso'], 'Alta', 'Posible', 'Las fracturas inestables requieren osteosíntesis (placas o clavos).',
                ['Radiografías de la zona', 'Ecografía FAST abdominal tras accidentes', 'Hemograma'], ['Analgesia', 'Inmovilización', 'Limpieza de heridas'], ['Analgésico opioide o antiinflamatorio inyectable', 'Antibiótico inyectable en heridas abiertas'], ['Mover a la mascota sobre una superficie rígida', 'No dar analgésicos humanos']],
            ['Intoxicación o envenenamiento', ['perro', 'gato'], ['veneno', 'envenen', 'raticida', 'chocolate', 'temblores', 'convulsion', 'espuma', 'saliva excesiva', 'pupilas', 'comio algo'], 'Emergencia', 'No', '',
                ['Identificar el tóxico', 'Pruebas de coagulación', 'Bioquímica hepática y renal'], ['Descontaminación según el tóxico', 'Fluidoterapia', 'Antídoto específico si existe'], ['Antídoto específico (p. ej. vitamina K1 en raticidas)', 'Anticonvulsivo inyectable'], ['Llevar el envase del producto', 'No inducir el vómito sin indicación', 'Acudir de inmediato']],
            ['Obstrucción urinaria (urolitiasis / FLUTD)', ['gato', 'perro'], ['no orina', 'hace fuerza', 'orina poco', 'intenta orinar', 'sangre en la orina', 'arenero', 'llora al orinar', 'se lame los genitales'], 'Emergencia', 'Posible', 'Si no se logra desobstruir con sonda puede requerir uretrostomía.',
                ['Palpación vesical', 'Uroanálisis', 'Creatinina, urea y potasio', 'Ecografía'], ['Sondaje uretral', 'Fluidoterapia', 'Analgesia'], ['Analgésico inyectable', 'Soluciones intravenosas'], ['Es una emergencia, sobre todo en gatos machos', 'No esperar al día siguiente']],
            ['Infección urinaria (cistitis)', ['perro', 'gato'], ['orina con frecuencia', 'orina sangre', 'sangre en la orina', 'dolor al orinar', 'orina en casa', 'olor fuerte de orina'], 'Media', 'No', '',
                ['Uroanálisis', 'Urocultivo', 'Ecografía vesical'], ['Antibiótico según urocultivo', 'Analgésico', 'Aumentar consumo de agua'], [], ['Ofrecer agua fresca', 'Sacarlo a orinar con frecuencia']],
            ['Piometra', ['perro', 'gato'], ['hembra', 'flujo vaginal', 'secrecion vaginal', 'pus', 'toma mucha agua', 'celo', 'abdomen hinchado', 'no esterilizada'], 'Alta', 'Sí', 'El tratamiento de elección es la ovariohisterectomía de urgencia.',
                ['Ecografía abdominal', 'Hemograma', 'Bioquímica renal'], ['Estabilización', 'Antibióticos', 'Cirugía'], ['Antibiótico inyectable', 'Soluciones intravenosas'], ['Acudir el mismo día']],
            ['Enfermedad dental / periodontal', ['perro', 'gato'], ['mal aliento', 'sarro', 'encias', 'diente', 'no mastica', 'babea', 'sangra la boca'], 'Baja', 'Posible', 'Puede requerir profilaxis dental bajo anestesia y extracciones.',
                ['Examen oral', 'Radiografía dental'], ['Profilaxis dental', 'Antibiótico si hay infección'], [], ['Cepillado dental', 'Alimento seco o juguetes dentales']],
            ['Parásitos intestinales', ['perro', 'gato'], ['gusanos', 'lombrices', 'barriga grande', 'se arrastra', 'diarrea', 'no desparasitado', 'bajo peso', 'pelo opaco'], 'Baja', 'No', '',
                ['Examen coproparasitológico'], ['Desparasitante interno según peso', 'Repetir a los 15 días'], [], ['Recoger las heces', 'Desparasitar a todas las mascotas de la casa']],
            ['Insuficiencia renal', ['perro', 'gato'], ['toma mucha agua', 'orina mucho', 'bajo de peso', 'vomit', 'mal aliento', 'anciano', 'viejo', 'no come'], 'Media', 'No', '',
                ['Creatinina, urea y SDMA', 'Uroanálisis con densidad', 'Presión arterial', 'Ecografía renal'], ['Dieta renal', 'Fluidoterapia', 'Control de fósforo'], ['Fluidos subcutáneos'], ['Agua fresca siempre disponible', 'Controles periódicos']],
            ['Golpe de calor', ['perro', 'gato'], ['jadea mucho', 'calor', 'encerrado en el auto', 'sol', 'lengua morada', 'colapso', 'temperatura alta'], 'Emergencia', 'No', '',
                ['Temperatura rectal', 'Pruebas de coagulación', 'Bioquímica'], ['Enfriamiento progresivo', 'Fluidoterapia', 'Oxigenoterapia'], ['Soluciones intravenosas'], ['Mojar con agua fresca (no helada)', 'Llevar de inmediato a la clínica']],
        ];
    }

    private function baseLocal(string $sintomas, string $especie): array {
        $t = ' ' . self::sinTildes($sintomas) . ' ';
        $esp = self::sinTildes($especie);
        $esp = str_contains($esp, 'gat') ? 'gato' : (str_contains($esp, 'perr') || $esp === '' ? 'perro' : $esp);
        $puntuar = static function (?string $filtro) use ($t): array {
            $p = [];
            foreach (self::base() as $i => $e) {
                if ($filtro && !in_array($filtro, $e[1], true)) continue;
                $s = 0; $coinc = [];
                foreach ($e[2] as $k) if (str_contains($t, self::sinTildes($k))) { $s += strlen($k) > 6 ? 2 : 1; $coinc[] = $k; }
                if ($s > 0) $p[$i] = [$s, $coinc];
            }
            return $p;
        };
        $puntaje = $puntuar(in_array($esp, ['perro', 'gato'], true) ? $esp : null);
        if (!$puntaje) $puntaje = $puntuar(null); // si no hay coincidencias para la especie, se buscan en todas
        uasort($puntaje, static fn($a, $b) => $b[0] <=> $a[0]);
        $top = array_slice($puntaje, 0, 3, true);
        $base = self::base();
        $alarma = ['convulsion', 'no respira', 'respira con dificultad', 'sangrado abundante', 'inconsciente', 'atropell', 'veneno', 'no orina', 'abdomen hinchado', 'colapso'];
        $hayAlarma = false;
        foreach ($alarma as $a) if (str_contains($t, $a)) $hayAlarma = true;
        if (!$top) {
            return ['resumen' => 'Los síntomas descritos no coinciden con un patrón claro de la base local. Se recomienda una evaluación clínica completa.',
                'urgencia' => $hayAlarma ? 'Emergencia' : 'Media', 'analisis_imagen' => null,
                'posibles_diagnosticos' => [['nombre' => 'Cuadro inespecífico (requiere examen clínico)', 'probabilidad' => 'Media', 'justificacion' => 'La descripción no permite orientar a un diagnóstico concreto; amplíe los síntomas (desde cuándo, apetito, agua, orina, heces) o adjunte una foto.']],
                'examenes_recomendados' => ['Examen físico completo', 'Hemograma y bioquímica básica'], 'requiere_cirugia' => ['valor' => 'No', 'motivo' => 'Sin indicios con la información disponible.'],
                'tratamiento_orientativo' => [], 'inyectables_posibles' => [], 'cuidados_en_casa' => ['Observar apetito, agua, orina y heces', 'Agendar una consulta'],
                'signos_de_alarma' => ['Dificultad para respirar', 'Convulsiones', 'Vómitos o diarrea con sangre', 'No orinar por más de 24 horas']];
        }
        $dx = []; $exam = []; $trat = []; $iny = []; $cuid = []; $urg = 'Baja'; $cir = ['valor' => 'No', 'motivo' => 'No se identifican indicaciones quirúrgicas con la información disponible.'];
        $orden = ['Baja' => 1, 'Media' => 2, 'Alta' => 3, 'Emergencia' => 4];
        $max = reset($top)[0];
        foreach ($top as $i => [$s, $coinc]) {
            $e = $base[$i];
            $prob = $s >= $max ? 'Alta' : ($s >= $max / 2 ? 'Media' : 'Baja');
            $dx[] = ['nombre' => $e[0], 'probabilidad' => $prob, 'justificacion' => 'Coincide con: ' . implode(', ', $coinc) . '.'];
            if ($orden[$e[3]] > $orden[$urg]) $urg = $e[3];
            if ($e[4] === 'Sí' || ($e[4] === 'Posible' && $cir['valor'] === 'No')) $cir = ['valor' => $e[4], 'motivo' => $e[5]];
            $exam = array_merge($exam, $e[6]); $trat = array_merge($trat, $e[7]); $iny = array_merge($iny, $e[8]); $cuid = array_merge($cuid, $e[9]);
        }
        if ($hayAlarma) $urg = 'Emergencia';
        return ['resumen' => 'Según los síntomas descritos, el cuadro es compatible principalmente con ' . mb_strtolower(mb_substr($dx[0]['nombre'], 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($dx[0]['nombre'], 1, null, 'UTF-8') . '. Se sugieren los exámenes indicados para confirmar.',
            'urgencia' => $urg, 'posibles_diagnosticos' => $dx, 'analisis_imagen' => null,
            'examenes_recomendados' => array_values(array_unique($exam)), 'requiere_cirugia' => $cir,
            'tratamiento_orientativo' => array_values(array_unique($trat)), 'inyectables_posibles' => array_values(array_unique($iny)),
            'cuidados_en_casa' => array_values(array_unique($cuid)),
            'signos_de_alarma' => ['Dificultad para respirar', 'Convulsiones', 'Vómitos o diarrea con sangre', 'Encías pálidas', 'No orinar por más de 24 horas']];
    }

    private function normalizar(array $r): array {
        $urg = ucfirst(mb_strtolower((string)($r['urgencia'] ?? 'Media'), 'UTF-8'));
        if (!in_array($urg, ['Emergencia', 'Alta', 'Media', 'Baja'], true)) $urg = 'Media';
        $lista = static fn($v) => array_values(array_filter(array_map('strval', is_array($v) ? $v : []), static fn($x) => trim($x) !== ''));
        $cir = $r['requiere_cirugia'] ?? [];
        if (!is_array($cir)) $cir = ['valor' => (string)$cir, 'motivo' => ''];
        return [
            'fuente' => $r['fuente'] ?? 'Base de conocimiento local',
            'resumen' => (string)($r['resumen'] ?? ''),
            'urgencia' => $urg,
            'triaje' => ['Emergencia' => 'Rojo', 'Alta' => 'Rojo', 'Media' => 'Amarillo', 'Baja' => 'Verde'][$urg],
            'posibles_diagnosticos' => array_values(array_map(static fn($d) => ['nombre' => (string)($d['nombre'] ?? ''), 'probabilidad' => (string)($d['probabilidad'] ?? 'Media'), 'justificacion' => (string)($d['justificacion'] ?? '')],
                array_filter(is_array($r['posibles_diagnosticos'] ?? null) ? $r['posibles_diagnosticos'] : [], 'is_array'))),
            'analisis_imagen' => isset($r['analisis_imagen']) && $r['analisis_imagen'] !== 'null' ? (string)$r['analisis_imagen'] : null,
            'examenes_recomendados' => $lista($r['examenes_recomendados'] ?? []),
            'requiere_cirugia' => ['valor' => (string)($cir['valor'] ?? 'No'), 'motivo' => (string)($cir['motivo'] ?? '')],
            'tratamiento_orientativo' => $lista($r['tratamiento_orientativo'] ?? []),
            'inyectables_posibles' => $lista($r['inyectables_posibles'] ?? []),
            'cuidados_en_casa' => $lista($r['cuidados_en_casa'] ?? []),
            'signos_de_alarma' => $lista($r['signos_de_alarma'] ?? []),
            'aviso_tecnico' => $r['aviso_tecnico'] ?? null,
            'advertencia' => self::ADVERTENCIA,
        ];
    }

    // ---------------- Historial de consultas a la IA ----------------
    public function guardar(array $res, string $sintomas, array $ctx): int {
        $this->ejecutar("INSERT INTO ia_consultas (id_mascota, id_consulta, id_usuario, origen, especie, sintomas, imagen_ruta, respuesta, fuente, urgencia) VALUES (?,?,?,?,?,?,?,?,?,?)", [
            $ctx['id_mascota'] ?? null, $ctx['id_consulta'] ?? null, $ctx['id_usuario'] ?? null, $ctx['origen'] ?? 'Sistema', $ctx['especie'] ?? null,
            $sintomas, $ctx['imagen_ruta'] ?? null, json_encode($res, JSON_UNESCAPED_UNICODE), $res['fuente'], $res['urgencia']]);
        return (int)$this->db->lastInsertId();
    }

    public function obtener(int $id) {
        $r = $this->uno("SELECT i.*, m.nombre AS mascota FROM ia_consultas i LEFT JOIN mascotas m ON m.id_mascota = i.id_mascota WHERE i.id_ia = ?", [$id]);
        if ($r) $r['res'] = json_decode($r['respuesta'], true);
        return $r;
    }

    public function historial(int $limite = 40): array {
        return $this->todos("SELECT i.id_ia, i.fecha, i.origen, i.sintomas, i.fuente, i.urgencia, i.imagen_ruta, i.id_consulta, m.nombre AS mascota, u.nombre_usuario
            FROM ia_consultas i LEFT JOIN mascotas m ON m.id_mascota = i.id_mascota LEFT JOIN usuarios u ON u.id_usuario = i.id_usuario
            ORDER BY i.id_ia DESC LIMIT " . (int)$limite);
    }
}
