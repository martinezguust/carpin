<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/presupuestos.php
 * Lista de presupuestos (HU-14A) con búsqueda por folio,
 * cliente o descripción, y el proyecto en que se
 * convirtió cada uno.
 * Variables: $presupuestos, $busqueda.
 * =====================================================
 */

View::$titulo = 'Presupuestos';
?>
<div class="encabezado-pagina">
    <h1 class="titulo-pagina mb-0">Presupuestos</h1>

    <a class="btn btn-carpin-primario" href="<?= e(View::url('/presupuestos/nuevo')) ?>">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        Nuevo presupuesto
    </a>
</div>

<!-- ===== Búsqueda ===== -->
<form class="filtros" method="get" action="<?= e(View::url('/presupuestos')) ?>">
    <div class="filtros__campo filtros__campo--ancho">
        <label class="form-label" for="q">Buscar</label>
        <input
            class="form-control"
            type="search"
            id="q"
            name="q"
            placeholder="Folio, cliente o descripción"
            value="<?= e($busqueda) ?>"
        >
    </div>

    <div class="filtros__boton">
        <button class="btn btn-carpin-secundario" type="submit">
            <i class="bi bi-search" aria-hidden="true"></i>
            Buscar
        </button>
    </div>
</form>

<!-- ===== Lista ===== -->
<?php if ($presupuestos === []): ?>
    <p class="estado-vacio">No hay presupuestos que coincidan con la búsqueda.</p>
<?php else: ?>
    <table class="table tabla-carpin tabla-tarjetas">
        <thead>
            <tr>
                <th scope="col">Folio</th>
                <th scope="col">Cliente</th>
                <th scope="col">Fecha</th>
                <th scope="col">Total</th>
                <th scope="col">Proyecto</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($presupuestos as $presupuesto): ?>
                <?php
                $urlPresupuesto = View::url('/presupuestos/' . $presupuesto['id_presupuesto']);
                ?>
                <tr>
                    <td data-etiqueta="Folio">
                        <span>
                            <a href="<?= e($urlPresupuesto) ?>">
                                <strong><?= e($presupuesto['folio']) ?></strong>
                            </a>
                            <span class="d-block texto-ayuda texto-recortado">
                                <?= e($presupuesto['descripcion']) ?>
                            </span>
                        </span>
                    </td>
                    <td data-etiqueta="Cliente"><?= e($presupuesto['cliente_nombre']) ?></td>
                    <td data-etiqueta="Fecha"><?= e(fecha($presupuesto['creado_en'])) ?></td>
                    <td data-etiqueta="Total">
                        <strong><?= e(dinero($presupuesto['total'])) ?></strong>
                    </td>
                    <td data-etiqueta="Proyecto">
                        <?php if ($presupuesto['folio_proyecto'] !== null): ?>
                            <span class="etiqueta etiqueta--exito">
                                <?= e($presupuesto['folio_proyecto']) ?>
                            </span>
                        <?php else: ?>
                            <span class="texto-ayuda">Sin convertir</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
