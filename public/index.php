<?php
declare(strict_types=1);

/*
 * Página de ejemplo que usa el componente de cotización.
 * La marca se elige con ?marca=seguros-bolivar | jelpit  (cualquier otro valor usa la marca por defecto).
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$marca = Marcas::resolver($_GET['marca'] ?? null);
$csrf = Seguridad::csrfToken();
Seguridad::cabecerasHtml();

$e = static fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="es" data-marca="<?= $e($marca['id']) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="<?= $e($csrf) ?>">
    <title>Cotiza tu seguro de hogar | <?= $e($marca['nombre']) ?></title>
    <!-- 1) Tokens de la marca  2) Estilos del componente (solo usan variables) -->
    <link rel="stylesheet" href="tokens/<?= $e($marca['id']) ?>.css">
    <link rel="stylesheet" href="css/cotizacion.css">
    <script src="js/cotizacion.js" defer></script>
</head>
<body class="pagina">
    <main class="pagina__contenido">
        <?php require dirname(__DIR__) . '/src/vistas/formulario-cotizacion.php'; ?>
    </main>
</body>
</html>
