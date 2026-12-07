<?php
declare(strict_types=1);

/*
 * Carga común para la API, el formulario y los scripts de consola.
 * Sin Composer: las clases se cargan con un autoload sencillo desde src/.
 */

date_default_timezone_set('America/Bogota');

spl_autoload_register(function (string $clase): void {
    $ruta = __DIR__ . '/' . $clase . '.php';
    if (is_file($ruta)) {
        require $ruta;
    }
});

require __DIR__ . '/Errores.php';

// Nunca mostrar errores de PHP al usuario: se registran en el log.
ini_set('display_errors', '0');
