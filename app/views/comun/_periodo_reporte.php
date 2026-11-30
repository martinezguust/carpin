<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/_periodo_reporte.php
 * Campos "Desde" y "Hasta" de un reporte.
 * Variables: $prefijo (para que los id no se repitan),
 * $desdeOmision y $hastaOmision ("" para dejarlos vacíos).
 * =====================================================
 */
?>
<div class="formulario-reporte__campo">
    <label class="form-label" for="<?= e($prefijo) ?>Desde">Desde</label>
    <input
        class="form-control"
        type="date"
        id="<?= e($prefijo) ?>Desde"
        name="desde"
        value="<?= e($desdeOmision) ?>"
    >
</div>
<div class="formulario-reporte__campo">
    <label class="form-label" for="<?= e($prefijo) ?>Hasta">Hasta</label>
    <input
        class="form-control"
        type="date"
        id="<?= e($prefijo) ?>Hasta"
        name="hasta"
        value="<?= e($hastaOmision) ?>"
    >
</div>
