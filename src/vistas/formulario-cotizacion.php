<?php
/*
 * COMPONENTE: formulario de cotización «Seguro de hogar».
 * Reutilizable: se incluye en cualquier página con las variables $marca, $csrf y $e.
 * No tiene colores ni tipografías propias: todo sale de los tokens de la marca (public/tokens/<marca>.css).
 * Estados (atributo data-estado): vacio | error | cargando | exito
 *
 * @var array    $marca
 * @var string   $csrf
 * @var callable $e
 */

$campoTexto = static function (string $id, string $etiqueta, array $attrs = []) use ($e): string {
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . $e($k) . '="' . $e($v) . '"';
    }
    return '<div class="campo" data-campo="' . $e($id) . '">'
         . '<label class="campo__etiqueta" for="' . $e($id) . '">' . $e($etiqueta) . '</label>'
         . '<input class="campo__control" id="' . $e($id) . '" name="' . $e($id) . '" required aria-describedby="' . $e($id) . '-error"' . $extra . '>'
         . '<p class="campo__error" id="' . $e($id) . '-error" hidden></p>'
         . '</div>';
};
?>
<section class="cotizacion" data-cotizacion data-estado="vacio" data-endpoint="api/cotizar.php">
    <header class="cotizacion__encabezado">
        <p class="cotizacion__marca"><?= $e($marca['nombre']) ?></p>
        <h1 class="cotizacion__titulo">Cotiza tu seguro de hogar</h1>
        <p class="cotizacion__intro">Déjanos tus datos y te llevamos directo al pago.</p>
    </header>

    <form class="cotizacion__formulario" novalidate>
        <input type="hidden" name="marca" value="<?= $e($marca['id']) ?>">

        <div class="cotizacion__alerta" role="alert" hidden>
            <p class="cotizacion__alerta-texto"></p>
            <p class="cotizacion__alerta-ref" hidden></p>
        </div>

        <div class="cotizacion__grilla">
            <?= $campoTexto('nombres', 'Nombres', ['type' => 'text', 'autocomplete' => 'given-name', 'maxlength' => '60']) ?>
            <?= $campoTexto('apellidos', 'Apellidos', ['type' => 'text', 'autocomplete' => 'family-name', 'maxlength' => '60']) ?>

            <div class="campo" data-campo="tipo_documento">
                <label class="campo__etiqueta" for="tipo_documento">Tipo de documento</label>
                <select class="campo__control" id="tipo_documento" name="tipo_documento" required aria-describedby="tipo_documento-error">
                    <option value="">Selecciona</option>
                    <?php foreach (Catalogos::TIPOS_DOCUMENTO as $codigo => $nombre): ?>
                        <option value="<?= $e($codigo) ?>"><?= $e($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="campo__error" id="tipo_documento-error" hidden></p>
            </div>

            <?= $campoTexto('numero_documento', 'Número de documento', ['type' => 'text', 'inputmode' => 'numeric', 'maxlength' => '12', 'autocomplete' => 'off']) ?>
            <?= $campoTexto('correo', 'Correo electrónico', ['type' => 'email', 'autocomplete' => 'email', 'maxlength' => '254']) ?>
            <?= $campoTexto('celular', 'Celular', ['type' => 'tel', 'inputmode' => 'numeric', 'maxlength' => '10', 'autocomplete' => 'tel-national']) ?>

            <div class="campo" data-campo="ciudad">
                <label class="campo__etiqueta" for="ciudad">Ciudad</label>
                <select class="campo__control" id="ciudad" name="ciudad" required aria-describedby="ciudad-error">
                    <option value="">Selecciona</option>
                    <?php foreach (Catalogos::CIUDADES as $ciudad): ?>
                        <option value="<?= $e($ciudad) ?>"><?= $e($ciudad) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="campo__error" id="ciudad-error" hidden></p>
            </div>

            <?= $campoTexto('valor_inmueble', 'Valor aproximado del inmueble', ['type' => 'text', 'inputmode' => 'numeric', 'placeholder' => '$ 350.000.000', 'maxlength' => '17']) ?>
        </div>

        <div class="campo campo--casilla" data-campo="autorizacion">
            <input class="campo__casilla" type="checkbox" id="autorizacion" name="autorizacion" value="1" required aria-describedby="autorizacion-error">
            <label class="campo__etiqueta-casilla" for="autorizacion">
                Autorizo el tratamiento de mis datos personales de acuerdo con la
                <a href="#politica" class="enlace">política de tratamiento de datos</a> (Ley 1581 de 2012).
            </label>
            <p class="campo__error" id="autorizacion-error" hidden></p>
        </div>

        <button class="boton" type="submit">
            <span class="boton__spinner" aria-hidden="true"></span>
            <span class="boton__texto">Cotizar y pagar</span>
        </button>
        <p class="cotizacion__cargando" aria-live="polite" hidden>Estamos guardando tu cotización y generando el enlace de pago. Puede tardar unos segundos.</p>
    </form>

    <div class="cotizacion__exito" role="status" hidden>
        <p class="cotizacion__exito-icono" aria-hidden="true">✓</p>
        <h2 class="cotizacion__exito-titulo">¡Listo! Tu cotización quedó guardada</h2>
        <p class="cotizacion__exito-texto">Te estamos llevando al pago. Si no pasa nada en unos segundos, usa el botón.</p>
        <a class="boton" data-link-pago href="#">Ir al pago</a>
    </div>
</section>
