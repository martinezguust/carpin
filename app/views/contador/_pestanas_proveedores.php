<?php
/*
 * =====================================================
 * Carpintería Carpin – app/views/contador/_pestanas_proveedores.php
 * Pestañas de "Proveedores y comprobantes" (SRS 10.3 y
 * CU-12: "Proveedores → Comprobantes").
 * Variable: $pestanaActiva, "proveedores" o "comprobantes".
 * =====================================================
 */

$pestanas = [
    'proveedores'  => ['/proveedores', 'Proveedores'],
    'comprobantes' => ['/proveedores/comprobantes', 'Comprobantes'],
];
?>
<ul class="nav nav-tabs pestanas-carpin mb-4">
    <?php foreach ($pestanas as $clave => [$ruta, $texto]): ?>
        <li class="nav-item">
            <a
                class="nav-link <?= ($clave === $pestanaActiva) ? 'active' : '' ?>"
                href="<?= e(View::url($ruta)) ?>"
                <?= ($clave === $pestanaActiva) ? 'aria-current="page"' : '' ?>
            ><?= e($texto) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
