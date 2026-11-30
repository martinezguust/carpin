<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_horas.php
 * Reporte de horas por trabajador en un periodo (RF-47,
 * RF-58): días con asistencia y total de horas.
 * Variables: $filas.
 * =====================================================
 */

$totalHoras = 0;
$totalDias = 0;

foreach ($filas as $fila) {
    $totalHoras += (int) round((float) $fila['horas'] * 100);
    $totalDias += (int) $fila['dias'];
}
?>
<?php if ($filas === []): ?>
    <p class="vacio">No hay trabajadores para mostrar.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Trabajador</th>
                <th>Rol</th>
                <th>Forma de pago</th>
                <th class="numero">Días con asistencia</th>
                <th class="numero">Total de horas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filas as $fila): ?>
                <tr>
                    <td><?= e($fila['nombre_completo']) ?></td>
                    <td><?= e(etiquetaRol($fila['rol'])) ?></td>
                    <td><?= e(etiquetaFormaPago($fila['forma_pago'])) ?></td>
                    <td class="numero"><?= e($fila['dias']) ?></td>
                    <td class="numero"><?= e(number_format((float) $fila['horas'], 2)) ?> h</td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="3">Total</td>
                <td class="numero"><?= e($totalDias) ?></td>
                <td class="numero"><?= e(number_format($totalHoras / 100, 2)) ?> h</td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>
