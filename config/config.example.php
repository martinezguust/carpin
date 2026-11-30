<?php
/*
 * =====================================================
 * Carpintería Carpin – config/config.example.php
 * Plantilla de configuración del sistema (SRS 14.1).
 * Copiar este archivo como config/config.php. config.php
 * NO se sube a Git (en la imagen de Docker se copia solo).
 *
 * Cada valor se toma de una variable de entorno si existe
 * (Railway) y, si no, usa el valor de XAMPP:
 *   - base de datos: MYSQLHOST, MYSQLPORT, MYSQLDATABASE,
 *     MYSQLUSER y MYSQLPASSWORD (las de Railway MySQL);
 *   - URL pública: APP_URL o, en Railway, el dominio de
 *     RAILWAY_PUBLIC_DOMAIN con https.
 * =====================================================
 */

/**
 * Lee una variable de entorno; si no existe o está vacía, usa la de XAMPP.
 *
 * Recibe: $nombre, nombre de la variable; $omision, valor de XAMPP.
 * Devuelve: el valor que corresponde.
 */
$entorno = static function (string $nombre, string $omision): string {
    $valor = getenv($nombre);

    return ($valor === false || $valor === '') ? $omision : $valor;
};

// URL pública: APP_URL, el dominio que asigna Railway o la de XAMPP
$dominioRailway = $entorno('RAILWAY_PUBLIC_DOMAIN', '');
$urlOmision = ($dominioRailway !== '')
    ? 'https://' . $dominioRailway
    : 'http://localhost/carpin/public';

return [

    /* ===== Base de datos (Railway MySQL o MariaDB de XAMPP) ===== */
    'db' => [
        'host'    => $entorno('MYSQLHOST', '127.0.0.1'),
        'port'    => (int) $entorno('MYSQLPORT', '3306'),
        'name'    => $entorno('MYSQLDATABASE', 'carpin_db'),
        'user'    => $entorno('MYSQLUSER', 'root'),
        'pass'    => $entorno('MYSQLPASSWORD', ''),
        'charset' => 'utf8mb4',
    ],

    /* ===== Aplicación ===== */
    'app' => [
        'base_url'     => rtrim($entorno('APP_URL', $urlOmision), '/'),
        'timezone'     => 'America/Mexico_City',
        'session_mins' => 60,
        'upload_max'   => 5 * 1024 * 1024,   // 5 MB
    ],

];
