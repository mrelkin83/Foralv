<?php
/**
 * CloudConvertClient - Cliente mínimo de CloudConvert API v2 (curl puro, sin SDK)
 *
 * Convierte varios DOCX a PDF y los une (junto con un PDF opcional) en un solo
 * job: import/base64 -> convert -> merge -> export/url.
 *
 * Para pruebas locales se puede apuntar a un servidor simulado definiendo
 * CLOUDCONVERT_BASE_URL (y opcionalmente CLOUDCONVERT_SYNC_URL). En producción
 * no se define y se usan las URL oficiales.
 *
 * La API key nunca se escribe en los logs.
 */
class CloudConvertClient
{
    private const BASE_URL = 'https://api.cloudconvert.com/v2';
    private const SYNC_URL = 'https://sync.api.cloudconvert.com/v2';

    /** Espera máxima del job en el servidor de CloudConvert, en segundos */
    private const ESPERA_JOB = 120;

    private string $apiKey;
    private string $baseUrl;
    private string $syncUrl;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
        $base = defined('CLOUDCONVERT_BASE_URL') ? rtrim((string) CLOUDCONVERT_BASE_URL, '/') : self::BASE_URL;
        $this->baseUrl = $base;
        $this->syncUrl = defined('CLOUDCONVERT_SYNC_URL')
            ? rtrim((string) CLOUDCONVERT_SYNC_URL, '/')
            : (defined('CLOUDCONVERT_BASE_URL') ? $base : self::SYNC_URL);
    }

    /**
     * Convierte los DOCX a PDF y los une en el orden dado; si hay un PDF de
     * constancia, va al final.
     *
     * @param array<int, array{path:string, filename:string}> $docx
     * @param string|null $constanciaPdf Ruta de un PDF ya generado
     * @return string Contenido binario del PDF resultante
     * @throws FirmaException
     */
    public function convertirYUnir(array $docx, ?string $constanciaPdf = null): string
    {
        if (!$docx) {
            throw new FirmaException('No hay documentos para convertir.');
        }

        $tareas = [];
        $entradasMerge = [];

        foreach (array_values($docx) as $i => $d) {
            $n = $i + 1;
            $contenido = @file_get_contents($d['path']);
            if ($contenido === false) {
                throw new FirmaException('No se pudo leer un documento para convertir.');
            }
            $tareas["import-$n"] = [
                'operation' => 'import/base64',
                'file' => base64_encode($contenido),
                'filename' => $d['filename'],
            ];
            $tareas["convert-$n"] = [
                'operation' => 'convert',
                'input' => "import-$n",
                'input_format' => 'docx',
                'output_format' => 'pdf',
            ];
            $entradasMerge[] = "convert-$n";
        }

        if ($constanciaPdf !== null) {
            $contenido = @file_get_contents($constanciaPdf);
            if ($contenido === false) {
                throw new FirmaException('No se pudo leer la constancia.');
            }
            $tareas['import-constancia'] = [
                'operation' => 'import/base64',
                'file' => base64_encode($contenido),
                'filename' => 'constancia.pdf',
            ];
            $entradasMerge[] = 'import-constancia';
        }

        $tareas['merge'] = [
            'operation' => 'merge',
            'input' => $entradasMerge,
            'output_format' => 'pdf',
            'filename' => 'documento.pdf',
        ];
        $tareas['export'] = [
            'operation' => 'export/url',
            'input' => 'merge',
        ];

        // 1) Crear el job
        $crear = $this->peticion('POST', $this->baseUrl . '/jobs', ['tasks' => $tareas], 60);
        $jobId = $crear['data']['id'] ?? null;
        if (!is_string($jobId) || $jobId === '') {
            $this->fallar('El job no devolvió un id', $crear);
        }

        // 2) Esperar a que termine (endpoint síncrono)
        $job = $this->peticion('GET', $this->syncUrl . '/jobs/' . rawurlencode($jobId), null, self::ESPERA_JOB + 15);
        $estado = $job['data']['status'] ?? '';
        if ($estado !== 'finished') {
            $this->fallar("El job terminó con estado '{$estado}'", $job, $this->mensajesDeTareas($job));
        }

        // 3) URL del archivo exportado
        $url = null;
        foreach ($job['data']['tasks'] ?? [] as $t) {
            if (($t['operation'] ?? '') === 'export/url' && ($t['status'] ?? '') === 'finished') {
                $url = $t['result']['files'][0]['url'] ?? null;
            }
        }
        if (!is_string($url) || $url === '') {
            $this->fallar('El job no trae la URL del archivo', $job);
        }

        // 4) Descargar (la URL es de almacenamiento; no se envía la API key)
        $pdf = $this->descargar($url);
        if (strncmp($pdf, '%PDF', 4) !== 0) {
            error_log('CloudConvert: el archivo descargado no es un PDF (' . strlen($pdf) . ' bytes)');
            throw new FirmaException('El servicio de conversión devolvió un archivo no válido.');
        }

        return $pdf;
    }

    // ───────────────────────── HTTP ─────────────────────────

    private function peticion(string $metodo, string $url, ?array $cuerpo, int $timeout): array
    {
        $ch = curl_init($url);
        $cabeceras = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ];
        $opciones = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($metodo === 'POST') {
            $cabeceras[] = 'Content-Type: application/json';
            $opciones[CURLOPT_POST] = true;
            $opciones[CURLOPT_POSTFIELDS] = json_encode($cuerpo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $opciones[CURLOPT_HTTPHEADER] = $cabeceras;
        curl_setopt_array($ch, $opciones);

        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($respuesta === false) {
            error_log("CloudConvert: error de red ({$metodo}, curl {$errno}): {$error}");
            throw new FirmaException('No se pudo contactar el servicio de conversión.');
        }

        $json = json_decode((string) $respuesta, true);
        if ($codigo < 200 || $codigo >= 300 || !is_array($json)) {
            error_log("CloudConvert: HTTP {$codigo} en {$metodo}: " . substr((string) $respuesta, 0, 500));
            throw new FirmaException($codigo === 401 || $codigo === 403
                ? 'El servicio de conversión rechazó las credenciales.'
                : 'El servicio de conversión no respondió correctamente.');
        }

        return $json;
    }

    private function descargar(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
        ]);
        $datos = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($datos === false || $codigo !== 200) {
            error_log("CloudConvert: descarga fallida (HTTP {$codigo}) {$error}");
            throw new FirmaException('No se pudo descargar el PDF del servicio de conversión.');
        }

        return (string) $datos;
    }

    /** Mensajes de error de las tareas fallidas, para el log */
    private function mensajesDeTareas(array $job): string
    {
        $m = [];
        foreach ($job['data']['tasks'] ?? [] as $t) {
            if (($t['status'] ?? '') === 'error') {
                $m[] = ($t['name'] ?? '?') . ': ' . ($t['code'] ?? '') . ' ' . ($t['message'] ?? '');
            }
        }
        return implode('; ', $m);
    }

    private function fallar(string $motivo, array $respuesta, string $detalle = ''): never
    {
        error_log('CloudConvert: ' . $motivo . ($detalle !== '' ? " [{$detalle}]" : ''));
        throw new FirmaException('El servicio de conversión no pudo generar el documento.');
    }
}
