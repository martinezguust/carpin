<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/comun/reportes.php
 * Página "Reportes" del Contador y del Carpintero (RF-58,
 * respuesta 18 de la Fase 4): un formulario corto por
 * reporte con "Descargar PDF". Horas por trabajador y
 * costo por proyecto también se ven en pantalla.
 * Variables: $fases, $proveedores, $situaciones, $inicioMes,
 * $hoy, $lunes, $domingo.
 * =====================================================
 */

View::$titulo = 'Reportes';

/**
 * Arma la URL del PDF de un reporte.
 *
 * Recibe: $reporte, ej. "costos".
 * Devuelve: URL completa.
 */
$urlPdf = fn(string $reporte): string => View::url('/reportes/' . $reporte . '/pdf');
?>
<h1 class="titulo-pagina mb-1">Reportes</h1>
<p class="subtitulo-pagina">Elige los filtros de cada reporte y descárgalo en PDF.</p>

<div class="row g-4">

    <!-- ===== Proyectos por fase ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Proyectos por fase</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('proyectos')) ?>">
                <div class="formulario-reporte__campo">
                    <label class="form-label" for="faseReporte">Fase</label>
                    <select class="form-select" id="faseReporte" name="fase">
                        <option value="">Todas</option>
                        <?php foreach ($fases as $idFase => $fase): ?>
                            <option value="<?= e($idFase) ?>"><?= e($fase['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php require __DIR__ . '/_boton_pdf.php'; ?>
            </form>
        </section>
    </div>

    <!-- ===== Horas por trabajador ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Horas por trabajador</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('horas')) ?>">
                <?php
                $prefijo = 'horas';
                $desdeOmision = $inicioMes;
                $hastaOmision = $hoy;
                require __DIR__ . '/_periodo_reporte.php';
                require __DIR__ . '/_boton_pdf.php';
                ?>
            </form>
            <a class="d-inline-block mt-2" href="<?= e(View::url('/reportes/horas')) ?>">
                Ver en pantalla
            </a>
        </section>
    </div>

    <!-- ===== Nómina del periodo ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Nómina del periodo</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('nomina')) ?>">
                <?php
                $prefijo = 'nomina';
                $desdeOmision = $lunes;
                $hastaOmision = $domingo;
                require __DIR__ . '/_periodo_reporte.php';
                require __DIR__ . '/_boton_pdf.php';
                ?>
            </form>
            <p class="texto-ayuda mt-2 mb-0">
                Si ya se pagó una nómina con ese mismo periodo, el reporte muestra lo pagado.
            </p>
        </section>
    </div>

    <!-- ===== Inventario y existencias bajas ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Inventario y existencias bajas</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('inventario')) ?>">
                <p class="texto-ayuda mb-0">Existencias actuales de los materiales activos.</p>
                <?php require __DIR__ . '/_boton_pdf.php'; ?>
            </form>
        </section>
    </div>

    <!-- ===== Cuentas por cobrar ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Cuentas por cobrar</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('cuentas')) ?>">
                <p class="texto-ayuda mb-0">Proyectos y reparaciones con saldo pendiente.</p>
                <?php require __DIR__ . '/_boton_pdf.php'; ?>
            </form>
        </section>
    </div>

    <!-- ===== Comprobantes de proveedores ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Comprobantes de proveedores</h2>
            <form
                class="formulario-reporte"
                method="get"
                action="<?= e($urlPdf('comprobantes')) ?>"
            >
                <div class="formulario-reporte__campo">
                    <label class="form-label" for="proveedorReporte">Proveedor</label>
                    <select class="form-select" id="proveedorReporte" name="proveedor">
                        <option value="">Todos</option>
                        <?php foreach ($proveedores as $proveedor): ?>
                            <option value="<?= e($proveedor['id_proveedor']) ?>">
                                <?= e($proveedor['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="formulario-reporte__campo">
                    <label class="form-label" for="pagadoReporte">Situación</label>
                    <select class="form-select" id="pagadoReporte" name="pagado">
                        <option value="">Todos</option>
                        <option value="0">Sin pagar</option>
                        <option value="1">Pagados</option>
                    </select>
                </div>
                <?php
                $prefijo = 'comprobantes';
                $desdeOmision = '';
                $hastaOmision = '';
                require __DIR__ . '/_periodo_reporte.php';
                require __DIR__ . '/_boton_pdf.php';
                ?>
            </form>
        </section>
    </div>

    <!-- ===== Costo por proyecto (HU-11A) ===== -->
    <div class="col-12 col-lg-6">
        <section class="tarjeta-carpin h-100">
            <h2 class="titulo-seccion">Costo por proyecto</h2>
            <form class="formulario-reporte" method="get" action="<?= e($urlPdf('costos')) ?>">
                <div class="formulario-reporte__campo">
                    <label class="form-label" for="situacionReporte">Proyectos</label>
                    <select class="form-select" id="situacionReporte" name="situacion">
                        <?php foreach ($situaciones as $clave => $nombre): ?>
                            <option value="<?= e($clave) ?>"><?= e($nombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php require __DIR__ . '/_boton_pdf.php'; ?>
            </form>
            <a class="d-inline-block mt-2" href="<?= e(View::url('/reportes/costos')) ?>">
                Ver en pantalla
            </a>
        </section>
    </div>

</div>
