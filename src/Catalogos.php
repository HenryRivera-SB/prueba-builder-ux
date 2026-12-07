<?php
declare(strict_types=1);

/**
 * Listas cerradas del formulario. Una sola fuente: el formulario las pinta y el servidor valida contra ellas.
 * Ciudades definidas por el equipo evaluador.
 */
final class Catalogos
{
    public const TIPOS_DOCUMENTO = [
        'CC' => 'Cédula de ciudadanía',
        'CE' => 'Cédula de extranjería',
        'PA' => 'Pasaporte',
    ];

    public const CIUDADES = ['Bogotá', 'Cali', 'Medellín'];
}
