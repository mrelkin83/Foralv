<?php
/**
 * FirmaPublicController - Páginas públicas de firma electrónica y de descarga de la copia (sin login)
 *
 * Seguridad: el acceso se controla con el token del enlace (64 hex, guardado como
 * sha256) y con la cédula del cliente como PRIMER paso: hasta que se verifique
 * (sesión válida 30 min) no se muestra ningún dato del contrato ni el PDF.
 * Los intentos de cédula se reservan con un UPDATE atómico (máx. 5).
 */
require_once __DIR__ . '/FirmaDocumentoService.php';

class FirmaPublicController extends BaseController
{
    /** Intentos de cédula antes de anular el enlace */
    private const MAX_INTENTOS = 5;

    /** Vigencia de la verificación de cédula en la sesión, en segundos (30 min) */
    private const VERIFICACION_SEGUNDOS = 1800;

    /** Tamaño máximo de la firma decodificada, en bytes */
    private const FIRMA_MAX_BYTES = 512000;

    /** Dimensión máxima aceptada del PNG de firma, en px */
    private const FIRMA_MAX_ANCHO = 2400;
    private const FIRMA_MAX_ALTO = 1200;

    // ───────────────────────── Firma ─────────────────────────

    /**
     * GET /firmar/{token}
     * Sin verificar: solo la pantalla de cédula. Verificado: resumen + firma.
     */
    public function mostrar(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = $this->solicitudVigente($token);
        if ($solicitud === null) return;

        if (!$this->verificada('firma_verificada', (int) $solicitud['id'])) {
            $this->pantallaCedula($solicitud, 'firma', $token);
            return;
        }

        $this->mostrarFormulario($solicitud, $token);
    }

    /**
     * POST /firmar/{token}/verificar
     */
    public function verificar(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = $this->solicitudVigente($token);
        if ($solicitud === null) return;

        $r = $this->intentarCedula($solicitud, 'firma');

        // Sin intentos restantes: se anula en el mismo intento que agota el límite
        if ($r['bloqueado'] || (!$r['ok'] && $r['restantes'] === 0)) {
            $this->anularPorIntentos((int) $solicitud['id']);
            return;
        }

        if (!$r['ok']) {
            $this->pantallaCedula(
                $solicitud,
                'firma',
                $token,
                'El número de cédula no coincide. Le ' . ($r['restantes'] === 1 ? 'queda 1 intento' : "quedan {$r['restantes']} intentos") . '.'
            );
            return;
        }

        $this->marcarVerificada('firma_verificada', (int) $solicitud['id']);
        $this->redirect('/firmar/' . $token);
    }

    /**
     * GET /firmar/{token}/documento
     * Sirve el PDF (contrato + acta) SIN firmas. Exige cédula verificada.
     */
    public function documento(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = FirmaModel::findByToken($token);
        if ($solicitud === null) {
            $this->mensaje('Enlace no válido', 'El enlace de firma no es válido. Verifique que lo copió completo o solicite uno nuevo a FORALV.', 'error', 404);
            return;
        }

        if ($solicitud['estado'] === 'firmado') {
            $this->mensaje('Documento no disponible', 'El documento ya no se muestra por este enlace. La copia del contrato firmado se envía por un enlace de copia.', 'error', 410);
            return;
        }

        $solicitud = $this->solicitudVigente($token);
        if ($solicitud === null) return;

        if (!$this->verificada('firma_verificada', (int) $solicitud['id'])) {
            $this->mensaje('Verificación requerida', 'Ingrese su número de cédula en la página de firma para ver el documento.', 'error', 403);
            return;
        }

        try {
            $ruta = (new FirmaDocumentoService())->pdfSinFirmaCacheado((int) $solicitud['contrato_id'], FirmaDocumentoService::tiposDe($solicitud));
        } catch (Throwable $e) {
            error_log('Firma documento: ' . $e->getMessage());
            $this->mensaje('No se pudo generar el documento', 'Ocurrió un error al preparar el documento. Intente de nuevo en unos minutos.', 'error', 500);
            return;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="contrato-y-acta.pdf"');
        readfile($ruta);
        exit;
    }

    /**
     * POST /firmar/{token}
     * Registra la firma. La cédula ya fue verificada en el paso anterior.
     */
    public function firmar(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = $this->solicitudVigente($token);
        if ($solicitud === null) return;

        $id = (int) $solicitud['id'];
        $db = Database::getInstance();

        if (!$this->verificada('firma_verificada', $id)) {
            $this->redirect('/firmar/' . $token);
        }

        $contratoId = (int) $solicitud['contrato_id'];
        $contrato = ContratoModel::findWithDetails($contratoId);
        if (!$contrato) {
            $this->mensaje('Enlace no válido', 'No se encontró el contrato asociado a este enlace.', 'error', 404);
            return;
        }

        // 1. El contrato debe ser el mismo que se le mostró al cliente
        try {
            $hashActual = (new FirmaDocumentoService())->hashDocumento($contratoId);
        } catch (Throwable $e) {
            error_log('Firma hash: ' . $e->getMessage());
            $this->mostrarFormulario($solicitud, $token, 'No se pudo registrar la firma. Intente de nuevo.');
            return;
        }
        if (empty($solicitud['hash_documento']) || !hash_equals((string) $solicitud['hash_documento'], $hashActual)) {
            $db->query(
                "UPDATE contrato_firmas SET estado = 'anulado', anulado_motivo = 'El contrato cambió' WHERE id = ? AND estado = 'pendiente'",
                [$id]
            );
            unset($_SESSION['firma_verificada'][$id]);
            $this->mensaje('Contrato modificado', 'El contrato fue modificado; solicite un nuevo enlace.', 'error', 409);
            return;
        }

        // 2. Aceptaciones
        if (!$this->post('acepta_terminos') || !$this->post('acepta_datos')) {
            $this->mostrarFormulario($solicitud, $token, 'Debe aceptar el contrato y la autorización de tratamiento de datos para firmar.');
            return;
        }

        // 3. Firma
        try {
            $png = $this->validarFirma((string) $this->post('firma', ''));
        } catch (FirmaException $e) {
            $this->mostrarFormulario($solicitud, $token, $e->getMessage());
            return;
        }

        // 4. Registro
        $cedulaCliente = $this->soloDigitos((string) ($contrato['cliente']['numero_doc'] ?? ''));
        $dir = FirmaDocumentoService::dirContrato($contratoId);
        $nombre = 'firma_' . $id . '_' . time() . '.png';
        $rutaAbs = $dir . '/' . $nombre;
        $rutaRel = 'firmas/' . $contratoId . '/' . $nombre;

        try {
            if (file_put_contents($rutaAbs, $png) === false) {
                throw new Exception('No se pudo guardar la firma');
            }

            // Fechas calculadas en PHP (zona America/Bogota), no con NOW() de MySQL
            $ahora = date('Y-m-d H:i:s');

            $db->beginTransaction();
            $stmt = $db->query(
                "UPDATE contrato_firmas
                 SET estado = 'firmado', firmado_en = ?, firma_path = ?, doc_verificado = ?,
                     ip = ?, user_agent = ?, hash_documento = ?, acepta_terminos = 1, acepta_datos = 1
                 WHERE id = ? AND estado = 'pendiente' AND intentos_fallidos < ? AND expira_en > ?",
                [
                    $ahora,
                    $rutaRel,
                    mb_substr($cedulaCliente, 0, 30),
                    mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                    mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                    $hashActual,
                    $id,
                    self::MAX_INTENTOS,
                    $ahora,
                ]
            );

            if ($stmt->rowCount() !== 1) {
                $db->rollback();
                @unlink($rutaAbs);
                $this->mensaje('Enlace no disponible', 'Este enlace ya no está disponible. Solicite uno nuevo a FORALV.', 'error', 409);
                return;
            }

            $db->commit();
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $ignorar) {}
            if (is_file($rutaAbs)) @unlink($rutaAbs);
            error_log('Firma registro: ' . $e->getMessage());
            $this->mostrarFormulario($solicitud, $token, 'No se pudo registrar la firma. Intente de nuevo.');
            return;
        }

        unset($_SESSION['firma_verificada'][$id]);

        $this->mensaje(
            'Firma registrada',
            !empty($solicitud['huella_path'])
                ? 'Firma registrada. FORALV le enviará la copia del contrato firmado por WhatsApp.'
                : 'Firma registrada. La huella dactilar se tomará al momento de la entrega del equipo; luego recibirá copia del contrato firmado por WhatsApp.',
            'ok'
        );
    }

    // ───────────────────────── Copia firmada ─────────────────────────

    /**
     * GET /copia/{token}
     * Descarga pública (enlace temporal de 30 días) del PDF firmado, tras verificar la cédula.
     */
    public function copia(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = $this->copiaVigente($token);
        if ($solicitud === null) return;

        if (!$this->verificada('copia_verificada', (int) $solicitud['id'])) {
            $this->pantallaCedula($solicitud, 'copia', $token);
            return;
        }

        $ruta = FirmaController::rutaCopia($solicitud);
        if ($ruta === null) {
            $this->mensaje('Documento no disponible', 'El documento no está disponible. Solicite una nueva copia a FORALV.', 'error', 404);
            return;
        }

        $contrato = ContratoModel::find((int) $solicitud['contrato_id']);
        $numero = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($contrato['numero'] ?? $solicitud['contrato_id']));

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="Contrato_' . $numero . '_firmado.pdf"');
        readfile($ruta);
        exit;
    }

    /**
     * POST /copia/{token}/verificar
     */
    public function verificarCopia(string $token): void
    {
        $this->cabecerasPrivadas();

        $solicitud = $this->copiaVigente($token);
        if ($solicitud === null) return;

        $r = $this->intentarCedula($solicitud, 'copia');

        if ($r['bloqueado']) {
            $this->invalidarCopia((int) $solicitud['id']);
            return;
        }

        if (!$r['ok']) {
            if ($r['restantes'] === 0) {
                $this->invalidarCopia((int) $solicitud['id']);
                return;
            }
            $this->pantallaCedula(
                $solicitud,
                'copia',
                $token,
                'El número de cédula no coincide. Le ' . ($r['restantes'] === 1 ? 'queda 1 intento' : "quedan {$r['restantes']} intentos") . '.'
            );
            return;
        }

        $this->marcarVerificada('copia_verificada', (int) $solicitud['id']);
        $this->redirect('/copia/' . $token);
    }

    // ───────────────────────── Auxiliares ─────────────────────────

    /**
     * Solicitud de copia válida (token existente, firma no anulada y no vencida);
     * si no, muestra el mensaje y devuelve null.
     */
    private function copiaVigente(string $token): ?array
    {
        $solicitud = FirmaModel::findByCopiaToken($token);
        if ($solicitud === null) {
            $this->mensaje('Enlace no válido', 'El enlace no es válido o ya no está activo. Solicite un nuevo enlace a FORALV.', 'error', 404);
            return null;
        }

        if ($solicitud['estado'] !== 'firmado') {
            $this->mensaje('Enlace anulado', 'Este enlace fue anulado porque el contrato cambió. Solicite una nueva copia a FORALV.', 'error', 410);
            return null;
        }

        if (empty($solicitud['copia_expira_en']) || strtotime($solicitud['copia_expira_en']) < time()) {
            $this->mensaje('Enlace vencido', 'Enlace vencido, solicite uno nuevo a FORALV.', 'warning', 410);
            return null;
        }

        return $solicitud;
    }

    /**
     * Devuelve la solicitud si está pendiente y vigente. Si no, muestra el mensaje
     * correspondiente y devuelve null.
     */
    private function solicitudVigente(string $token): ?array
    {
        $solicitud = FirmaModel::findByToken($token);

        if ($solicitud === null) {
            $this->mensaje('Enlace no válido', 'El enlace de firma no es válido. Verifique que lo copió completo o solicite uno nuevo a FORALV.', 'error', 404);
            return null;
        }

        if ($solicitud['estado'] === 'pendiente' && strtotime($solicitud['expira_en']) < time()) {
            Database::getInstance()->query(
                "UPDATE contrato_firmas SET estado = 'vencido' WHERE id = ? AND estado = 'pendiente'",
                [$solicitud['id']]
            );
            $solicitud['estado'] = 'vencido';
        }

        if ($solicitud['estado'] !== 'pendiente') {
            $this->mostrarEstadoNoVigente($solicitud);
            return null;
        }

        return $solicitud;
    }

    private function mostrarEstadoNoVigente(array $solicitud): void
    {
        switch ($solicitud['estado']) {
            case 'firmado':
                $this->mensaje(
                    'Contrato firmado',
                    'Este contrato ya fue firmado el ' . date('d/m/Y \a \l\a\s H:i', strtotime((string) $solicitud['firmado_en'])) . '.',
                    'ok'
                );
                break;
            case 'vencido':
                $this->mensaje('Enlace vencido', 'Enlace vencido, solicite uno nuevo a FORALV.', 'warning', 410);
                break;
            case 'anulado':
                $this->mensaje('Enlace anulado', 'Este enlace fue anulado. Si necesita firmar, solicite uno nuevo a FORALV.', 'error', 410);
                break;
            default:
                $this->mensaje('Enlace no válido', 'El enlace de firma no es válido.', 'error', 404);
        }
    }

    /**
     * Reserva un intento de forma atómica y compara la cédula.
     *
     * El UPDATE condicionado (intentos < 5) es la reserva: varias peticiones
     * paralelas no pueden superar el límite. Si la cédula coincide, el intento
     * reservado se devuelve.
     *
     * @param string $modo firma|copia
     * @return array{ok:bool, bloqueado:bool, restantes:int}
     */
    private function intentarCedula(array $solicitud, string $modo): array
    {
        $db = Database::getInstance();
        $id = (int) $solicitud['id'];
        $col = $modo === 'copia' ? 'copia_intentos' : 'intentos_fallidos';
        $activa = $modo === 'copia' ? 'copia_token_hash IS NOT NULL' : "estado = 'pendiente'";

        $reserva = $db->query(
            "UPDATE contrato_firmas SET {$col} = {$col} + 1 WHERE id = ? AND {$activa} AND {$col} < ?",
            [$id, self::MAX_INTENTOS]
        );
        if ($reserva->rowCount() !== 1) {
            return ['ok' => false, 'bloqueado' => true, 'restantes' => 0];
        }

        $contrato = ContratoModel::findWithDetails((int) $solicitud['contrato_id']);
        $cedulaCliente = $this->soloDigitos((string) ($contrato['cliente']['numero_doc'] ?? ''));
        $cedulaIngresada = $this->soloDigitos((string) $this->post('cedula', ''));

        if ($cedulaIngresada !== '' && $cedulaCliente !== '' && hash_equals($cedulaCliente, $cedulaIngresada)) {
            $db->query("UPDATE contrato_firmas SET {$col} = GREATEST({$col} - 1, 0) WHERE id = ?", [$id]);
            return ['ok' => true, 'bloqueado' => false, 'restantes' => self::MAX_INTENTOS];
        }

        $actual = (int) $db->query("SELECT {$col} FROM contrato_firmas WHERE id = ?", [$id])->fetchColumn();
        $restantes = max(0, self::MAX_INTENTOS - $actual);

        return ['ok' => false, 'bloqueado' => false, 'restantes' => $restantes];
    }

    private function verificada(string $clave, int $id): bool
    {
        $t = $_SESSION[$clave][$id] ?? 0;
        return is_int($t) && (time() - $t) < self::VERIFICACION_SEGUNDOS;
    }

    private function marcarVerificada(string $clave, int $id): void
    {
        // Nuevo ID de sesión al elevar el nivel de acceso (evita fijación de sesión)
        session_regenerate_id(true);
        $_SESSION[$clave][$id] = time();
    }

    private function anularPorIntentos(int $id): void
    {
        Database::getInstance()->query(
            "UPDATE contrato_firmas SET estado = 'anulado', anulado_motivo = 'Demasiados intentos' WHERE id = ? AND estado = 'pendiente'",
            [$id]
        );
        $this->mensaje(
            'Enlace bloqueado',
            'Se superó el número de intentos permitidos y el enlace fue anulado por seguridad. Solicite uno nuevo a FORALV.',
            'error',
            403
        );
    }

    /** El enlace de copia se invalida al agotar los intentos */
    private function invalidarCopia(int $id): void
    {
        Database::getInstance()->query("UPDATE contrato_firmas SET copia_token_hash = NULL WHERE id = ?", [$id]);
        $this->mensaje('Enlace bloqueado', 'Solicite un nuevo enlace a FORALV.', 'error', 403);
    }

    /**
     * Pantalla mínima previa: solo logo, número del contrato y el campo de cédula.
     *
     * @param string $modo firma|copia
     */
    private function pantallaCedula(array $solicitud, string $modo, string $token, ?string $error = null): void
    {
        $contrato = ContratoModel::find((int) $solicitud['contrato_id']);
        if (!$contrato) {
            $this->mensaje('Enlace no válido', 'No se encontró el contrato asociado a este enlace.', 'error', 404);
            return;
        }

        $this->render('firmas/cedula', [
            'title' => $modo === 'copia' ? 'Copia del contrato' : 'Firma electrónica',
            'numero' => $contrato['numero'],
            'modo' => $modo,
            'accion' => APP_URL . '/' . ($modo === 'copia' ? 'copia' : 'firmar') . '/' . $token . '/verificar',
            'error' => $error,
        ], false);
    }

    private function mostrarFormulario(array $solicitud, string $token, ?string $error = null): void
    {
        $contrato = ContratoModel::findWithDetails((int) $solicitud['contrato_id']);
        if (!$contrato) {
            $this->mensaje('Enlace no válido', 'No se encontró el contrato asociado a este enlace.', 'error', 404);
            return;
        }

        // Si el envío falló, se conserva la firma dibujada para no obligar a repetirla
        $firmaPrevia = (string) $this->post('firma', '');
        if (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $firmaPrevia) || strlen($firmaPrevia) > 700000) {
            $firmaPrevia = '';
        }

        $this->render('firmas/firmar', [
            'title' => 'Firma electrónica',
            'contrato' => $contrato,
            'token' => $token,
            'error' => $error,
            'expiraEn' => $solicitud['expira_en'],
            'aceptaTerminosPrevio' => (bool) $this->post('acepta_terminos'),
            'aceptaDatosPrevio' => (bool) $this->post('acepta_datos'),
            'firmaPrevia' => $firmaPrevia,
        ], false);
    }

    /**
     * Página de mensaje independiente (sin layout).
     *
     * @param string $tipo ok|warning|error
     */
    private function mensaje(string $titulo, string $texto, string $tipo = 'error', int $codigo = 200): void
    {
        http_response_code($codigo);
        $this->render('firmas/mensaje', [
            'title' => $titulo,
            'titulo' => $titulo,
            'texto' => $texto,
            'tipo' => $tipo,
        ], false);
    }

    /**
     * El enlace es secreto: nada de caché, indexado, framing ni envío del token en Referer.
     * La CSP solo permite los CDN que usan estas vistas (Tailwind y Font Awesome).
     */
    private function cabecerasPrivadas(): void
    {
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com; "
            . "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
            . "font-src 'self' https://cdnjs.cloudflare.com data:; "
            . "img-src 'self' data: blob:; connect-src 'self'; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    }

    private function soloDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    /**
     * Valida el data URL de la firma y devuelve el PNG re-codificado con GD
     * (preservando la transparencia).
     *
     * @throws FirmaException con un mensaje apto para el usuario
     */
    private function validarFirma(string $dataUrl): string
    {
        $prefijo = 'data:image/png;base64,';
        if (!str_starts_with($dataUrl, $prefijo)) {
            throw new FirmaException('Debe dibujar su firma en el recuadro.');
        }

        $binario = base64_decode(substr($dataUrl, strlen($prefijo)), true);
        if ($binario === false || $binario === '') {
            throw new FirmaException('La firma recibida no es válida. Vuelva a dibujarla.');
        }
        if (strlen($binario) > self::FIRMA_MAX_BYTES) {
            throw new FirmaException('La firma es demasiado grande. Bórrela y vuelva a dibujarla.');
        }

        $info = @getimagesizefromstring($binario);
        if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] < 1 || $info[1] < 1
            || $info[0] > self::FIRMA_MAX_ANCHO || $info[1] > self::FIRMA_MAX_ALTO) {
            throw new FirmaException('La firma recibida no es válida. Vuelva a dibujarla.');
        }

        $src = @imagecreatefromstring($binario);
        if (!$src) {
            throw new FirmaException('La firma recibida no es válida. Vuelva a dibujarla.');
        }

        $w = imagesx($src);
        $h = imagesy($src);

        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopy($out, $src, 0, 0, 0, 0, $w, $h);

        // No debe estar vacía: algún píxel no transparente
        $hayTrazo = false;
        for ($y = 0; $y < $h && !$hayTrazo; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (((imagecolorat($out, $x, $y) >> 24) & 0x7F) < 127) {
                    $hayTrazo = true;
                    break;
                }
            }
        }
        if (!$hayTrazo) {
            throw new FirmaException('Debe dibujar su firma en el recuadro.');
        }

        ob_start();
        imagepng($out);
        $png = (string) ob_get_clean();

        return $png;
    }
}
