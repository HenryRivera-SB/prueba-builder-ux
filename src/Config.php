<?php
declare(strict_types=1);

/**
 * Lee la configuración de las variables de entorno.
 * Prioridad: variable real del sistema > archivo .env de la raíz del proyecto.
 * El .env nunca se sube al repositorio (.gitignore); se entrega .env.example como plantilla.
 */
final class Config
{
    private static ?array $vars = null;

    public static function get(string $clave): string
    {
        $sistema = getenv($clave);
        if ($sistema !== false && $sistema !== '') {
            return $sistema;
        }

        self::$vars ??= self::leerEnv(dirname(__DIR__) . '/.env');
        if (!isset(self::$vars[$clave]) || self::$vars[$clave] === '') {
            throw new RuntimeException("Falta la variable de entorno $clave");
        }
        return self::$vars[$clave];
    }

    private static function leerEnv(string $ruta): array
    {
        $vars = [];
        if (!is_file($ruta)) {
            return $vars;
        }
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $linea, 2);
            $vars[trim($k)] = trim(trim($v), "\"'");
        }
        return $vars;
    }
}
