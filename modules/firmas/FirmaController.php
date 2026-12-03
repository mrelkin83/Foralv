<?php
/**
 * FirmaController - Gestión interna (usuarios autenticados) de la firma electrónica de contratos
 */
require_once __DIR__ . '/FirmaDocumentoService.php';

class FirmaController extends BaseController
{
    /**
     * Crea una solicitud de firma para un contrato y devuelve el enlace (JSON).
     * POST /contratos/{id}/firma/crear   (canal = whatsapp|mostrador)
     */
    public function crear(int $id): void
    {
        try {
            $canal = (string) $this->post('canal', 'whatsapp');
            if (!in_array($canal, ['whatsapp', 'mostrador'], true)) {
                $this->jsonResponse(['ok' => false, 'message' => 'Canal no válido'], 422);
            }

            $contrato = ContratoModel::findWithDetails($id);
            if (!$contrato) {
                $this->jsonResponse(['ok' => false, 'message' => 'Contrato no encontrado'], 404);
            }

            $cliente = $contrato['cliente'] ?: [];
            if (self::soloDigitos((string) ($cliente['numero_doc'] ?? '')) === '') {
                $this->jsonResponse(['ok' => false, 'message' => 'Registra el documento del cliente antes de enviar a firma'], 422);
            }

            // Ya existe una firma completada: solo un admin puede reemplazarla, con confirmación
            $firmadas = FirmaModel::where("contrato_id = ? AND estado = 'firmado'", [$id]);
            if ($firmadas) {
                if (!Auth::isAdmin()) {
                    $this->jsonResponse(['ok' => false, 'message' => 'Este contrato ya está firmado. Solo un administrador puede reemplazar la firma.'], 403);
                }
                if (!$this->post('reemplazar')) {
                    $this->jsonResponse(['ok' => false, 'requiere_confirmacion' => true, 'message' => 'Ya existe un contrato firmado; ¿reemplazar?'], 409);
                }
            }

            $hash = (new FirmaDocumentoService())->hashDocumento($id);

            FirmaModel::anularPendientes($id, 'Reemplazada por una nueva solicitud');
            $solicitud = FirmaModel::crearSolicitud($id, $canal, Auth::id(), $hash);

            if ($firmadas) {
                $usuario = Auth::user()['nombre'] ?? ('usuario ' . Auth::id());
                FirmaModel::anularPorEstados($id, ['firmado'], 'Reemplazada por ' . $usuario);
            }

            $urlFirma = APP_URL . '/firmar/' . $solicitud['token'];

            $this->jsonResponse([
                'ok' => true,
                'url_firma' => $urlFirma,
                'whatsapp_url' => self::urlWhatsapp($cliente, 'Hola ' . ($cliente['nombre'] ?? '') . ', FORALV le envía el contrato N.° ' . $contrato['numero']
                    . ' para su firma electrónica. Ingrese aquí: ' . $urlFirma . ' (válido por 72 horas).'),
                'expira_en' => $solicitud['expira_en'],
            ]);
        } catch (Exception $e) {
            error_log('Firma crear: ' . $e->getMessage());
            $this->jsonResponse(['ok' => false, 'message' => 'No se pudo crear la solicitud de firma. Intente de nuevo.'], 500);
        }
    }

    /**
     * Anula la solicitud vigente del contrato.
     * POST /contratos/{id}/firma/anular
     */
    public function anular(int $id): void
    {
        try {
            $vigente = FirmaModel::vigentePorContrato($id);

            if (!$vigente) {
                $this->setFlash('error', 'No hay una solicitud de firma para anular.');
            } elseif ($vigente['estado'] === 'firmado') {
                // Una firma ya registrada es evidencia; no se anula desde este botón
                $this->setFlash('error', 'El contrato ya fue firmado; no se puede anular la firma desde aquí.');
            } else {
                FirmaModel::anularPorEstados($id, ['pendiente', 'vencido'], 'Anulada por el usuario');
                $this->setFlash('success', 'Solicitud de firma anulada.');
            }
        } catch (Exception $e) {
            error_log('Firma anular: ' . $e->getMessage());
            $this->setFlash('error', 'No se pudo anular la solicitud. Intente de nuevo.');
        }

        $this->redirect('/contratos/' . $id);
    }

    /** Solicitud vigente del contrato solo si está firmada; si no, redirige al detalle con un error */
    private function firmaFirmadaOFalla(int $contratoId): array
    {
        $firma = FirmaModel::vigentePorContrato($contratoId);
        if (!$firma || $firma['estado'] !== 'firmado') {
            $this->setFlash('error', 'El contrato debe estar firmado por el cliente antes de registrar la huella.');
            $this->redirect('/contratos/' . $contratoId);
        }
        return $firma;
    }

    /**
     * Página de captura de la huella.
     * GET /contratos/{id}/huella
     */
    public function huella(int $id): void
    {
        $contrato = ContratoModel::findWithDetails($id);
        if (!$contrato) {
            $this->setFlash('error', 'Contrato no encontrado');
            $this->redirect('/contratos');
        }

        $firma = $this->firmaFirmadaOFalla($id);

        if (!empty($firma['huella_path']) && !Auth::isAdmin()) {
            $this->setFlash('error', 'Solo un administrador puede reemplazar una huella ya registrada.');
            $this->redirect('/contratos/' . $id);
        }

        $this->render('firmas/huella', [
            'title' => 'Registrar huella',
            'contrato' => $contrato,
            'firma' => $firma,
            'lector' => defined('HUELLA_LECTOR') ? HUELLA_LECTOR : 'ninguno',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Contratos', 'url' => APP_URL . '/contratos'],
                ['label' => $contrato['numero'], 'url' => APP_URL . '/contratos/' . $id],
                ['label' => 'Huella']
            ]
        ]);
    }

    /**
     * Guarda la huella y genera el PDF final firmado.
     * POST /contratos/{id}/huella   (imagen = dataURL PNG/JPEG, origen = foto|lector)
     */
    public function guardarHuella(int $id): void
    {
        $firma = $this->firmaFirmadaOFalla($id);

        if (!empty($firma['huella_path']) && !Auth::isAdmin()) {
            $this->setFlash('error', 'Solo un administrador puede reemplazar una huella ya registrada.');
            $this->redirect('/contratos/' . $id);
        }

        $origen = (string) $this->post('origen', 'foto');

        try {
            if (!in_array($origen, ['foto', 'lector'], true)) {
                throw new FirmaException('Origen de huella no válido');
            }
            if ($origen === 'lector' && (!defined('HUELLA_LECTOR') || HUELLA_LECTOR === 'ninguno')) {
                throw new FirmaException('El lector de huella no está configurado. Use la opción Foto.');
            }

            $servicio = new FirmaDocumentoService();
            $png = $servicio->procesarHuella((string) $this->post('imagen', ''), $origen);

            $firmaId = (int) $firma['id'];
            $nombre = 'huella_' . $firmaId . '_' . time() . '.png';
            $abs = FirmaDocumentoService::dirContrato($id) . '/' . $nombre;
            if (file_put_contents($abs, $png) === false) {
                throw new Exception('No se pudo guardar la huella');
            }

            $db = Database::getInstance();
            $stmt = $db->query(
                "UPDATE contrato_firmas
                 SET huella_path = ?, huella_origen = ?, huella_registrada_por = ?, huella_registrada_en = ?
                 WHERE id = ? AND estado = 'firmado'",
                ['firmas/' . $id . '/' . $nombre, $origen, Auth::id(), date('Y-m-d H:i:s'), $firmaId]
            );
            if ($stmt->rowCount() !== 1) {
                @unlink($abs);
                throw new FirmaException('La firma ya no está vigente');
            }

            // La huella anterior NO se borra: se conserva renombrada como evidencia
            if (!empty($firma['huella_path'])) {
                $vieja = STORAGE_PATH . '/' . $firma['huella_path'];
                if (is_file($vieja)) {
                    @rename($vieja, preg_replace('/\.png$/', '', $vieja) . '_reemplazada_' . time() . '.png');
                }
            }
        } catch (FirmaException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/contratos/' . $id . '/huella');
        } catch (Exception $e) {
            error_log('Firma huella: ' . $e->getMessage());
            $this->setFlash('error', 'No se pudo registrar la huella. Intente de nuevo.');
            $this->redirect('/contratos/' . $id . '/huella');
        }

        try {
            $servicio->generarCopiaFirmada((int) $firma['id']);
            $this->setFlash('success', 'Huella registrada. El contrato firmado está listo para enviar.');
        } catch (Throwable $e) {
            error_log('Firma copia: ' . $e->getMessage());
            $this->setFlash('warning', $e instanceof FirmaException
                ? 'Huella registrada, pero no se pudo generar el PDF firmado: ' . $e->getMessage()
                : 'Huella registrada, pero no se pudo generar el PDF firmado. Intente de nuevo desde "Ver PDF firmado".');
        }

        $this->redirect('/contratos/' . $id);
    }

    /**
     * Regenera el PDF firmado (por ejemplo, para pasar de formato básico a CloudConvert).
     * POST /contratos/{id}/firma/regenerar   (respeta el chequeo de hash)
     */
    public function regenerar(int $id): void
    {
        $firma = FirmaModel::vigentePorContrato($id);

        if (!$firma || $firma['estado'] !== 'firmado' || empty($firma['huella_path'])) {
            $this->setFlash('error', 'El contrato necesita firma y huella para generar el PDF firmado.');
            $this->redirect('/contratos/' . $id);
        }

        try {
            $servicio = new FirmaDocumentoService();
            $servicio->generarCopiaFirmada((int) $firma['id']);
            $this->setFlash(
                $servicio->modo === 'cloudconvert' ? 'success' : 'warning',
                $servicio->modo === 'cloudconvert'
                    ? 'PDF firmado regenerado.'
                    : 'PDF regenerado en formato básico: el servicio de conversión sigue sin estar disponible.'
            );
        } catch (Throwable $e) {
            error_log('Firma regenerar: ' . $e->getMessage());
            $this->setFlash('error', $e instanceof FirmaException ? $e->getMessage() : 'No se pudo regenerar el PDF. Intente de nuevo.');
        }

        $this->redirect('/contratos/' . $id);
    }

    /**
     * Sirve el PDF firmado (regenera si falta).
     * GET /firmas/{id}/pdf
     */
    public function pdf(int $id): void
    {
        $firma = $id > 0 ? FirmaModel::find($id) : null;
        if (!$firma || $firma['estado'] !== 'firmado' || !$firma['firma_path'] || !$firma['huella_path']) {
            http_response_code(404);
            echo 'No hay un PDF firmado para esta solicitud.';
            exit;
        }

        try {
            $ruta = self::rutaCopia($firma);
            if ($ruta === null) {
                (new FirmaDocumentoService())->generarCopiaFirmada($id);
                $ruta = self::rutaCopia(FirmaModel::find($id) ?? []);
            }
        } catch (Throwable $e) {
            error_log('Firma pdf: ' . $e->getMessage());
            $ruta = null;
        }

        if ($ruta === null) {
            http_response_code(500);
            echo 'No se pudo generar el PDF firmado.';
            exit;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="firmado.pdf"');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }

    /**
     * Ruta absoluta (validada dentro de storage/firmas) de la copia firmada, o null.
     */
    public static function rutaCopia(array $firma): ?string
    {
        if (empty($firma['copia_path'])) return null;
        $real = realpath(STORAGE_PATH . '/' . $firma['copia_path']);
        $base = realpath(STORAGE_PATH . '/firmas');
        if ($real === false || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return null;
        }
        return $real;
    }

    /**
     * Crea el enlace público de descarga de la copia firmada (30 días).
     * POST /contratos/{id}/firma/copia
     */
    public function copiaCrear(int $id): void
    {
        try {
            $contrato = ContratoModel::findWithDetails($id);
            $firma = $contrato ? FirmaModel::vigentePorContrato($id) : null;

            if (!$firma || $firma['estado'] !== 'firmado' || !$firma['firma_path'] || !$firma['huella_path']) {
                $this->jsonResponse(['ok' => false, 'message' => 'El contrato necesita firma y huella antes de enviar la copia'], 422);
            }

            if (self::rutaCopia($firma) === null) {
                (new FirmaDocumentoService())->generarCopiaFirmada((int) $firma['id']);
            }

            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', time() + 30 * 86400);
            Database::getInstance()->query(
                "UPDATE contrato_firmas SET copia_token_hash = ?, copia_expira_en = ?, copia_intentos = 0 WHERE id = ?",
                [hash('sha256', $token), $expira, $firma['id']]
            );

            $urlCopia = APP_URL . '/copia/' . $token;
            $cliente = $contrato['cliente'] ?: [];

            $this->jsonResponse([
                'ok' => true,
                'url_copia' => $urlCopia,
                'whatsapp_url' => self::urlWhatsapp(
                    $cliente,
                    'Hola ' . ($cliente['nombre'] ?? '') . ', FORALV le envía la copia de su contrato N.° ' . $contrato['numero']
                    . ' firmado. Descárguela aquí: ' . $urlCopia . ' (disponible por 30 días).'
                ),
                'expira_en' => $expira,
            ]);
        } catch (Exception $e) {
            error_log('Firma copia: ' . $e->getMessage());
            $this->jsonResponse([
                'ok' => false,
                'message' => $e instanceof FirmaException ? $e->getMessage() : 'No se pudo crear el enlace de la copia. Intente de nuevo.'
            ], 500);
        }
    }

    /**
     * Sirve la imagen de la firma (solo usuarios autenticados).
     * GET /firmas/{id}/imagen/firma
     */
    public function imagenFirma(int $id): void
    {
        $this->servirImagen($id, 'firma');
    }

    /**
     * Sirve la imagen de la huella (se enlaza a una ruta en la Fase 3).
     */
    public function imagenHuella(int $id): void
    {
        $this->servirImagen($id, 'huella');
    }

    private function servirImagen(int $id, string $tipo): void
    {
        $firma = $id > 0 ? FirmaModel::find($id) : null;
        $relativa = $firma ? ($tipo === 'huella' ? $firma['huella_path'] : $firma['firma_path']) : null;

        $ruta = null;
        if ($relativa) {
            $real = realpath(STORAGE_PATH . '/' . $relativa);
            $base = realpath(STORAGE_PATH . '/firmas');
            if ($real !== false && $base !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real)) {
                $ruta = $real;
            }
        }

        if ($ruta === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: image/png');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }

    private static function soloDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    /**
     * Enlace wa.me con el texto dado. Normaliza el teléfono colombiano del cliente.
     */
    private static function urlWhatsapp(array $cliente, string $texto): string
    {
        $tel = self::soloDigitos((string) ($cliente['telefono'] ?? ''));

        if (strlen($tel) === 10 && $tel[0] === '3') {
            $tel = '57' . $tel;
        } elseif (!(strlen($tel) === 12 && str_starts_with($tel, '57'))) {
            $tel = '';
        }

        return 'https://wa.me/' . $tel . '?text=' . rawurlencode($texto);
    }
}
