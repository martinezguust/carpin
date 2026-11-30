<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_nomina.php
 * Nómina del periodo (RF-58): lo pagado, si ya hay una
 * nómina registrada con ese periodo, o el cálculo sin
 * registrar (respuesta 7 de la Fase 4).
 * Variables: $nomina (o null), $traslape (nómina pagada que
 * se cruza, o null), $filas, $total, $sinConfigurar, $metodos.
 * =====================================================
 */
?>
<?php if ($nomina !== null): ?>
    <p>
        <strong>Pagada</strong> el <?= e(fecha($nomina['pagada_en'])) ?> ·
        <?= e($metodos[$nomina['metodo']] ?? '') ?> · registró <?= e($nomina['registro_nombre']) ?>
    </p>
<?php elseif ($traslape !== null): ?>
    <p class="alerta">
        Cálculo sin registrar. Atención: el periodo se cruza con la nómina ya pagada del
        <?= e(fecha($traslape['periodo_inicio'])) ?> al <?= e(fecha($traslape['periodo_fin'])) ?>,
        así que puede incluir horas o días ya pagados.
    </p>
<?php else: ?>
    <p class="alerta">Cálculo sin registrar: todavía no se paga una nómina con este periodo.</p>
<?php endif; ?>

<?php if ($filas === []): ?>
    <p class="vacio">No hay trabajadores con forma de pago configurada.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Trabajador</th>
                <th>Forma de pago</th>
                <th class="numero">Horas / días</th>
                <th class="numero">Por tiempo</th>
                <th class="numero">Por proyecto</th>
                <th class="numero">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filas as $fila): ?>
                <?php
                if ($fila['forma_pago'] === 'HORA') {
                    $tiempoTrabajado = number_format((float) $fila['horas'], 2) . ' h';
                } elseif ($fila['forma_pago'] === 'DIA') {
                    $unidadDias = ((int) $fila['dias'] === 1) ? ' día' : ' días';
                    $tiempoTrabajado = $fila['dias'] . $unidadDias;
                } else {
                    $tiempoTrabajado = '—';
                }
                ?>
                <tr>
                    <td>
                        <?= e($fila['nombre_completo']) ?><br>
                        <span class="ayuda"><?= e(etiquetaRol($fila['rol'])) ?></span>
                    </td>
                    <td><?= e(etiquetaFormaPago($fila['forma_pago'])) ?></td>
                    <td class="numero"><?= e($tiempoTrabajado) ?></td>
                    <td class="numero"><?= e(dinero($fila['monto_tiempo'])) ?></td>
                    <td class="numero"><?= e(dinero($fila['monto_proyectos'])) ?></td>
                    <td class="numero"><strong><?= e(dinero($fila['total'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="5">Total</td>
                <td class="numero"><?= e(dinero($total)) ?></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($sinConfigurar !== []): ?>
    <p class="ayuda">
        Sin forma de pago o tarifa configurada (no entran):
        <?= e(implode(', ', array_column($sinConfigurar, 'nombre_completo'))) ?>.
    </p>
<?php endif; ?>
