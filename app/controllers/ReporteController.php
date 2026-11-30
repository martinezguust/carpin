<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/ReporteController.php
 * "Reportes" del Contador y del Carpintero (RF-57, RF-58,
 * HU-11A, HU-13; respuesta 18 de la Fase 4):
 *   - página con los 7 reportes PDF y sus filtros;
 *   - costo por proyecto en pantalla (HU-11A);
 *   - descarga de cada reporte en PDF: proyectos por fase,
 *     horas por trabajador, nómina del periodo, inventario y
 *     existencias bajas, cuentas por cobrar, comprobantes de
 *     proveedores y costos por proyecto.
 * La vista en pantalla de horas está en AsistenciaController.
 * =====================================================
 */

class ReporteController extends Controller {

    /* ===== Roles ===== */
    private const ROLES = [Auth::CONTADOR, Auth::CARPINTERO];

    /* ===== Reportes PDF disponibles → método que los arma ===== */
    private const REPORTES_PDF = [
        'proyectos'    => 'pdfProyectos',
        'horas'        => 'pdfHoras',
        'nomina'       => 'pdfNomina',
        'inventario'   => 'pdfInventario',
        'cuentas'      => 'pdfCuentas',
        'comprobantes' => 'pdfComprobantes',
        'costos'       => 'pdfCostos',
    ];

    /**
     * Muestra la página de reportes con el formulario de cada uno.
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function index(): void {
        Auth::requireRol(self::ROLES);

        [$lunes, $domingo] = NominaService::semanaActual();

        $this->vista('comun/reportes', [
            'fases'       => (new Fase())->todas(),
            'proveedores' => (new Proveedor())->listar(true),
            'situaciones' => ReporteService::SITUACIONES_COSTOS,
            'inicioMes'   => date('Y-m-01'),
            'hoy'         => date('Y-m-d'),
            'lunes'       => $lunes,
            'domingo'     => $domingo,
        ], 'panel');
    }

    /**
     * Muestra el costo de cada proyecto comparado con su precio (RF-57).
     *
     * Recibe: nada (usa $_GET: situacion y q).
     * Devuelve: nada.
     */
    public function costos(): void {
        Auth::requireRol(self::ROLES);

        $filtros = $this->filtrosCostos();

        $this->vista('comun/reporte_costos', [
            'calculo'     => ReporteService::costosPorProyecto($filtros),
            'filtros'     => $filtros,
            'situaciones' => ReporteService::SITUACIONES_COSTOS,
        ], 'panel');
    }

    /**
     * Descarga un reporte en PDF (RF-58).
     *
     * Recibe: $reporte, nombre del reporte (segmento de la ruta), ej. "costos".
     * Devuelve: nada (descarga el PDF).
     */
    public function pdf(string $reporte): void {
        Auth::requireRol(self::ROLES);

        $metodo = self::REPORTES_PDF[$reporte] ?? null;

        if ($metodo === null) {
            View::error(404);
        }

        $this->$metodo();
    }

    /* ===== Armado de cada reporte PDF ===== */

    /**
     * Proyectos activos agrupados por fase, con filtro opcional de fase.
     *
     * Recibe: nada (usa $_GET['fase']).
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfProyectos(): void {
        $fases = (new Fase())->todas();
        $idFase = (string) ($_GET['fase'] ?? '');
        $idFase = (ctype_digit($idFase) && isset($fases[(int) $idFase])) ? (int) $idFase : null;

        $this->enviarPdf('reporte_proyectos', [
            'titulo'    => 'Reporte de proyectos por fase',
            'subtitulo' => ($idFase === null) ? 'Todas las fases' : $fases[$idFase]['nombre'],
            'fases'     => $fases,
            'proyectos' => (new Proyecto())->listar(['id_fase' => $idFase]),
        ], 'proyectos-por-fase', true);
    }

    /**
     * Total de horas y días por trabajador en un periodo (RF-47).
     *
     * Recibe: nada (usa $_GET: desde y hasta; por omisión el mes actual).
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfHoras(): void {
        [$desde, $hasta] = $this->periodo(date('Y-m-01'), date('Y-m-d'));

        $this->enviarPdf('reporte_horas', [
            'titulo'    => 'Reporte de horas por trabajador',
            'subtitulo' => 'Del ' . fecha($desde) . ' al ' . fecha($hasta),
            'filas'     => (new Asistencia())->resumenPorPeriodo($desde, $hasta),
        ], 'horas-' . $desde . '-' . $hasta);
    }

    /**
     * Nómina del periodo (RF-58): si ya se pagó una nómina con ese mismo
     * periodo se muestra lo pagado; si no, el cálculo (sin registrar).
     *
     * Recibe: nada (usa $_GET: desde y hasta; por omisión la semana actual).
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfNomina(): void {
        [$lunes, $domingo] = NominaService::semanaActual();
        [$desde, $hasta] = $this->periodo($lunes, $domingo);

        $nominas = new Nomina();
        $nomina = $nominas->buscarPorPeriodo($desde, $hasta);
        $traslape = ($nomina === null) ? $nominas->buscarTraslape($desde, $hasta) : null;

        if ($nomina !== null) {
            $filas = $nominas->listarDetalle((int) $nomina['id_nomina']);
            $total = (float) $nomina['total'];
            $sinConfigurar = [];
        } else {
            $calculo = NominaService::calcular($desde, $hasta);
            $filas = $calculo['filas'];
            $total = $calculo['total'];
            $sinConfigurar = $calculo['sinConfigurar'];
        }

        $this->enviarPdf('reporte_nomina', [
            'titulo'        => 'Nómina del periodo',
            'subtitulo'     => 'Del ' . fecha($desde) . ' al ' . fecha($hasta),
            'nomina'        => $nomina,
            'traslape'      => $traslape,
            'filas'         => $filas,
            'total'         => $total,
            'sinConfigurar' => $sinConfigurar,
            'metodos'       => PagoCliente::METODOS,
        ], 'nomina-' . $desde . '-' . $hasta);
    }

    /**
     * Inventario actual y existencias bajas (RF-58).
     *
     * Recibe: nada.
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfInventario(): void {
        $materiales = new Material();

        $this->enviarPdf('reporte_inventario', [
            'titulo'     => 'Reporte de inventario',
            'subtitulo'  => 'Existencias al ' . fecha(date('Y-m-d')),
            'materiales' => $materiales->listar([], '', false),
            'bajos'      => $materiales->listarBajos(),
        ], 'inventario-' . date('Y-m-d'));
    }

    /**
     * Cuentas por cobrar: pedidos con saldo, con los vencidos marcados
     * (RF-58, RN-16).
     *
     * Recibe: nada.
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfCuentas(): void {
        $this->enviarPdf('reporte_cuentas', [
            'titulo'    => 'Cuentas por cobrar',
            'subtitulo' => 'Saldos al ' . fecha(date('Y-m-d')),
            'cuentas'   => (new PagoCliente())->listarCuentas(['situacion' => 'CON_SALDO']),
        ], 'cuentas-por-cobrar-' . date('Y-m-d'), true);
    }

    /**
     * Comprobantes de proveedores con los mismos filtros de su lista
     * (RF-54, RF-58).
     *
     * Recibe: nada (usa $_GET: proveedor, pagado, desde y hasta).
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfComprobantes(): void {
        $filtros = [
            'id_proveedor' => (string) ($_GET['proveedor'] ?? ''),
            'pagado'       => (string) ($_GET['pagado'] ?? ''),
            'desde'        => (string) ($_GET['desde'] ?? ''),
            'hasta'        => (string) ($_GET['hasta'] ?? ''),
        ];

        // Lo que no sea válido se toma como "sin filtro"
        if (!ctype_digit($filtros['id_proveedor'])) {
            $filtros['id_proveedor'] = '';
        }

        if (!in_array($filtros['pagado'], ['0', '1'], true)) {
            $filtros['pagado'] = '';
        }

        foreach (['desde', 'hasta'] as $campo) {
            if (!$this->fechaValida($filtros[$campo])) {
                $filtros[$campo] = '';
            }
        }

        $this->enviarPdf('reporte_comprobantes', [
            'titulo'       => 'Comprobantes de proveedores',
            'subtitulo'    => $this->textoFiltrosComprobantes($filtros),
            'comprobantes' => (new ComprobanteProveedor())->listar($filtros),
        ], 'comprobantes-proveedores-' . date('Y-m-d'), true);
    }

    /**
     * Costo por proyecto contra el precio cobrado (RF-57, RF-58).
     *
     * Recibe: nada (usa $_GET: situacion y q).
     * Devuelve: nada (descarga el PDF).
     */
    private function pdfCostos(): void {
        $filtros = $this->filtrosCostos();

        $this->enviarPdf('reporte_costos', [
            'titulo'    => 'Costo por proyecto',
            'subtitulo' => ReporteService::SITUACIONES_COSTOS[$filtros['situacion']]
                . ' · al ' . fecha(date('Y-m-d')),
            'calculo'   => ReporteService::costosPorProyecto($filtros),
        ], 'costos-por-proyecto-' . date('Y-m-d'), true);
    }

    /* ===== Funciones internas ===== */

    /**
     * Genera el PDF del reporte y lo descarga.
     *
     * Recibe: $plantilla, plantilla de app/views/pdf; $datos; $nombre,
     *         nombre del archivo sin ".pdf"; $horizontal, hoja horizontal.
     * Devuelve: nada (no regresa).
     */
    private function enviarPdf(
        string $plantilla,
        array $datos,
        string $nombre,
        bool $horizontal = false
    ): never {
        $pdf = PdfService::generar($plantilla, $datos, $horizontal);

        PdfService::enviar($pdf, 'reporte-' . $nombre . '.pdf');
    }

    /**
     * Lee el periodo de $_GET; si una fecha no es válida usa la de por
     * omisión, y si quedan al revés las intercambia.
     *
     * Recibe: $desdeOmision y $hastaOmision, fechas "aaaa-mm-dd".
     * Devuelve: [desde, hasta].
     */
    private function periodo(string $desdeOmision, string $hastaOmision): array {
        $desde = (string) ($_GET['desde'] ?? '');
        $hasta = (string) ($_GET['hasta'] ?? '');

        $desde = $this->fechaValida($desde) ? $desde : $desdeOmision;
        $hasta = $this->fechaValida($hasta) ? $hasta : $hastaOmision;

        return ($desde <= $hasta) ? [$desde, $hasta] : [$hasta, $desde];
    }

    /**
     * Lee los filtros del costo por proyecto.
     *
     * Recibe: nada (usa $_GET: situacion y q).
     * Devuelve: arreglo con situacion y busqueda.
     */
    private function filtrosCostos(): array {
        $situacion = (string) ($_GET['situacion'] ?? '');

        return [
            'situacion' => isset(ReporteService::SITUACIONES_COSTOS[$situacion]) ? $situacion : '',
            'busqueda'  => trim((string) ($_GET['q'] ?? '')),
        ];
    }

    /**
     * Describe en texto los filtros del reporte de comprobantes.
     *
     * Recibe: $filtros, arreglo con id_proveedor, pagado, desde y hasta.
     * Devuelve: texto como "Sin pagar · del 01/11/2026 al 30/11/2026".
     */
    private function textoFiltrosComprobantes(array $filtros): string {
        $partes = [];

        if ($filtros['id_proveedor'] !== '') {
            $proveedor = (new Proveedor())->buscarPorId((int) $filtros['id_proveedor']);
            $partes[] = $proveedor['nombre'] ?? 'Proveedor';
        }

        $situaciones = [
            ''  => 'Pagados y sin pagar',
            '0' => 'Sin pagar',
            '1' => 'Pagados',
        ];
        $partes[] = $situaciones[$filtros['pagado']];

        if ($filtros['desde'] !== '') {
            $partes[] = 'desde el ' . fecha($filtros['desde']);
        }

        if ($filtros['hasta'] !== '') {
            $partes[] = 'hasta el ' . fecha($filtros['hasta']);
        }

        return implode(' · ', $partes);
    }

}
