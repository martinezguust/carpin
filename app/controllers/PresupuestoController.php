<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/PresupuestoController.php
 * Presupuestos (HU-14A, RF-56, CU-13) del Contador y del
 * Carpintero: lista, nuevo (también desde una solicitud de
 * cotización), detalle y PDF. El cálculo usa RN-14 con los
 * porcentajes configurados (RF-55). No se editan ni se
 * borran; se convierten en proyecto una sola vez desde
 * "Nuevo proyecto", que es del Carpintero (respuestas 12 a
 * 15 de la Fase 4).
 * =====================================================
 */

class PresupuestoController extends Controller {

    /* ===== Roles ===== */
    private const ROLES = [Auth::CONTADOR, Auth::CARPINTERO];

    /* ===== Límites ===== */
    private const MAX_CANTIDAD = 99999999.99;   // DECIMAL(10,2)
    private const RENGLONES_INICIALES = 3;

    /**
     * Muestra la lista de presupuestos con búsqueda.
     *
     * Recibe: nada (usa $_GET['q']).
     * Devuelve: nada.
     */
    public function index(): void {
        Auth::requireRol(self::ROLES);

        $busqueda = trim((string) ($_GET['q'] ?? ''));

        $this->vista('comun/presupuestos', [
            'presupuestos' => (new Presupuesto())->listar($busqueda),
            'busqueda'     => $busqueda,
        ], 'panel');
    }

    /**
     * Muestra el formulario de presupuesto nuevo. Si viene de una
     * solicitud de cotización, precarga el nombre y la descripción
     * (respuesta 13).
     *
     * Recibe: nada (usa $_GET['cotizacion'], opcional).
     * Devuelve: nada.
     */
    public function nuevo(): void {
        Auth::requireRol(self::ROLES);

        $datos = [
            'tipo_cliente'   => 'existente',
            'id_cliente'     => '',
            'nombre_cliente' => '',
            'descripcion'    => '',
            'id_solicitud'   => '',
        ];
        $idCotizacion = (string) ($_GET['cotizacion'] ?? '');

        if (ctype_digit($idCotizacion)) {
            $solicitud = $this->solicitudAbierta((int) $idCotizacion);

            if ($solicitud === null) {
                Flash::agregar('error', 'Esa solicitud de cotización ya está cerrada.');
                $this->redirigir('/presupuestos');
            }

            $descripcion = $solicitud['descripcion'];

            if ($solicitud['medidas'] !== null && $solicitud['medidas'] !== '') {
                $descripcion .= "\nMedidas: " . $solicitud['medidas'];
            }

            $datos = array_merge($datos, [
                'tipo_cliente'   => 'nombre',
                'nombre_cliente' => $solicitud['nombre'],
                'descripcion'    => $descripcion,
                'id_solicitud'   => (string) $solicitud['id_solicitud'],
            ]);
        }

        $renglones = array_fill(0, self::RENGLONES_INICIALES, [
            'id_material' => '',
            'cantidad'    => '',
        ]);

        $this->mostrarFormulario($datos, $renglones, []);
    }

    /**
     * Calcula y registra el presupuesto (CU-13).
     *
     * Recibe: nada (usa $_POST: datos del cliente, descripción y los
     *         arreglos material[] y cantidad[]).
     * Devuelve: nada.
     */
    public function guardar(): void {
        Auth::requireRol(self::ROLES);

        $tipoCliente = ($this->textoPost('tipo_cliente') === 'nombre') ? 'nombre' : 'existente';
        $datos = [
            'tipo_cliente'   => $tipoCliente,
            'id_cliente'     => $this->textoPost('id_cliente'),
            'nombre_cliente' => $this->textoPost('nombre_cliente'),
            'descripcion'    => $this->textoPost('descripcion'),
            'id_solicitud'   => $this->textoPost('id_solicitud'),
        ];
        $renglones = $this->leerRenglones();
        $errores = $this->validarDatos($datos);
        [$validos, $erroresRenglones] = $this->validarRenglones($renglones);
        $errores = array_merge($errores, $erroresRenglones);

        if ($errores !== []) {
            $this->mostrarFormulario($datos, $renglones, $errores);
            return;
        }

        $esClienteExistente = $datos['tipo_cliente'] === 'existente';
        $idSolicitud = ($datos['id_solicitud'] !== '') ? (int) $datos['id_solicitud'] : null;

        $idPresupuesto = PresupuestoService::crear([
            'id_solicitud'   => $idSolicitud,
            'id_cliente'     => $esClienteExistente ? (int) $datos['id_cliente'] : null,
            'nombre_cliente' => $esClienteExistente ? null : $datos['nombre_cliente'],
            'descripcion'    => $datos['descripcion'],
        ], $validos, (int) Auth::id());

        $presupuesto = (new Presupuesto())->buscarPorId($idPresupuesto);

        Flash::agregar(
            'exito',
            "Presupuesto {$presupuesto['folio']} guardado. Total: "
                . dinero($presupuesto['total']) . '.'
        );
        $this->redirigir('/presupuestos/' . $idPresupuesto);
    }

    /**
     * Muestra un presupuesto con sus materiales y el cálculo RN-14.
     *
     * Recibe: $id, id del presupuesto (segmento de la ruta).
     * Devuelve: nada.
     */
    public function detalle(string $id): void {
        Auth::requireRol(self::ROLES);

        $presupuesto = $this->buscarPresupuesto($this->idDeRuta($id));
        $idPresupuesto = (int) $presupuesto['id_presupuesto'];

        $this->vista('comun/presupuesto_detalle', [
            'presupuesto'  => $presupuesto,
            'renglones'    => (new Presupuesto())->listarDetalle($idPresupuesto),
            'esCarpintero' => Auth::rol() === Auth::CARPINTERO,
        ], 'panel');
    }

    /**
     * Exporta el presupuesto en PDF (RF-56).
     *
     * Recibe: $id, id del presupuesto (segmento de la ruta).
     * Devuelve: nada (descarga el PDF).
     */
    public function pdf(string $id): void {
        Auth::requireRol(self::ROLES);

        $presupuesto = $this->buscarPresupuesto($this->idDeRuta($id));
        $idPresupuesto = (int) $presupuesto['id_presupuesto'];

        $pdf = PdfService::generar('presupuesto', [
            'titulo'      => 'Presupuesto ' . $presupuesto['folio'],
            'subtitulo'   => 'Fecha: ' . fecha($presupuesto['creado_en']),
            'presupuesto' => $presupuesto,
            'renglones'   => (new Presupuesto())->listarDetalle($idPresupuesto),
        ]);

        PdfService::enviar($pdf, $presupuesto['folio'] . '.pdf');
    }

    /* ===== Funciones internas ===== */

    /**
     * Busca un presupuesto o responde 404.
     *
     * Recibe: $idPresupuesto.
     * Devuelve: datos del presupuesto.
     */
    private function buscarPresupuesto(int $idPresupuesto): array {
        $presupuesto = (new Presupuesto())->buscarPorId($idPresupuesto);

        if ($presupuesto === null) {
            View::error(404);
        }

        return $presupuesto;
    }

    /**
     * Busca una solicitud de cotización todavía abierta (Nueva o
     * Contactado).
     *
     * Recibe: $idSolicitud.
     * Devuelve: datos de la solicitud, o null si no existe o ya se cerró.
     */
    private function solicitudAbierta(int $idSolicitud): ?array {
        $solicitud = (new SolicitudCotizacion())->buscarPorId($idSolicitud);

        if ($solicitud === null) {
            return null;
        }

        if (!in_array($solicitud['estado'], SolicitudCotizacion::ESTADOS_ABIERTOS, true)) {
            return null;
        }

        return $solicitud;
    }

    /**
     * Lee del POST los renglones de material y cantidad.
     *
     * Recibe: nada (usa $_POST['material'] y $_POST['cantidad']).
     * Devuelve: lista de renglones con id_material y cantidad (textos).
     */
    private function leerRenglones(): array {
        $materiales = is_array($_POST['material'] ?? null) ? $_POST['material'] : [];
        $cantidades = is_array($_POST['cantidad'] ?? null) ? $_POST['cantidad'] : [];
        $renglones = [];

        foreach ($materiales as $indice => $idMaterial) {
            $renglones[] = [
                'id_material' => trim((string) $idMaterial),
                'cantidad'    => trim((string) ($cantidades[$indice] ?? '')),
            ];
        }

        return $renglones;
    }

    /**
     * Valida el cliente, la descripción y la solicitud de origen
     * (respuesta 13: cliente existente o nombre escrito).
     *
     * Recibe: $datos, valores capturados.
     * Devuelve: errores por campo.
     */
    private function validarDatos(array $datos): array {
        $errores = [];

        if ($datos['tipo_cliente'] === 'existente') {
            $cliente = ctype_digit($datos['id_cliente'])
                ? (new Cliente())->buscarPorId((int) $datos['id_cliente'])
                : null;

            if ($cliente === null || (int) $cliente['cuenta_activa'] !== 1) {
                $errores['id_cliente'] = 'Elige un cliente de la lista.';
            }
        } else {
            $error = Validacion::nombre($datos['nombre_cliente'], 'el nombre del cliente');

            if ($error !== null) {
                $errores['nombre_cliente'] = $error;
            }
        }

        if ($datos['descripcion'] === '' || mb_strlen($datos['descripcion']) > 2000) {
            $errores['descripcion'] = 'Describe el mueble o el trabajo (máximo 2000 caracteres).';
        }

        $solicitudValida = $datos['id_solicitud'] === ''
            || (ctype_digit($datos['id_solicitud'])
                && $this->solicitudAbierta((int) $datos['id_solicitud']) !== null);

        if (!$solicitudValida) {
            $errores['id_solicitud'] = 'La solicitud de cotización ya está cerrada.';
        }

        return $errores;
    }

    /**
     * Valida los renglones de material (respuesta 15): material activo,
     * cantidad mayor a 0, sin repetir, con costo registrado (CU-13, A1) y
     * al menos un renglón. Los renglones vacíos se ignoran.
     *
     * Recibe: $renglones, valores capturados.
     * Devuelve: [renglones válidos con su costo, errores por renglón].
     */
    private function validarRenglones(array $renglones): array {
        $materiales = [];

        foreach ((new Material())->listar([], '', false) as $material) {
            $materiales[(int) $material['id_material']] = $material;
        }

        $validos = [];
        $errores = [];
        $usados = [];

        foreach ($renglones as $indice => $renglon) {
            if ($renglon['id_material'] === '' && $renglon['cantidad'] === '') {
                continue;
            }

            $campo = 'renglon_' . $indice;
            $material = ctype_digit($renglon['id_material'])
                ? ($materiales[(int) $renglon['id_material']] ?? null)
                : null;

            if ($material === null) {
                $errores[$campo] = 'Elige un material de la lista.';
                continue;
            }

            $idMaterial = (int) $material['id_material'];
            $errorCantidad = Validacion::cantidad(
                $renglon['cantidad'],
                'la cantidad',
                false,
                self::MAX_CANTIDAD
            );

            if ($errorCantidad !== null) {
                $errores[$campo] = $errorCantidad;
            } elseif (isset($usados[$idMaterial])) {
                $errores[$campo] = 'Ese material ya está en otro renglón.';
            } elseif (PagoService::aCentavos($material['costo_unitario']) <= 0) {
                $errores[$campo] = "\"{$material['nombre']}\" no tiene costo registrado: "
                    . 'captúralo en Inventario para poder presupuestarlo.';
            } else {
                $cantidad = round((float) $renglon['cantidad'], 2);
                $validos[] = [
                    'id_material'    => $idMaterial,
                    'cantidad'       => number_format($cantidad, 2, '.', ''),
                    'costo_unitario' => (string) $material['costo_unitario'],
                ];
            }

            $usados[$idMaterial] = true;
        }

        if ($validos === [] && $errores === []) {
            $errores['renglones'] = 'Agrega al menos un material con su cantidad.';
        }

        return [$validos, $errores];
    }

    /**
     * Dibuja el formulario de presupuesto.
     *
     * Recibe: $datos; $renglones, valores de los renglones; $errores.
     * Devuelve: nada.
     */
    private function mostrarFormulario(array $datos, array $renglones, array $errores): void {
        $this->vista('comun/presupuesto_formulario', [
            'datos'      => $datos,
            'renglones'  => $renglones,
            'errores'    => $errores,
            'clientes'   => (new Cliente())->listarActivos(),
            'materiales' => (new Material())->listar([], '', false),
            'negocio'    => (new Configuracion())->obtener(),
        ], 'panel');
    }

}
