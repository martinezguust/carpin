<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/PagoController.php
 * Pagos de clientes (HU-27, HU-28, HU-15, RF-48 a RF-51,
 * CU-11): cuentas por cobrar de proyectos y reparaciones,
 * detalle con sus pagos, registro de pagos y comprobante
 * PDF del cliente ("Comprobante sin validez fiscal").
 *   - Contador: "Pagos de clientes" (consulta y registra) y
 *     "Comprobantes a clientes" (genera y descarga);
 *   - Carpintero: "Finanzas" (solo consulta y descarga el
 *     comprobante, SRS 5.4 y respuesta 17 de la Fase 4);
 *   - Cliente: descarga el comprobante de sus pedidos.
 * El sistema NO cobra: solo registra pagos hechos en persona.
 * =====================================================
 */

class PagoController extends Controller {

    /* ===== Roles ===== */
    private const ROLES = [Auth::CONTADOR, Auth::CARPINTERO];

    /* ===== Tipo de pedido en la ruta → tipo interno ===== */
    private const TIPOS_RUTA = [
        'proyecto'   => 'PRY',
        'reparacion' => 'REP',
    ];

    /**
     * Muestra las cuentas por cobrar con filtros por tipo, situación y
     * búsqueda (folio o cliente).
     *
     * Recibe: nada (usa $_GET: tipo, situacion, q).
     * Devuelve: nada.
     */
    public function index(): void {
        Auth::requireRol(self::ROLES);

        $situacion = (string) ($_GET['situacion'] ?? 'CON_SALDO');

        if (!isset(PagoCliente::SITUACIONES[$situacion])) {
            $situacion = 'CON_SALDO';
        }

        $filtros = [
            'tipo'      => in_array($_GET['tipo'] ?? '', ['PRY', 'REP'], true) ? $_GET['tipo'] : '',
            'situacion' => $situacion,
            'busqueda'  => trim((string) ($_GET['q'] ?? '')),
        ];

        $this->vista('comun/pagos', [
            'cuentas'      => (new PagoCliente())->listarCuentas($filtros),
            'filtros'      => $filtros,
            'situaciones'  => PagoCliente::SITUACIONES,
            'esContador'   => Auth::rol() === Auth::CONTADOR,
        ], 'panel');
    }

    /**
     * Muestra un proyecto o una reparación con sus pagos y, para el
     * Contador, el formulario "Registrar pago" (CU-11).
     *
     * Recibe: $tipo, "proyecto" o "reparacion"; $id (segmentos de la ruta).
     * Devuelve: nada.
     */
    public function detalle(string $tipo, string $id): void {
        Auth::requireRol(self::ROLES);

        [$tipoInterno, $pedido] = $this->buscarPedido($tipo, $this->idDeRuta($id));

        $this->mostrarDetalle($tipoInterno, $pedido, [
            'monto'      => '',
            'metodo'     => '',
            'fecha'      => date('Y-m-d'),
            'referencia' => '',
        ], []);
    }

    /**
     * Registra un pago del cliente (CU-11): monto mayor a 0 y que no pase
     * del saldo, método, fecha (no futura) y referencia opcional.
     *
     * Recibe: $tipo y $id (segmentos de la ruta); $_POST con los datos.
     * Devuelve: nada.
     */
    public function registrar(string $tipo, string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        [$tipoInterno, $pedido] = $this->buscarPedido($tipo, $this->idDeRuta($id));

        $datos = [
            'monto'      => $this->textoPost('monto'),
            'metodo'     => $this->textoPost('metodo'),
            'fecha'      => $this->textoPost('fecha'),
            'referencia' => $this->textoPost('referencia'),
        ];

        $errores = [];

        $error = Validacion::monto($datos['monto'], 'el monto');

        if ($error !== null) {
            $errores['monto'] = $error;
        }

        if (!isset(PagoCliente::METODOS[$datos['metodo']])) {
            $errores['metodo'] = 'Elige el método de pago.';
        }

        if (!$this->fechaValida($datos['fecha'])) {
            $errores['fecha'] = 'Elige la fecha del pago.';
        } elseif ($datos['fecha'] > date('Y-m-d')) {
            $errores['fecha'] = 'La fecha del pago no puede ser futura.';
        }

        $error = Validacion::referencia($datos['referencia']);

        if ($error !== null) {
            $errores['referencia'] = $error;
        }

        if ($errores === []) {
            try {
                $status = PagoService::registrarPago(
                    $tipoInterno,
                    $this->idDelPedido($tipoInterno, $pedido),
                    number_format(round((float) $datos['monto'], 2), 2, '.', ''),
                    $datos['metodo'],
                    $datos['fecha'],
                    ($datos['referencia'] !== '') ? $datos['referencia'] : null,
                    (int) Auth::id()
                );

                Flash::agregar(
                    'exito',
                    'Pago registrado. Status de pago: ' . etiquetaStatusPago($status) . '.'
                );
                $idPedido = $this->idDelPedido($tipoInterno, $pedido);
                $this->redirigir('/pagos/' . $tipo . '/' . $idPedido);
            } catch (DomainException $excepcion) {
                $errores['monto'] = $excepcion->getMessage();
            }
        }

        $this->mostrarDetalle($tipoInterno, $pedido, $datos, $errores);
    }

    /* ===== Comprobante del cliente (HU-28, RF-50) ===== */

    /**
     * Genera el comprobante PDF del pedido y lo descarga (CU-11, paso 4).
     * La primera vez le asigna el folio COM; después solo vuelve a armar
     * el PDF con los pagos al día (SRS 5.4). Requiere al menos un pago
     * (respuesta 17 de la Fase 4).
     *
     * Recibe: $tipo, "proyecto" o "reparacion"; $id (segmentos de la ruta).
     * Devuelve: nada (descarga el PDF).
     */
    public function generarComprobante(string $tipo, string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        [$tipoInterno, $pedido] = $this->buscarPedido($tipo, $this->idDeRuta($id));
        $idPedido = $this->idDelPedido($tipoInterno, $pedido);
        $pagos = (new PagoCliente())->listarDe($tipoInterno, $idPedido);

        if ($pagos === []) {
            Flash::agregar('error', 'Registra al menos un pago para generar el comprobante.');
            $this->redirigir('/pagos/' . $tipo . '/' . $idPedido);
        }

        $modelo = new ComprobanteCliente();
        $db = Database::get();

        try {
            $db->beginTransaction();

            $comprobante = $modelo->buscarDePedido($tipoInterno, $idPedido);

            if ($comprobante === null) {
                $folio = FolioService::siguiente('COM');
                $ruta = 'uploads/comprobantes/' . bin2hex(random_bytes(16)) . '.pdf';
            } else {
                $folio = $comprobante['folio'];
                $ruta = $comprobante['ruta_pdf'];
            }

            $pdf = $this->pdfComprobante($tipoInterno, $pedido, $pagos, $folio);

            if (file_put_contents(RAIZ . '/public/' . $ruta, $pdf) === false) {
                throw new RuntimeException('No se pudo guardar el comprobante en el servidor.');
            }

            if ($comprobante === null) {
                $modelo->crear($folio, $tipoInterno, $idPedido, $ruta, (int) Auth::id());
            } else {
                $modelo->marcarRegenerado((int) $comprobante['id_comprobante'], (int) Auth::id());
            }

            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $error;
        }

        PdfService::enviar($pdf, $folio . '.pdf');
    }

    /**
     * Muestra los comprobantes generados ("Comprobantes a clientes",
     * SRS 10.3).
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function comprobantes(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $this->vista('contador/comprobantes_clientes', [
            'comprobantes' => (new ComprobanteCliente())->listar(),
        ], 'panel');
    }

    /**
     * Descarga un comprobante ya generado. El cliente solo puede bajar los
     * de sus propios pedidos (RF-32); nunca por enlace directo (SRS 5.4).
     *
     * Recibe: $id, id del comprobante (segmento de la ruta).
     * Devuelve: nada (descarga el PDF).
     */
    public function descargarComprobante(string $id): void {
        Auth::requireRol([Auth::CONTADOR, Auth::CARPINTERO, Auth::CLIENTE]);

        $comprobante = (new ComprobanteCliente())->buscarPorId($this->idDeRuta($id));

        if ($comprobante === null) {
            View::error(404);
        }

        $esDeOtroCliente = Auth::rol() === Auth::CLIENTE
            && (int) $comprobante['cliente_id_usuario'] !== Auth::id();

        if ($esDeOtroCliente) {
            View::error(403);
        }

        PdfService::enviarArchivo($comprobante['ruta_pdf'], $comprobante['folio'] . '.pdf', true);
    }

    /* ===== Funciones internas ===== */

    /**
     * Arma el PDF del comprobante del cliente (RF-50): logo y datos de la
     * carpintería, cliente, folio, descripción, importe, pagos, saldo y la
     * leyenda "Comprobante sin validez fiscal".
     *
     * Recibe: $tipo, "PRY" o "REP"; $pedido; $pagos; $folio, folio COM.
     * Devuelve: el contenido del PDF.
     */
    private function pdfComprobante(
        string $tipo,
        array $pedido,
        array $pagos,
        string $folio
    ): string {
        $importe = ($tipo === 'REP') ? $pedido['costo'] : $pedido['precio'];

        return PdfService::generar('comprobante_cliente', [
            'titulo'    => 'Comprobante de pago',
            'subtitulo' => 'Folio ' . $folio . ' · ' . fecha(date('Y-m-d')),
            'leyenda'   => 'Comprobante sin validez fiscal',
            'tipo'      => $tipo,
            'pedido'    => $pedido,
            'pagos'     => $pagos,
            'importe'   => $importe,
            'saldo'     => PagoService::saldo($importe, $pedido['pagado']),
            'metodos'   => PagoCliente::METODOS,
        ]);
    }

    /**
     * Dibuja el detalle de pagos de un pedido.
     *
     * Recibe: $tipo, "PRY" o "REP"; $pedido, datos completos;
     *         $datos, valores del formulario; $errores.
     * Devuelve: nada.
     */
    private function mostrarDetalle(
        string $tipo,
        array $pedido,
        array $datos,
        array $errores
    ): void {
        $importe = ($tipo === 'REP') ? $pedido['costo'] : $pedido['precio'];
        $idPedido = $this->idDelPedido($tipo, $pedido);
        $saldo = PagoService::saldo($importe, $pedido['pagado']);

        $this->vista('comun/pago_detalle', [
            'tipo'        => $tipo,
            'tipoRuta'    => array_search($tipo, self::TIPOS_RUTA, true),
            'pedido'      => $pedido,
            'importe'     => $importe,
            'saldo'       => $saldo,
            'vencido'     => PagoService::estaVencido($saldo, $pedido['fecha_limite_pago']),
            'pagos'       => (new PagoCliente())->listarDe($tipo, $idPedido),
            'comprobante' => (new ComprobanteCliente())->buscarDePedido($tipo, $idPedido),
            'metodos'     => PagoCliente::METODOS,
            'datos'       => $datos,
            'errores'     => $errores,
            'esContador'  => Auth::rol() === Auth::CONTADOR,
        ], 'panel');
    }

    /**
     * Busca el proyecto o la reparación de la ruta, o responde 404.
     *
     * Recibe: $tipo, "proyecto" o "reparacion"; $id.
     * Devuelve: [tipo interno "PRY"/"REP", datos completos del pedido].
     */
    private function buscarPedido(string $tipo, int $id): array {
        $tipoInterno = self::TIPOS_RUTA[$tipo] ?? null;

        if ($tipoInterno === null) {
            View::error(404);
        }

        if ($tipoInterno === 'REP') {
            $pedido = (new Reparacion())->buscarPorId($id);
        } else {
            $pedido = (new Proyecto())->buscarPorId($id);
        }

        if ($pedido === null) {
            View::error(404);
        }

        return [$tipoInterno, $pedido];
    }

    /**
     * Devuelve el id del pedido según su tipo.
     *
     * Recibe: $tipo, "PRY" o "REP"; $pedido.
     * Devuelve: id_proyecto o id_reparacion.
     */
    private function idDelPedido(string $tipo, array $pedido): int {
        return (int) (($tipo === 'REP') ? $pedido['id_reparacion'] : $pedido['id_proyecto']);
    }

}
