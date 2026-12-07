<?php
declare(strict_types=1);

/*
 * ÚNICO endpoint que llama el navegador. Las credenciales y los tokens nunca salen del servidor.
 *
 * Flujo:
 *   1. Seguridad: solo POST, mismo origen y token CSRF.
 *   2. Validación del servidor (lista blanca).
 *   3. Guardar en la Data Extension (token en caché, reintentos ante 401 y 503).
 *      Upsert por TipoDocumento + NumeroDocumento: la misma persona no genera filas duplicadas.
 *   4. Si se guardó: pedir el enlace de pago y devolverlo para redirigir.
 *
 * Respuesta: JSON { ok, codigo, mensaje, referencia?, payment_url?, errores?, reintentar? }
 */

require dirname(__DIR__, 2) . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responder(int $http, array $cuerpo): never
{
    http_response_code($http);
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

const MSG_RECHAZADO = 'No pudimos guardar tu cotización. Comunícate con nosotros e indica la referencia %s.';

// 1. Seguridad
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'codigo' => 'metodo_no_permitido', 'mensaje' => 'Método no permitido.']);
}
if (!Seguridad::mismoOrigen() || !Seguridad::csrfValido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    responder(403, ['ok' => false, 'codigo' => 'sesion_vencida', 'mensaje' => 'Tu sesión venció. Recarga la página e inténtalo de nuevo.']);
}

$entrada = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($entrada)) {
    responder(400, ['ok' => false, 'codigo' => 'solicitud_invalida', 'mensaje' => 'No recibimos los datos. Recarga la página e inténtalo de nuevo.']);
}

// 2. Validación
[$d, $errores] = Validador::cotizacion($entrada);
if ($errores) {
    responder(422, ['ok' => false, 'codigo' => 'datos_invalidos', 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores]);
}

try {
    $mc = new McClient();
    $ref = Lead::nuevaReferencia();
    Log::info('cotizacion_recibida', ['referencia' => $ref, 'marca' => $d['marca']]);

    // 3. Data Extension (token en caché, reintentos ante 401 y 503)
    [$keys, $values] = Lead::filaDE($d, $ref, date('c'));
    try {
        $mc->guardarFila($keys, $values, $ref);
    } catch (ServicioNoDisponible) {
        responder(503, [
            'ok' => false, 'codigo' => 'registro_no_disponible', 'reintentar' => true,
            'mensaje' => 'Nuestro sistema está ocupado y no pudimos guardar tu cotización. Inténtalo de nuevo en unos minutos.',
        ]);
    } catch (RegistroRechazado) {
        responder(422, ['ok' => false, 'codigo' => 'registro_rechazado', 'referencia' => $ref, 'mensaje' => sprintf(MSG_RECHAZADO, $ref)]);
    }

    // 4. Enlace de pago
    try {
        $url = (new PagoClient($mc))->crearLink($ref);
        responder(200, ['ok' => true, 'codigo' => 'link_creado', 'referencia' => $ref, 'payment_url' => $url]);
    } catch (PagoRechazado) {
        responder(422, [
            'ok' => false, 'codigo' => 'pago_rechazado', 'referencia' => $ref, 'reintentar' => true,
            'mensaje' => 'Tu cotización quedó guardada, pero la pasarela rechazó la solicitud de pago. Puedes intentarlo de nuevo.',
        ]);
    } catch (ServicioNoDisponible) {
        responder(503, [
            'ok' => false, 'codigo' => 'pago_no_disponible', 'referencia' => $ref, 'reintentar' => true,
            'mensaje' => 'Tu cotización quedó guardada, pero la pasarela de pago no respondió a tiempo. Inténtalo de nuevo en unos segundos.',
        ]);
    }
} catch (Throwable $t) {
    Log::error('error_inesperado', ['tipo' => get_class($t), 'mensaje' => $t->getMessage(), 'linea' => basename($t->getFile()) . ':' . $t->getLine()]);
    responder(500, ['ok' => false, 'codigo' => 'error_interno', 'mensaje' => 'Tuvimos un problema inesperado. Inténtalo de nuevo en unos minutos.']);
}
