<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_costos.php
 * Costo por proyecto (RF-57, RF-58): materiales + mano de
 * obra contra el precio cobrado y su diferencia (respuesta
 * 16 de la Fase 4).
 * Variables: $calculo.
 * =====================================================
 */

$filas = $calculo['filas'];
$totales = $calculo['totales'];
?>
<?php if ($filas === []): ?>
    <p class="vacio">No hay proyectos que coincidan con el filtro.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Proyecto</th>
                <th>Cliente</th>
                <th>Fase</th>
                <th class="numero">Materiales</th>
                <th class="numero">Mano de obra</th>
                <th class="numero">Costo total</th>
                <th class="numero">Precio cobrado</th>
                <th class="numero">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filas as $fila): ?>
                <tr class="<?= ($fila['diferencia'] < 0) ? 'fila-alerta' : '' ?>">
                    <td>
                        <?= e($fila['folio']) ?><br>
                        <span class="ayuda"><?= e($fila['tipo_mueble']) ?></span>
                    </td>
                    <td><?= e($fila['cliente_nombre']) ?></td>
                    <td><?= e($fila['fase_nombre']) ?></td>
                    <td class="numero"><?= e(dinero($fila['materiales'])) ?></td>
                    <td class="numero">
                        <?= e(dinero($fila['mano_obra'])) ?><?= $fila['estimada'] ? ' *' : '' ?>
                    </td>
                    <td class="numero"><?= e(dinero($fila['costo'])) ?></td>
                    <td class="numero"><?= e(dinero($fila['precio'])) ?></td>
                    <td class="numero"><strong><?= e(dinero($fila['diferencia'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="3">Total</td>
                <td class="numero"><?= e(dinero($totales['materiales'])) ?></td>
                <td class="numero"><?= e(dinero($totales['mano_obra'])) ?></td>
                <td class="numero"><?= e(dinero($totales['costo'])) ?></td>
                <td class="numero"><?= e(dinero($totales['precio'])) ?></td>
                <td class="numero"><?= e(dinero($totales['diferencia'])) ?></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>

<p class="ayuda">
    * Mano de obra estimada (el proyecto todavía no se entrega): la del presupuesto o precio × %
    de mano de obra (RN-12). Materiales: salidas de inventario del proyecto. Diferencia = precio
    cobrado − costo total.
</p>
