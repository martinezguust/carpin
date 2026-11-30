<?php
/*
 * =====================================================
 * Carpintería Carpin – app/services/PdfService.php
 * Genera y entrega los documentos PDF con Dompdf (única
 * dependencia de Composer): comprobante del cliente,
 * recibos de nómina, presupuestos y reportes (RF-46,
 * RF-50, RF-56, RF-58). Las plantillas están en
 * app/views/pdf/ y usan el layout layouts/pdf.php.
 * Tipografía DejaVu (incluida en Dompdf), tamaño carta
 * (respuesta 19 de la Fase 4).
 * =====================================================
 */

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService {

    /**
     * Arma un PDF a partir de una plantilla de app/views/pdf/.
     *
     * Recibe: $plantilla, nombre de la plantilla sin ".php", ej. "recibo_nomina";
     *         $datos, variables de la plantilla (incluye $titulo y, si aplica,
     *         $leyenda); $horizontal, true para hoja horizontal.
     * Devuelve: el contenido binario del PDF.
     */
    public static function generar(
        string $plantilla,
        array $datos,
        bool $horizontal = false
    ): string {
        $negocio = (new Configuracion())->obtener();
        $datos['negocio'] = $negocio;
        $datos['logoDatos'] = self::logoIncrustado($negocio['logo_ruta'] ?? null);

        $html = View::render('pdf/' . $plantilla, $datos, 'pdf');

        // Sin recursos remotos ni PHP dentro del HTML (seguridad)
        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('isPhpEnabled', false);
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->setChroot(RAIZ . '/public');

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', $horizontal ? 'landscape' : 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Envía un PDF recién generado al navegador y termina la petición.
     *
     * Recibe: $pdf, contenido binario; $nombreArchivo, ej. "COM-2026-0001.pdf".
     * Devuelve: nada (no regresa).
     */
    public static function enviar(string $pdf, string $nombreArchivo): never {
        self::encabezados('application/pdf', $nombreArchivo, strlen($pdf), true);
        echo $pdf;
        exit;
    }

    /**
     * Envía un archivo guardado en public/uploads (comprobantes de clientes
     * y de proveedores) desde el controlador, nunca por enlace directo
     * (SRS 5.4). Responde 404 si el archivo ya no existe.
     *
     * Recibe: $ruta, ruta relativa a public/, ej. "uploads/comprobantes/x.pdf";
     *         $nombreArchivo, nombre con el que se entrega;
     *         $descargar, true para descargar y false para abrirlo en el navegador.
     * Devuelve: nada (no regresa).
     */
    public static function enviarArchivo(
        string $ruta,
        string $nombreArchivo,
        bool $descargar
    ): never {
        $archivo = RAIZ . '/public/' . $ruta;

        if (!str_starts_with($ruta, 'uploads/') || !is_file($archivo)) {
            View::error(404);
        }

        $tipos = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
        ];
        $extension = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));

        if (!isset($tipos[$extension])) {
            View::error(404);
        }

        self::encabezados($tipos[$extension], $nombreArchivo, (int) filesize($archivo), $descargar);
        readfile($archivo);
        exit;
    }

    /**
     * Convierte un texto en un nombre de archivo seguro (sin acentos ni
     * espacios).
     *
     * Recibe: $texto, ej. "Recibo Juan Pérez".
     * Devuelve: nombre como "recibo-juan-perez".
     */
    public static function nombreSeguro(string $texto): string {
        $sinAcentos = [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ];

        $texto = strtr(mb_strtolower($texto, 'UTF-8'), $sinAcentos);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);

        return trim((string) $texto, '-');
    }

    /* ===== Funciones internas ===== */

    /**
     * Manda los encabezados HTTP de un archivo.
     *
     * Recibe: $tipo, tipo MIME; $nombreArchivo; $tamano, en bytes;
     *         $descargar, true para "attachment" y false para "inline".
     * Devuelve: nada.
     */
    private static function encabezados(
        string $tipo,
        string $nombreArchivo,
        int $tamano,
        bool $descargar
    ): void {
        $disposicion = $descargar ? 'attachment' : 'inline';

        header('Content-Type: ' . $tipo);
        header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . $tamano);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
    }

    /**
     * Lee el logo de la carpintería y lo convierte en "data URI" para que
     * Dompdf lo dibuje sin leer archivos ni direcciones externas.
     *
     * Recibe: $rutaLogo, ruta relativa a public/ o null.
     * Devuelve: el data URI, o null si no hay logo.
     */
    private static function logoIncrustado(?string $rutaLogo): ?string {
        if ($rutaLogo === null || $rutaLogo === '') {
            return null;
        }

        $archivo = RAIZ . '/public/' . $rutaLogo;

        if (!is_file($archivo)) {
            return null;
        }

        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo);

        return 'data:' . $tipo . ';base64,' . base64_encode((string) file_get_contents($archivo));
    }

}
