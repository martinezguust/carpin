<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/proveedores.php
 * Lista de proveedores (HU-12A, RF-52) con contacto,
 * productos que surten y comprobantes sin pagar.
 * Variables: $proveedores, $incluirBajas.
 * =====================================================
 */

View::$titulo = 'Proveedores y comprobantes';

$pestanaActiva = 'proveedores';
?>
<div class="encabezado-pagina">
    <h1 class="titulo-pagina mb-0">Proveedores y comprobantes</h1>

    <a class="btn btn-carpin-primario" href="<?= e(View::url('/proveedores/nuevo')) ?>">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        Nuevo proveedor
    </a>
</div>

<?php require __DIR__ . '/_pestanas_proveedores.php'; ?>

<!-- ===== Filtro ===== -->
<form class="filtros" method="get" action="<?= e(View::url('/proveedores')) ?>">
    <div class="filtros__campo d-flex align-items-end">
        <div class="form-check mb-2">
            <input
                class="form-check-input"
                type="checkbox"
                id="bajas"
                name="bajas"
                value="1"
                <?= $incluirBajas ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="bajas">Mostrar dados de baja</label>
        </div>
    </div>

    <div class="filtros__boton">
        <button class="btn btn-carpin-secundario" type="submit">
            <i class="bi bi-funnel" aria-hidden="true"></i>
            Filtrar
        </button>
    </div>
</form>

<!-- ===== Lista ===== -->
<?php if ($proveedores === []): ?>
    <p class="estado-vacio">Todavía no hay proveedores registrados.</p>
<?php else: ?>
    <table class="table tabla-carpin tabla-tarjetas">
        <thead>
            <tr>
                <th scope="col">Proveedor</th>
                <th scope="col">Contacto</th>
                <th scope="col">Productos</th>
                <th scope="col">Sin pagar</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($proveedores as $proveedor): ?>
                <?php
                $idProveedor = (int) $proveedor['id_proveedor'];
                $estaActivo = (int) $proveedor['activo'] === 1;
                $contacto = array_filter([
                    $proveedor['contacto'],
                    $proveedor['telefono'],
                    $proveedor['correo'],
                ]);
                $urlSinPagar = View::url(
                    '/proveedores/comprobantes?pagado=0&proveedor=' . $idProveedor
                );
                $urlEstado = View::url('/proveedores/' . $idProveedor . '/estado');
                $urlEditar = View::url('/proveedores/' . $idProveedor . '/editar');
                ?>
                <tr>
                    <td data-etiqueta="Proveedor">
                        <span>
                            <strong><?= e($proveedor['nombre']) ?></strong>
                            <?php if (!$estaActivo): ?>
                                <span class="etiqueta">Dado de baja</span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td data-etiqueta="Contacto">
                        <?= ($contacto === []) ? '—' : e(implode(' · ', $contacto)) ?>
                    </td>
                    <td data-etiqueta="Productos"><?= e($proveedor['productos'] ?? '—') ?></td>
                    <td data-etiqueta="Sin pagar">
                        <a href="<?= e($urlSinPagar) ?>">
                            <?= e($proveedor['sin_pagar']) ?> comprobante(s)
                        </a>
                    </td>
                    <td data-etiqueta="Acciones">
                        <span class="d-flex flex-wrap gap-2">
                            <a href="<?= e($urlEditar) ?>">
                                Editar
                            </a>
                            <form
                                method="post"
                                action="<?= e($urlEstado) ?>"
                                <?php if ($estaActivo): ?>
                                    data-confirmar="¿Dar de baja este proveedor?"
                                <?php endif; ?>
                            >
                                <?= Csrf::campo() ?>
                                <input
                                    type="hidden"
                                    name="accion"
                                    value="<?= $estaActivo ? 'baja' : 'reactivar' ?>"
                                >
                                <button class="btn btn-link p-0 align-baseline" type="submit">
                                    <?= $estaActivo ? 'Dar de baja' : 'Reactivar' ?>
                                </button>
                            </form>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
