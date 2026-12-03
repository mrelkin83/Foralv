<?php
/**
 * DocumentoController - Controlador de generación de documentos
 */
require_once __DIR__ . '/DocumentoVariables.php';
require_once __DIR__ . '/FirmaArrendador.php';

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

    /** Plantilla y prefijo del archivo de cada documento */
    private const DOCUMENTOS = [
        'contrato' => ['plantilla' => 'CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx', 'prefijo' => 'CONTRATO-'],
        'acta'     => ['plantilla' => 'ACTA_DE_ENTREGA_TECNICA.docx', 'prefijo' => 'ACTA-'],
        'pagare'   => ['plantilla' => 'PAGARE.docx', 'prefijo' => 'PAGARE-'],
        'carta'    => ['plantilla' => 'CARTA_DE_INSTRUCCIONES.docx', 'prefijo' => 'CARTA_INSTRUCCIONES-'],
    ];

    /**
     * Genera un contrato de arrendamiento usando plantilla DOCX
     */
    public function generarContrato(): void
    {
        $this->generarDocumento('contrato');
    }

    /**
     * Genera un acta de entrega usando plantilla DOCX
     */
    public function generarActa(): void
    {
        $this->generarDocumento('acta');
    }

    /**
     * Genera un pagaré usando plantilla DOCX
     */
    public function generarPagare(): void
    {
        $this->generarDocumento('pagare');
    }

    /**
     * Genera una carta de instrucciones usando plantilla DOCX
     */
    public function generarCarta(): void
    {
        $this->generarDocumento('carta');
    }

    /**
     * Genera y descarga un documento (DOCX). Si el contrato tiene una firma
     * electrónica vigente y válida para este documento, sale con la firma y la
     * huella del arrendatario; si no, igual que siempre (sin firma).
     */
    private function generarDocumento(string $tipo): void
    {
        try {
            $contratoId = (int) $this->post('contrato_id');
            if (!$contratoId) throw new Exception('ID de contrato no válido');

            $contrato = ContratoModel::findWithDetails($contratoId);
            if (!$contrato) throw new Exception('Contrato no encontrado');

            require_once ROOT_PATH . '/vendor/autoload.php';

            $def = self::DOCUMENTOS[$tipo];
            $filename = $def['prefijo'] . $contrato['numero'] . '.docx';
            $filepath = STORAGE_PATH . '/documentos/' . $filename;
            if (!file_exists(STORAGE_PATH . '/documentos')) mkdir(STORAGE_PATH . '/documentos', 0755, true);

            $firmada = $this->firmaParaImpresion($contratoId, $tipo);

            if ($firmada !== null) {
                $temporal = (new FirmaDocumentoService())->generarDocx(
                    $contratoId, $tipo, $firmada['firma'], $firmada['huella'], $firmada['fecha']
                );
                copy($temporal, $filepath);
                @unlink($temporal);
            } else {
                $template = new DocumentTemplate($def['plantilla']);
                $variables = match ($tipo) {
                    'contrato' => DocumentoVariables::variablesContrato($contrato),
                    'acta' => DocumentoVariables::variablesActa($contrato),
                    'pagare' => DocumentoVariables::variablesPagare($contrato),
                    'carta' => DocumentoVariables::variablesCarta($contrato),
                };
                // Firma y huella del arrendador (solo contrato y acta): imágenes por defecto
                $template->setValues(FirmaArrendador::excluir($variables));
                $temporales = [];
                try {
                    FirmaArrendador::aplicar($template->getTemplateProcessor(), STORAGE_PATH . '/temp', $temporales);
                    $template->save($filepath);
                } finally {
                    foreach ($temporales as $t) if (is_file($t)) @unlink($t);
                }
            }

            Database::getInstance()->query(
                "INSERT INTO documentos_generados (tipo, referencia_id, archivo_path, generado_por) VALUES (?, ?, ?, ?)",
                // En la BD el tipo de la carta se llama 'carta_instrucciones' (enum de documentos_generados)
                [$tipo === 'carta' ? 'carta_instrucciones' : $tipo, $contratoId, $filepath, Auth::id()]
            );

            DocumentTemplate::download($filepath, $filename);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/documentos');
        }
    }

    /**
     * Firma y huella para incluir en el documento, o null si no aplica
     * (sin firma vigente, tipo fuera de la solicitud o contrato modificado después de firmar).
     */
    private function firmaParaImpresion(int $contratoId, string $tipo): ?array
    {
        try {
            require_once MODULES_PATH . '/firmas/FirmaDocumentoService.php';
            return (new FirmaDocumentoService())->firmaParaImpresion($contratoId, $tipo);
        } catch (Throwable $e) {
            error_log('Documentos firmados: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Reporte (no implementado en esta vista pero requerido por el router)
     */
    public function reporte(): void
    {
        $this->redirect('/documentos');
    }
}
