<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/comprobante_proveedor_formulario.php
 * Alta y edición de comprobante de proveedor (CU-12, RF-53):
 * proveedor, folio, fechas, monto, concepto, si ya se pagó
 * (con su fecha) y archivo adjunto JPG, PNG o PDF de
 * máximo 5 MB. Solo se edita mientras no esté pagado
 * (respuesta 8 de la Fase 4).
 * Variables: $comprobante (null si es nuevo), $datos,
 * $errores, $proveedores, $hoy.
 * =====================================================
 */

$esNuevo = $comprobante === null;

View::$titulo = $esNuevo ? 'Nuevo comprobante' : 'Editar comprobante';

$accion = $esNuevo
    ? View::url('/proveedores/comprobantes')
    : View::url('/proveedores/comprobantes/' . $comprobante['id_comprobante_prov']);
$urlRegreso = View::url('/proveedores/comprobantes');
$estaPagado = $datos['pagado'] === '1';
$textoArchivo = $esNuevo
    ? 'Archivo del comprobante'
    : 'Archivo del comprobante (déjalo vacío para conservar el actual)';
?>
<a class="enlace-regreso" href="<?= e($urlRegreso) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Comprobantes
</a>

<h1 class="titulo-pagina"><?= e(View::$titulo) ?></h1>

<?php if ($proveedores === []): ?>
    <div class="alert alert-warning" role="alert">
        Primero registra al proveedor.
        <a href="<?= e(View::url('/proveedores/nuevo')) ?>">Nuevo proveedor</a>
    </div>
<?php endif; ?>

<section class="tarjeta-carpin formulario-mediano">
    <form method="post" action="<?= e($accion) ?>" enctype="multipart/form-data" novalidate>
        <?= Csrf::campo() ?>

        <div class="row g-3">
            <div class="col-12 col-md-7">
                <label class="form-label" for="id_proveedor">Proveedor</label>
                <select
                    class="form-select <?= claseInvalida($errores, 'id_proveedor') ?>"
                    id="id_proveedor"
                    name="id_proveedor"
                    required
                >
                    <option value="">Elige un proveedor</option>
                    <?php foreach ($proveedores as $proveedor): ?>
                        <?php $idOpcion = (string) $proveedor['id_proveedor']; ?>
                        <option
                            value="<?= e($idOpcion) ?>"
                            <?= seleccionado($datos['id_proveedor'] === $idOpcion) ?>
                        >
                            <?= e($proveedor['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= mensajeError($errores, 'id_proveedor') ?>
            </div>

            <div class="col-12 col-md-5">
                <label class="form-label" for="folio">Folio</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'folio') ?>"
                    type="text"
                    id="folio"
                    name="folio"
                    pattern="<?= e(Validacion::PATRON_FOLIO) ?>"
                    title="Letras, números, guion, punto y diagonal, sin espacios"
                    data-solo="folio"
                    maxlength="40"
                    value="<?= e($datos['folio']) ?>"
                    required
                >
                <?= mensajeError($errores, 'folio') ?>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="fecha">Fecha</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'fecha') ?>"
                    type="date"
                    id="fecha"
                    name="fecha"
                    value="<?= e($datos['fecha']) ?>"
                    required
                >
                <?= mensajeError($errores, 'fecha') ?>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="fecha_vencimiento">Vencimiento</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'fecha_vencimiento') ?>"
                    type="date"
                    id="fecha_vencimiento"
                    name="fecha_vencimiento"
                    value="<?= e($datos['fecha_vencimiento']) ?>"
                    required
                >
                <?= mensajeError($errores, 'fecha_vencimiento') ?>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="monto">Monto ($ MXN)</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'monto') ?>"
                    id="monto"
                    name="monto"
                    type="text"
                    inputmode="decimal"
                    maxlength="11"
                    pattern="<?= e(Validacion::PATRON_MONTO) ?>"
                    title="Solo números, con máximo 2 decimales"
                    data-solo="decimal"
                    value="<?= e($datos['monto']) ?>"
                    required
                >
                <?= mensajeError($errores, 'monto') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="concepto">Concepto (opcional)</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'concepto') ?>"
                    type="text"
                    id="concepto"
                    name="concepto"
                    maxlength="255"
                    placeholder="Ej. compra de madera de pino"
                    value="<?= e($datos['concepto']) ?>"
                >
                <?= mensajeError($errores, 'concepto') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="archivo"><?= e($textoArchivo) ?></label>
                <input
                    class="form-control <?= claseInvalida($errores, 'archivo') ?>"
                    type="file"
                    id="archivo"
                    name="archivo"
                    accept="image/jpeg,image/png,application/pdf"
                    <?= $esNuevo ? 'required' : '' ?>
                >
                <?= mensajeError($errores, 'archivo') ?>
                <p class="texto-ayuda mt-1 mb-0">Foto o PDF: JPG, PNG o PDF de máximo 5 MB.</p>
            </div>

            <div class="col-12 col-md-6 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="pagado"
                        name="pagado"
                        value="1"
                        data-bs-toggle="collapse"
                        data-bs-target="#fechaPagoComprobante"
                        <?= $estaPagado ? 'checked' : '' ?>
                    >
                    <label class="form-check-label" for="pagado">Ya está pagado</label>
                </div>
            </div>

            <div
                class="col-12 col-md-6 collapse <?= $estaPagado ? 'show' : '' ?>"
                id="fechaPagoComprobante"
            >
                <label class="form-label" for="pagado_en">Fecha en que se pagó</label>
                <input
                    class="form-control <?= claseInvalida($errores, 'pagado_en') ?>"
                    type="date"
                    id="pagado_en"
                    name="pagado_en"
                    max="<?= e($hoy) ?>"
                    value="<?= e(($datos['pagado_en'] !== '') ? $datos['pagado_en'] : $hoy) ?>"
                >
                <?= mensajeError($errores, 'pagado_en') ?>
            </div>
        </div>

        <p class="texto-ayuda mt-3">
            Una vez pagado, el comprobante ya no se puede editar. Se te avisará 3 días antes de
            que venza uno sin pagar.
        </p>

        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-carpin-primario" type="submit">Guardar comprobante</button>
            <a class="btn btn-carpin-secundario" href="<?= e($urlRegreso) ?>">Cancelar</a>
        </div>
    </form>
</section>
