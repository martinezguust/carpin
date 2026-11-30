<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/comprobante_cliente.php
 * Comprobante de pago del cliente (RF-50): cliente, pedido
 * (folio y descripción), importe, pagos y saldo. El pie
 * lleva la leyenda "Comprobante sin validez fiscal".
 * Variables: $tipo, $pedido, $pagos, $importe, $saldo,
 * $metodos.
 * =====================================================
 */

$esReparacion = $tipo === 'REP';
$mueble = $esReparacion ? $pedido['descripcion_mueble'] : $pedido['tipo_mueble'];
$descripcion = $esReparacion ? $pedido['tipo_reparacion'] : $pedido['descripcion'];
?>
<table class="datos">
    <tr>
        <td class="datos__etiqueta">Cliente</td>
        <td><strong><?= e($pedido['cliente_nombre']) ?></strong></td>
    </tr>
    <tr>
        <td class="datos__etiqueta">Teléfono</td>
        <td><?= e($pedido['cliente_telefono']) ?></td>
    </tr>
    <tr>
        <td class="datos__etiqueta"><?= $esReparacion ? 'Reparación' : 'Proyecto' ?></td>
        <td><strong><?= e($pedido['folio']) ?></strong> · <?= e($mueble) ?></td>
    </tr>
    <?php if ($descripcion !== null && $descripcion !== ''): ?>
        <tr>
            <td class="datos__etiqueta">Descripción</td>
            <td><?= nl2br(e($descripcion)) ?></td>
        </tr>
    <?php endif; ?>
</table>

<h2>Pagos registrados</h2>

<table class="tabla">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Método</th>
            <th>Referencia</th>
            <th class="numero">Monto</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($pagos as $pago): ?>
            <tr>
                <td><?= e(fecha($pago['fecha'])) ?></td>
                <td><?= e($metodos[$pago['metodo']] ?? $pago['metodo']) ?></td>
                <td><?= e($pago['referencia'] ?? '—') ?></td>
                <td class="numero"><?= e(dinero($pago['monto'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="resumen">
    <tr>
        <td><?= $esReparacion ? 'Costo' : 'Precio' ?></td>
        <td class="numero"><?= e(dinero($importe)) ?></td>
    </tr>
    <tr>
        <td>Pagado</td>
        <td class="numero"><?= e(dinero($pedido['pagado'])) ?></td>
    </tr>
    <tr class="total">
        <td>Saldo pendiente</td>
        <td class="numero"><?= e(dinero($saldo)) ?></td>
    </tr>
</table>

<p class="ayuda">
    Este documento solo hace constar los pagos registrados en la carpintería. Comprobante sin
    validez fiscal.
</p>
