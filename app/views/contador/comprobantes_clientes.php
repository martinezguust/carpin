<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/comprobantes_clientes.php
 * "Comprobantes a clientes" (SRS 10.3, HU-28): comprobantes
 * PDF generados, con su pedido, cliente y fecha. Se generan
 * desde "Pagos de clientes" (respuesta 17 de la Fase 4).
 * Variables: $comprobantes.
 * =====================================================
 */

View::$titulo = 'Comprobantes a clientes';
?>
<h1 class="titulo-pagina mb-1">Comprobantes a clientes</h1>
<p class="subtitulo-pagina">
    Para generar o actualizar uno, abre el pedido en
    <a href="<?= e(View::url('/pagos')) ?>">Pagos de clientes</a>.
</p>

<?php if ($comprobantes === []): ?>
    <p class="estado-vacio">Todavía no se ha generado ningún comprobante.</p>
<?php else: ?>
    <table class="table tabla-carpin tabla-tarjetas">
        <thead>
            <tr>
                <th scope="col">Folio</th>
                <th scope="col">Pedido</th>
                <th scope="col">Cliente</th>
                <th scope="col">Generado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comprobantes as $comprobante): ?>
                <?php
                $tipoRuta = ($comprobante['tipo'] === 'REP') ? 'reparacion' : 'proyecto';
                $urlPedido = View::url('/pagos/' . $tipoRuta . '/' . $comprobante['id_pedido']);
                $urlPdf = View::url('/comprobantes/' . $comprobante['id_comprobante'] . '/pdf');
                ?>
                <tr>
                    <td data-etiqueta="Folio"><strong><?= e($comprobante['folio']) ?></strong></td>
                    <td data-etiqueta="Pedido">
                        <span>
                            <a href="<?= e($urlPedido) ?>">
                                <?= e($comprobante['folio_pedido']) ?>
                            </a>
                            <span class="d-block texto-ayuda">
                                <?= e($comprobante['mueble']) ?>
                            </span>
                        </span>
                    </td>
                    <td data-etiqueta="Cliente"><?= e($comprobante['cliente_nombre']) ?></td>
                    <td data-etiqueta="Generado">
                        <?= e(fechaHora($comprobante['generada_en'])) ?>
                    </td>
                    <td data-etiqueta="Acciones">
                        <a href="<?= e($urlPdf) ?>">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                            Descargar PDF
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
