<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/nomina.php
 * Nómina del periodo (HU-13, RF-45, RF-46, CU-10, mockup 5):
 * total a pagar, horas registradas, proyectos entregados y
 * tabla por trabajador según su forma de pago; "Cambiar
 * periodo", "Registrar pago" y las nóminas ya pagadas.
 * Variables: $desde, $hasta, $calculo, $traslape, $nominas,
 * $porcentajesRol, $metodos, $datos, $errores.
 * =====================================================
 */

View::$titulo = 'Nómina';

$filas = $calculo['filas'];
$sinConfigurar = $calculo['sinConfigurar'];
$hoy = date('Y-m-d');
$terminoPeriodo = $hasta <= $hoy;
$puedeRegistrar = $traslape === null && $terminoPeriodo && $calculo['total'] > 0;

// Los formularios se abren solos si regresaron con errores
$abrirPeriodo = isset($errores['periodo']);
$abrirPago = isset($errores['pago']) || isset($errores['fecha_pago']) || isset($errores['metodo']);

// Nota del reparto: "lijado 45 %, pintura 55 %" (RN-13)
$tipoPorRol = array_flip(Actividad::ROL_POR_TIPO);
$partesReparto = [];

foreach ($porcentajesRol as $fila) {
    $tipo = $tipoPorRol[$fila['rol']] ?? null;

    if ($tipo !== null) {
        $partesReparto[] = mb_strtolower(etiquetaActividad($tipo)) . ' '
            . number_format((float) $fila['porcentaje'], 0) . ' %';
    }
}
?>
<div class="encabezado-pagina">
    <div>
        <h1 class="titulo-pagina mb-0">Nómina</h1>
        <p class="subtitulo-pagina mb-0">
            Periodo del <?= e(fecha($desde)) ?> al <?= e(fecha($hasta)) ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button
            class="btn btn-carpin-secundario"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#cambiarPeriodo"
            aria-expanded="<?= $abrirPeriodo ? 'true' : 'false' ?>"
            aria-controls="cambiarPeriodo"
        >Cambiar periodo</button>

        <?php if ($puedeRegistrar): ?>
            <button
                class="btn btn-carpin-accion"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#registrarPago"
                aria-expanded="<?= $abrirPago ? 'true' : 'false' ?>"
                aria-controls="registrarPago"
            >Registrar pago</button>
        <?php endif; ?>
    </div>
</div>

<!-- ===== Cambiar periodo ===== -->
<form
    class="collapse filtros <?= $abrirPeriodo ? 'show' : '' ?>"
    id="cambiarPeriodo"
    method="get"
    action="<?= e(View::url('/nomina')) ?>"
>
    <div class="filtros__campo">
        <label class="form-label" for="desde">Desde</label>
        <input class="form-control" type="date" id="desde" name="desde" value="<?= e($desde) ?>">
    </div>

    <div class="filtros__campo">
        <label class="form-label" for="hasta">Hasta</label>
        <input class="form-control" type="date" id="hasta" name="hasta" value="<?= e($hasta) ?>">
    </div>

    <div class="filtros__boton">
        <button class="btn btn-carpin-secundario" type="submit">Ver periodo</button>
    </div>
</form>

<?php if (isset($errores['periodo'])): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($errores['periodo']) ?> Se muestra la semana actual.
    </div>
<?php endif; ?>

<?php if (isset($errores['pago'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errores['pago']) ?></div>
<?php endif; ?>

<?php if ($traslape !== null): ?>
    <!-- Periodo ya pagado (respuesta 4): no se muestra como pendiente -->
    <div class="alert alert-info" role="status">
        Este periodo ya está pagado: se cruza con la nómina del
        <?= e(fecha($traslape['periodo_inicio'])) ?> al <?= e(fecha($traslape['periodo_fin'])) ?>.
        <a href="<?= e(View::url('/nomina/' . $traslape['id_nomina'])) ?>">Ver lo pagado</a>
    </div>
<?php elseif (!$terminoPeriodo): ?>
    <div class="alert alert-info" role="status">
        El periodo todavía no termina: podrás registrar el pago a partir del
        <?= e(fecha($hasta)) ?>.
    </div>
<?php endif; ?>

<?php if ($sinConfigurar !== [] && $traslape === null): ?>
    <!-- CU-10, A1: se señalan y se excluyen hasta configurarlos -->
    <div class="alert alert-warning" role="alert">
        <strong>Sin forma de pago o tarifa configurada (no entran a la nómina):</strong>
        <?= e(implode(', ', array_column($sinConfigurar, 'nombre_completo'))) ?>.
        <a href="<?= e(View::url('/trabajadores')) ?>">Configurar formas de pago</a>
    </div>
<?php endif; ?>

<!-- ===== Registrar pago (RF-46) ===== -->
<?php if ($puedeRegistrar): ?>
    <section
        class="collapse tarjeta-carpin mb-4 <?= $abrirPago ? 'show' : '' ?>"
        id="registrarPago"
    >
        <h2 class="titulo-seccion">Registrar pago de la nómina</h2>

        <form
            method="post"
            action="<?= e(View::url('/nomina')) ?>"
            data-confirmar="¿Registrar la nómina como pagada? Ya no se podrá cambiar."
            novalidate
        >
            <?= Csrf::campo() ?>
            <input type="hidden" name="desde" value="<?= e($desde) ?>">
            <input type="hidden" name="hasta" value="<?= e($hasta) ?>">

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="fecha_pago">Fecha del pago</label>
                    <input
                        class="form-control <?= claseInvalida($errores, 'fecha_pago') ?>"
                        type="date"
                        id="fecha_pago"
                        name="fecha_pago"
                        max="<?= e($hoy) ?>"
                        value="<?= e($datos['fecha_pago']) ?>"
                        required
                    >
                    <?= mensajeError($errores, 'fecha_pago') ?>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label" for="metodo">Método</label>
                    <select
                        class="form-select <?= claseInvalida($errores, 'metodo') ?>"
                        id="metodo"
                        name="metodo"
                        required
                    >
                        <option value="">Elige un método</option>
                        <?php foreach ($metodos as $clave => $metodo): ?>
                            <option
                                value="<?= e($clave) ?>"
                                <?= seleccionado($datos['metodo'] === $clave) ?>
                            >
                                <?= e($metodo) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= mensajeError($errores, 'metodo') ?>
                </div>

                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button class="btn btn-carpin-accion w-100" type="submit">
                        Pagar <?= e(dinero($calculo['total'])) ?>
                    </button>
                </div>
            </div>

            <p class="texto-ayuda mt-3 mb-0">
                Se guardará lo que recibe cada trabajador y podrás descargar sus recibos en PDF.
            </p>
        </form>
    </section>
<?php endif; ?>

<?php if ($traslape === null): ?>
    <!-- ===== Indicadores ===== -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <section class="indicador">
                <p class="indicador__titulo">Total a pagar</p>
                <p class="indicador__valor"><?= e(dinero($calculo['total'])) ?></p>
            </section>
        </div>
        <div class="col-6 col-md-4">
            <section class="indicador">
                <p class="indicador__titulo">Horas registradas</p>
                <p class="indicador__valor"><?= e(number_format($calculo['horas'], 2)) ?> h</p>
            </section>
        </div>
        <div class="col-6 col-md-4">
            <section class="indicador">
                <p class="indicador__titulo">Proyectos entregados</p>
                <p class="indicador__valor"><?= e($calculo['proyectos']) ?></p>
            </section>
        </div>
    </div>

    <!-- ===== Nómina por trabajador ===== -->
    <?php if ($filas === []): ?>
        <p class="estado-vacio">No hay trabajadores con forma de pago configurada.</p>
    <?php else: ?>
        <table class="table tabla-carpin tabla-tarjetas">
            <thead>
                <tr>
                    <th scope="col">Trabajador</th>
                    <th scope="col">Forma de pago</th>
                    <th scope="col">Horas / días</th>
                    <th scope="col">Por tiempo</th>
                    <th scope="col">Por proyecto</th>
                    <th scope="col">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filas as $fila): ?>
                    <?php require __DIR__ . '/_fila_nomina.php'; ?>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fila-total">
                    <td data-etiqueta="Total" colspan="5"><strong>Total a pagar</strong></td>
                    <td data-etiqueta="Importe">
                        <strong><?= e(dinero($calculo['total'])) ?></strong>
                    </td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>

    <?php if ($partesReparto !== []): ?>
        <p class="texto-ayuda">
            El pago por proyecto se calcula al entregar el mueble: mano de obra × porcentaje del rol
            (<?= e(implode(', ', $partesReparto)) ?>).
        </p>
    <?php endif; ?>
<?php endif; ?>

<!-- ===== Nóminas pagadas ===== -->
<section class="tarjeta-carpin mt-4">
    <h2 class="titulo-seccion">Nóminas pagadas</h2>

    <?php if ($nominas === []): ?>
        <p class="texto-ayuda mb-0">Todavía no se ha registrado ninguna nómina.</p>
    <?php else: ?>
        <table class="table tabla-carpin tabla-tarjetas mb-0">
            <thead>
                <tr>
                    <th scope="col">Periodo</th>
                    <th scope="col">Trabajadores</th>
                    <th scope="col">Total</th>
                    <th scope="col">Pagada el</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($nominas as $nomina): ?>
                    <tr>
                        <td data-etiqueta="Periodo">
                            <?= e(fecha($nomina['periodo_inicio'])) ?> al
                            <?= e(fecha($nomina['periodo_fin'])) ?>
                        </td>
                        <td data-etiqueta="Trabajadores"><?= e($nomina['trabajadores']) ?></td>
                        <td data-etiqueta="Total"><?= e(dinero($nomina['total'])) ?></td>
                        <td data-etiqueta="Pagada el">
                            <?= e(fecha($nomina['pagada_en'])) ?> ·
                            <?= e($metodos[$nomina['metodo']] ?? '') ?>
                        </td>
                        <td data-etiqueta="Acciones">
                            <a href="<?= e(View::url('/nomina/' . $nomina['id_nomina'])) ?>">
                                Ver detalle y recibos
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
