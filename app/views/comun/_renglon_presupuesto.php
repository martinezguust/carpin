<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/_renglon_presupuesto.php
 * Renglón de material de un presupuesto: material (con su
 * costo y unidad para el cálculo en pantalla), cantidad,
 * subtotal y botón para quitarlo.
 * Variables: $indice (posición, o "" en la plantilla),
 * $renglon, $materiales, $errores.
 * =====================================================
 */

$campoError = 'renglon_' . $indice;
$tieneError = $indice !== '' && isset($errores[$campoError]);
$claseError = $tieneError ? 'is-invalid' : '';
?>
<div class="renglon-presupuesto" data-renglon>
    <div class="renglon-presupuesto__material">
        <span class="form-label d-block" aria-hidden="true">Material</span>
        <select
            class="form-select <?= e($claseError) ?>"
            name="material[]"
            aria-label="Material"
            data-material
        >
            <option value="">Elige un material</option>
            <?php foreach ($materiales as $material): ?>
                <?php
                $idOpcion = (string) $material['id_material'];
                $unidad = Material::UNIDADES[$material['unidad']]['corta'] ?? '';
                ?>
                <option
                    value="<?= e($idOpcion) ?>"
                    data-costo="<?= e($material['costo_unitario']) ?>"
                    data-unidad="<?= e($unidad) ?>"
                    <?= seleccionado($renglon['id_material'] === $idOpcion) ?>
                >
                    <?= e($material['nombre']) ?> · <?= e(dinero($material['costo_unitario'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="renglon-presupuesto__cantidad">
        <span class="form-label d-block" aria-hidden="true">Cantidad</span>
        <input
            class="form-control <?= e($claseError) ?>"
            name="cantidad[]"
            type="text"
            inputmode="decimal"
            maxlength="11"
            pattern="<?= e(Validacion::PATRON_MONTO) ?>"
            title="Solo números, con máximo 2 decimales"
            data-solo="decimal"
            aria-label="Cantidad"
            value="<?= e($renglon['cantidad']) ?>"
            data-cantidad
        >
    </div>

    <div class="renglon-presupuesto__subtotal">
        <span class="form-label d-block">Subtotal</span>
        <strong data-subtotal>$0.00</strong>
    </div>

    <button
        class="btn btn-link texto-peligro renglon-presupuesto__quitar"
        type="button"
        aria-label="Quitar material"
        data-quitar
    >
        <i class="bi bi-trash" aria-hidden="true"></i>
    </button>

    <?php if ($tieneError): ?>
        <p class="renglon-presupuesto__error"><?= e($errores[$campoError]) ?></p>
    <?php endif; ?>
</div>
