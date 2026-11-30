<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/comprobantes_proveedor.php
 * Comprobantes de proveedores (HU-12B, RF-54): filtros por
 * proveedor, pagado y periodo (fecha del comprobante),
 * archivo adjunto, edición mientras no estén pagados y
 * "Marcar como pagado". Los vencidos sin pagar se marcan
 * en rojo (respuesta 9 de la Fase 4).
 * Variables: $comprobantes, $filtros, $proveedores, $hoy.
 * =====================================================
 */

View::$titulo = 'Proveedores y comprobantes';

$pestanaActiva = 'comprobantes';
$situaciones = [
    '0' => 'Sin pagar',
    '1' => 'Pagados',
];
$totalCentavos = 0;
?>
<div class="encabezado-pagina">
    <h1 class="titulo-pagina mb-0">Proveedores y comprobantes</h1>

    <a
        class="btn btn-carpin-primario"
        href="<?= e(View::url('/proveedores/comprobantes/nuevo')) ?>"
    >
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        Nuevo comprobante
    </a>
</div>

<?php require __DIR__ . '/_pestanas_proveedores.php'; ?>

<!-- ===== Filtros ===== -->
<form class="filtros" method="get" action="<?= e(View::url('/proveedores/comprobantes')) ?>">
    <div class="filtros__campo filtros__campo--ancho">
        <label class="form-label" for="proveedor">Proveedor</label>
        <select class="form-select" id="proveedor" name="proveedor">
            <option value="">Todos</option>
            <?php foreach ($proveedores as $proveedor): ?>
                <?php $idOpcion = (string) $proveedor['id_proveedor']; ?>
                <option
                    value="<?= e($idOpcion) ?>"
                    <?= seleccionado($filtros['id_proveedor'] === $idOpcion) ?>
                >
                    <?= e($proveedor['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filtros__campo">
        <label class="form-label" for="pagado">Situación</label>
        <select class="form-select" id="pagado" name="pagado">
            <option value="">Todos</option>
            <?php foreach ($situaciones as $clave => $nombre): ?>
                <option
                    value="<?= e($clave) ?>"
                    <?= seleccionado($filtros['pagado'] === (string) $clave) ?>
                >
                    <?= e($nombre) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filtros__campo">
        <label class="form-label" for="desde">Fecha desde</label>
        <input
            class="form-control"
            type="date"
            id="desde"
            name="desde"
            value="<?= e($filtros['desde']) ?>"
        >
    </div>

    <div class="filtros__campo">
        <label class="form-label" for="hasta">Fecha hasta</label>
        <input
            class="form-control"
            type="date"
            id="hasta"
            name="hasta"
            value="<?= e($filtros['hasta']) ?>"
        >
    </div>

    <div class="filtros__boton">
        <button class="btn btn-carpin-secundario" type="submit">
            <i class="bi bi-funnel" aria-hidden="true"></i>
            Filtrar
        </button>
    </div>
</form>

<!-- ===== Lista ===== -->
<?php if ($comprobantes === []): ?>
    <p class="estado-vacio">No hay comprobantes que coincidan con el filtro.</p>
<?php else: ?>
    <table class="table tabla-carpin tabla-tarjetas">
        <thead>
            <tr>
                <th scope="col">Folio</th>
                <th scope="col">Fecha</th>
                <th scope="col">Vencimiento</th>
                <th scope="col">Monto</th>
                <th scope="col">Situación</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comprobantes as $comprobante): ?>
                <?php
                $idComprobante = (int) $comprobante['id_comprobante_prov'];
                $estaPagado = (int) $comprobante['pagado'] === 1;
                $estaVencido = (int) $comprobante['vencido'] === 1;
                $porVencer = (int) $comprobante['por_vencer'] === 1;
                $rutaComprobante = '/proveedores/comprobantes/' . $idComprobante;
                $totalCentavos += PagoService::aCentavos($comprobante['monto']);
                ?>
                <tr
                    id="comprobante<?= e($idComprobante) ?>"
                    class="<?= $estaVencido ? 'fila-alerta' : '' ?>"
                >
                    <td data-etiqueta="Folio">
                        <span>
                            <strong><?= e($comprobante['folio']) ?></strong>
                            <span class="d-block texto-ayuda">
                                <?= e($comprobante['proveedor_nombre']) ?>
                            </span>
                            <?php if ($comprobante['concepto'] !== null): ?>
                                <span class="d-block texto-ayuda">
                                    <?= e($comprobante['concepto']) ?>
                                </span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td data-etiqueta="Fecha"><?= e(fecha($comprobante['fecha'])) ?></td>
                    <td data-etiqueta="Vencimiento">
                        <span>
                            <?= e(fecha($comprobante['fecha_vencimiento'])) ?>
                            <?php if ($estaVencido): ?>
                                <span class="etiqueta etiqueta--error">Vencido</span>
                            <?php elseif ($porVencer): ?>
                                <span class="etiqueta etiqueta--advertencia">Por vencer</span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td data-etiqueta="Monto"><?= e(dinero($comprobante['monto'])) ?></td>
                    <td data-etiqueta="Situación">
                        <?php if ($estaPagado): ?>
                            <span class="etiqueta etiqueta--exito">
                                Pagado el <?= e(fecha($comprobante['pagado_en'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="etiqueta">Sin pagar</span>
                        <?php endif; ?>
                    </td>
                    <td data-etiqueta="Acciones">
                        <span class="acciones-comprobante">
                            <a
                                href="<?= e(View::url($rutaComprobante . '/archivo')) ?>"
                                target="_blank"
                                rel="noopener"
                            >Ver archivo</a>

                            <?php if (!$estaPagado): ?>
                                <a href="<?= e(View::url($rutaComprobante . '/editar')) ?>">
                                    Editar
                                </a>
                                <button
                                    class="btn btn-link p-0 align-baseline text-start"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#pagar<?= e($idComprobante) ?>"
                                    aria-expanded="false"
                                    aria-controls="pagar<?= e($idComprobante) ?>"
                                >Marcar como pagado</button>

                                <form
                                    class="collapse formulario-produccion"
                                    id="pagar<?= e($idComprobante) ?>"
                                    method="post"
                                    action="<?= e(View::url($rutaComprobante . '/pagado')) ?>"
                                >
                                    <?= Csrf::campo() ?>
                                    <label
                                        class="form-label"
                                        for="pagadoEn<?= e($idComprobante) ?>"
                                    >
                                        Fecha de pago
                                    </label>
                                    <input
                                        class="form-control mb-2"
                                        type="date"
                                        id="pagadoEn<?= e($idComprobante) ?>"
                                        name="pagado_en"
                                        max="<?= e($hoy) ?>"
                                        value="<?= e($hoy) ?>"
                                        required
                                    >
                                    <button class="btn btn-carpin-accion w-100" type="submit">
                                        Guardar pago
                                    </button>
                                </form>
                            <?php endif; ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="fila-total">
                <td data-etiqueta="Total" colspan="3"><strong>Total de la lista</strong></td>
                <td data-etiqueta="Monto">
                    <strong><?= e(dinero($totalCentavos / 100)) ?></strong>
                </td>
                <td colspan="2" class="d-none d-md-table-cell"></td>
            </tr>
        </tfoot>
    </table>
<?php endif; ?>
