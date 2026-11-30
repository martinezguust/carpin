<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_comprobantes.php
 * Comprobantes de proveedores (RF-58) con los filtros de su
 * lista; los vencidos sin pagar van en rojo.
 * Variables: $comprobantes.
 * =====================================================
 */

$totalCentavos = 0;
$sinPagarCentavos = 0;
?>
<?php if ($comprobantes === []): ?>
    <p class="vacio">No hay comprobantes que coincidan con el filtro.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Proveedor</th>
                <th>Folio</th>
                <th>Concepto</th>
                <th>Fecha</th>
                <th>Vencimiento</th>
                <th class="numero">Monto</th>
                <th>Situación</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comprobantes as $comprobante): ?>
                <?php
                $estaPagado = (int) $comprobante['pagado'] === 1;
                $monto = PagoService::aCentavos($comprobante['monto']);
                $totalCentavos += $monto;
                $sinPagarCentavos += $estaPagado ? 0 : $monto;
                ?>
                <tr class="<?= ((int) $comprobante['vencido'] === 1) ? 'fila-alerta' : '' ?>">
                    <td><?= e($comprobante['proveedor_nombre']) ?></td>
                    <td><?= e($comprobante['folio']) ?></td>
                    <td><?= e($comprobante['concepto'] ?? '—') ?></td>
                    <td><?= e(fecha($comprobante['fecha'])) ?></td>
                    <td><?= e(fecha($comprobante['fecha_vencimiento'])) ?></td>
                    <td class="numero"><?= e(dinero($comprobante['monto'])) ?></td>
                    <td>
                        <?php if ($estaPagado): ?>
                            Pagado el <?= e(fecha($comprobante['pagado_en'])) ?>
                        <?php else: ?>
                            Sin pagar
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="5">Total</td>
                <td class="numero"><?= e(dinero($totalCentavos / 100)) ?></td>
                <td></td>
            </tr>
            <tr class="fila-total">
                <td colspan="5">Sin pagar</td>
                <td class="numero"><?= e(dinero($sinPagarCentavos / 100)) ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>
