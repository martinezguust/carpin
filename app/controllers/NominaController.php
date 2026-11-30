<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/NominaController.php
 * Nómina y su configuración (HU-13, HU-30, RF-43 a RF-46,
 * RF-55, RN-08, CU-10). Todo es solo del Contador (cambio
 * de requisito del equipo en la Fase 4; RN-08: "Solo el
 * contador puede modificar las formas de pago, tarifas,
 * salarios y porcentajes"):
 *   - forma de pago y tarifa de cada trabajador;
 *   - porcentaje de mano de obra por rol (deben sumar 100 %);
 *   - porcentajes de mano de obra y ganancia de presupuestos;
 *   - nómina del periodo, su registro como pagada y recibos.
 * El Carpintero consulta la nómina en el reporte PDF
 * (respuesta 7 de la Fase 4) y presupuesta con los
 * porcentajes que fija el Contador.
 * =====================================================
 */

class NominaController extends Controller {

    /* ===== Único rol que configura tarifas y porcentajes (RN-08) ===== */
    private const ROLES = [Auth::CONTADOR];

    /* ===== Límites ===== */
    private const MAX_TARIFA = 99999999.99;   // DECIMAL(10,2)

    /* ===== Formas de pago de los trabajadores ===== */

    /**
     * Muestra la lista de trabajadores con su forma de pago y tarifa.
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function trabajadores(): void {
        Auth::requireRol(self::ROLES);

        $this->vista('comun/trabajadores', [
            'trabajadores' => (new Trabajador())->listarConFormaPago(),
        ], 'panel');
    }

    /**
     * Muestra el formulario de forma de pago de un trabajador.
     *
     * Recibe: $id, id del trabajador (segmento de la ruta).
     * Devuelve: nada.
     */
    public function editarTrabajador(string $id): void {
        Auth::requireRol(self::ROLES);

        $trabajador = $this->trabajadorEditable($this->idDeRuta($id));

        $datos = [
            'forma_pago'  => (string) $trabajador['forma_pago'],
            'tarifa_hora' => (string) $trabajador['tarifa_hora'],
            'salario_dia' => (string) $trabajador['salario_dia'],
        ];

        $this->mostrarTrabajador($trabajador, $datos, []);
    }

    /**
     * Guarda la forma de pago y la tarifa de un trabajador (RF-43).
     *
     * Recibe: $id, id del trabajador (segmento de la ruta);
     *         $_POST: forma_pago, tarifa_hora y salario_dia.
     * Devuelve: nada.
     */
    public function guardarTrabajador(string $id): void {
        Auth::requireRol(self::ROLES);

        $trabajador = $this->trabajadorEditable($this->idDeRuta($id));

        $datos = [
            'forma_pago'  => $this->textoPost('forma_pago'),
            'tarifa_hora' => $this->textoPost('tarifa_hora'),
            'salario_dia' => $this->textoPost('salario_dia'),
        ];

        $errores = [];
        $permitidas = Trabajador::FORMAS_POR_ROL[$trabajador['rol']] ?? [];

        if (!in_array($datos['forma_pago'], $permitidas, true)) {
            $errores['forma_pago'] = 'Elige una forma de pago válida para el rol '
                . etiquetaRol($trabajador['rol']) . '.';
        }

        // La tarifa que se pide depende de la forma de pago
        $tarifaHora = null;
        $salarioDia = null;

        if ($datos['forma_pago'] === 'HORA') {
            $error = Validacion::monto(
                $datos['tarifa_hora'],
                'la tarifa por hora',
                false,
                self::MAX_TARIFA
            );

            if ($error !== null) {
                $errores['tarifa_hora'] = $error;
            } else {
                $tarifaHora = $this->dosDecimales($datos['tarifa_hora']);
            }
        }

        if ($datos['forma_pago'] === 'DIA') {
            $error = Validacion::monto(
                $datos['salario_dia'],
                'el salario diario',
                false,
                self::MAX_TARIFA
            );

            if ($error !== null) {
                $errores['salario_dia'] = $error;
            } else {
                $salarioDia = $this->dosDecimales($datos['salario_dia']);
            }
        }

        if ($errores !== []) {
            $this->mostrarTrabajador($trabajador, $datos, $errores);
            return;
        }

        (new Trabajador())->actualizarFormaPago(
            (int) $trabajador['id_trabajador'],
            $datos['forma_pago'],
            $tarifaHora,
            $salarioDia
        );

        Flash::agregar(
            'exito',
            "Forma de pago de {$trabajador['nombre_completo']} guardada."
        );
        $this->redirigir('/trabajadores');
    }

    /* ===== Porcentajes ===== */

    /**
     * Muestra los porcentajes por rol y de presupuestos.
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function porcentajes(): void {
        Auth::requireRol(self::ROLES);

        $negocio = (new Configuracion())->obtener();
        $porcentajesRol = (new PorcentajeRol())->listar();
        $datosRol = [];

        foreach ($porcentajesRol as $fila) {
            $datosRol[(int) $fila['id_rol']] = (string) $fila['porcentaje'];
        }

        $this->mostrarPorcentajes($porcentajesRol, $datosRol, [
            'pct_mano_obra' => (string) $negocio['pct_mano_obra'],
            'pct_ganancia'  => (string) $negocio['pct_ganancia'],
        ], []);
    }

    /**
     * Guarda el porcentaje de mano de obra de cada rol; entre todos deben
     * sumar 100 % (RF-44).
     *
     * Recibe: nada (usa $_POST['porcentaje'][id_rol]).
     * Devuelve: nada.
     */
    public function guardarPorcentajesRol(): void {
        Auth::requireRol(self::ROLES);

        $modelo = new PorcentajeRol();
        $porcentajesRol = $modelo->listar();
        $recibidos = $_POST['porcentaje'] ?? [];
        $datosRol = [];
        $errores = [];
        $sumaCentesimas = 0;

        foreach ($porcentajesRol as $fila) {
            $idRol = (int) $fila['id_rol'];
            $valor = is_array($recibidos) ? trim((string) ($recibidos[$idRol] ?? '')) : '';
            $datosRol[$idRol] = $valor;

            $error = Validacion::porcentaje($valor);

            if ($error !== null) {
                $errores['rol_' . $idRol] = $error;
                continue;
            }

            $sumaCentesimas += (int) round((float) $valor * 100);
        }

        if ($errores === [] && $sumaCentesimas !== 10000) {
            $errores['suma_roles'] = 'Los porcentajes por rol deben sumar 100 % (ahora suman '
                . number_format($sumaCentesimas / 100, 2) . ' %).';
        }

        if ($errores !== []) {
            $negocio = (new Configuracion())->obtener();

            $this->mostrarPorcentajes($porcentajesRol, $datosRol, [
                'pct_mano_obra' => (string) $negocio['pct_mano_obra'],
                'pct_ganancia'  => (string) $negocio['pct_ganancia'],
            ], $errores);
            return;
        }

        foreach ($datosRol as $idRol => $valor) {
            $modelo->actualizar($idRol, number_format(round((float) $valor, 2), 2, '.', ''));
        }

        Flash::agregar('exito', 'Porcentajes de mano de obra por rol guardados.');
        $this->redirigir('/porcentajes');
    }

    /**
     * Guarda los porcentajes de mano de obra y ganancia de los
     * presupuestos (RF-55).
     *
     * Recibe: nada (usa $_POST: pct_mano_obra y pct_ganancia).
     * Devuelve: nada.
     */
    public function guardarPorcentajesPresupuesto(): void {
        Auth::requireRol(self::ROLES);

        $datos = [
            'pct_mano_obra' => $this->textoPost('pct_mano_obra'),
            'pct_ganancia'  => $this->textoPost('pct_ganancia'),
        ];
        $errores = [];

        foreach ($datos as $campo => $valor) {
            $error = Validacion::porcentaje($valor);

            if ($error !== null) {
                $errores[$campo] = $error;
            }
        }

        if ($errores !== []) {
            $porcentajesRol = (new PorcentajeRol())->listar();
            $datosRol = [];

            foreach ($porcentajesRol as $fila) {
                $datosRol[(int) $fila['id_rol']] = (string) $fila['porcentaje'];
            }

            $this->mostrarPorcentajes($porcentajesRol, $datosRol, $datos, $errores);
            return;
        }

        (new Configuracion())->actualizarPorcentajes(
            number_format(round((float) $datos['pct_mano_obra'], 2), 2, '.', ''),
            number_format(round((float) $datos['pct_ganancia'], 2), 2, '.', '')
        );

        Flash::agregar('exito', 'Porcentajes de presupuestos guardados.');
        $this->redirigir('/porcentajes');
    }

    /* ===== Nómina del periodo (CU-10, mockup 5) ===== */

    /**
     * Muestra la nómina calculada de un periodo (por omisión la semana
     * actual), las nóminas ya pagadas y, si se puede, "Registrar pago".
     *
     * Recibe: nada (usa $_GET: desde y hasta).
     * Devuelve: nada.
     */
    public function nomina(): void {
        Auth::requireRol([Auth::CONTADOR]);

        [$desde, $hasta, $errorPeriodo] = $this->leerPeriodo(
            (string) ($_GET['desde'] ?? ''),
            (string) ($_GET['hasta'] ?? '')
        );

        $errores = ($errorPeriodo !== null) ? ['periodo' => $errorPeriodo] : [];

        $this->mostrarNomina($desde, $hasta, [
            'fecha_pago' => date('Y-m-d'),
            'metodo'     => '',
        ], $errores);
    }

    /**
     * Registra la nómina del periodo como pagada, con fecha y método
     * (RF-46, respuesta 3). El periodo ya debe haber terminado y no puede
     * cruzarse con otra nómina (respuesta 4).
     *
     * Recibe: nada (usa $_POST: desde, hasta, fecha_pago y metodo).
     * Devuelve: nada.
     */
    public function registrarNomina(): void {
        Auth::requireRol([Auth::CONTADOR]);

        [$desde, $hasta, $errorPeriodo] = $this->leerPeriodo(
            $this->textoPost('desde'),
            $this->textoPost('hasta')
        );

        $datos = [
            'fecha_pago' => $this->textoPost('fecha_pago'),
            'metodo'     => $this->textoPost('metodo'),
        ];

        $errores = [];
        $hoy = date('Y-m-d');

        if ($errorPeriodo !== null) {
            $errores['periodo'] = $errorPeriodo;
        } elseif ($hasta > $hoy) {
            $errores['pago'] = 'El periodo todavía no termina: podrás registrar el pago '
                . 'a partir del ' . fecha($hasta) . '.';
        }

        if (!$this->fechaValida($datos['fecha_pago'])) {
            $errores['fecha_pago'] = 'Elige la fecha del pago.';
        } elseif ($datos['fecha_pago'] > $hoy) {
            $errores['fecha_pago'] = 'La fecha del pago no puede ser futura.';
        }

        if (!isset(PagoCliente::METODOS[$datos['metodo']])) {
            $errores['metodo'] = 'Elige el método de pago.';
        }

        if ($errores === []) {
            try {
                $idNomina = NominaService::registrar(
                    $desde,
                    $hasta,
                    $datos['metodo'],
                    $datos['fecha_pago'],
                    (int) Auth::id()
                );

                Flash::agregar(
                    'exito',
                    'Nómina del ' . fecha($desde) . ' al ' . fecha($hasta)
                        . ' registrada como pagada.'
                );
                $this->redirigir('/nomina/' . $idNomina);
            } catch (DomainException $excepcion) {
                $errores['pago'] = $excepcion->getMessage();
            }
        }

        $this->mostrarNomina($desde, $hasta, $datos, $errores);
    }

    /**
     * Muestra una nómina pagada con lo que recibió cada trabajador y la
     * liga a su recibo PDF.
     *
     * Recibe: $id, id de la nómina (segmento de la ruta).
     * Devuelve: nada.
     */
    public function detalleNomina(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $nominas = new Nomina();
        $nomina = $nominas->buscarPorId($this->idDeRuta($id));

        if ($nomina === null) {
            View::error(404);
        }

        $this->vista('contador/nomina_detalle', [
            'nomina'  => $nomina,
            'detalle' => $nominas->listarDetalle((int) $nomina['id_nomina']),
            'metodos' => PagoCliente::METODOS,
        ], 'panel');
    }

    /**
     * Genera el recibo PDF de un trabajador en una nómina pagada (RF-46),
     * con la leyenda "Recibo sin validez fiscal" (respuesta 6).
     *
     * Recibe: $id, id de la nómina; $idTrabajador (segmentos de la ruta).
     * Devuelve: nada (descarga el PDF).
     */
    public function recibo(string $id, string $idTrabajador): void {
        Auth::requireRol([Auth::CONTADOR]);

        $nominas = new Nomina();
        $nomina = $nominas->buscarPorId($this->idDeRuta($id));

        if ($nomina === null) {
            View::error(404);
        }

        $idNomina = (int) $nomina['id_nomina'];
        $fila = $nominas->buscarDetalle($idNomina, $this->idDeRuta($idTrabajador));

        if ($fila === null) {
            View::error(404);
        }

        $pdf = PdfService::generar('recibo_nomina', [
            'titulo'    => 'Recibo de nómina',
            'subtitulo' => 'Periodo del ' . fecha($nomina['periodo_inicio']) . ' al '
                . fecha($nomina['periodo_fin']),
            'leyenda'   => 'Recibo sin validez fiscal',
            'nomina'    => $nomina,
            'fila'      => $fila,
            'proyectos' => (new PagoProyectoTrabajador())->listarDeNomina(
                $idNomina,
                (int) $fila['id_trabajador']
            ),
            'metodos'   => PagoCliente::METODOS,
        ]);

        $nombre = 'recibo-nomina-' . $nomina['periodo_inicio'] . '-'
            . PdfService::nombreSeguro($fila['nombre_completo']) . '.pdf';

        PdfService::enviar($pdf, $nombre);
    }

    /* ===== Funciones internas ===== */

    /**
     * Dibuja la pantalla de nómina del periodo.
     *
     * Recibe: $desde y $hasta; $datos, valores del formulario de pago;
     *         $errores.
     * Devuelve: nada.
     */
    private function mostrarNomina(
        string $desde,
        string $hasta,
        array $datos,
        array $errores
    ): void {
        $nominas = new Nomina();

        $this->vista('contador/nomina', [
            'desde'          => $desde,
            'hasta'          => $hasta,
            'calculo'        => NominaService::calcular($desde, $hasta),
            'traslape'       => $nominas->buscarTraslape($desde, $hasta),
            'nominas'        => $nominas->listar(),
            'porcentajesRol' => (new PorcentajeRol())->listar(),
            'metodos'        => PagoCliente::METODOS,
            'datos'          => $datos,
            'errores'        => $errores,
        ], 'panel');
    }

    /**
     * Lee y valida el periodo de la nómina. Si no es válido se usa la
     * semana actual (respuesta 4).
     *
     * Recibe: $desde y $hasta, textos capturados.
     * Devuelve: [desde, hasta, mensaje de error o null].
     */
    private function leerPeriodo(string $desde, string $hasta): array {
        if ($desde === '' && $hasta === '') {
            return [...NominaService::semanaActual(), null];
        }

        if (!$this->fechaValida($desde) || !$this->fechaValida($hasta)) {
            return [...NominaService::semanaActual(), 'Elige las dos fechas del periodo.'];
        }

        if ($desde > $hasta) {
            return [
                ...NominaService::semanaActual(),
                'La fecha final del periodo debe ser igual o posterior a la inicial.',
            ];
        }

        return [$desde, $hasta, null];
    }

    /**
     * Busca un trabajador que se puede configurar. Responde 404 si no
     * existe o es Administrador.
     *
     * Recibe: $idTrabajador.
     * Devuelve: datos del trabajador con su rol.
     */
    private function trabajadorEditable(int $idTrabajador): array {
        $trabajador = (new Trabajador())->buscarPorId($idTrabajador);

        if ($trabajador === null || $trabajador['rol'] === Auth::ADMINISTRADOR) {
            View::error(404);
        }

        return $trabajador;
    }

    /**
     * Dibuja el formulario de forma de pago.
     *
     * Recibe: $trabajador; $datos, valores del formulario; $errores.
     * Devuelve: nada.
     */
    private function mostrarTrabajador(array $trabajador, array $datos, array $errores): void {
        $this->vista('comun/trabajador_pago', [
            'trabajador' => $trabajador,
            'datos'      => $datos,
            'errores'    => $errores,
            'permitidas' => Trabajador::FORMAS_POR_ROL[$trabajador['rol']] ?? [],
        ], 'panel');
    }

    /**
     * Dibuja la pantalla de porcentajes.
     *
     * Recibe: $porcentajesRol, filas de porcentaje_rol; $datosRol, valores
     *         por id_rol; $datosPresupuesto, % MO y % ganancia; $errores.
     * Devuelve: nada.
     */
    private function mostrarPorcentajes(
        array $porcentajesRol,
        array $datosRol,
        array $datosPresupuesto,
        array $errores
    ): void {
        $this->vista('comun/porcentajes', [
            'porcentajesRol'   => $porcentajesRol,
            'datosRol'         => $datosRol,
            'datosPresupuesto' => $datosPresupuesto,
            'errores'          => $errores,
        ], 'panel');
    }

    /**
     * Da formato de 2 decimales a un monto ya validado.
     *
     * Recibe: $valor, texto numérico.
     * Devuelve: monto como "60.00".
     */
    private function dosDecimales(string $valor): string {
        return number_format(round((float) $valor, 2), 2, '.', '');
    }

}
