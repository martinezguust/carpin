<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/reporte_cuentas.php
 * Cuentas por cobrar (RF-58): proyectos y reparaciones con
 * saldo pendiente; los vencidos (RN-16) van en rojo.
 * Variables: $cuentas.
 * =====================================================
 */

$totalSaldo = 0;
?>
<?php if ($cuentas === []): ?>
    <p class="vacio">No hay pedidos con saldo pendiente.</p>
<?php else: ?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Folio</th>
                <th>Mueble</th>
                <th>Cliente</th>
                <th class="numero">Importe</th>
                <th class="numero">Pagado</th>
                <th class="numero">Saldo</th>
                <th>Límite de pago</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cuentas as $cuenta): ?>
                <?php
                $estaVencido = (int) $cuenta['vencido'] === 1;
                $totalSaldo += PagoService::aCentavos($cuenta['saldo']);
                ?>
                <tr class="<?= $estaVencido ? 'fila-alerta' : '' ?>">
                    <td><?= e($cuenta['folio']) ?></td>
                    <td><?= e($cuenta['mueble']) ?></td>
                    <td><?= e($cuenta['cliente_nombre']) ?></td>
                    <td class="numero"><?= e(dinero($cuenta['importe'])) ?></td>
                    <td class="numero"><?= e(dinero($cuenta['pagado'])) ?></td>
                    <td class="numero"><?= e(dinero($cuenta['saldo'])) ?></td>
                    <td>
                        <?= e(fecha($cuenta['fecha_limite_pago'])) ?>
                        <?= $estaVencido ? '(vencido)' : '' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="fila-total">
                <td colspan="5">Total por cobrar</td>
                <td class="numero"><?= e(dinero($totalSaldo / 100)) ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>
