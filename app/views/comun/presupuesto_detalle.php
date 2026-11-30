<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/presupuesto_detalle.php
 * Detalle de un presupuesto (CU-13): cliente, descripción,
 * materiales y cálculo RN-14 con los porcentajes que se
 * usaron. Botones "Descargar PDF" y, para el Carpintero,
 * "Convertir en proyecto" (una sola vez, respuesta 12).
 * Variables: $presupuesto, $renglones, $esCarpintero.
 * =====================================================
 */

View::$titulo = $presupuesto['folio'];

$idPresupuesto = (int) $presupuesto['id_presupuesto'];
$yaConvertido = $presupuesto['id_proyecto'] !== null;
$pctManoObra = number_format((float) $presupuesto['pct_mano_obra'], 2);
$pctGanancia = number_format((float) $presupuesto['pct_ganancia'], 2);
?>
<a class="enlace-regreso" href="<?= e(View::url('/presupuestos')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Presupuestos
</a>

<div class="encabezado-pagina">
    <div>
        <p class="folio-pagina"><?= e($presupuesto['folio']) ?> · Presupuesto</p>
        <h1 class="titulo-pagina mb-0"><?= e($presupuesto['cliente_nombre']) ?></h1>
        <p class="subtitulo-pagina mb-0">
            <?= e(fecha($presupuesto['creado_en'])) ?> · elaboró
            <?= e($presupuesto['registro_nombre']) ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a
            class="btn btn-carpin-secundario"
            href="<?= e(View::url('/presupuestos/' . $idPresupuesto . '/pdf')) ?>"
        >
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
            Descargar PDF
        </a>

        <?php if ($esCarpintero && !$yaConvertido): ?>
            <a
                class="btn btn-carpin-primario"
                href="<?= e(View::url('/proyectos/nuevo?presupuesto=' . $idPresupuesto)) ?>"
            >Convertir en proyecto</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($yaConvertido): ?>
    <div class="alert alert-info" role="status">
        Este presupuesto ya se convirtió en el proyecto
        <?php if ($esCarpintero): ?>
            <a href="<?= e(View::url('/proyectos/' . $presupuesto['id_proyecto'])) ?>">
                <?= e($presupuesto['folio_proyecto']) ?></a>.
        <?php else: ?>
            <strong><?= e($presupuesto['folio_proyecto']) ?></strong>.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-4">

    <!-- ===== Materiales ===== -->
    <div class="col-12 col-lg-7">
        <section class="tarjeta-carpin">
            <h2 class="titulo-seccion">Descripción</h2>
            <p><?= nl2br(e($presupuesto['descripcion'])) ?></p>

            <h2 class="titulo-seccion">Materiales</h2>
            <table class="table tabla-carpin tabla-tarjetas mb-0">
                <thead>
                    <tr>
                        <th scope="col">Material</th>
                        <th scope="col">Cantidad</th>
                        <th scope="col">Costo unitario</th>
                        <th scope="col">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($renglones as $renglon): ?>
                        <tr>
                            <td data-etiqueta="Material"><?= e($renglon['material_nombre']) ?></td>
                            <td data-etiqueta="Cantidad">
                                <?= e(Material::cantidadConUnidad(
                                    $renglon['cantidad'],
                                    $renglon['unidad']
                                )) ?>
                            </td>
                            <td data-etiqueta="Costo unitario">
                                <?= e(dinero($renglon['costo_unitario'])) ?>
                            </td>
                            <td data-etiqueta="Subtotal"><?= e(dinero($renglon['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>

    <!-- ===== Cálculo RN-14 ===== -->
    <div class="col-12 col-lg-5">
        <section class="tarjeta-carpin">
            <h2 class="titulo-seccion">Cálculo</h2>
            <dl class="resumen-pago">
                <dt>Materiales</dt>
                <dd><?= e(dinero($presupuesto['costo_materiales'])) ?></dd>
                <dt>Mano de obra (<?= e($pctManoObra) ?> %)</dt>
                <dd><?= e(dinero($presupuesto['mano_obra'])) ?></dd>
                <dt>Ganancia (<?= e($pctGanancia) ?> %)</dt>
                <dd><?= e(dinero($presupuesto['ganancia'])) ?></dd>
                <dt class="resumen-pago__total">Total</dt>
                <dd class="resumen-pago__total">
                    <strong><?= e(dinero($presupuesto['total'])) ?></strong>
                </dd>
            </dl>
            <p class="texto-ayuda mb-0">
                Precio sugerido para el proyecto. Al convertirlo, la mano de obra del proyecto
                será la de este presupuesto (RN-12).
            </p>
        </section>
    </div>

</div>
