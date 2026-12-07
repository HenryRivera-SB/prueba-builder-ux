<?php
declare(strict_types=1);

/**
 * Cliente de la pasarela de pago (simulada).
 * - Tiempo máximo 15 s: la pasarela a veces tarda 8 s; más de 15 s se trata como "no disponible".
 * - 422: pago rechazado (no se reintenta solo; el usuario decide).
 * - La referencia identifica la cotización en la DE, la pasarela y los logs.
 * - Solo se acepta un payment_url del dominio de la pasarela (evita redirigir a sitios ajenos).
 */
final class PagoClient
{
    private const TIMEOUT = 15;

    public function __construct(private McClient $mc) {}

    public function crearLink(string $referencia): string
    {
        $base = Config::get('PAY_BASE_URL');
        $cuerpo = [
            'amount'    => (int)Config::get('PAY_AMOUNT'),
            'currency'  => Config::get('PAY_CURRENCY'),
            'reference' => $referencia,
        ];
        $tokenRenovado = false;

        while (true) {
            $r = Http::postJson($base . '/payment-links', $cuerpo, [
                'Authorization: Bearer ' . $this->mc->token(),
            ], self::TIMEOUT);
            $s = $r['status'];

            if ($s === 200 && is_string($r['json']['payment_url'] ?? null)) {
                $url = $r['json']['payment_url'];
                if (!self::esDeLaPasarela($url, $base)) {
                    Log::error('pago_url_sospechosa', ['referencia' => $referencia]);
                    throw new ServicioNoDisponible('pago', 200);
                }
                Log::info('pago_link_creado', ['referencia' => $referencia]);
                return $url;
            }
            if ($s === 401 && !$tokenRenovado) {
                $tokenRenovado = true;
                $this->mc->token(true);
                continue;
            }
            if ($s === 422) {
                Log::info('pago_rechazado', ['referencia' => $referencia]);
                throw new PagoRechazado('La pasarela rechazó la solicitud de pago.');
            }

            Log::error('pago_no_disponible', ['referencia' => $referencia, 'status' => $s, 'timeout' => $s === 0]);
            throw new ServicioNoDisponible('pago', $s);
        }
    }

    private static function esDeLaPasarela(string $url, string $base): bool
    {
        $u = parse_url($url);
        $b = parse_url($base);
        return in_array($u['scheme'] ?? '', ['http', 'https'], true)
            && ($u['host'] ?? '') === ($b['host'] ?? '')
            && ($u['port'] ?? null) === ($b['port'] ?? null);
    }
}
