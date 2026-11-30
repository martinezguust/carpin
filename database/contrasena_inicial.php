<?php
/*
 * =====================================================
 * Carpintería Carpin – database/contrasena_inicial.php
 * Contraseña inicial de las 6 cuentas que crea seed.php
 * (y que revisa verificar.php):
 *   - si existe la variable de entorno CARPIN_PASSWORD_INICIAL,
 *     se usa esa (debe cumplir RN-07: 8 caracteres o más,
 *     con al menos una letra y un número);
 *   - si no existe y la instalación es la de XAMPP (sin las
 *     variables de Railway), se usa la de prueba Carpin2026;
 *   - fuera de XAMPP (Railway) es obligatoria: el repositorio
 *     es público y Carpin2026 no debe usarse en producción.
 *
 * Uso: $contrasena = require __DIR__ . '/contrasena_inicial.php';
 * =====================================================
 */

/* ===== Contraseña de prueba, solo para XAMPP ===== */
$contrasenaXampp = 'Carpin2026';

$contrasenaEntorno = (string) getenv('CARPIN_PASSWORD_INICIAL');
$esProduccion = (string) getenv('MYSQLHOST') !== ''
    || (string) getenv('RAILWAY_ENVIRONMENT') !== '';

if ($contrasenaEntorno === '') {
    if ($esProduccion) {
        fwrite(STDERR, 'Falta la variable de entorno CARPIN_PASSWORD_INICIAL con la contraseña '
            . 'inicial de las cuentas (no se usa la de prueba fuera de XAMPP).' . PHP_EOL);
        exit(1);
    }

    return $contrasenaXampp;
}

// RN-07: mínimo 8 caracteres con al menos una letra y un número
$cumpleRegla = mb_strlen($contrasenaEntorno) >= 8
    && preg_match('/\p{L}/u', $contrasenaEntorno) === 1
    && preg_match('/[0-9]/', $contrasenaEntorno) === 1;

if (!$cumpleRegla) {
    fwrite(STDERR, 'CARPIN_PASSWORD_INICIAL debe tener al menos 8 caracteres, con una letra '
        . 'y un número (RN-07).' . PHP_EOL);
    exit(1);
}

return $contrasenaEntorno;
