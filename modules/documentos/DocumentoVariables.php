<?php
/**
 * DocumentoVariables - Construcción reutilizable de las variables de plantilla
 *
 * Usado por DocumentoController (descarga DOCX) y por el servicio de firma
 * electrónica (PDF firmado), de modo que ambos produzcan el mismo texto.
 */
class DocumentoVariables
{
    private const MESES = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

    /**
     * Documento del cliente para las plantillas. Las plantillas ya rotulan
     * "C.C.", así que para cédula de ciudadanía solo va el número; para
     * NIT/CE/PPT se antepone el tipo para no hacerlo pasar por cédula.
     */
    private static function docCliente(array $cliente): string
    {
        $tipo = $cliente['tipo_doc'] ?? 'CC';
        $numero = trim((string) ($cliente['numero_doc'] ?? ''));
        return ($tipo === 'CC' || $tipo === '') ? $numero : $tipo . ' ' . $numero;
    }

    /**
     * Variables de la plantilla CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx
     *
     * @param array $contrato Resultado de ContratoModel::findWithDetails()
     */
    public static function variablesContrato(array $contrato): array
    {
        $cliente = $contrato['cliente'];
        $fechaInicio = strtotime($contrato['fecha_inicio']);
        $esIndefinido = ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';
        $meses = self::MESES;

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

        return [
            'CONTRATO_NUMERO' => $contrato['numero'],
            'FECHA_DIA' => date('d', $fechaInicio),
            'FECHA_MES' => $meses[(int)date('n', $fechaInicio)],
            'FECHA_ANIO' => date('Y', $fechaInicio),
            'CLIENTE_NOMBRE' => strtoupper($cliente['nombre']),
            'CLIENTE_DOC' => self::docCliente($cliente),
            'CLIENTE_DIRECCION' => $cliente['direccion'] ?? '',
            'CLIENTE_TELEFONO' => $cliente['telefono'] ?? '',
            'CANON' => '$' . number_format($contrato['canon'] ?? 0, 0, ',', '.'),
            'PERIODICIDAD' => $periodicidadTexto,
            'FECHA_INICIO' => date('d/m/Y', $fechaInicio),
            'FECHA_ENTREGA' => $fechaEntregaTexto,
            'VALOR_COMERCIAL' => '$' . number_format($contrato['valor_comercial_total'] ?? 0, 0, ',', '.'),
            'VALOR_TOTAL' => '$' . number_format($contrato['valor_total'] ?? 0, 0, ',', '.'),
            'EQUIPOS_LISTA' => $equiposTexto,
            'OBSERVACIONES' => $contrato['observaciones'] ?? '',
            'FIRMA_ARRENDATARIO' => '',
            'HUELLA_ARRENDATARIO' => '',
            'ARRENDADOR_DOC' => defined('EMPRESA_PROPIETARIO_CC') ? EMPRESA_PROPIETARIO_CC : '',
            'FIRMA_ARRENDADOR' => '',
            'HUELLA_ARRENDADOR' => ''
        ];
    }

    /**
     * Variables de la plantilla ACTA_DE_ENTREGA_TECNICA.docx
     *
     * @param array $contrato Resultado de ContratoModel::findWithDetails()
     * @param string|null $fechaActa Fecha del acta (d/m/Y); por defecto, hoy
     */
    public static function variablesActa(array $contrato, ?string $fechaActa = null): array
    {
        $cliente = $contrato['cliente'];
        $equiposLista = '';
        foreach ($contrato['items'] as $index => $item) {
            $num = $index + 1;
            $equiposLista .= "{$num}. {$item['descripcion']}\n   Cantidad: {$item['cantidad']}\n   Serial: " . ($item['serial_codigo'] ?: 'N/A') . "\n\n";
        }

        return [
            'CONTRATO_NUMERO' => $contrato['numero'],
            'CLIENTE_NOMBRE' => strtoupper($cliente['nombre']),
            'CLIENTE_DOC' => self::docCliente($cliente),
            'FECHA_ACTA' => $fechaActa ?? date('d/m/Y'),
            'EQUIPOS_LISTA' => $equiposLista,
            'OBSERVACIONES_TECNICAS' => $contrato['observaciones'] ?? 'Ninguna',
            'FIRMA_ARRENDATARIO' => '',
            'HUELLA_ARRENDATARIO' => '',
            'ARRENDADOR_DOC' => defined('EMPRESA_PROPIETARIO_CC') ? EMPRESA_PROPIETARIO_CC : '',
            'FIRMA_ARRENDADOR' => '',
            'HUELLA_ARRENDADOR' => ''
        ];
    }

    /**
     * Variables de la plantilla PAGARE.docx
     *
     * @param int|null $ts Marca de tiempo de la fecha del pagaré; por defecto, ahora
     */
    public static function variablesPagare(array $contrato, ?int $ts = null): array
    {
        $cliente = $contrato['cliente'];
        // valor_comercial_total nunca lo puebla la app (siempre 0.00 en la BD),
        // así que con '??' (que solo cae al siguiente valor si es NULL, no si
        // es 0) el pagaré terminaba SIEMPRE mostrando $0 / "cero pesos". Se usa
        // '?:' para caer a valor_total cuando el comercial es 0 o está vacío.
        $valorTotal = $contrato['valor_comercial_total'] ?: $contrato['valor_total'] ?: 0;
        $valorLetras = self::numeroALetras($valorTotal);
        $hoy = $ts ?? time();
        $meses = self::MESES;

        $esIndefinido = ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';
        if (!empty($contrato['fecha_fin'])) {
            $fechaVencimientoTexto = date('d/m/Y', strtotime($contrato['fecha_fin']));
        } elseif ($esIndefinido && !empty($contrato['dias_estimados'])) {
            $fechaVencimientoTexto = date('d/m/Y', strtotime($contrato['fecha_inicio'] . ' +' . (int)$contrato['dias_estimados'] . ' days')) . ' (estimada, sujeta a liquidación)';
        } else {
            $fechaVencimientoTexto = 'por definir (contrato indefinido)';
        }

        return [
            'PAGARE_NUMERO' => 'P-' . $contrato['numero'],
            'CONTRATO_NUMERO' => $contrato['numero'],
            'FECHA_DIA' => date('d', $hoy),
            'FECHA_MES' => $meses[(int)date('n', $hoy)],
            'FECHA_ANIO' => date('Y', $hoy),
            'VALOR_CIFRAS' => '$' . number_format($valorTotal, 0, ',', '.'),
            'VALOR_LETRAS' => strtoupper($valorLetras),
            'FECHA_VENCIMIENTO' => $fechaVencimientoTexto,
            'ARRENDATARIO_NOMBRE' => strtoupper($cliente['nombre']),
            'ARRENDATARIO_DOC' => self::docCliente($cliente),
            'ARRENDATARIO_DIRECCION' => $cliente['direccion'] ?? '',
            'ARRENDATARIO_TELEFONO' => $cliente['telefono'] ?? '',
            'FIRMA_ARRENDATARIO' => '',
            'HUELLA_ARRENDATARIO' => ''
        ];
    }

    /**
     * Variables de la plantilla CARTA_DE_INSTRUCCIONES.docx
     *
     * @param int|null $ts Marca de tiempo de la fecha de la carta; por defecto, ahora
     */
    public static function variablesCarta(array $contrato, ?int $ts = null): array
    {
        $cliente = $contrato['cliente'];
        $hoy = $ts ?? time();
        $meses = self::MESES;

        return [
            'PAGARE_NUMERO' => 'P-' . $contrato['numero'],
            'CONTRATO_NUMERO' => $contrato['numero'],
            'CIUDAD' => $cliente['ciudad'] ?: 'Arauca',
            'FECHA' => date('d', $hoy) . ' de ' . $meses[(int)date('n', $hoy)] . ' de ' . date('Y', $hoy),
            'FECHA_DIA' => date('d', $hoy),
            'FECHA_MES' => $meses[(int)date('n', $hoy)],
            'FECHA_ANIO' => date('Y', $hoy),
            'ARRENDATARIO_NOMBRE' => strtoupper($cliente['nombre']),
            'ARRENDATARIO_DOC' => self::docCliente($cliente),
            'ARRENDATARIO_DIRECCION' => $cliente['direccion'] ?? '',
            'ARRENDATARIO_TELEFONO' => $cliente['telefono'] ?? '',
            'FIRMA_ARRENDATARIO' => '',
            'HUELLA_ARRENDATARIO' => ''
        ];
    }

    /**
     * Convierte un número a letras
     */
    public static function numeroALetras(float $numero): string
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
}
