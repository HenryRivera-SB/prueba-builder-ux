<?php
declare(strict_types=1);

/** Cliente HTTP mínimo (cURL). status = 0 significa que no hubo respuesta (caída de red o tiempo agotado). */
final class Http
{
    /** @return array{status: int, json: ?array, error: string} */
    public static function postJson(string $url, array $cuerpo, array $cabeceras = [], int $timeout = 10): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $cabeceras),
            CURLOPT_POSTFIELDS     => json_encode($cuerpo, JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $crudo = curl_exec($ch);

        return [
            'status' => $crudo === false ? 0 : (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'json'   => is_string($crudo) ? json_decode($crudo, true) : null,
            'error'  => $crudo === false ? curl_error($ch) : '',
        ];
    }
}
