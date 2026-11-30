<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/pdf/presupuesto.php
 * Presupuesto en PDF (RF-56) que se entrega al cliente:
 * cliente, descripción, materiales, "Mano de obra y
 * servicio" (mano de obra + ganancia, para que la suma
 * cuadre) y total. Los porcentajes NO se muestran; el
 * desglose completo queda en la pantalla del sistema
 * (cambio aprobado en la Fase 4).
 * Variables: $presupuesto, $renglones.
 * =====================================================
 */

$manoObraYServicio = (PagoService::aCentavos($presupuesto['mano_obra'])
    + PagoService::aCentavos($presupuesto['ganancia'])) / 100;
?>
<table class="datos">
    <tr>
        <td class="datos__etiqueta">Cliente</td>
        <td><strong><?= e($presupuesto['cliente_nombre']) ?></strong></td>
    </tr>
    <tr>
        <td class="datos__etiqueta">Descripción</td>
        <td><?= nl2br(e($presupuesto['descripcion'])) ?></td>
    </tr>
</table>

<h2>Materiales</h2>

<table class="tabla">
    <thead>
        <tr>
            <th>Material</th>
            <th class="numero">Cantidad</th>
            <th class="numero">Costo unitario</th>
            <th class="numero">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($renglones as $renglon): ?>
            <tr>
                <td><?= e($renglon['material_nombre']) ?></td>
                <td class="numero">
                    <?= e(Material::cantidadConUnidad($renglon['cantidad'], $renglon['unidad'])) ?>
                </td>
                <td class="numero"><?= e(dinero($renglon['costo_unitario'])) ?></td>
                <td class="numero"><?= e(dinero($renglon['subtotal'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="resumen">
    <tr>
        <td>Materiales</td>
        <td class="numero"><?= e(dinero($presupuesto['costo_materiales'])) ?></td>
    </tr>
    <tr>
        <td>Mano de obra y servicio</td>
        <td class="numero"><?= e(dinero($manoObraYServicio)) ?></td>
    </tr>
    <tr class="total">
        <td>Total</td>
        <td class="numero"><?= e(dinero($presupuesto['total'])) ?></td>
    </tr>
</table>
