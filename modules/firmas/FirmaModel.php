<?php
/**
 * FirmaModel - Solicitudes de firma electrónica de contratos
 *
 * El token plano nunca se guarda: solo su hash sha256 (token_hash).
 */
class FirmaModel extends BaseModel
{
    protected static string $table = 'contrato_firmas';
    protected static string $primaryKey = 'id';

    /** Vigencia del enlace de firma, en horas */
    public const HORAS_VIGENCIA = 72;

    /**
     * Crea una solicitud de firma y devuelve el token PLANO (única vez que existe).
     *
     * @return array{id:int, token:string, expira_en:string}
     */
    public static function crearSolicitud(int $contratoId, string $canal, ?int $creadoPor, ?string $hashDocumento = null): array
    {
        $token = bin2hex(random_bytes(32));
        $expiraEn = date('Y-m-d H:i:s', time() + self::HORAS_VIGENCIA * 3600);

        $id = self::create([
            'contrato_id' => $contratoId,
            'token_hash' => hash('sha256', $token),
            'canal' => $canal,
            'documentos' => 'contrato,acta,pagare,carta',
            'estado' => 'pendiente',
            'expira_en' => $expiraEn,
            'created_by' => $creadoPor,
            // Hash de lo que verá el cliente; se compara al firmar
            'hash_documento' => $hashDocumento,
        ]);

        return ['id' => $id, 'token' => $token, 'expira_en' => $expiraEn];
    }

    /**
     * Busca una solicitud por su token plano (formato: 64 hex).
     */
    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }

        $rows = self::where('token_hash = ?', [hash('sha256', $token)]);

        return $rows[0] ?? null;
    }

    /**
     * Busca una solicitud por el token plano de la copia firmada (64 hex).
     */
    public static function findByCopiaToken(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }

        $rows = self::where('copia_token_hash = ?', [hash('sha256', $token)]);

        return $rows[0] ?? null;
    }

    /**
     * Última solicitud no anulada del contrato (pendiente, firmada o vencida).
     */
    public static function vigentePorContrato(int $contratoId): ?array
    {
        $rows = self::where(
            "contrato_id = ? AND estado <> 'anulado'",
            [$contratoId],
            'id DESC LIMIT 1'
        );

        return $rows[0] ?? null;
    }

    /**
     * Anula las solicitudes pendientes de un contrato.
     */
    public static function anularPendientes(int $contratoId, string $motivo): int
    {
        return self::anularPorEstados($contratoId, ['pendiente'], $motivo);
    }

    /**
     * Anula las solicitudes del contrato que estén en alguno de los estados dados.
     *
     * @param string[] $estados
     * @return int Filas afectadas
     */
    public static function anularPorEstados(int $contratoId, array $estados, string $motivo): int
    {
        self::init();

        if (!$estados) {
            return 0;
        }

        $marcas = implode(',', array_fill(0, count($estados), '?'));
        $stmt = self::$db->query(
            "UPDATE contrato_firmas SET estado = 'anulado', anulado_motivo = ?
             WHERE contrato_id = ? AND estado IN ($marcas)",
            array_merge([mb_substr($motivo, 0, 255), $contratoId], $estados)
        );

        return $stmt->rowCount();
    }
}
