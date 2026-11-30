<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/presupuesto_formulario.php
 * Presupuesto nuevo (CU-13, RF-56): cliente existente o
 * nombre escrito, descripción y renglones de material con
 * su cantidad. presupuesto.js agrega o quita renglones y
 * muestra el cálculo RN-14 mientras se captura; el servidor
 * lo vuelve a calcular al guardar.
 * Variables: $datos, $renglones, $errores, $clientes,
 * $materiales, $negocio.
 * =====================================================
 */

View::$titulo = 'Nuevo presupuesto';

$esClienteExistente = $datos['tipo_cliente'] === 'existente';
$pctManoObra = (float) $negocio['pct_mano_obra'];
$pctGanancia = (float) $negocio['pct_ganancia'];
?>
<a class="enlace-regreso" href="<?= e(View::url('/presupuestos')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Presupuestos
</a>

<h1 class="titulo-pagina">Nuevo presupuesto</h1>

<?php if ($datos['id_solicitud'] !== ''): ?>
    <p class="subtitulo-pagina">
        Desde la solicitud de cotización de <?= e($datos['nombre_cliente']) ?>.
    </p>
<?php endif; ?>

<?php if (isset($errores['id_solicitud'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errores['id_solicitud']) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(View::url('/presupuestos')) ?>" novalidate>
    <?= Csrf::campo() ?>
    <input type="hidden" name="id_solicitud" value="<?= e($datos['id_solicitud']) ?>">

    <!-- ===== Cliente y descripción ===== -->
    <section class="tarjeta-carpin mb-4">
        <h2 class="titulo-seccion">Cliente</h2>

        <div class="selector-cliente mb-3" role="radiogroup" aria-label="Tipo de cliente">
            <div class="form-check form-check-inline">
                <input
                    class="form-check-input"
                    type="radio"
                    id="clienteExistente"
                    name="tipo_cliente"
                    value="existente"
                    data-muestra="#bloqueClienteExistente"
                    data-oculta="#bloqueClienteNombre"
                    <?= $esClienteExistente ? 'checked' : '' ?>
                >
                <label class="form-check-label" for="clienteExistente">Cliente existente</label>
            </div>

            <div class="form-check form-check-inline">
                <input
                    class="form-check-input"
                    type="radio"
                    id="clienteNombre"
                    name="tipo_cliente"
                    value="nombre"
                    data-muestra="#bloqueClienteNombre"
                    data-oculta="#bloqueClienteExistente"
                    <?= $esClienteExistente ? '' : 'checked' ?>
                >
                <label class="form-check-label" for="clienteNombre">Todavía no es cliente</label>
            </div>
        </div>

        <div id="bloqueClienteExistente" class="mb-3" <?= $esClienteExistente ? '' : 'hidden' ?>>
            <label class="form-label" for="id_cliente">Cliente</label>
            <select
                class="form-select <?= claseInvalida($errores, 'id_cliente') ?>"
                id="id_cliente"
                name="id_cliente"
            >
                <option value="">Elige un cliente</option>
                <?php foreach ($clientes as $cliente): ?>
                    <?php $idCliente = (string) $cliente['id_cliente']; ?>
                    <option
                        value="<?= e($idCliente) ?>"
                        <?= seleccionado($datos['id_cliente'] === $idCliente) ?>
                    >
                        <?= e($cliente['nombre_completo']) ?> · <?= e($cliente['telefono']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= mensajeError($errores, 'id_cliente') ?>
        </div>

        <div id="bloqueClienteNombre" class="mb-3" <?= $esClienteExistente ? 'hidden' : '' ?>>
            <label class="form-label" for="nombre_cliente">Nombre del cliente</label>
            <input
                class="form-control <?= claseInvalida($errores, 'nombre_cliente') ?>"
                type="text"
                id="nombre_cliente"
                name="nombre_cliente"
                pattern="<?= e(Validacion::PATRON_NOMBRE) ?>"
                title="Solo letras, espacios, apóstrofo y guion (mínimo 2 letras)"
                data-solo="letras"
                maxlength="120"
                value="<?= e($datos['nombre_cliente']) ?>"
            >
            <?= mensajeError($errores, 'nombre_cliente') ?>
        </div>

        <label class="form-label" for="descripcion">Descripción del mueble o trabajo</label>
        <textarea
            class="form-control <?= claseInvalida($errores, 'descripcion') ?>"
            id="descripcion"
            name="descripcion"
            rows="3"
            maxlength="2000"
            required
        ><?= e($datos['descripcion']) ?></textarea>
        <?= mensajeError($errores, 'descripcion') ?>
    </section>

    <!-- ===== Materiales ===== -->
    <section class="tarjeta-carpin mb-4">
        <h2 class="titulo-seccion">Materiales</h2>

        <?php if (isset($errores['renglones'])): ?>
            <div class="alert alert-danger" role="alert"><?= e($errores['renglones']) ?></div>
        <?php endif; ?>

        <div id="renglonesPresupuesto">
            <?php foreach ($renglones as $indice => $renglon): ?>
                <?php require __DIR__ . '/_renglon_presupuesto.php'; ?>
            <?php endforeach; ?>
        </div>

        <!-- Plantilla de renglón nuevo (la usa presupuesto.js) -->
        <template id="plantillaRenglon">
            <?php
            $indice = '';
            $renglon = [
                'id_material' => '',
                'cantidad'    => '',
            ];
            require __DIR__ . '/_renglon_presupuesto.php';
            ?>
        </template>

        <button class="btn btn-carpin-secundario mt-2" type="button" id="agregarRenglon">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Agregar material
        </button>
    </section>

    <!-- ===== Cálculo RN-14 (vista previa) ===== -->
    <section
        class="tarjeta-carpin mb-4"
        id="resumenPresupuesto"
        data-pct-mano-obra="<?= e($pctManoObra) ?>"
        data-pct-ganancia="<?= e($pctGanancia) ?>"
    >
        <h2 class="titulo-seccion">Cálculo</h2>
        <dl class="resumen-pago">
            <dt>Materiales</dt>
            <dd data-resumen="materiales">$0.00</dd>
            <dt>Mano de obra (<?= e(number_format($pctManoObra, 2)) ?> %)</dt>
            <dd data-resumen="mano_obra">$0.00</dd>
            <dt>Ganancia (<?= e(number_format($pctGanancia, 2)) ?> %)</dt>
            <dd data-resumen="ganancia">$0.00</dd>
            <dt class="resumen-pago__total">Total</dt>
            <dd class="resumen-pago__total"><strong data-resumen="total">$0.00</strong></dd>
        </dl>
        <p class="texto-ayuda mb-0">
            Mano de obra = materiales × % de mano de obra; ganancia = (materiales + mano de obra)
            × % de ganancia. El sistema vuelve a calcular todo al guardar.
        </p>
    </section>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-carpin-primario" type="submit">Guardar presupuesto</button>
        <a class="btn btn-carpin-secundario" href="<?= e(View::url('/presupuestos')) ?>">
            Cancelar
        </a>
    </div>
</form>

<script src="<?= e(View::url('assets/js/presupuesto.js')) ?>"></script>
