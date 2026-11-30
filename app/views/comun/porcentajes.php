<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/porcentajes.php
 * Porcentajes (HU-30): mano de obra por rol en el pago por
 * proyecto (RF-44, deben sumar 100 %) y mano de obra y
 * ganancia de los presupuestos (RF-55). Solo el Contador
 * (RN-08 actualizada en la Fase 4).
 * Variables: $porcentajesRol, $datosRol, $datosPresupuesto,
 * $errores.
 * =====================================================
 */

View::$titulo = 'Porcentajes';
?>
<h1 class="titulo-pagina"><?= e(View::$titulo) ?></h1>

<div class="row g-4">

    <!-- ===== Mano de obra por rol (RF-44) ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Mano de obra por rol</h2>
            <p class="texto-ayuda">
                Parte de la mano de obra de cada proyecto que le toca a cada rol cuando se paga
                por proyecto. Entre todos deben sumar 100 %. El Carpintero y el Administrador no
                participan en este reparto.
            </p>

            <?php if (isset($errores['suma_roles'])): ?>
                <div class="alert alert-danger" role="alert"><?= e($errores['suma_roles']) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(View::url('/porcentajes/roles')) ?>" novalidate>
                <?= Csrf::campo() ?>

                <?php foreach ($porcentajesRol as $fila): ?>
                    <?php
                    $idRol = (int) $fila['id_rol'];
                    $campoError = 'rol_' . $idRol;
                    ?>
                    <div class="mb-3">
                        <label class="form-label" for="porcentaje<?= e($idRol) ?>">
                            <?= e(etiquetaRol($fila['rol'])) ?> (%)
                        </label>
                        <input
                            class="form-control <?= claseInvalida($errores, $campoError) ?>"
                            id="porcentaje<?= e($idRol) ?>"
                            name="porcentaje[<?= e($idRol) ?>]"
                            type="text"
                            inputmode="decimal"
                            maxlength="6"
                            pattern="<?= e(Validacion::PATRON_MONTO) ?>"
                            title="Número de 0 a 100, con máximo 2 decimales"
                            data-solo="decimal"
                            value="<?= e($datosRol[$idRol] ?? '') ?>"
                            required
                        >
                        <?= mensajeError($errores, $campoError) ?>
                    </div>
                <?php endforeach; ?>

                <button class="btn btn-carpin-primario" type="submit">
                    Guardar porcentajes por rol
                </button>
            </form>
        </section>
    </div>

    <!-- ===== Presupuestos (RF-55) ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Presupuestos</h2>
            <p class="texto-ayuda">
                Se usan al calcular un presupuesto: mano de obra = materiales × % mano de obra;
                ganancia = (materiales + mano de obra) × % ganancia.
            </p>

            <form
                method="post"
                action="<?= e(View::url('/porcentajes/presupuestos')) ?>"
                novalidate
            >
                <?= Csrf::campo() ?>

                <div class="mb-3">
                    <label class="form-label" for="pct_mano_obra">Mano de obra (%)</label>
                    <input
                        class="form-control <?= claseInvalida($errores, 'pct_mano_obra') ?>"
                        id="pct_mano_obra"
                        name="pct_mano_obra"
                        type="text"
                        inputmode="decimal"
                        maxlength="6"
                        pattern="<?= e(Validacion::PATRON_MONTO) ?>"
                        title="Número de 0 a 100, con máximo 2 decimales"
                        data-solo="decimal"
                        value="<?= e($datosPresupuesto['pct_mano_obra']) ?>"
                        required
                    >
                    <?= mensajeError($errores, 'pct_mano_obra') ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="pct_ganancia">Ganancia (%)</label>
                    <input
                        class="form-control <?= claseInvalida($errores, 'pct_ganancia') ?>"
                        id="pct_ganancia"
                        name="pct_ganancia"
                        type="text"
                        inputmode="decimal"
                        maxlength="6"
                        pattern="<?= e(Validacion::PATRON_MONTO) ?>"
                        title="Número de 0 a 100, con máximo 2 decimales"
                        data-solo="decimal"
                        value="<?= e($datosPresupuesto['pct_ganancia']) ?>"
                        required
                    >
                    <?= mensajeError($errores, 'pct_ganancia') ?>
                </div>

                <button class="btn btn-carpin-primario" type="submit">
                    Guardar porcentajes de presupuestos
                </button>
            </form>
        </section>
    </div>

</div>
