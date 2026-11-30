<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/nomina_detalle.php
 * Nómina pagada (RF-46): periodo, fecha y método de pago,
 * lo que recibió cada trabajador y la liga a su recibo PDF.
 * Variables: $nomina, $detalle, $metodos.
 * =====================================================
 */

View::$titulo = 'Nómina pagada';

$idNomina = (int) $nomina['id_nomina'];
?>
<a class="enlace-regreso" href="<?= e(View::url('/nomina')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Nómina
</a>

<h1 class="titulo-pagina mb-1">Nómina pagada</h1>
<p class="subtitulo-pagina">
    Periodo del <?= e(fecha($nomina['periodo_inicio'])) ?> al
    <?= e(fecha($nomina['periodo_fin'])) ?>
</p>

<!-- ===== Resumen ===== -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <section class="indicador">
            <p class="indicador__titulo">Total pagado</p>
            <p class="indicador__valor"><?= e(dinero($nomina['total'])) ?></p>
        </section>
    </div>
    <div class="col-6 col-md-4">
        <section class="indicador">
            <p class="indicador__titulo">Pagada el</p>
            <p class="indicador__valor indicador__valor--texto">
                <?= e(fecha($nomina['pagada_en'])) ?>
            </p>
            <p class="texto-ayuda mb-0"><?= e($metodos[$nomina['metodo']] ?? '') ?></p>
        </section>
    </div>
    <div class="col-6 col-md-4">
        <section class="indicador">
            <p class="indicador__titulo">Registró</p>
            <p class="indicador__valor indicador__valor--texto">
                <?= e($nomina['registro_nombre']) ?>
            </p>
        </section>
    </div>
</div>

<!-- ===== Lo que recibió cada trabajador ===== -->
<table class="table tabla-carpin tabla-tarjetas">
    <thead>
        <tr>
            <th scope="col">Trabajador</th>
            <th scope="col">Forma de pago</th>
            <th scope="col">Horas / días</th>
            <th scope="col">Por tiempo</th>
            <th scope="col">Por proyecto</th>
            <th scope="col">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($detalle as $fila): ?>
            <?php
            $urlRecibo = View::url(
                '/nomina/' . $idNomina . '/recibos/' . $fila['id_trabajador']
            );
            require __DIR__ . '/_fila_nomina.php';
            ?>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr class="fila-total">
            <td data-etiqueta="Total" colspan="5"><strong>Total pagado</strong></td>
            <td data-etiqueta="Importe"><strong><?= e(dinero($nomina['total'])) ?></strong></td>
        </tr>
    </tfoot>
</table>
