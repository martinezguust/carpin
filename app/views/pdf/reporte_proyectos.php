<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_proyectos.php
 * Reporte de proyectos por fase (RF-58): proyectos activos
 * agrupados por su fase actual.
 * Variables: $fases, $proyectos.
 * =====================================================
 */

$porFase = [];

foreach ($proyectos as $proyecto) {
    $porFase[(int) $proyecto['id_fase']][] = $proyecto;
}
?>
<?php if ($proyectos === []): ?>
    <p class="vacio">No hay proyectos para mostrar.</p>
<?php endif; ?>

<?php foreach ($fases as $idFase => $fase): ?>
    <?php if (!isset($porFase[$idFase])): ?>
        <?php continue; ?>
    <?php endif; ?>

    <h2><?= e($fase['nombre']) ?> (<?= e(count($porFase[$idFase])) ?>)</h2>

    <table class="tabla">
        <thead>
            <tr>
                <th>Folio</th>
                <th>Mueble</th>
                <th>Cliente</th>
                <th>Entrega</th>
                <th class="numero">Avance</th>
                <th class="numero">Precio</th>
                <th>Status de pago</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($porFase[$idFase] as $proyecto): ?>
                <tr>
                    <td><?= e($proyecto['folio']) ?></td>
                    <td><?= e($proyecto['tipo_mueble']) ?></td>
                    <td><?= e($proyecto['cliente_nombre']) ?></td>
                    <td><?= e(fecha($proyecto['fecha_entrega'])) ?></td>
                    <td class="numero"><?= e($proyecto['porcentaje_avance']) ?> %</td>
                    <td class="numero"><?= e(dinero($proyecto['precio'])) ?></td>
                    <td><?= e(etiquetaStatusPago($proyecto['status_pago'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>

<p class="ayuda">Total de proyectos: <?= e(count($proyectos)) ?>.</p>
