<?php
declare(strict_types=1);

/**
 * Marcas disponibles para el formulario.
 * AGREGAR UNA MARCA NUEVA:
 *   1. Crear public/tokens/<id>.css con las mismas variables que las demás marcas.
 *   2. Agregar una línea en MARCAS.
 * El componente, el JS y el backend no cambian.
 */
final class Marcas
{
    public const MARCAS = [
        'seguros-bolivar' => ['id' => 'seguros-bolivar', 'nombre' => 'Seguros Bolívar'],
        'jelpit'          => ['id' => 'jelpit',          'nombre' => 'Jelpit'],
    ];

    public const POR_DEFECTO = 'seguros-bolivar';

    public static function existe(string $id): bool
    {
        return isset(self::MARCAS[$id]);
    }

    /** Devuelve la marca pedida en la URL o la marca por defecto (nunca confía en el valor recibido). */
    public static function resolver(?string $id): array
    {
        return self::MARCAS[$id ?? ''] ?? self::MARCAS[self::POR_DEFECTO];
    }
}
