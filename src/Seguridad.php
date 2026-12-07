<?php
declare(strict_types=1);

/** Sesión, token CSRF y cabeceras de seguridad. */
final class Seguridad
{
    public static function iniciarSesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
            session_name('cotizacion');
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::iniciarSesion();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfValido(?string $token): bool
    {
        self::iniciarSesion();
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    /** Solo se aceptan peticiones que vienen de este mismo sitio. */
    public static function mismoOrigen(): bool
    {
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origen === '') {
            return true;   // algunos navegadores no envían Origin en peticiones del mismo sitio; el CSRF sigue protegiendo
        }
        $host = (string)parse_url($origen, PHP_URL_HOST);
        $puerto = parse_url($origen, PHP_URL_PORT);
        return ($puerto ? "$host:$puerto" : $host) === ($_SERVER['HTTP_HOST'] ?? '');
    }

    public static function cabecerasHtml(): void
    {
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
