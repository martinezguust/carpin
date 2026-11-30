<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/recibo_nomina.php
 * Recibo de nómina de un trabajador (RF-46, respuesta 6 de
 * la Fase 4): periodo, forma de pago, horas o días, pago
 * por tiempo, proyectos pagados con su folio, total, fecha
 * y método. Leyenda "Recibo sin validez fiscal" en el pie.
 * Variables: $nomina, $fila, $proyectos, $metodos.
 * =====================================================
 */

$esPorHora = $fila['forma_pago'] === 'HORA';
$esPorDia = $fila['forma_pago'] === 'DIA';
?>
<table class="datos">
    <tr>
        <td class="datos__etiqueta">Trabajador</td>
        <td><strong><?= e($fila['nombre_completo']) ?></strong></td>
    </tr>
    <tr>
        <td class="datos__etiqueta">Rol</td>
        <td><?= e(etiquetaRol($fila['rol'])) ?></td>
    </tr>
    <tr>
        <td class="datos__etiqueta">Forma de pago</td>
        <td><?= e(etiquetaFormaPago($fila['forma_pago'])) ?></td>
    </tr>
    <tr>
        <td class="datos__etiqueta">Fecha de pago</td>
        <td>
            <?= e(fecha($nomina['pagada_en'])) ?> ·
            <?= e($metodos[$nomina['metodo']] ?? '') ?>
        </td>
    </tr>
</table>

<h2>Detalle del pago</h2>

<table class="tabla">
    <thead>
        <tr>
            <th>Concepto</th>
            <th class="numero">Cantidad</th>
            <th class="numero">Importe</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($esPorHora || $esPorDia): ?>
            <tr>
                <td><?= $esPorHora ? 'Pago por hora' : 'Pago por día' ?></td>
                <td class="numero">
                    <?php if ($esPorHora): ?>
                        <?= e(number_format((float) $fila['horas'], 2)) ?> h
                    <?php else: ?>
                        <?= e($fila['dias']) ?> <?= ((int) $fila['dias'] === 1) ? 'día' : 'días' ?>
                    <?php endif; ?>
                </td>
                <td class="numero"><?= e(dinero($fila['monto_tiempo'])) ?></td>
            </tr>
        <?php endif; ?>

        <?php foreach ($proyectos as $proyecto): ?>
            <tr>
                <td>
                    Proyecto <?= e($proyecto['folio']) ?> · <?= e($proyecto['tipo_mueble']) ?>
                    <br>
                    <span class="ayuda">
                        Parte del <?= e(number_format((float) $proyecto['porcentaje_rol'], 2)) ?> %
                        de la mano de obra de <?= e(dinero($proyecto['mano_obra'])) ?>
                    </span>
                </td>
                <td class="numero">—</td>
                <td class="numero"><?= e(dinero($proyecto['monto'])) ?></td>
            </tr>
        <?php endforeach; ?>

        <tr class="fila-total">
            <td colspan="2">Total recibido</td>
            <td class="numero"><?= e(dinero($fila['total'])) ?></td>
        </tr>
    </tbody>
</table>

<p class="ayuda">
    Pago calculado según la forma de pago del trabajador: por hora (horas × tarifa), por día
    (días con asistencia × salario diario) o por proyecto (parte de la mano de obra al entregar
    el mueble).
</p>
