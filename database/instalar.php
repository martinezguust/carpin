<?php
/*
 * =====================================================
 * Carpintería Carpin – database/instalar.php
 * Instala la base de datos en un solo paso, con PDO (sirve
 * en XAMPP y dentro del contenedor de Railway, que no trae
 * el cliente mysql):
 *   1. ejecuta database/schema.sql (crea carpin_db);
 *   2. ejecuta database/seed.sql (catálogos y fases);
 *   3. ejecuta database/seed.php (cuentas y datos de prueba,
 *      con la contraseña de CARPIN_PASSWORD_INICIAL);
 *   4. ejecuta database/verificar.php.
 * Los archivos .sql se usan tal cual (no se modifican).
 *
 * schema.sql BORRA carpin_db y la vuelve a crear. Si la base
 * ya tiene tablas, hay que confirmarlo con --borrar:
 *     php database/instalar.php --borrar
 * =====================================================
 */

declare(strict_types=1);

/* ===== Solo se permite ejecutar desde la consola ===== */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta desde la consola.');
}

/* ===== Conexión al servidor (sin elegir base: schema.sql la crea) ===== */

$c = (require __DIR__ . '/../config/config.php')['db'];
$confirmaBorrado = in_array('--borrar', $argv, true);

// La contraseña inicial se revisa antes de tocar la base
require __DIR__ . '/contrasena_inicial.php';

try {
    $pdo = new PDO(
        "mysql:host={$c['host']};port={$c['port']};charset={$c['charset']}",
        $c['user'],
        $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $error) {
    fwrite(STDERR, 'No se pudo conectar al servidor de base de datos: '
        . $error->getMessage() . PHP_EOL);
    exit(1);
}

/* ===== Protección: no borrar una base con datos sin confirmarlo ===== */

$consulta = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?'
);
$consulta->execute([$c['name']]);
$tablas = (int) $consulta->fetchColumn();

if ($tablas > 0 && !$confirmaBorrado) {
    fwrite(STDERR, "La base {$c['name']} ya tiene {$tablas} tablas y schema.sql la borraría."
        . PHP_EOL . 'Si de verdad quieres reinstalarla (se pierden todos los datos), ejecuta:'
        . PHP_EOL
        . '    php database/instalar.php --borrar' . PHP_EOL);
    exit(1);
}

/**
 * Ejecuta un archivo .sql completo (varias sentencias) y recorre todos
 * sus resultados para que cualquier error detenga la instalación.
 *
 * Recibe: $pdo, conexión; $archivo, ruta del .sql.
 * Devuelve: nada.
 */
function ejecutarArchivo(PDO $pdo, string $archivo): void {
    $sentencias = $pdo->query((string) file_get_contents($archivo));

    do {
        // Se avanza a la siguiente sentencia; un error lanza PDOException
    } while ($sentencias->nextRowset());
}

/* ===== 1 y 2. schema.sql y seed.sql ===== */

foreach (['schema.sql', 'seed.sql'] as $paso => $archivo) {
    echo ($paso + 1) . ". Ejecutando database/{$archivo}…" . PHP_EOL;

    try {
        ejecutarArchivo($pdo, __DIR__ . '/' . $archivo);
    } catch (PDOException $error) {
        fwrite(STDERR, "Error en {$archivo}: " . $error->getMessage() . PHP_EOL);
        exit(1);
    }
}

$pdo = null;

/* ===== 3 y 4. seed.php y verificar.php (en procesos aparte) ===== */

foreach (['seed.php', 'verificar.php'] as $paso => $archivo) {
    echo PHP_EOL . ($paso + 3) . ". Ejecutando database/{$archivo}…" . PHP_EOL;

    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $archivo), $codigo);

    if ($codigo !== 0) {
        fwrite(STDERR, "{$archivo} terminó con error." . PHP_EOL);
        exit(1);
    }
}
