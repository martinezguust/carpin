<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/reporte_costos.php
 * Costo por proyecto (HU-11A, RF-57): materiales + mano de
 * obra contra el precio cobrado, con la diferencia
 * (respuesta 16 de la Fase 4). En los proyectos que no se
 * han entregado la mano de obra es la estimada (RN-12).
 * Variables: $calculo, $filtros, $situaciones.
 * =====================================================
 */

View::$titulo = 'Costo por proyecto';

$filas = $calculo['filas'];
$totales = $calculo['totales'];
$parametros = http_build_query([
    'situacion' => $filtros['situacion'],
    'q'         => $filtros['busqueda'],
]);
?>
<a class="enlace-regreso" href="<?= e(View::url('/reportes')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Reportes
</a>

<div class="encabezado-pagina">
    <h1 class="titulo-pagina mb-0">Costo por proyecto</h1>

    <a
        class="btn btn-carpin-secundario"
        href="<?= e(View::url('/reportes/costos/pdf?' . $parametros)) ?>"
    >
        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
        Descargar PDF
    </a>
</div>

<!-- ===== Filtros ===== -->
<form class="filtros" method="get" action="<?= e(View::url('/reportes/costos')) ?>">
    <div class="filtros__campo">
        <label class="form-label" for="situacion">Proyectos</label>
        <select class="form-select" id="situacion" name="situacion">
            <?php foreach ($situaciones as $clave => $nombre): ?>
                <option
                    value="<?= e($clave) ?>"
                    <?= seleccionado($filtros['situacion'] === $clave) ?>
                >
                    <?= e($nombre) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filtros__campo filtros__campo--ancho">
        <label class="form-label" for="q">Buscar</label>
        <input
            class="form-control"
            type="search"
            id="q"
            name="q"
            placeholder="Folio o cliente"
            value="<?= e($filtros['busqueda']) ?>"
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
<?php if ($filas === []): ?>
    <p class="estado-vacio">No hay proyectos que coincidan con el filtro.</p>
<?php else: ?>
    <table class="table tabla-carpin tabla-tarjetas">
        <thead>
            <tr>
                <th scope="col">Proyecto</th>
                <th scope="col">Materiales</th>
                <th scope="col">Mano de obra</th>
                <th scope="col">Costo total</th>
                <th scope="col">Precio cobrado</th>
                <th scope="col">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filas as $fila): ?>
                <tr class="<?= ($fila['diferencia'] < 0) ? 'fila-alerta' : '' ?>">
                    <td data-etiqueta="Proyecto">
                        <span>
                            <strong><?= e($fila['folio']) ?></strong> ·
                            <?= e($fila['tipo_mueble']) ?>
                            <span class="d-block texto-ayuda">
                                <?= e($fila['cliente_nombre']) ?> · <?= e($fila['fase_nombre']) ?>
                            </span>
                        </span>
                    </td>
                    <td data-etiqueta="Materiales"><?= e(dinero($fila['materiales'])) ?></td>
                    <td data-etiqueta="Mano de obra">
                        <span>
                            <?= e(dinero($fila['mano_obra'])) ?>
                            <?php if ($fila['estimada']): ?>
                                <span class="etiqueta">Estimada</span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td data-etiqueta="Costo total"><?= e(dinero($fila['costo'])) ?></td>
                    <td data-etiqueta="Precio cobrado"><?= e(dinero($fila['precio'])) ?></td>
                    <td data-etiqueta="Diferencia">
                        <strong><?= e(dinero($fila['diferencia'])) ?></strong>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="fila-total">
                <td data-etiqueta="Total"><strong>Total</strong></td>
                <td data-etiqueta="Materiales"><?= e(dinero($totales['materiales'])) ?></td>
                <td data-etiqueta="Mano de obra"><?= e(dinero($totales['mano_obra'])) ?></td>
                <td data-etiqueta="Costo total"><?= e(dinero($totales['costo'])) ?></td>
                <td data-etiqueta="Precio cobrado"><?= e(dinero($totales['precio'])) ?></td>
                <td data-etiqueta="Diferencia">
                    <strong><?= e(dinero($totales['diferencia'])) ?></strong>
                </td>
            </tr>
        </tfoot>
    </table>
<?php endif; ?>

<p class="texto-ayuda">
    Materiales: salidas de inventario del proyecto. Mano de obra: lo repartido al entregar el
    mueble; si todavía no se entrega, la estimada (la del presupuesto o precio × % de mano de
    obra). Diferencia = precio cobrado − costo total.
</p>
