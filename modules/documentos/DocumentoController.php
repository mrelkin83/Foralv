<?php
/**
 * DocumentoController - Controlador de generación de documentos
 */
class DocumentoController extends BaseController
{
    /**
     * Vista principal del módulo de documentos
     */
    public function index(): void
    {
        $db = Database::getInstance();
        
        // Obtener parámetros de filtro
        $buscar = $this->get('buscar', '');
        $fecha = $this->get('fecha', '');
        $jornada = $this->get('jornada', '');
        $creador_rol = $this->get('creador_rol', '');
        
        $where = ["c.estado = 'activo'"];
        $params = [];

        if ($buscar) {
            $where[] = "(c.numero LIKE ? OR cl.nombre LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }

        if ($fecha) {
            $where[] = "DATE(c.created_at) = ?";
            $params[] = $fecha;
        }

        if ($jornada) {
            if ($jornada === 'mañana') {
                $where[] = "HOUR(c.created_at) BETWEEN 6 AND 11";
            } elseif ($jornada === 'tarde') {
                $where[] = "HOUR(c.created_at) BETWEEN 12 AND 17";
            } elseif ($jornada === 'noche') {
                $where[] = "(HOUR(c.created_at) >= 18 OR HOUR(c.created_at) < 6)";
            }
        }

        if ($creador_rol) {
            $where[] = "u.rol = ?";
            $params[] = $creador_rol;
        }

        $whereSql = implode(" AND ", $where);

        $sql = "SELECT c.*, cl.nombre as cliente_nombre, u.rol as creador_rol, u.nombre as creador_nombre
                FROM contratos c
                INNER JOIN clientes cl ON c.cliente_id = cl.id
                LEFT JOIN usuarios u ON c.created_by = u.id
                WHERE $whereSql
                ORDER BY c.created_at DESC";

        $contratos = $db->query($sql, $params)->fetchAll();

        $this->render('documentos/index', [
            'title' => 'Generación de Documentos',
            'contratos' => $contratos,
            'buscar' => $buscar,
            'fecha' => $fecha,
            'jornada' => $jornada,
            'creador_rol' => $creador_rol,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Documentos']
            ]
        ]);
    }

    /**
     * Genera un contrato de arrendamiento usando plantilla DOCX
     */
    public function generarContrato(): void
    {
        try {
            $contratoId = (int) $this->post('contrato_id');
            if (!$contratoId) throw new Exception('ID de contrato no válido');

            $contrato = ContratoModel::findWithDetails($contratoId);
            if (!$contrato) throw new Exception('Contrato no encontrado');

            require_once ROOT_PATH . '/vendor/autoload.php';
            $template = new DocumentTemplate('CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx');

            $cliente = $contrato['cliente'];
            $fechaInicio = strtotime($contrato['fecha_inicio']);
            $esIndefinido = ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';
            $meses = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

            $equiposTexto = '';
            foreach ($contrato['items'] as $index => $item) {
                $num = $index + 1;
                $equiposTexto .= "{$num}. {$item['descripcion']} - Cantidad: {$item['cantidad']}";
                if (!empty($item['serial_codigo'])) $equiposTexto .= " - Serial: {$item['serial_codigo']}";
                $equiposTexto .= "\n";
            }

            // El valor mostrado (VALOR_TOTAL) es el total pactado por TODO el
            // periodo del contrato, no una cuota recurrente — por eso la
            // "periodicidad" no puede ser simplemente "mensual" por defecto,
            // hay que describir a qué corresponde ese total.
            if ($esIndefinido) {
                $diasEstimados = (int) ($contrato['dias_estimados'] ?? 0);
                $periodicidadTexto = 'pago único (abono inicial sobre ' . $diasEstimados . ' días estimados; sujeto a liquidación final según los días reales de uso)';
                $fechaEntregaTexto = $diasEstimados > 0
                    ? date('d/m/Y', strtotime($contrato['fecha_inicio'] . " +{$diasEstimados} days")) . ' (estimada, se liquida al devolver el equipo)'
                    : 'por definir (contrato indefinido, se liquida al devolver el equipo)';
            } else {
                $dias = !empty($contrato['fecha_fin'])
                    ? max(1, (int) ceil((strtotime($contrato['fecha_fin']) - $fechaInicio) / 86400) + 1)
                    : null;
                $periodicidadTexto = $dias
                    ? 'pago único, por los ' . $dias . ' días del contrato'
                    : 'pago único';
                $fechaEntregaTexto = !empty($contrato['fecha_fin'])
                    ? date('d/m/Y', strtotime($contrato['fecha_fin']))
                    : 'por definir';
            }

            $template->setValues([
                'CONTRATO_NUMERO' => $contrato['numero'],
                'FECHA_DIA' => date('d', $fechaInicio),
                'FECHA_MES' => $meses[(int)date('n', $fechaInicio)],
                'FECHA_ANIO' => date('Y', $fechaInicio),
                'CLIENTE_NOMBRE' => strtoupper($cliente['nombre']),
                'CLIENTE_DOC' => ($cliente['tipo_doc'] ?? 'CC') . ' ' . ($cliente['numero_doc'] ?? ''),
                'CLIENTE_DIRECCION' => $cliente['direccion'] ?? '',
                'CLIENTE_TELEFONO' => $cliente['telefono'] ?? '',
                'CODEUDOR_NOMBRE' => strtoupper($cliente['codeudor_nombre'] ?? 'N/A'),
                'CODEUDOR_DOC' => $cliente['codeudor_doc'] ?? 'N/A',
                'CANON' => '$' . number_format($contrato['canon'] ?? 0, 0, ',', '.'),
                'PERIODICIDAD' => $periodicidadTexto,
                'FECHA_INICIO' => date('d/m/Y', $fechaInicio),
                'FECHA_ENTREGA' => $fechaEntregaTexto,
                'VALOR_COMERCIAL' => '$' . number_format($contrato['valor_comercial_total'] ?? 0, 0, ',', '.'),
                'VALOR_TOTAL' => '$' . number_format($contrato['valor_total'] ?? 0, 0, ',', '.'),
                'EQUIPOS_LISTA' => $equiposTexto,
                'OBSERVACIONES' => $contrato['observaciones'] ?? ''
            ]);

            $filename = 'CONTRATO-' . $contrato['numero'] . '.docx';
            $filepath = STORAGE_PATH . '/documentos/' . $filename;
            if (!file_exists(STORAGE_PATH . '/documentos')) mkdir(STORAGE_PATH . '/documentos', 0755, true);
            $template->save($filepath);

            Database::getInstance()->query(
                "INSERT INTO documentos_generados (tipo, referencia_id, archivo_path, generado_por) VALUES (?, ?, ?, ?)",
                ['contrato', $contratoId, $filepath, Auth::id()]
            );

            DocumentTemplate::download($filepath, $filename);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/documentos');
        }
    }

    /**
     * Genera un acta de entrega usando plantilla DOCX
     */
    public function generarActa(): void
    {
        try {
            $contratoId = (int) $this->post('contrato_id');
            if (!$contratoId) throw new Exception('ID de contrato no válido');

            $contrato = ContratoModel::findWithDetails($contratoId);
            if (!$contrato) throw new Exception('Contrato no encontrado');

            require_once ROOT_PATH . '/vendor/autoload.php';
            $template = new DocumentTemplate('ACTA_DE_ENTREGA_TECNICA.docx');

            $cliente = $contrato['cliente'];
            $equiposLista = '';
            foreach ($contrato['items'] as $index => $item) {
                $num = $index + 1;
                $equiposLista .= "{$num}. {$item['descripcion']}\n   Cantidad: {$item['cantidad']}\n   Serial: " . ($item['serial_codigo'] ?: 'N/A') . "\n\n";
            }

            $template->setValues([
                'CONTRATO_NUMERO' => $contrato['numero'],
                'CLIENTE_NOMBRE' => strtoupper($cliente['nombre']),
                'CLIENTE_DOC' => ($cliente['tipo_doc'] ?? 'CC') . ' ' . ($cliente['numero_doc'] ?? ''),
                'FECHA_ACTA' => date('d/m/Y'),
                'EQUIPOS_LISTA' => $equiposLista,
                'OBSERVACIONES_TECNICAS' => $contrato['observaciones'] ?? 'Ninguna'
            ]);

            $filename = 'ACTA-' . $contrato['numero'] . '.docx';
            $filepath = STORAGE_PATH . '/documentos/' . $filename;
            if (!file_exists(STORAGE_PATH . '/documentos')) mkdir(STORAGE_PATH . '/documentos', 0755, true);
            $template->save($filepath);

            Database::getInstance()->query(
                "INSERT INTO documentos_generados (tipo, referencia_id, archivo_path, generado_por) VALUES (?, ?, ?, ?)",
                ['acta', $contratoId, $filepath, Auth::id()]
            );

            DocumentTemplate::download($filepath, $filename);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/documentos');
        }
    }

    /**
     * Genera un pagaré usando plantilla DOCX
     */
    public function generarPagare(): void
    {
        try {
            $contratoId = (int) $this->post('contrato_id');
            if (!$contratoId) throw new Exception('ID de contrato no válido');

            $contrato = ContratoModel::findWithDetails($contratoId);
            if (!$contrato) throw new Exception('Contrato no encontrado');

            require_once ROOT_PATH . '/vendor/autoload.php';
            $template = new DocumentTemplate('PAGARE.docx');

            $cliente = $contrato['cliente'];
            // valor_comercial_total nunca lo puebla la app (siempre 0.00 en la BD),
            // así que con '??' (que solo cae al siguiente valor si es NULL, no si
            // es 0) el pagaré terminaba SIEMPRE mostrando $0 / "cero pesos". Se usa
            // '?:' para caer a valor_total cuando el comercial es 0 o está vacío.
            $valorTotal = $contrato['valor_comercial_total'] ?: $contrato['valor_total'] ?: 0;
            $valorLetras = $this->numeroALetras($valorTotal);
            $hoy = time();
            $meses = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

            $esIndefinido = ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';
            if (!empty($contrato['fecha_fin'])) {
                $fechaVencimientoTexto = date('d/m/Y', strtotime($contrato['fecha_fin']));
            } elseif ($esIndefinido && !empty($contrato['dias_estimados'])) {
                $fechaVencimientoTexto = date('d/m/Y', strtotime($contrato['fecha_inicio'] . ' +' . (int)$contrato['dias_estimados'] . ' days')) . ' (estimada, sujeta a liquidación)';
            } else {
                $fechaVencimientoTexto = 'por definir (contrato indefinido)';
            }

            $template->setValues([
                'PAGARE_NUMERO' => 'P-' . $contrato['numero'],
                'CONTRATO_NUMERO' => $contrato['numero'],
                'FECHA_DIA' => date('d', $hoy),
                'FECHA_MES' => $meses[(int)date('n', $hoy)],
                'FECHA_ANIO' => date('Y', $hoy),
                'VALOR_CIFRAS' => '$' . number_format($valorTotal, 0, ',', '.'),
                'VALOR_LETRAS' => strtoupper($valorLetras),
                'FECHA_VENCIMIENTO' => $fechaVencimientoTexto,
                'ARRENDATARIO_NOMBRE' => strtoupper($cliente['nombre']),
                'ARRENDATARIO_DOC' => ($cliente['tipo_doc'] ?? 'CC') . ' ' . ($cliente['numero_doc'] ?? ''),
                'ARRENDATARIO_DIRECCION' => $cliente['direccion'] ?? '',
                'ARRENDATARIO_TELEFONO' => $cliente['telefono'] ?? '',
                'CODEUDOR_NOMBRE' => strtoupper($cliente['codeudor_nombre'] ?? 'N/A'),
                'CODEUDOR_DOC' => $cliente['codeudor_doc'] ?? 'N/A',
                'CODEUDOR_TELEFONO' => $cliente['codeudor_telefono'] ?? 'N/A'
            ]);

            $filename = 'PAGARE-' . $contrato['numero'] . '.docx';
            $filepath = STORAGE_PATH . '/documentos/' . $filename;
            if (!file_exists(STORAGE_PATH . '/documentos')) mkdir(STORAGE_PATH . '/documentos', 0755, true);
            $template->save($filepath);

            Database::getInstance()->query(
                "INSERT INTO documentos_generados (tipo, referencia_id, archivo_path, generado_por) VALUES (?, ?, ?, ?)",
                ['pagare', $contratoId, $filepath, Auth::id()]
            );

            DocumentTemplate::download($filepath, $filename);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/documentos');
        }
    }

    /**
     * Genera una carta de instrucciones usando plantilla DOCX
     */
    public function generarCarta(): void
    {
        try {
            $contratoId = (int) $this->post('contrato_id');
            if (!$contratoId) throw new Exception('ID de contrato no válido');

            $contrato = ContratoModel::findWithDetails($contratoId);
            if (!$contrato) throw new Exception('Contrato no encontrado');

            require_once ROOT_PATH . '/vendor/autoload.php';
            $template = new DocumentTemplate('CARTA_DE_INSTRUCCIONES.docx');

            $cliente = $contrato['cliente'];
            $hoy = time();
            $meses = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

            $template->setValues([
                'PAGARE_NUMERO' => 'P-' . $contrato['numero'],
                'CONTRATO_NUMERO' => $contrato['numero'],
                'CIUDAD' => $cliente['ciudad'] ?: 'Arauca',
                'FECHA' => date('d', $hoy) . ' de ' . $meses[(int)date('n', $hoy)] . ' de ' . date('Y', $hoy),
                'FECHA_DIA' => date('d', $hoy),
                'FECHA_MES' => $meses[(int)date('n', $hoy)],
                'FECHA_ANIO' => date('Y', $hoy),
                'ARRENDATARIO_NOMBRE' => strtoupper($cliente['nombre']),
                'ARRENDATARIO_DOC' => ($cliente['tipo_doc'] ?? 'CC') . ' ' . ($cliente['numero_doc'] ?? ''),
                'ARRENDATARIO_DIRECCION' => $cliente['direccion'] ?? '',
                'ARRENDATARIO_TELEFONO' => $cliente['telefono'] ?? '',
                'CODEUDOR_NOMBRE' => strtoupper($cliente['codeudor_nombre'] ?? 'N/A'),
                'CODEUDOR_DOC' => $cliente['codeudor_doc'] ?? 'N/A',
                'CODEUDOR_TELEFONO' => $cliente['codeudor_telefono'] ?? 'N/A'
            ]);

            $filename = 'CARTA_INSTRUCCIONES-' . $contrato['numero'] . '.docx';
            $filepath = STORAGE_PATH . '/documentos/' . $filename;
            if (!file_exists(STORAGE_PATH . '/documentos')) mkdir(STORAGE_PATH . '/documentos', 0755, true);
            $template->save($filepath);

            Database::getInstance()->query(
                "INSERT INTO documentos_generados (tipo, referencia_id, archivo_path, generado_por) VALUES (?, ?, ?, ?)",
                ['carta', $contratoId, $filepath, Auth::id()]
            );

            DocumentTemplate::download($filepath, $filename);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/documentos');
        }
    }

    /**
     * Convierte un número a letras
     */
    private function numeroALetras(float $numero): string
    {
        $entero = (int)$numero;
        $unidades = ['', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
        $decenas = ['', 'diez', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
        $centenas = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];
        
        if ($entero == 0) return 'cero pesos';
        
        $convertir = function($n) use (&$convertir, $unidades, $decenas, $centenas) {
            if ($n < 10) return $unidades[$n];
            if ($n == 10) return 'diez';
            if ($n == 11) return 'once';
            if ($n == 12) return 'doce';
            if ($n == 13) return 'trece';
            if ($n == 14) return 'catorce';
            if ($n == 15) return 'quince';
            if ($n < 20) return 'dieci' . $unidades[$n-10];
            if ($n == 20) return 'veinte';
            if ($n < 30) return 'veinti' . $unidades[$n-20];
            if ($n < 100) {
                $u = $n % 10;
                return $decenas[(int)($n/10)] . ($u > 0 ? ' y ' . $unidades[$u] : '');
            }
            if ($n == 100) return 'cien';
            if ($n < 1000) {
                $r = $n % 100;
                return $centenas[(int)($n/100)] . ($r > 0 ? ' ' . $convertir($r) : '');
            }
            if ($n < 1000000) {
                $m = (int)($n/1000);
                $r = $n % 1000;
                $m_txt = ($m == 1) ? 'mil' : $convertir($m) . ' mil';
                return $m_txt . ($r > 0 ? ' ' . $convertir($r) : '');
            }
            if ($n < 1000000000) {
                $mill = (int)($n/1000000);
                $r = $n % 1000000;
                $mill_txt = ($mill == 1) ? 'un millón' : $convertir($mill) . ' millones';
                return $mill_txt . ($r > 0 ? ' ' . $convertir($r) : '');
            }
            return 'número demasiado grande';
        };

        return $convertir($entero) . " pesos m/cte";
    }

    /**
     * Reporte (no implementado en esta vista pero requerido por el router)
     */
    public function reporte(): void
    {
        $this->redirect('/documentos');
    }
}
