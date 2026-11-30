<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/cliente/_comprobante_cliente.php
 * Botón para descargar el comprobante PDF del pedido
 * cuando ya existe (RF-31, HU-28).
 * Variable: $comprobante (null si todavía no se genera).
 * =====================================================
 */
?>
<?php if ($comprobante !== null): ?>
    <a
        class="btn btn-carpin-secundario w-100 mt-3"
        href="<?= e(View::url('/comprobantes/' . $comprobante['id_comprobante'] . '/pdf')) ?>"
    >
        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
        Descargar comprobante (<?= e($comprobante['folio']) ?>)
    </a>
<?php endif; ?>
