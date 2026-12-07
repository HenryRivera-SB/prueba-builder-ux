<?php
declare(strict_types=1);

/**
 * Convierte los datos validados del formulario en la fila de la Data Extension LEADS_HOGAR.
 * Llave primaria: TipoDocumento + NumeroDocumento -> si la misma persona cotiza otra vez, se ACTUALIZA (upsert).
 */
final class Lead
{
    /** Referencia única de la cotización (COT-AAAAMMDD-XXXXXXXX). No contiene datos personales. */
    public static function nuevaReferencia(): string
    {
        return 'COT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /** @return array{0: array, 1: array} [keys, values] */
    public static function filaDE(array $d, string $referencia, string $fechaCreacion): array
    {
        $keys = [
            'TipoDocumento'   => $d['tipo_documento'],
            'NumeroDocumento' => $d['numero_documento'],
        ];

        $values = [
            'Nombres'             => $d['nombres'],
            'Apellidos'           => $d['apellidos'],
            'Correo'              => $d['correo'],
            'Celular'             => $d['celular'],
            'Ciudad'              => $d['ciudad'],
            'ValorInmueble'       => $d['valor_inmueble'],
            'Marca'               => $d['marca'],
            'UtmSource'           => $d['utm_source'],
            'UtmMedium'           => $d['utm_medium'],
            'UtmCampaign'         => $d['utm_campaign'],
            'AutorizacionDatos'   => true,
            'Referencia'          => $referencia,
            'FechaCreacion'       => $fechaCreacion,
        ];

        return [$keys, $values];
    }
}
