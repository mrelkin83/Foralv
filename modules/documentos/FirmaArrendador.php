<?php
/**
 * FirmaArrendador - Inserta por defecto la firma y la huella del arrendador
 * (propietario de la empresa) en las plantillas que tienen su bloque de firma
 * (contrato y acta).
 *
 * Las imágenes viven en storage/empresa/ (EMPRESA_FIRMA_PATH / EMPRESA_HUELLA_PATH).
 * Si el archivo no existe o la plantilla no tiene el placeholder, no se rompe nada:
 * el placeholder queda vacío.
 */

use PhpOffice\PhpWord\TemplateProcessor;

class FirmaArrendador
{
    /** Tamaño (px) de las imágenes; PhpWord ignora width/height, por eso se preescalan */
    private const FIRMA_W = 180;
    private const FIRMA_H = 60;
    private const HUELLA_W = 70;
    private const HUELLA_H = 90;

    /** Placeholders que el llamador debe excluir de sus setValue de texto */
    public const VARIABLES = ['FIRMA_ARRENDADOR', 'HUELLA_ARRENDADOR'];

    /**
     * Quita del array de variables de texto los placeholders de imagen del arrendador.
     */
    public static function excluir(array $variables): array
    {
        foreach (self::VARIABLES as $v) unset($variables[$v]);
        return $variables;
    }

    /**
     * Inserta firma y huella del arrendador en el TemplateProcessor.
     *
     * @param string[] $temporales Se agregan las imágenes temporales creadas (el llamador las elimina)
     */
    public static function aplicar(TemplateProcessor $tp, string $dirTemp, array &$temporales): void
    {
        $presentes = $tp->getVariables();

        $items = [
            'FIRMA_ARRENDADOR' => [defined('EMPRESA_FIRMA_PATH') ? EMPRESA_FIRMA_PATH : null, self::FIRMA_W, self::FIRMA_H],
            'HUELLA_ARRENDADOR' => [defined('EMPRESA_HUELLA_PATH') ? EMPRESA_HUELLA_PATH : null, self::HUELLA_W, self::HUELLA_H],
        ];

        foreach ($items as $var => [$ruta, $w, $h]) {
            if (!in_array($var, $presentes, true)) continue;

            $img = null;
            if ($ruta !== null && is_file($ruta)) {
                if (!is_dir($dirTemp)) mkdir($dirTemp, 0755, true);
                $img = $dirTemp . '/arrendador_' . bin2hex(random_bytes(8)) . '.png';
                $temporales[] = $img;
                try {
                    self::preescalar($ruta, $img, $w, $h);
                } catch (Throwable $e) {
                    error_log('Firma del arrendador: ' . $e->getMessage());
                    $img = null;
                }
            }

            if ($img !== null) {
                $tp->setImageValue($var, ['path' => $img, 'width' => $w, 'height' => $h, 'ratio' => true]);
            } else {
                $tp->setValue($var, '');
            }
        }
    }

    /** Escala la imagen para que quepa en $ancho x $alto sin deformarla (PNG con transparencia) */
    private static function preescalar(string $origen, string $destino, int $ancho, int $alto): void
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
}
