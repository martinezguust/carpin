<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/layouts/pdf.php
 * Layout de los documentos PDF (Dompdf): encabezado con el
 * logo y los datos de la carpintería, título, contenido y
 * pie con la leyenda (ej. "Comprobante sin validez fiscal")
 * y la fecha de generación. Colores de la paleta madera
 * (SRS 10.1) y tipografía DejaVu (respuesta 19).
 * Variables: $contenido, $negocio, $logoDatos, $titulo;
 * opcionales: $subtitulo, $leyenda.
 * =====================================================
 */

$subtitulo = $subtitulo ?? '';
$leyenda = $leyenda ?? '';
$nombreNegocio = $negocio['nombre_negocio'] ?? 'Carpin';
?>
<!DOCTYPE html>
<html lang="es-MX">

<head>
    <meta charset="UTF-8">
    <title><?= e($titulo) ?></title>

    <style>
        /* ===== Hoja ===== */
        @page {
            margin: 1.6cm 1.5cm 2cm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            color: #2B2B2B;
        }

        /* ===== Encabezado ===== */
        .encabezado {
            width: 100%;
            border-bottom: 2px solid #5D3A1A;
            margin-bottom: 14px;
        }

        .encabezado td {
            vertical-align: middle;
            padding-bottom: 8px;
        }

        .encabezado__logo img {
            max-height: 55px;
            max-width: 160px;
        }

        .encabezado__nombre {
            font-family: "DejaVu Serif", serif;
            font-size: 16pt;
            font-weight: bold;
            color: #5D3A1A;
        }

        .encabezado__datos {
            text-align: right;
            font-size: 8.5pt;
            color: #555555;
        }

        /* ===== Títulos ===== */
        h1 {
            font-family: "DejaVu Serif", serif;
            font-size: 15pt;
            color: #5D3A1A;
            margin: 0 0 2px;
        }

        h2 {
            font-family: "DejaVu Serif", serif;
            font-size: 11pt;
            color: #5D3A1A;
            margin: 16px 0 6px;
        }

        .subtitulo {
            color: #555555;
            margin: 0 0 12px;
        }

        /* ===== Datos en dos columnas ===== */
        .datos {
            width: 100%;
            margin-bottom: 8px;
        }

        .datos td {
            padding: 2px 0;
            vertical-align: top;
        }

        .datos__etiqueta {
            width: 30%;
            color: #555555;
        }

        /* ===== Tablas ===== */
        .tabla {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .tabla th {
            background-color: #EADBC8;
            color: #2B2B2B;
            font-size: 8pt;
            text-align: left;
            text-transform: uppercase;
            padding: 5px 6px;
        }

        .tabla td {
            border-bottom: 1px solid #EADBC8;
            padding: 5px 6px;
            vertical-align: top;
        }

        .tabla .numero {
            text-align: right;
            white-space: nowrap;
        }

        .tabla .fila-total td {
            font-weight: bold;
            background-color: #F7F1E8;
            border-bottom: 0;
        }

        .tabla .fila-alerta td {
            color: #B23A2E;
        }

        /* ===== Resumen de importes ===== */
        .resumen {
            width: 55%;
            margin-left: 45%;
            border-collapse: collapse;
        }

        .resumen td {
            padding: 4px 6px;
        }

        .resumen .numero {
            text-align: right;
        }

        .resumen .total td {
            font-weight: bold;
            font-size: 11pt;
            border-top: 2px solid #5D3A1A;
        }

        /* ===== Textos ===== */
        .ayuda {
            color: #555555;
            font-size: 8.5pt;
        }

        .alerta {
            color: #B23A2E;
            font-weight: bold;
        }

        .vacio {
            color: #555555;
            font-style: italic;
        }

        /* ===== Pie ===== */
        .pie {
            position: fixed;
            bottom: -1.2cm;
            left: 0;
            right: 0;
            font-size: 8pt;
            color: #555555;
            border-top: 1px solid #EADBC8;
            padding-top: 4px;
        }

        .pie__leyenda {
            font-weight: bold;
            color: #5D3A1A;
        }
    </style>
</head>

<body>
    <!-- ===== Pie (se repite en cada hoja) ===== -->
    <div class="pie">
        <?php if ($leyenda !== ''): ?>
            <span class="pie__leyenda"><?= e($leyenda) ?></span> ·
        <?php endif; ?>
        Generado el <?= e(fechaHora(date('Y-m-d H:i:s'))) ?>
        · <?= e($nombreNegocio) ?>
    </div>

    <!-- ===== Encabezado con logo y datos de la carpintería ===== -->
    <table class="encabezado">
        <tr>
            <td class="encabezado__logo">
                <?php if ($logoDatos !== null): ?>
                    <img src="<?= e($logoDatos) ?>" alt="Logo">
                <?php else: ?>
                    <span class="encabezado__nombre"><?= e($nombreNegocio) ?></span>
                <?php endif; ?>
            </td>
            <td class="encabezado__datos">
                <?php if ($logoDatos !== null): ?>
                    <strong><?= e($nombreNegocio) ?></strong><br>
                <?php endif; ?>
                <?php if (!empty($negocio['direccion'])): ?>
                    <?= e($negocio['direccion']) ?><br>
                <?php endif; ?>
                <?php if (!empty($negocio['telefono'])): ?>
                    Tel. <?= e($negocio['telefono']) ?>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <h1><?= e($titulo) ?></h1>
    <?php if ($subtitulo !== ''): ?>
        <p class="subtitulo"><?= e($subtitulo) ?></p>
    <?php endif; ?>

    <?= $contenido ?>
</body>

</html>
