<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/_fila_nomina.php
 * Renglón de un trabajador en la nómina (mockup 5): forma
 * de pago, horas o días, pago por tiempo, por proyecto y
 * total. Se usa en el cálculo del periodo y en el detalle
 * de una nómina pagada.
 * Variables: $fila; opcional $urlRecibo (liga al recibo PDF).
 * =====================================================
 */

$urlRecibo = $urlRecibo ?? null;

// Horas para "Por hora", días para "Por día" y guion para "Por proyecto"
if ($fila['forma_pago'] === 'HORA') {
    $tiempoTrabajado = number_format((float) $fila['horas'], 2) . ' h';
} elseif ($fila['forma_pago'] === 'DIA') {
    $tiempoTrabajado = $fila['dias'] . (((int) $fila['dias'] === 1) ? ' día' : ' días');
} else {
    $tiempoTrabajado = '—';
}

$porTiempo = PagoService::aCentavos($fila['monto_tiempo']) > 0
    ? dinero($fila['monto_tiempo'])
    : '—';
$porProyecto = PagoService::aCentavos($fila['monto_proyectos']) > 0
    ? dinero($fila['monto_proyectos'])
    : '—';
?>
<tr>
    <td data-etiqueta="Trabajador">
        <span>
            <strong><?= e($fila['nombre_completo']) ?></strong>
            <span class="d-block texto-ayuda"><?= e(etiquetaRol($fila['rol'])) ?></span>
        </span>
    </td>
    <td data-etiqueta="Forma de pago">
        <span class="etiqueta"><?= e(etiquetaFormaPago($fila['forma_pago'])) ?></span>
    </td>
    <td data-etiqueta="Horas / días"><?= e($tiempoTrabajado) ?></td>
    <td data-etiqueta="Por tiempo"><?= e($porTiempo) ?></td>
    <td data-etiqueta="Por proyecto"><?= e($porProyecto) ?></td>
    <td data-etiqueta="Total">
        <span>
            <strong><?= e(dinero($fila['total'])) ?></strong>
            <?php if ($urlRecibo !== null): ?>
                <a class="d-block" href="<?= e($urlRecibo) ?>">
                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                    Recibo PDF
                </a>
            <?php endif; ?>
        </span>
    </td>
</tr>
