<?php
/**
 * DocumentTemplate - Helper para procesar plantillas DOCX
 *
 * Permite cargar plantillas .docx desde la carpeta docus/
 * y reemplazar variables con datos reales
 */

use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\Settings;

class DocumentTemplate
{
    private string $templatePath;
    private ?TemplateProcessor $template = null;

    /**
     * Constructor
     *
     * @param string $templateName Nombre del archivo de plantilla (sin ruta)
     * @throws Exception Si la plantilla no existe
     */
    public function __construct(string $templateName)
    {
        $this->templatePath = ROOT_PATH . '/docus/' . $templateName;

        if (!file_exists($this->templatePath)) {
            throw new Exception("Plantilla no encontrada: {$templateName}");
        }

        // Escapar &, <, > y comillas en los valores: sin esto un nombre como
        // "Pérez & Hijos <SAS>" rompe el XML del DOCX (documento corrupto)
        Settings::setOutputEscapingEnabled(true);

        // Cargar la plantilla
        $this->template = new TemplateProcessor($this->templatePath);
    }

    /**
     * Reemplazar una variable en la plantilla
     *
     * @param string $variable Nombre de la variable (sin llaves)
     * @param string $value Valor a reemplazar
     * @return self
     */
    public function setValue(string $variable, string $value): self
    {
        if ($this->template) {
            $this->template->setValue($variable, $value);
        }
        return $this;
    }

    /**
     * Reemplazar múltiples variables de una vez
     *
     * @param array $variables Array asociativo de variables y valores
     * @return self
     */
    public function setValues(array $variables): self
    {
        foreach ($variables as $variable => $value) {
            $this->setValue($variable, $value);
        }
        return $this;
    }

    /**
     * Clonar una fila en una tabla de la plantilla
     *
     * @param string $variable Nombre de la variable en la fila a clonar
     * @param int $count Número de filas a crear
     * @return self
     */
    public function cloneRow(string $variable, int $count): self
    {
        if ($this->template) {
            $this->template->cloneRow($variable, $count);
        }
        return $this;
    }

    /**
     * Obtener el procesador de plantillas subyacente
     *
     * @return TemplateProcessor|null
     */
    public function getTemplateProcessor(): ?TemplateProcessor
    {
        return $this->template;
    }

    /**
     * Guardar el documento procesado
     *
     * @param string $outputPath Ruta donde guardar el archivo
     * @return string Ruta del archivo guardado
     */
    public function save(string $outputPath): string
    {
        if ($this->template) {
            $this->template->saveAs($outputPath);
        }
        return $outputPath;
    }

    /**
     * Convertir DOCX a PDF usando LibreOffice (si está disponible)
     *
     * @param string $docxPath Ruta del archivo DOCX
     * @param string $outputDir Directorio de salida para el PDF
     * @return string|false Ruta del PDF generado o false si falla
     */
    public static function convertToPDF(string $docxPath, string $outputDir): string|false
    {
        // Verificar si LibreOffice está instalado
        $libreOfficePath = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';

        if (!file_exists($libreOfficePath)) {
            // Intentar con la ruta alternativa
            $libreOfficePath = 'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe';
        }

        if (!file_exists($libreOfficePath)) {
            return false; // LibreOffice no disponible
        }

        // Comando para convertir DOCX a PDF (rutas escapadas: nunca deben
        // interpolarse crudas en un exec(), aunque hoy ningún controlador
        // llama a este método con datos de usuario)
        $command = sprintf(
            '%s --headless --convert-to pdf --outdir %s %s',
            escapeshellarg($libreOfficePath),
            escapeshellarg($outputDir),
            escapeshellarg($docxPath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode === 0) {
            // Construir ruta del PDF generado
            $pdfPath = $outputDir . '/' . pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';
            return file_exists($pdfPath) ? $pdfPath : false;
        }

        return false;
    }

    /**
     * Descargar el archivo para el navegador
     *
     * @param string $filePath Ruta del archivo
     * @param string $filename Nombre que se mostrará al usuario
     * @return void
     */
    public static function download(string $filePath, string $filename): void
    {
        if (!file_exists($filePath)) {
            throw new Exception("Archivo no encontrado");
        }

        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $contentType = match($extension) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            default => 'application/octet-stream'
        };

        header('Content-Type: ' . $contentType);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
