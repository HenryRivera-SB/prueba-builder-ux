<?php
declare(strict_types=1);

/**
 * Cliente de la API de Marketing Cloud (simulada).
 * - Token: se guarda en caché (data/token.json) y se renueva 60 s antes de vencer.
 * - 401 (token vencido): pide un token nuevo y reintenta UNA vez.
 * - 503 o sin respuesta: reintenta 2 veces con espera creciente (1 s, 2 s).
 * - 400 (registro rechazado): no reintenta; el dato está mal y repetir no lo arregla.
 * El upsert por llave primaria hace que reintentar NUNCA duplique el lead.
 */
final class McClient
{
    private const MARGEN_SEGUNDOS = 60;
    private const REINTENTOS_5XX  = 2;

    private string $cache;

    public function __construct()
    {
        $this->cache = dirname(__DIR__) . '/data/token.json';
    }

    public function token(bool $forzarNuevo = false): string
    {
        if (!$forzarNuevo && is_file($this->cache)) {
            $c = json_decode((string)file_get_contents($this->cache), true);
            if (is_array($c) && ($c['vence'] ?? 0) > time() + self::MARGEN_SEGUNDOS) {
                return $c['token'];
            }
        }

        $r = Http::postJson(Config::get('MC_BASE_URL') . '/v2/token', [
            'grant_type'    => 'client_credentials',
            'client_id'     => Config::get('MC_CLIENT_ID'),
            'client_secret' => Config::get('MC_CLIENT_SECRET'),
        ]);

        if ($r['status'] !== 200 || empty($r['json']['access_token'])) {
            Log::error('mc_token_fallo', ['status' => $r['status']]);
            throw new ServicioNoDisponible('token', $r['status']);
        }

        $token = (string)$r['json']['access_token'];
        $vence = time() + (int)($r['json']['expires_in'] ?? 1200);
        file_put_contents($this->cache, json_encode(['token' => $token, 'vence' => $vence]), LOCK_EX);
        Log::info('mc_token_nuevo', ['vence' => date('c', $vence)]);

        return $token;
    }

    /** Inserta o actualiza una fila en la Data Extension (rowset). */
    public function guardarFila(array $llaves, array $valores, string $referencia): void
    {
        $url = Config::get('MC_BASE_URL') . '/hub/v1/dataevents/key:' . rawurlencode(Config::get('MC_DE_KEY')) . '/rowset';
        $cuerpo = [['keys' => $llaves, 'values' => $valores]];
        $tokenRenovado = false;
        $reintentos = 0;

        while (true) {
            $r = Http::postJson($url, $cuerpo, ['Authorization: Bearer ' . $this->token()]);
            $s = $r['status'];

            if ($s >= 200 && $s < 300) {
                Log::info('de_guardado', ['referencia' => $referencia, 'requestId' => (string)($r['json']['requestId'] ?? '')]);
                return;
            }
            if ($s === 401 && !$tokenRenovado) {
                Log::info('de_token_vencido_renovando', ['referencia' => $referencia]);
                $tokenRenovado = true;
                $this->token(true);
                continue;
            }
            if (($s === 0 || $s >= 500) && $reintentos < self::REINTENTOS_5XX) {
                $reintentos++;
                Log::info('de_reintento', ['referencia' => $referencia, 'status' => $s, 'intento' => $reintentos]);
                sleep($reintentos);
                continue;
            }
            if ($s === 400) {
                Log::error('de_rechazado', ['referencia' => $referencia, 'errorcode' => $r['json']['errorcode'] ?? null]);
                throw new RegistroRechazado('La Data Extension rechazó el registro.');
            }

            Log::error('de_no_disponible', ['referencia' => $referencia, 'status' => $s]);
            throw new ServicioNoDisponible('data_extension', $s);
        }
    }
}
