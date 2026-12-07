<?php
declare(strict_types=1);

/* Errores con significado propio: cada uno se traduce a un mensaje distinto para el usuario. */

/** El servicio no respondió o respondió 5xx, aun después de los reintentos. */
final class ServicioNoDisponible extends RuntimeException
{
    public function __construct(public readonly string $servicio, public readonly int $status)
    {
        parent::__construct("Servicio no disponible: $servicio (HTTP $status)");
    }
}

/** La Data Extension rechazó el registro (HTTP 400). Reintentar no sirve. */
final class RegistroRechazado extends RuntimeException {}

/** La pasarela rechazó la transacción (HTTP 422). */
final class PagoRechazado extends RuntimeException {}
