<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/layouts/_campo_telefono.php
 * Campo de teléfono con la lada aparte (+52 por omisión) y
 * exactamente 10 dígitos: solo números, sin espacios ni
 * guiones (Validacion::telefono). La lada se envía como
 * "{campo}_lada".
 * Variables: $campoTelefono, nombre del campo (ej. "telefono");
 * $etiquetaTelefono; $valorTelefono, los 10 dígitos;
 * $valorLada; $obligatorioTelefono; $errores.
 * =====================================================
 */

$idTelefono = $campoTelefono;
$valorLada = ($valorLada !== '') ? $valorLada : Validacion::LADA_OMISION;
?>
<label class="form-label" for="<?= e($idTelefono) ?>"><?= e($etiquetaTelefono) ?></label>
<div class="input-group campo-telefono has-validation">
    <select
        class="form-select campo-telefono__lada"
        name="<?= e($campoTelefono) ?>_lada"
        aria-label="Lada de <?= e(mb_strtolower($etiquetaTelefono)) ?>"
    >
        <?php foreach (Validacion::LADAS as $lada => $nombreLada): ?>
            <option value="<?= e($lada) ?>" <?= seleccionado($valorLada === $lada) ?>>
                <?= e($nombreLada) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input
        class="form-control <?= claseInvalida($errores, $campoTelefono) ?>"
        type="tel"
        id="<?= e($idTelefono) ?>"
        name="<?= e($campoTelefono) ?>"
        maxlength="10"
        inputmode="numeric"
        pattern="<?= e(Validacion::PATRON_TELEFONO) ?>"
        title="Exactamente 10 dígitos, solo números"
        placeholder="10 dígitos"
        autocomplete="tel-national"
        data-solo="digitos"
        value="<?= e($valorTelefono) ?>"
        <?= $obligatorioTelefono ? 'required' : '' ?>
    >
    <?= mensajeError($errores, $campoTelefono) ?>
</div>
