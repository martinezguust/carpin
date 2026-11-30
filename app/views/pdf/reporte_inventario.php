<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_inventario.php
 * Reporte de inventario actual y existencias bajas (RF-58,
 * RN-17): materiales activos con existencia, mínimo y
 * costo; los que llegaron a su mínimo van en rojo.
 * Variables: $materiales, $bajos.
 * =====================================================
 */
?>
<h2>Existencias bajas (<?= e(count($bajos)) ?>)</h2>

<?php if ($bajos === []): ?>
    <p class="vacio">Ningún material está en su mínimo.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Material</th>
                <th>Categoría</th>
                <th class="numero">Existencia</th>
                <th class="numero">Mínimo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bajos as $material): ?>
                <tr class="fila-alerta">
                    <td><?= e($material['nombre']) ?></td>
                    <td><?= e(Material::CATEGORIAS[$material['categoria']]) ?></td>
                    <td class="numero">
                        <?= e(Material::cantidadConUnidad(
                            $material['existencia'],
                            $material['unidad']
                        )) ?>
                    </td>
                    <td class="numero">
                        <?= e(Material::cantidadConUnidad(
                            $material['minimo'],
                            $material['unidad']
                        )) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Inventario actual (<?= e(count($materiales)) ?>)</h2>

<?php if ($materiales === []): ?>
    <p class="vacio">No hay materiales registrados.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Material</th>
                <th>Categoría</th>
                <th class="numero">Existencia</th>
                <th class="numero">Mínimo</th>
                <th class="numero">Costo unitario</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($materiales as $material): ?>
                <tr class="<?= Material::estaBajo($material) ? 'fila-alerta' : '' ?>">
                    <td><?= e($material['nombre']) ?></td>
                    <td><?= e(Material::CATEGORIAS[$material['categoria']]) ?></td>
                    <td class="numero">
                        <?= e(Material::cantidadConUnidad(
                            $material['existencia'],
                            $material['unidad']
                        )) ?>
                    </td>
                    <td class="numero">
                        <?= e(Material::cantidadConUnidad(
                            $material['minimo'],
                            $material['unidad']
                        )) ?>
                    </td>
                    <td class="numero"><?= e(dinero($material['costo_unitario'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
