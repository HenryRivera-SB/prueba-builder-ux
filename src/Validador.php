<?php
declare(strict_types=1);

/**
 * Validación del servidor. Repite las reglas del navegador porque el navegador se puede saltar.
 * Lista blanca: solo se acepta lo que cumple el formato; todo lo demás se rechaza (protege contra inyección).
 */
final class Validador
{
    private const RE_NOMBRE = '/^[\p{L}]+(?: [\p{L}]+)*$/u';   // solo letras y espacios simples
    private const RE_UTM    = '/^[A-Za-z0-9 _.\-]{1,100}$/';

    /** @return array{0: array, 1: array} [datos limpios, errores por campo] */
    public static function cotizacion(array $in): array
    {
        $txt = static fn(string $k): string => trim(preg_replace('/\s+/u', ' ', (string)($in[$k] ?? '')));
        $d = [];
        $e = [];

        $d['nombres'] = $txt('nombres');
        if (!preg_match(self::RE_NOMBRE, $d['nombres']) || mb_strlen($d['nombres']) > 60) {
            $e['nombres'] = 'Escribe tus nombres usando solo letras y espacios.';
        }

        $d['apellidos'] = $txt('apellidos');
        if (!preg_match(self::RE_NOMBRE, $d['apellidos']) || mb_strlen($d['apellidos']) > 60) {
            $e['apellidos'] = 'Escribe tus apellidos usando solo letras y espacios.';
        }

        $d['tipo_documento'] = strtoupper($txt('tipo_documento'));
        if (!isset(Catalogos::TIPOS_DOCUMENTO[$d['tipo_documento']])) {
            $e['tipo_documento'] = 'Selecciona el tipo de documento.';
        }

        $d['numero_documento'] = $txt('numero_documento');
        if (!preg_match('/^\d{6,12}$/', $d['numero_documento'])) {
            $e['numero_documento'] = 'El número de documento debe tener entre 6 y 12 dígitos.';
        }

        $d['correo'] = mb_strtolower($txt('correo'));
        if (strlen($d['correo']) > 254 || filter_var($d['correo'], FILTER_VALIDATE_EMAIL) === false) {
            $e['correo'] = 'Escribe un correo válido, por ejemplo nombre@correo.com.';
        }

        $d['celular'] = $txt('celular');
        if (!preg_match('/^3\d{9}$/', $d['celular'])) {
            $e['celular'] = 'El celular debe tener 10 dígitos y empezar por 3.';
        }

        $d['ciudad'] = $txt('ciudad');
        if (!in_array($d['ciudad'], Catalogos::CIUDADES, true)) {
            $e['ciudad'] = 'Selecciona una ciudad de la lista.';
        }

        // Acepta "350.000.000" o "350000000"; guarda solo dígitos.
        $valor = preg_replace('/[\s.$]/', '', $txt('valor_inmueble'));
        $d['valor_inmueble'] = ctype_digit($valor) ? (int)$valor : 0;
        if ($d['valor_inmueble'] < 50_000_000 || $d['valor_inmueble'] > 3_000_000_000) {
            $e['valor_inmueble'] = 'El valor debe estar entre $50.000.000 y $3.000.000.000.';
        }

        $d['autorizacion'] = in_array($in['autorizacion'] ?? null, [true, 1, '1', 'true', 'on'], true);
        if (!$d['autorizacion']) {
            $e['autorizacion'] = 'Debes autorizar el tratamiento de tus datos para continuar.';
        }

        // Datos que no se ven en pantalla.
        $d['marca'] = $txt('marca');
        if (!Marcas::existe($d['marca'])) {
            $e['marca'] = 'Marca no válida.';
        }

        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $utm) {
            $v = $txt($utm);
            $d[$utm] = preg_match(self::RE_UTM, $v) ? $v : '';   // UTM inválida se descarta, no bloquea la cotización
        }

        return [$d, $e];
    }
}
