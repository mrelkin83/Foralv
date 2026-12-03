<?php
/**
 * Renderer PDF propio para PhpWord (basado en el writer TCPDF).
 *
 * El writer TCPDF de PhpWord no dibuja el encabezado de la plantilla y fuerza
 * setFontSubsetting(false) (PDF de ~800 KB por la fuente DejaVu completa).
 * Este renderer: activa el subsetting, usa tamaño Carta (el de las plantillas),
 * y estampa el logo en la parte superior de CADA página reservando el margen.
 */

/**
 * Instancia TCPDF con encabezado de logo.
 */
class FirmaTcpdf extends \TCPDF
{
    /** Ruta del logo reducido; si es null o no existe, no se dibuja */
    public static ?string $logoPath = null;

    /** Ancho del logo en puntos */
    public const LOGO_ANCHO = 150;

    /** Posición vertical del logo en puntos */
    public const LOGO_Y = 20;

    /** Margen superior del contenido (deja libre el logo) en puntos */
    public const MARGEN_SUPERIOR = 80;

    public function Header()
    {
        self::dibujarLogo($this);
    }

    public static function dibujarLogo(\TCPDF $pdf): void
    {
        if (self::$logoPath !== null && is_file(self::$logoPath)) {
            $pdf->Image(self::$logoPath, $pdf->getMargins()['left'], self::LOGO_Y, self::LOGO_ANCHO, 0, 'PNG', '', '', false, 300, '', false, false, 0, false, false, false);
        }
    }
}

class FirmaPdfRenderer extends \PhpOffice\PhpWord\Writer\PDF\TCPDF
{
    protected function createExternalWriterInstance($orientation, $unit, $paperSize)
    {
        $instance = new FirmaTcpdf($orientation, $unit, 'LETTER');

        if ($this->getFont()) {
            $instance->setFont($this->getFont(), $instance->getFontStyle(), $instance->getFontSizePt());
        }

        return $instance;
    }

    public function save(string $filename): void
    {
        $fileHandle = $this->prepareForSave($filename);

        $pdf = $this->createExternalWriterInstance('P', 'pt', 'LETTER');
        $pdf->setFontSubsetting(true);
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(false);
        $m = $pdf->getMargins();
        $pdf->SetMargins($m['left'], FirmaTcpdf::MARGEN_SUPERIOR, $m['right']);
        $pdf->SetHeaderMargin(FirmaTcpdf::LOGO_Y);
        $pdf->SetFont($this->getFont());
        $this->prepareToWrite($pdf);
        $pdf->writeHTML($this->getContent());

        $docProps = $this->getPhpWord()->getDocInfo();
        $pdf->SetTitle($docProps->getTitle());
        $pdf->SetAuthor($docProps->getCreator());
        $pdf->SetSubject($docProps->getSubject());
        $pdf->SetKeywords($docProps->getKeywords());
        $pdf->SetCreator($docProps->getCreator());

        fwrite($fileHandle, $pdf->Output($filename, 'S'));

        $this->restoreStateAfterSave($fileHandle);
    }
}
