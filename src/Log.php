<?php
declare(strict_types=1);

/**
 * Logs en data/logs/ (fuera de la carpeta pública), una línea JSON por evento.
 * Regla: nunca se registra cédula, teléfono ni correo. Se registran eventos, estados HTTP y la referencia.
 * Como red de seguridad, cualquier correo o número largo que llegue por error se enmascara antes de escribir.
 */
final class Log
{
    private const CLAVES_SIN_MASCARA = ['referencia', 'requestId'];

    public static function info(string $evento, array $ctx = []): void
    {
        self::escribir('INFO', $evento, $ctx);
    }

    public static function error(string $evento, array $ctx = []): void
    {
        self::escribir('ERROR', $evento, $ctx);
    }

    public static function enmascararCorreo(string $correo): string
    {
        [$usuario, $dominio] = explode('@', $correo, 2) + [1 => ''];
        return mb_substr($usuario, 0, 1) . '***@' . $dominio;
    }

    public static function enmascararNumero(string $numero): string
    {
        return str_repeat('*', max(0, strlen($numero) - 3)) . substr($numero, -3);
    }

    private static function escribir(string $nivel, string $evento, array $ctx): void
    {
        $dir = dirname(__DIR__) . '/data/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        array_walk_recursive($ctx, function (&$v, $k): void {
            if (!is_string($v) || in_array($k, self::CLAVES_SIN_MASCARA, true)) {
                return;
            }
            $v = preg_replace_callback('/[\w.%+-]+@[\w.-]+\.[A-Za-z]{2,}/u', fn($m) => self::enmascararCorreo($m[0]), $v);
            $v = preg_replace_callback('/\d{6,}/', fn($m) => self::enmascararNumero($m[0]), $v);
        });

        $linea = json_encode(
            ['fecha' => date('c'), 'nivel' => $nivel, 'evento' => $evento, 'ctx' => $ctx],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $linea . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
