<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/proveedor_formulario.php
 * Alta y edición de proveedor (HU-12A, RF-52): nombre
 * obligatorio; contacto, teléfono, correo y productos que
 * surte, opcionales (respuesta 11 de la Fase 4).
 * Variables: $proveedor (null si es nuevo), $datos, $errores.
 * =====================================================
 */

$esNuevo = $proveedor === null;

View::$titulo = $esNuevo ? 'Nuevo proveedor' : 'Editar proveedor';

$accion = $esNuevo
    ? View::url('/proveedores')
    : View::url('/proveedores/' . $proveedor['id_proveedor']);
?>
<a class="enlace-regreso" href="<?= e(View::url('/proveedores')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Proveedores
</a>

<h1 class="titulo-pagina"><?= e(View::$titulo) ?></h1>

<section class="tarjeta-carpin formulario-mediano">
    <form method="post" action="<?= e($accion) ?>" novalidate>
        <?= Csrf::campo() ?>

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="nombre">Nombre</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'nombre') ?>"
                    type="text"
                    id="nombre"
                    name="nombre"
                    pattern="<?= e(Validacion::PATRON_TEXTO) ?>"
                    title="Letras, números y los signos . , - / ( ) # &quot;"
                    data-solo="texto"
                    maxlength="120"
                    value="<?= e($datos['nombre']) ?>"
                    required
                >
                <?= mensajeError($errores, 'nombre') ?>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="contacto">Contacto (opcional)</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'contacto') ?>"
                    type="text"
                    id="contacto"
                    name="contacto"
                    pattern="<?= e(Validacion::PATRON_NOMBRE) ?>"
                    title="Solo letras, espacios, apóstrofo y guion (mínimo 2 letras)"
                    data-solo="letras"
                    maxlength="120"
                    placeholder="Nombre de quien atiende"
                    value="<?= e($datos['contacto']) ?>"
                >
                <?= mensajeError($errores, 'contacto') ?>
            </div>

            <div class="col-12 col-md-6">
                <?php
                $campoTelefono = 'telefono';
                $etiquetaTelefono = 'Teléfono (opcional)';
                $valorTelefono = $datos['telefono'];
                $valorLada = $datos['telefono_lada'] ?? '';
                $obligatorioTelefono = false;
                require __DIR__ . '/../layouts/_campo_telefono.php';
                ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="correo">Correo (opcional)</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'correo') ?>"
                    type="email"
                    id="correo"
                    name="correo"
                    maxlength="120"
                    value="<?= e($datos['correo']) ?>"
                >
                <?= mensajeError($errores, 'correo') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="productos">Productos que surte (opcional)</label>
                <textarea
                    class="form-control <?= claseInvalida($errores, 'productos') ?>"
                    id="productos"
                    name="productos"
                    rows="3"
                    maxlength="1000"
                    placeholder="Ej. madera de pino y cedro, barnices"
                ><?= e($datos['productos']) ?></textarea>
                <?= mensajeError($errores, 'productos') ?>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-carpin-primario" type="submit">Guardar proveedor</button>
            <a class="btn btn-carpin-secundario" href="<?= e(View::url('/proveedores')) ?>">
                Cancelar
            </a>
        </div>
    </form>
</section>
