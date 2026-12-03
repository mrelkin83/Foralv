<?php
/**
 * FirmaDocumentoService - Generación de contrato y acta (DOCX/PDF) con firma y huella
 *
 * Núcleo reutilizable del módulo de firma electrónica (Fases 2 y 3).
 * Todos los archivos intermedios se crean en storage/temp y se eliminan al terminar.
 */

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Settings;

require_once ROOT_PATH . '/vendor/autoload.php';
require_once MODULES_PATH . '/documentos/DocumentoVariables.php';
require_once MODULES_PATH . '/documentos/FirmaArrendador.php';
require_once __DIR__ . '/FirmaPdfRenderer.php';
require_once __DIR__ . '/CloudConvertClient.php';

/**
 * Error cuyo mensaje es seguro de mostrar al usuario. Cualquier otra excepción
 * se registra en error_log y se muestra un mensaje genérico.
 */
class FirmaException extends Exception {}

class FirmaDocumentoService
{
    /** Plantillas por tipo de documento */
    private const PLANTILLAS = [
        'contrato' => 'CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx',
        'acta' => 'ACTA_DE_ENTREGA_TECNICA.docx',
        'pagare' => 'PAGARE.docx',
        'carta' => 'CARTA_DE_INSTRUCCIONES.docx',
    ];

    /** Documentos de una solicitud, en el orden en que se unen en el PDF */
    public const TIPOS = ['contrato', 'acta', 'pagare', 'carta'];

    /** Cómo se generó el último PDF: 'cloudconvert' (idéntico al Word) o 'basico' (respaldo local) */
    public ?string $modo = null;

    /** Tamaño (px) de las imágenes dentro del DOCX: PhpWord ignora width/height, por eso se preescalan */
    private const FIRMA_W = 180;
    private const FIRMA_H = 60;
    private const HUELLA_W = 70;
    private const HUELLA_H = 90;

    /** Ancho máximo (px) del logo reducido */
    private const LOGO_MAX_ANCHO = 400;

    /** Directorio base de las firmas */
    public static function dirBase(): string
    {
        $dir = STORAGE_PATH . '/firmas';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return $dir;
    }

    /** Directorio de los archivos de un contrato (se crea si no existe) */
    public static function dirContrato(int $contratoId): string
    {
        $dir = self::dirBase() . '/' . $contratoId;
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return $dir;
    }

    private static function dirTemp(): string
    {
        $dir = STORAGE_PATH . '/temp';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return $dir;
    }

    private static function nuevoTemp(string $extension, array &$temporales): string
    {
        $ruta = self::dirTemp() . '/firma_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $temporales[] = $ruta;
        return $ruta;
    }

    private static function limpiar(array $temporales): void
    {
        foreach ($temporales as $ruta) {
            if (is_file($ruta)) @unlink($ruta);
        }
    }

    private function cargarContrato(int $contratoId): array
    {
        $contrato = ContratoModel::findWithDetails($contratoId);
        if (!$contrato) throw new Exception('Contrato no encontrado');
        return $contrato;
    }

    private function validarTipo(string $tipo): void
    {
        if (!isset(self::PLANTILLAS[$tipo])) throw new Exception('Tipo de documento no válido: ' . $tipo);
    }

    /**
     * Variables de plantilla de un tipo de documento.
     */
    private function variables(array $contrato, string $tipo, ?string $fechaActa = null): array
    {
        // Fecha (d/m/Y) a marca de tiempo para pagaré y carta, que fechan con "hoy"
        $ts = null;
        if ($fechaActa) {
            $dt = DateTime::createFromFormat('!d/m/Y', $fechaActa);
            $ts = $dt ? $dt->setTime(12, 0)->getTimestamp() : null;
        }

        return match ($tipo) {
            'contrato' => DocumentoVariables::variablesContrato($contrato),
            'acta' => DocumentoVariables::variablesActa($contrato, $fechaActa),
            'pagare' => DocumentoVariables::variablesPagare($contrato, $ts),
            'carta' => DocumentoVariables::variablesCarta($contrato, $ts),
        };
    }

    /**
     * Escala la imagen (cualquier formato GD) para que quepa en $ancho x $alto,
     * sin deformarla, y la guarda como PNG con fondo transparente.
     */
    private function preescalar(string $origen, string $destino, int $ancho, int $alto): void
    {
        $datos = @file_get_contents($origen);
        $src = $datos === false ? false : @imagecreatefromstring($datos);
        if (!$src) throw new Exception('Imagen no válida: ' . basename($origen));

        $sw = imagesx($src);
        $sh = imagesy($src);
        $escala = min($ancho / $sw, $alto / $sh);
        $nw = max(1, (int) round($sw * $escala));
        $nh = max(1, (int) round($sh * $escala));

        $out = imagecreatetruecolor($ancho, $alto);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $src, (int) (($ancho - $nw) / 2), (int) (($alto - $nh) / 2), 0, 0, $nw, $nh, $sw, $sh);
        imagepng($out, $destino);
    }

    /**
     * Genera el DOCX temporal de un documento. Si no hay imagen, el placeholder queda en ''.
     *
     * @param string $tipo contrato|acta
     * @param string|null $firmaPng Ruta de la imagen de la firma
     * @param string|null $huellaPng Ruta de la imagen de la huella
     * @param string|null $fechaActa FECHA_ACTA (d/m/Y); null = fecha de hoy
     * @return string Ruta del DOCX temporal (el llamador debe eliminarlo)
     */
    public function generarDocx(int $contratoId, string $tipo, ?string $firmaPng, ?string $huellaPng, ?string $fechaActa = null): string
    {
        $this->validarTipo($tipo);
        $contrato = $this->cargarContrato($contratoId);

        $temporales = [];
        try {
            $plantilla = new DocumentTemplate(self::PLANTILLAS[$tipo]);
            $variables = $this->variables($contrato, $tipo, $fechaActa);
            unset($variables['FIRMA_ARRENDATARIO'], $variables['HUELLA_ARRENDATARIO']);
            $variables = FirmaArrendador::excluir($variables);
            $plantilla->setValues($variables);

            $tp = $plantilla->getTemplateProcessor();

            // Firma y huella del arrendador: por defecto en contrato y acta
            FirmaArrendador::aplicar($tp, self::dirTemp(), $temporales);

            if ($firmaPng !== null && is_file($firmaPng)) {
                $img = self::nuevoTemp('png', $temporales);
                $this->preescalar($firmaPng, $img, self::FIRMA_W, self::FIRMA_H);
                $tp->setImageValue('FIRMA_ARRENDATARIO', ['path' => $img, 'width' => self::FIRMA_W, 'height' => self::FIRMA_H, 'ratio' => true]);
            } else {
                $tp->setValue('FIRMA_ARRENDATARIO', '');
            }

            if ($huellaPng !== null && is_file($huellaPng)) {
                $img = self::nuevoTemp('png', $temporales);
                $this->preescalar($huellaPng, $img, self::HUELLA_W, self::HUELLA_H);
                $tp->setImageValue('HUELLA_ARRENDATARIO', ['path' => $img, 'width' => self::HUELLA_W, 'height' => self::HUELLA_H, 'ratio' => false]);
            } else {
                $tp->setValue('HUELLA_ARRENDATARIO', '');
            }

            $salida = self::nuevoTempPersistente('docx');
            $plantilla->save($salida);
            return $salida;
        } finally {
            self::limpiar($temporales);
        }
    }

    /** Ruta temporal que NO se borra en generarDocx (la limpia el llamador) */
    private static function nuevoTempPersistente(string $extension): string
    {
        return self::dirTemp() . '/firma_' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    /**
     * Logo del encabezado reducido (máx. 400 px de ancho), cacheado en
     * storage/firmas/_logo_header.png. El original (2 MB) se extrae del
     * encabezado de la plantilla del contrato.
     */
    public function rutaLogo(): ?string
    {
        $destino = self::dirBase() . '/_logo_header.png';
        $plantilla = ROOT_PATH . '/docus/' . self::PLANTILLAS['contrato'];

        if (is_file($destino) && filemtime($destino) >= filemtime($plantilla)) {
            return $destino;
        }

        $zip = new ZipArchive();
        if ($zip->open($plantilla) !== true) return null;
        $png = $zip->getFromName('word/media/image1.png');
        $zip->close();
        if ($png === false) return null;

        $src = @imagecreatefromstring($png);
        if (!$src) return null;

        $sw = imagesx($src);
        $sh = imagesy($src);
        $nw = min(self::LOGO_MAX_ANCHO, $sw);
        $nh = max(1, (int) round($sh * $nw / $sw));

        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
        imagepng($out, $destino, 9);

        return $destino;
    }

    /**
     * Convierte un DOCX en PDF (con logo en cada página). Inserta un salto de página
     * antes del título de firmas (solo en la copia usada para el PDF).
     */
    private function docxAPdf(string $docx, array &$temporales): string
    {
        Settings::setPdfRendererName(Settings::PDF_RENDERER_TCPDF);
        Settings::setPdfRendererPath(ROOT_PATH . '/vendor/tcpdf');
        FirmaTcpdf::$logoPath = $this->rutaLogo();

        $copia = self::nuevoTemp('docx', $temporales);
        copy($docx, $copia);

        $zip = new ZipArchive();
        if ($zip->open($copia) !== true) throw new Exception('No se pudo abrir el DOCX temporal');
        $xml = $zip->getFromName('word/document.xml');
        $enTitulo = '(?:(?!</w:p>).)*?<w:t>FIRMAS';
        // Los párrafos vacíos justo antes del título son relleno pensado para Word;
        // en el PDF desbordan y generan una página en blanco, así que se quitan.
        $xml2 = preg_replace('#(?:<w:p [^>]*>(?:<w:pPr>(?:(?!</w:pPr>).)*</w:pPr>)?</w:p>\s*)+(?=<w:p [^>]*><w:pPr><w:keepNext/>' . $enTitulo . ')#s', '', $xml, 1);
        $xml2 = preg_replace('#(<w:p [^>]*><w:pPr><w:keepNext/>)(?=' . $enTitulo . ')#s', '$1<w:pageBreakBefore/>', $xml2 ?? $xml, 1);
        if ($xml2 !== null) $zip->addFromString('word/document.xml', $xml2);
        $zip->close();

        $pw = IOFactory::load($copia);
        $writer = new FirmaPdfRenderer($pw);
        $writer->setFont('dejavusans');

        $pdf = self::nuevoTemp('pdf', $temporales);
        $writer->save($pdf);
        return $pdf;
    }

    /**
     * Genera los PDF pedidos y los une en uno solo (FPDI).
     *
     * @param string[] $tipos Por ejemplo ['contrato', 'acta']
     * @param array|null $paginaEvidencia Pares clave => valor para la página
     *        "Constancia de firma electrónica" (se agrega al final)
     * @param string|null $fechaActa FECHA_ACTA del acta (d/m/Y); null = hoy
     * @return string Ruta del PDF en storage/firmas/<contrato_id>/
     */
    public function generarPdf(int $contratoId, array $tipos, ?string $firmaPng, ?string $huellaPng, ?array $paginaEvidencia = null, ?string $fechaActa = null): string
    {
        $tipos = $this->normalizarTipos($tipos);

        // Con API key: CloudConvert (PDF idéntico al Word). Si falla o no hay key: respaldo local básico.
        $key = defined('CLOUDCONVERT_API_KEY') ? (string) CLOUDCONVERT_API_KEY : '';
        if ($key !== '') {
            try {
                $ruta = $this->generarPdfCloudConvert($contratoId, $tipos, $firmaPng, $huellaPng, $paginaEvidencia, $fechaActa, $key);
                $this->modo = 'cloudconvert';
                return $ruta;
            } catch (Throwable $e) {
                error_log('CloudConvert no disponible, se usa el PDF básico: ' . $e->getMessage());
            }
        }

        $this->modo = 'basico';
        return $this->generarPdfBasico($contratoId, $tipos, $firmaPng, $huellaPng, $paginaEvidencia, $fechaActa);
    }

    /** Valida los tipos y los deja en el orden canónico (contrato, acta, pagaré, carta) */
    private function normalizarTipos(array $tipos): array
    {
        if (!$tipos) throw new Exception('Indique al menos un documento');
        foreach ($tipos as $t) $this->validarTipo($t);
        return array_values(array_intersect(self::TIPOS, $tipos));
    }

    /**
     * PDF vía CloudConvert: cada DOCX se convierte a PDF y se une con la constancia (TCPDF).
     */
    private function generarPdfCloudConvert(int $contratoId, array $tipos, ?string $firmaPng, ?string $huellaPng, ?array $paginaEvidencia, ?string $fechaActa, string $apiKey): string
    {
        $temporales = [];
        try {
            $docx = [];
            foreach ($tipos as $tipo) {
                $ruta = $this->generarDocx($contratoId, $tipo, $firmaPng, $huellaPng, $fechaActa);
                $temporales[] = $ruta;
                $docx[] = ['path' => $ruta, 'filename' => $tipo . '.docx'];
            }

            $constancia = null;
            if ($paginaEvidencia !== null) {
                $constancia = $this->pdfConstancia($paginaEvidencia, $firmaPng, $huellaPng, $temporales);
            }

            $pdf = (new CloudConvertClient($apiKey))->convertirYUnir($docx, $constancia);

            $salida = self::dirContrato($contratoId) . '/pdf_' . bin2hex(random_bytes(6)) . '.pdf';
            if (file_put_contents($salida, $pdf) === false) throw new Exception('No se pudo guardar el PDF');
            return $salida;
        } finally {
            self::limpiar($temporales);
        }
    }

    /** Página de constancia como PDF independiente (TCPDF, con logo) */
    private function pdfConstancia(array $datos, ?string $firmaPng, ?string $huellaPng, array &$temporales): string
    {
        $pdf = new \TCPDF('P', 'pt', 'LETTER');
        $pdf->setFontSubsetting(true);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $this->paginaEvidencia($pdf, $datos, $firmaPng, $huellaPng, $temporales);

        $ruta = self::nuevoTemp('pdf', $temporales);
        $pdf->Output($ruta, 'F');
        return $ruta;
    }

    /** Respaldo local (PhpWord + TCPDF + FPDI): el diseño no es idéntico al Word */
    private function generarPdfBasico(int $contratoId, array $tipos, ?string $firmaPng, ?string $huellaPng, ?array $paginaEvidencia, ?string $fechaActa): string
    {

        $temporales = [];
        try {
            $pdfs = [];
            foreach ($tipos as $tipo) {
                $docx = $this->generarDocx($contratoId, $tipo, $firmaPng, $huellaPng, $fechaActa);
                $temporales[] = $docx;
                $pdfs[] = $this->docxAPdf($docx, $temporales);
            }

            $merge = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'pt', 'LETTER');
            $merge->setFontSubsetting(true);
            $merge->setPrintHeader(false);
            $merge->setPrintFooter(false);
            $merge->SetAutoPageBreak(false);

            foreach ($pdfs as $pdf) {
                $paginas = $merge->setSourceFile($pdf);
                for ($i = 1; $i <= $paginas; $i++) {
                    $tpl = $merge->importPage($i);
                    $size = $merge->getTemplateSize($tpl);
                    $merge->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $merge->useTemplate($tpl);
                }
            }

            if ($paginaEvidencia !== null) {
                $this->paginaEvidencia($merge, $paginaEvidencia, $firmaPng, $huellaPng, $temporales);
            }

            $salida = self::dirContrato($contratoId) . '/pdf_' . bin2hex(random_bytes(6)) . '.pdf';
            $merge->Output($salida, 'F');
            return $salida;
        } finally {
            self::limpiar($temporales);
        }
    }

    /**
     * Agrega la página "Constancia de firma electrónica".
     */
    private function paginaEvidencia(\TCPDF $pdf, array $datos, ?string $firmaPng, ?string $huellaPng, array &$temporales): void
    {
        $pdf->SetAutoPageBreak(true, 40);
        $pdf->AddPage('P', 'LETTER');
        $m = $pdf->getMargins();
        $anchoUtil = $pdf->getPageWidth() - $m['left'] - $m['right'];

        $logo = $this->rutaLogo();
        if ($logo) {
            FirmaTcpdf::$logoPath = $logo;
            FirmaTcpdf::dibujarLogo($pdf);
        }

        $pdf->SetY(FirmaTcpdf::MARGEN_SUPERIOR);
        $pdf->SetFont('dejavusans', 'B', 15);
        $pdf->Cell(0, 24, 'Constancia de firma electrónica', 0, 1, 'L');
        $pdf->SetDrawColor(245, 124, 0);
        $pdf->SetLineWidth(1.5);
        $pdf->Line($m['left'], $pdf->GetY() + 2, $m['left'] + $anchoUtil, $pdf->GetY() + 2);
        $pdf->Ln(12);

        $wClave = 150;
        $pdf->SetLineWidth(0.5);
        $pdf->SetDrawColor(210, 210, 210);
        foreach ($datos as $clave => $valor) {
            $y = $pdf->GetY();
            $pdf->SetFont('dejavusans', 'B', 9);
            $hClave = $pdf->getStringHeight($wClave, (string) $clave);
            $pdf->SetFont('dejavusans', '', 9);
            $hValor = $pdf->getStringHeight($anchoUtil - $wClave, (string) $valor);
            $h = max($hClave, $hValor) + 6;

            if ($y + $h > $pdf->getPageHeight() - 40) {
                $pdf->AddPage('P', 'LETTER');
                $y = $pdf->GetY();
            }

            $pdf->SetFont('dejavusans', 'B', 9);
            $pdf->MultiCell($wClave, $h, (string) $clave, 'B', 'L', false, 0, $m['left'], $y, true, 0, false, true, $h, 'M');
            $pdf->SetFont('dejavusans', '', 9);
            $pdf->MultiCell($anchoUtil - $wClave, $h, (string) $valor, 'B', 'L', false, 1, $m['left'] + $wClave, $y, true, 0, false, true, $h, 'M');
        }

        $imagenes = [];
        if ($firmaPng !== null && is_file($firmaPng)) $imagenes['Firma'] = [$firmaPng, 200, 70];
        if ($huellaPng !== null && is_file($huellaPng)) $imagenes['Huella dactilar'] = [$huellaPng, 90, 115];

        if ($imagenes) {
            $pdf->Ln(18);
            $altoMax = max(array_map(fn($i) => $i[2], $imagenes)) + 30;
            if ($pdf->GetY() + $altoMax > $pdf->getPageHeight() - 40) {
                $pdf->AddPage('P', 'LETTER');
            }
            $y = $pdf->GetY();
            $x = $m['left'];
            foreach ($imagenes as $titulo => [$ruta, $w, $h]) {
                $pdf->SetFont('dejavusans', 'B', 9);
                $pdf->SetXY($x, $y);
                $pdf->Cell($w, 14, $titulo, 0, 0, 'L');

                // Se reescala a PNG para que TCPDF acepte cualquier formato de origen
                $tmp = self::nuevoTemp('png', $temporales);
                $this->preescalar($ruta, $tmp, (int) ($w * 3), (int) ($h * 3));
                $pdf->Image($tmp, $x, $y + 16, $w, $h, 'PNG');
                $pdf->SetDrawColor(210, 210, 210);
                $pdf->Rect($x, $y + 16, $w, $h);
                $x += $w + 40;
            }
        }
    }

    /** Tamaño final de la huella en px */
    private const HUELLA_SALIDA_W = 350;
    private const HUELLA_SALIDA_H = 450;
    private const HUELLA_MAX_BYTES = 3145728;

    /**
     * Procesa la imagen de la huella y devuelve un PNG de 350x450.
     *
     * origen "foto": escala de grises, estirado de contraste y píxeles claros
     * (> ~200) a transparentes, para que quede solo la tinta.
     * origen "lector": solo redimensiona.
     *
     * @throws Exception con mensaje apto para el usuario
     */
    public function procesarHuella(string $dataUrl, string $origen): string
    {
        if (!preg_match('#^data:image/(png|jpeg);base64,#', $dataUrl, $m)) {
            throw new FirmaException('La imagen de la huella debe ser PNG o JPEG.');
        }
        $binario = base64_decode(substr($dataUrl, strlen($m[0])), true);
        if ($binario === false || $binario === '') throw new FirmaException('La imagen de la huella no es válida.');
        if (strlen($binario) > self::HUELLA_MAX_BYTES) throw new FirmaException('La imagen de la huella supera los 3 MB.');

        $info = @getimagesizefromstring($binario);
        if (!$info || $info[0] < 20 || $info[1] < 20 || $info[0] > 2000 || $info[1] > 2000) {
            throw new FirmaException('La imagen de la huella no es válida o supera 2000x2000 px.');
        }
        $src = @imagecreatefromstring($binario);
        if (!$src) throw new FirmaException('La imagen de la huella no es válida.');

        $W = self::HUELLA_SALIDA_W;
        $H = self::HUELLA_SALIDA_H;
        $sw = imagesx($src);
        $sh = imagesy($src);

        $out = imagecreatetruecolor($W, $H);
        imagealphablending($out, false);
        imagesavealpha($out, true);

        if ($origen === 'foto') {
            // Recorte centrado (cover) a 7:9; el recortador del cliente ya entrega esa proporción
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            $esc = max($W / $sw, $H / $sh);
            $cw = (int) round($W / $esc);
            $ch = (int) round($H / $esc);
            imagecopyresampled($out, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $W, $H, $cw, $ch);

            // Luminancia
            $lum = [];
            for ($y = 0; $y < $H; $y++) {
                for ($x = 0; $x < $W; $x++) {
                    $c = imagecolorat($out, $x, $y);
                    $lum[$y * $W + $x] = 0.299 * (($c >> 16) & 0xFF) + 0.587 * (($c >> 8) & 0xFF) + 0.114 * ($c & 0xFF);
                }
            }

            // Aplanado de iluminación: se estima el fondo (percentil 90 por bloque de 25 px,
            // dilatado 3x3 y con interpolación bilineal) y se divide la imagen por él,
            // para que una foto con luz despareja no deje manchas grises.
            $bs = 25;
            $gw = (int) ceil($W / $bs);
            $gh = (int) ceil($H / $bs);
            $grid = [];
            for ($gy = 0; $gy < $gh; $gy++) {
                for ($gx = 0; $gx < $gw; $gx++) {
                    $vals = [];
                    for ($y = $gy * $bs; $y < min($H, ($gy + 1) * $bs); $y++) {
                        for ($x = $gx * $bs; $x < min($W, ($gx + 1) * $bs); $x++) $vals[] = $lum[$y * $W + $x];
                    }
                    sort($vals);
                    $grid[$gy][$gx] = $vals[(int) (count($vals) * 0.9)];
                }
            }
            $dil = [];
            for ($gy = 0; $gy < $gh; $gy++) {
                for ($gx = 0; $gx < $gw; $gx++) {
                    $mx = 0;
                    for ($dy = -1; $dy <= 1; $dy++) {
                        for ($dx = -1; $dx <= 1; $dx++) {
                            $yy = $gy + $dy; $xx = $gx + $dx;
                            if ($yy >= 0 && $yy < $gh && $xx >= 0 && $xx < $gw) $mx = max($mx, $grid[$yy][$xx]);
                        }
                    }
                    $dil[$gy][$gx] = max(1, $mx);
                }
            }
            $hist = array_fill(0, 256, 0);
            for ($y = 0; $y < $H; $y++) {
                $fy = max(0, min($gh - 1, ($y + 0.5) / $bs - 0.5));
                $y0 = (int) floor($fy); $y1 = min($gh - 1, $y0 + 1); $ty = $fy - $y0;
                for ($x = 0; $x < $W; $x++) {
                    $fx = max(0, min($gw - 1, ($x + 0.5) / $bs - 0.5));
                    $x0 = (int) floor($fx); $x1 = min($gw - 1, $x0 + 1); $tx = $fx - $x0;
                    $bg = ($dil[$y0][$x0] * (1 - $tx) + $dil[$y0][$x1] * $tx) * (1 - $ty)
                        + ($dil[$y1][$x0] * (1 - $tx) + $dil[$y1][$x1] * $tx) * $ty;
                    $v = (int) round(min(255, 255 * $lum[$y * $W + $x] / max(1, $bg)));
                    $lum[$y * $W + $x] = $v;
                    $hist[$v]++;
                }
            }
            // Estirado del histograma entre los percentiles 1% y 99%
            $total = $W * $H;
            $acum = 0; $bajo = 0; $alto = 255;
            for ($i = 0; $i < 256; $i++) { $acum += $hist[$i]; if ($acum >= $total * 0.01) { $bajo = $i; break; } }
            $acum = 0;
            for ($i = 255; $i >= 0; $i--) { $acum += $hist[$i]; if ($acum >= $total * 0.01) { $alto = $i; break; } }
            if ($alto - $bajo < 10) { $bajo = max(0, $bajo - 5); $alto = min(255, $alto + 5); }
            $rango = max(1, $alto - $bajo);

            // Claros (>= 200) -> transparentes, con un borde suave entre 170 y 200
            for ($y = 0; $y < $H; $y++) {
                for ($x = 0; $x < $W; $x++) {
                    $v = (int) round(255 * ($lum[$y * $W + $x] - $bajo) / $rango);
                    $v = max(0, min(255, $v));
                    if ($v >= 200) $alpha = 127;
                    elseif ($v <= 170) $alpha = 0;
                    else $alpha = (int) round(127 * ($v - 170) / 30);
                    imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $v, $v, $v, $alpha));
                }
            }
        } else {
            // Lector: solo redimensionar (sin deformar), con fondo transparente
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
            $esc = min($W / $sw, $H / $sh);
            $nw = max(1, (int) round($sw * $esc));
            $nh = max(1, (int) round($sh * $esc));
            imagecopyresampled($out, $src, (int) (($W - $nw) / 2), (int) (($H - $nh) / 2), 0, 0, $nw, $nh, $sw, $sh);
        }

        ob_start();
        imagepng($out);
        $png = (string) ob_get_clean();
        return $png;
    }

    /**
     * Genera el PDF final firmado (los documentos de la solicitud con firma y huella + constancia)
     * de una solicitud y lo guarda como copia_path, borrando el anterior.
     *
     * @return string Ruta relativa a STORAGE_PATH
     */
    public function generarCopiaFirmada(int $firmaId): string
    {
        $db = Database::getInstance();
        $f = $db->query(
            "SELECT f.*, u.nombre AS huella_usuario FROM contrato_firmas f
             LEFT JOIN usuarios u ON u.id = f.huella_registrada_por WHERE f.id = ?",
            [$firmaId]
        )->fetch();

        if (!$f || $f['estado'] !== 'firmado' || !$f['firma_path'] || !$f['huella_path']) {
            throw new Exception('La solicitud no tiene firma y huella registradas');
        }

        $contratoId = (int) $f['contrato_id'];

        // La copia debe reflejar exactamente lo que firmó el cliente
        if (!hash_equals((string) $f['hash_documento'], $this->hashDocumento($contratoId))) {
            throw new FirmaException('El contrato cambió después de la firma; no se puede generar la copia.');
        }

        $contrato = $this->cargarContrato($contratoId);
        $firmaAbs = STORAGE_PATH . '/' . $f['firma_path'];
        $huellaAbs = STORAGE_PATH . '/' . $f['huella_path'];
        if (!is_file($firmaAbs) || !is_file($huellaAbs)) throw new Exception('Faltan los archivos de firma o huella');

        $cli = $contrato['cliente'];
        $origenes = ['foto' => 'fotografía de almohadilla', 'lector' => 'lector de huella'];
        $evidencia = [
            'Contrato N.°' => $contrato['numero'],
            'Firmante' => $cli['nombre'],
            'Documento verificado' => ($cli['tipo_doc'] ?? 'CC') . ' ' . ($f['doc_verificado'] ?? ''),
            'Canal de envío' => $f['canal'] === 'whatsapp' ? 'WhatsApp' : 'Mostrador',
            'Fecha y hora de la firma' => date('d/m/Y H:i:s', strtotime($f['firmado_en'])) . ' (America/Bogota)',
            'Dirección IP' => $f['ip'] ?? '-',
            'Dispositivo (user agent)' => $f['user_agent'] ?? '-',
            'Documentos firmados' => implode(', ', array_map(fn($t) => self::NOMBRES[$t], self::tiposDe($f))),
            'Aceptación de los documentos' => $f['acepta_terminos'] ? 'Sí' : 'No',
            'Autorización de datos personales (Ley 1581 de 2012)' => $f['acepta_datos'] ? 'Sí' : 'No',
            'Huella registrada' => date('d/m/Y H:i', strtotime($f['huella_registrada_en'])) . ' por ' . ($f['huella_usuario'] ?? '-')
                . ' (origen: ' . ($origenes[$f['huella_origen']] ?? '-') . ')',
            'Huella digital del documento (SHA-256)' => $f['hash_documento'] ?? '-',
        ];

        $tmp = $this->generarPdf(
            $contratoId,
            self::tiposDe($f),
            $firmaAbs,
            $huellaAbs,
            $evidencia,
            date('d/m/Y', strtotime($f['firmado_en']))
        );

        $nombre = 'copia_' . $firmaId . '_' . time() . '.pdf';
        $destino = self::dirContrato($contratoId) . '/' . $nombre;
        rename($tmp, $destino);

        $viejo = $f['copia_path'] ? STORAGE_PATH . '/' . $f['copia_path'] : null;
        $db->query(
            "UPDATE contrato_firmas SET copia_path = ?, copia_modo = ? WHERE id = ?",
            ['firmas/' . $contratoId . '/' . $nombre, $this->modo, $firmaId]
        );
        if ($viejo && is_file($viejo) && realpath($viejo) !== realpath($destino)) @unlink($viejo);

        return 'firmas/' . $contratoId . '/' . $nombre;
    }

    /**
     * PDF de los documentos SIN firmas, cacheado por hash en storage/firmas/<id>/.
     * Se regenera si cambió hashDocumento() o la lista de documentos. Un PDF
     * "básico" (respaldo) se reintenta con CloudConvert cada 10 minutos como máximo.
     *
     * @param string[]|null $tipos Documentos de la solicitud; por defecto, los 4
     * @return string Ruta del PDF
     */
    public function pdfSinFirmaCacheado(int $contratoId, ?array $tipos = null): string
    {
        $tipos = $this->normalizarTipos($tipos ?? self::TIPOS);
        $dir = self::dirContrato($contratoId);
        $base = $dir . '/documento_sinfirma_' . substr($this->hashDocumento($contratoId), 0, 16) . '_' . substr(md5(implode(',', $tipos)), 0, 6);
        $cc = $base . '_cloudconvert.pdf';
        $basico = $base . '_basico.pdf';
        $hayKey = defined('CLOUDCONVERT_API_KEY') && (string) CLOUDCONVERT_API_KEY !== '';

        if (is_file($cc)) return $cc;
        if (is_file($basico) && (!$hayKey || time() - filemtime($basico) < 600)) return $basico;

        $generado = $this->generarPdf($contratoId, $tipos, null, null);
        $destino = $this->modo === 'cloudconvert' ? $cc : $basico;
        rename($generado, $destino);

        foreach (glob($dir . '/documento_sinfirma_*.pdf') ?: [] as $viejo) {
            if ($viejo !== $destino && realpath($viejo) !== realpath($destino)) @unlink($viejo);
        }
        return $destino;
    }

    /** Nombres legibles de los documentos */
    public const NOMBRES = [
        'contrato' => 'contrato de arrendamiento',
        'acta' => 'acta de entrega técnica',
        'pagare' => 'pagaré',
        'carta' => 'carta de instrucciones',
    ];

    /**
     * Documentos de una solicitud (columna `documentos`), en orden canónico.
     * Si la lista está vacía o es inválida, se asumen los 4.
     */
    public static function tiposDe(array $firma): array
    {
        $lista = array_filter(array_map('trim', explode(',', (string) ($firma['documentos'] ?? ''))));
        $tipos = array_values(array_intersect(self::TIPOS, $lista));
        return $tipos ?: self::TIPOS;
    }

    /**
     * Firma y huella a incluir al imprimir un documento ("Documentos a Imprimir"), o null si
     * no aplica: no hay firma vigente, el tipo no está en la solicitud, o el contrato cambió
     * después de enviar a firma (hash distinto).
     *
     * @return array{firma:string, huella:?string, fecha:string}|null
     */
    public function firmaParaImpresion(int $contratoId, string $tipo): ?array
    {
        $f = $this->firmaValida($contratoId);
        if ($f === null || !in_array($tipo, self::tiposDe($f), true)) return null;

        $firma = STORAGE_PATH . '/' . $f['firma_path'];
        $huella = $f['huella_path'] ? STORAGE_PATH . '/' . $f['huella_path'] : null;

        return [
            'firma' => $firma,
            'huella' => ($huella !== null && is_file($huella)) ? $huella : null,
            'fecha' => date('d/m/Y', strtotime($f['firmado_en'])),
        ];
    }

    /**
     * Solicitud firmada vigente del contrato cuyo hash coincide con el contenido actual.
     */
    public function firmaValida(int $contratoId): ?array
    {
        $f = FirmaModel::vigentePorContrato($contratoId);
        if (!$f || $f['estado'] !== 'firmado' || empty($f['firma_path']) || !is_file(STORAGE_PATH . '/' . $f['firma_path'])) return null;
        if (!hash_equals((string) $f['hash_documento'], $this->hashDocumento($contratoId))) return null;
        return $f;
    }

    /**
     * sha256 reproducible de las variables de los 4 documentos + las 4 plantillas.
     * FECHA_ACTA se excluye (es la fecha de impresión y cambia cada día).
     */
    public function hashDocumento(int $contratoId): string
    {
        $contrato = $this->cargarContrato($contratoId);

        $acta = DocumentoVariables::variablesActa($contrato, '');
        unset($acta['FECHA_ACTA']);

        // Pagaré y carta fechan con "hoy"; para un hash reproducible se fechan con el inicio del contrato
        $fijo = strtotime($contrato['fecha_inicio']);

        $datos = [
            'contrato' => DocumentoVariables::variablesContrato($contrato),
            'acta' => $acta,
            'pagare' => DocumentoVariables::variablesPagare($contrato, $fijo),
            'carta' => DocumentoVariables::variablesCarta($contrato, $fijo),
            'plantillas' => [],
        ];
        foreach (self::PLANTILLAS as $tipo => $archivo) {
            $datos['plantillas'][$tipo] = hash_file('sha256', ROOT_PATH . '/docus/' . $archivo);
        }

        return hash('sha256', self::jsonCanonico($datos));
    }

    /** JSON con llaves ordenadas recursivamente */
    private static function jsonCanonico(array $datos): string
    {
        $ordenar = function (array $a) use (&$ordenar): array {
            foreach ($a as $k => $v) {
                if (is_array($v)) $a[$k] = $ordenar($v);
            }
            if (!array_is_list($a)) ksort($a, SORT_STRING);
            return $a;
        };

        return json_encode($ordenar($datos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
