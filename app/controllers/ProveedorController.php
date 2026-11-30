<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/ProveedorController.php
 * "Proveedores y comprobantes" del Contador (HU-12A, HU-12B,
 * RF-52 a RF-54, CU-12):
 *   - proveedores: alta, edición, baja y reactivación;
 *   - comprobantes: alta con archivo (JPG, PNG o PDF de
 *     máximo 5 MB), edición mientras no estén pagados,
 *     filtros, "Marcar como pagado" y consulta del archivo.
 * Los archivos no se sirven por enlace directo: los entrega
 * este controlador después de validar el rol (SRS 5.4).
 * =====================================================
 */

class ProveedorController extends Controller {

    /* ===== Límite del monto: DECIMAL(12,2) ===== */
    private const MAX_MONTO = 9999999999.99;

    /* ===== Proveedores (RF-52) ===== */

    /**
     * Muestra la lista de proveedores.
     *
     * Recibe: nada (usa $_GET['bajas'], "1" para incluir los dados de baja).
     * Devuelve: nada.
     */
    public function index(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $incluirBajas = ($_GET['bajas'] ?? '') === '1';

        $this->vista('contador/proveedores', [
            'proveedores'  => (new Proveedor())->listar($incluirBajas),
            'incluirBajas' => $incluirBajas,
        ], 'panel');
    }

    /**
     * Muestra el formulario de proveedor nuevo.
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function nuevo(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $this->mostrarProveedor(null, [
            'nombre'        => '',
            'contacto'      => '',
            'telefono'      => '',
            'telefono_lada' => Validacion::LADA_OMISION,
            'correo'        => '',
            'productos'     => '',
        ], []);
    }

    /**
     * Registra un proveedor.
     *
     * Recibe: nada (usa $_POST con los datos del proveedor).
     * Devuelve: nada.
     */
    public function guardar(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $datos = $this->leerProveedor();
        $errores = $this->validarProveedor($datos);

        if ($errores !== []) {
            $this->mostrarProveedor(null, $datos, $errores);
            return;
        }

        (new Proveedor())->crear($this->nulosProveedor($datos));

        Flash::agregar('exito', "Proveedor \"{$datos['nombre']}\" registrado.");
        $this->redirigir('/proveedores');
    }

    /**
     * Muestra el formulario para editar un proveedor.
     *
     * Recibe: $id, id del proveedor (segmento de la ruta).
     * Devuelve: nada.
     */
    public function editar(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $proveedor = $this->buscarProveedor($this->idDeRuta($id));
        [$lada, $telefono] = Validacion::separarTelefono($proveedor['telefono']);

        $this->mostrarProveedor($proveedor, [
            'nombre'        => $proveedor['nombre'],
            'contacto'      => (string) $proveedor['contacto'],
            'telefono'      => $telefono,
            'telefono_lada' => $lada,
            'correo'        => (string) $proveedor['correo'],
            'productos'     => (string) $proveedor['productos'],
        ], []);
    }

    /**
     * Guarda los cambios de un proveedor.
     *
     * Recibe: $id, id del proveedor; $_POST con los datos.
     * Devuelve: nada.
     */
    public function actualizar(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $proveedor = $this->buscarProveedor($this->idDeRuta($id));
        $datos = $this->leerProveedor();
        $errores = $this->validarProveedor($datos);

        if ($errores !== []) {
            $this->mostrarProveedor($proveedor, $datos, $errores);
            return;
        }

        (new Proveedor())->actualizar(
            (int) $proveedor['id_proveedor'],
            $this->nulosProveedor($datos)
        );

        Flash::agregar('exito', "Proveedor \"{$datos['nombre']}\" actualizado.");
        $this->redirigir('/proveedores');
    }

    /**
     * Da de baja o reactiva un proveedor (respuesta 11). Uno dado de baja
     * no aparece al registrar comprobantes nuevos.
     *
     * Recibe: $id, id del proveedor; $_POST['accion'], "baja" o "reactivar".
     * Devuelve: nada.
     */
    public function cambiarEstado(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $proveedor = $this->buscarProveedor($this->idDeRuta($id));
        $reactivar = $this->textoPost('accion') === 'reactivar';

        (new Proveedor())->cambiarEstado((int) $proveedor['id_proveedor'], $reactivar);

        if ($reactivar) {
            Flash::agregar('exito', "\"{$proveedor['nombre']}\" se reactivó.");
        } else {
            Flash::agregar(
                'exito',
                "\"{$proveedor['nombre']}\" se dio de baja. Sus comprobantes se conservan."
            );
        }

        $this->redirigir('/proveedores' . ($reactivar ? '' : '?bajas=1'));
    }

    /* ===== Comprobantes de proveedores (RF-53, RF-54) ===== */

    /**
     * Muestra los comprobantes con filtros (proveedor, pagado y periodo por
     * la fecha del comprobante, respuesta 10).
     *
     * Recibe: nada (usa $_GET: proveedor, pagado, desde y hasta).
     * Devuelve: nada.
     */
    public function comprobantes(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $filtros = $this->leerFiltros($_GET);

        $this->vista('contador/comprobantes_proveedor', [
            'comprobantes' => (new ComprobanteProveedor())->listar($filtros),
            'filtros'      => $filtros,
            'proveedores'  => (new Proveedor())->listar(true),
            'hoy'          => date('Y-m-d'),
        ], 'panel');
    }

    /**
     * Muestra el formulario de comprobante nuevo (CU-12).
     *
     * Recibe: nada (usa $_GET['proveedor'], opcional, para precargarlo).
     * Devuelve: nada.
     */
    public function nuevoComprobante(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $this->mostrarComprobante(null, [
            'id_proveedor'      => (string) ($_GET['proveedor'] ?? ''),
            'folio'             => '',
            'fecha'             => date('Y-m-d'),
            'fecha_vencimiento' => '',
            'monto'             => '',
            'concepto'          => '',
            'pagado'            => '0',
            'pagado_en'         => '',
        ], []);
    }

    /**
     * Registra un comprobante con su archivo adjunto (CU-12).
     *
     * Recibe: nada (usa $_POST y $_FILES['archivo']).
     * Devuelve: nada.
     */
    public function guardarComprobante(): void {
        Auth::requireRol([Auth::CONTADOR]);

        $datos = $this->leerComprobante();
        $errores = $this->validarComprobante($datos, null);
        $archivo = $_FILES['archivo'] ?? [];
        $hayArchivo = ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (!$hayArchivo) {
            $errores['archivo'] = 'Adjunta el archivo del comprobante (JPG, PNG o PDF).';
        }

        // El archivo solo se guarda si todo lo demás es válido
        if ($errores === []) {
            try {
                $ruta = Upload::guardar($archivo, 'archivos_prov', Upload::IMAGENES_Y_PDF);
            } catch (RuntimeException $excepcion) {
                $errores['archivo'] = $excepcion->getMessage();
            }
        }

        if ($errores !== []) {
            $this->mostrarComprobante(null, $datos, $errores);
            return;
        }

        (new ComprobanteProveedor())->crear(
            $this->filaComprobante($datos, $ruta) + ['id_usuario' => (int) Auth::id()]
        );

        Flash::agregar('exito', "Comprobante {$datos['folio']} registrado.");
        $this->redirigir('/proveedores/comprobantes');
    }

    /**
     * Muestra el formulario para editar un comprobante sin pagar
     * (respuesta 8).
     *
     * Recibe: $id, id del comprobante (segmento de la ruta).
     * Devuelve: nada.
     */
    public function editarComprobante(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $comprobante = $this->comprobanteEditable($this->idDeRuta($id));

        $this->mostrarComprobante($comprobante, [
            'id_proveedor'      => (string) $comprobante['id_proveedor'],
            'folio'             => $comprobante['folio'],
            'fecha'             => $comprobante['fecha'],
            'fecha_vencimiento' => $comprobante['fecha_vencimiento'],
            'monto'             => (string) $comprobante['monto'],
            'concepto'          => (string) $comprobante['concepto'],
            'pagado'            => '0',
            'pagado_en'         => '',
        ], []);
    }

    /**
     * Guarda los cambios de un comprobante sin pagar; el archivo se
     * reemplaza solo si se adjunta uno nuevo (respuesta 8).
     *
     * Recibe: $id, id del comprobante; $_POST y $_FILES['archivo'].
     * Devuelve: nada.
     */
    public function actualizarComprobante(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $comprobante = $this->comprobanteEditable($this->idDeRuta($id));
        $idComprobante = (int) $comprobante['id_comprobante_prov'];
        $datos = $this->leerComprobante();
        $errores = $this->validarComprobante($datos, $comprobante);
        $archivo = $_FILES['archivo'] ?? [];
        $hayArchivo = ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $ruta = $comprobante['archivo_ruta'];

        if ($errores === [] && $hayArchivo) {
            try {
                $ruta = Upload::guardar($archivo, 'archivos_prov', Upload::IMAGENES_Y_PDF);
            } catch (RuntimeException $excepcion) {
                $errores['archivo'] = $excepcion->getMessage();
            }
        }

        if ($errores !== []) {
            $this->mostrarComprobante($comprobante, $datos, $errores);
            return;
        }

        (new ComprobanteProveedor())->actualizar(
            $idComprobante,
            $this->filaComprobante($datos, $ruta)
        );

        // El archivo anterior se borra solo cuando ya se guardó el nuevo
        if ($ruta !== $comprobante['archivo_ruta']) {
            $this->borrarArchivo($comprobante['archivo_ruta']);
        }

        Flash::agregar('exito', "Comprobante {$datos['folio']} actualizado.");
        $this->redirigir('/proveedores/comprobantes');
    }

    /**
     * Marca un comprobante como pagado con su fecha de pago (RF-54,
     * respuesta 8: por omisión hoy y no futura).
     *
     * Recibe: $id, id del comprobante; $_POST['pagado_en'].
     * Devuelve: nada.
     */
    public function marcarPagado(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $comprobante = $this->buscarComprobante($this->idDeRuta($id));
        $fechaPago = $this->textoPost('pagado_en');

        if ((int) $comprobante['pagado'] === 1) {
            Flash::agregar('error', "El comprobante {$comprobante['folio']} ya estaba pagado.");
        } elseif (!$this->fechaValida($fechaPago) || $fechaPago > date('Y-m-d')) {
            Flash::agregar('error', 'Elige una fecha de pago válida que no sea futura.');
        } else {
            (new ComprobanteProveedor())->marcarPagado(
                (int) $comprobante['id_comprobante_prov'],
                $fechaPago
            );
            Flash::agregar(
                'exito',
                "Comprobante {$comprobante['folio']} marcado como pagado el "
                    . fecha($fechaPago) . '.'
            );
        }

        $this->redirigir('/proveedores/comprobantes');
    }

    /**
     * Entrega el archivo adjunto de un comprobante para verlo en el
     * navegador (RF-54). Nunca por enlace directo (SRS 5.4).
     *
     * Recibe: $id, id del comprobante (segmento de la ruta).
     * Devuelve: nada (envía el archivo).
     */
    public function archivo(string $id): void {
        Auth::requireRol([Auth::CONTADOR]);

        $comprobante = $this->buscarComprobante($this->idDeRuta($id));
        $extension = pathinfo($comprobante['archivo_ruta'], PATHINFO_EXTENSION);
        $nombre = 'comprobante-' . PdfService::nombreSeguro($comprobante['proveedor_nombre'])
            . '-' . PdfService::nombreSeguro($comprobante['folio']) . '.' . $extension;

        PdfService::enviarArchivo($comprobante['archivo_ruta'], $nombre, false);
    }

    /* ===== Funciones internas: proveedores ===== */

    /**
     * Busca un proveedor o responde 404.
     *
     * Recibe: $idProveedor.
     * Devuelve: datos del proveedor.
     */
    private function buscarProveedor(int $idProveedor): array {
        $proveedor = (new Proveedor())->buscarPorId($idProveedor);

        if ($proveedor === null) {
            View::error(404);
        }

        return $proveedor;
    }

    /**
     * Lee del POST los datos del proveedor.
     *
     * Recibe: nada.
     * Devuelve: arreglo con nombre, contacto, telefono, correo y productos.
     */
    private function leerProveedor(): array {
        return [
            'nombre'        => $this->textoPost('nombre'),
            'contacto'      => $this->textoPost('contacto'),
            'telefono'      => $this->textoPost('telefono'),
            'telefono_lada' => $this->textoPost('telefono_lada'),
            'correo'        => $this->textoPost('correo'),
            'productos'     => $this->textoPost('productos'),
        ];
    }

    /**
     * Valida los datos del proveedor (respuesta 11) con las reglas de
     * Validacion: nombre de la empresa obligatorio; contacto (nombre de
     * persona), teléfono con lada y 10 dígitos, correo y productos,
     * opcionales.
     *
     * Recibe: $datos, valores capturados.
     * Devuelve: errores por campo.
     */
    private function validarProveedor(array $datos): array {
        $errores = [];

        $nombre = $datos['nombre'];
        $productos = $datos['productos'];
        $reglas = [
            'nombre'    => Validacion::texto($nombre, 'el nombre del proveedor', true, 120),
            'contacto'  => Validacion::nombre($datos['contacto'], 'el contacto', false),
            'telefono'  => Validacion::telefono($datos['telefono_lada'], $datos['telefono'], false),
            'correo'    => Validacion::correo($datos['correo']),
            'productos' => Validacion::textoLibre($productos, 'los productos', false, 1000),
        ];

        foreach ($reglas as $campo => $error) {
            if ($error !== null) {
                $errores[$campo] = $error;
            }
        }

        return $errores;
    }

    /**
     * Convierte en null los datos opcionales vacíos del proveedor.
     *
     * Recibe: $datos, valores ya validados.
     * Devuelve: arreglo listo para guardar.
     */
    private function nulosProveedor(array $datos): array {
        foreach (['contacto', 'correo', 'productos'] as $campo) {
            if ($datos[$campo] === '') {
                $datos[$campo] = null;
            }
        }

        // El teléfono se guarda con su lada, ej. "+52 2281234567"
        $datos['telefono'] = Validacion::unirTelefono($datos['telefono_lada'], $datos['telefono']);

        return $datos;
    }

    /**
     * Dibuja el formulario de proveedor.
     *
     * Recibe: $proveedor (null si es nuevo); $datos; $errores.
     * Devuelve: nada.
     */
    private function mostrarProveedor(?array $proveedor, array $datos, array $errores): void {
        $this->vista('contador/proveedor_formulario', [
            'proveedor' => $proveedor,
            'datos'     => $datos,
            'errores'   => $errores,
        ], 'panel');
    }

    /* ===== Funciones internas: comprobantes ===== */

    /**
     * Busca un comprobante o responde 404.
     *
     * Recibe: $idComprobante.
     * Devuelve: datos del comprobante con su proveedor.
     */
    private function buscarComprobante(int $idComprobante): array {
        $comprobante = (new ComprobanteProveedor())->buscarPorId($idComprobante);

        if ($comprobante === null) {
            View::error(404);
        }

        return $comprobante;
    }

    /**
     * Busca un comprobante que todavía se puede editar (sin pagar); si ya
     * se pagó, regresa a la lista con un aviso (respuesta 8).
     *
     * Recibe: $idComprobante.
     * Devuelve: datos del comprobante.
     */
    private function comprobanteEditable(int $idComprobante): array {
        $comprobante = $this->buscarComprobante($idComprobante);

        if ((int) $comprobante['pagado'] === 1) {
            Flash::agregar(
                'error',
                "El comprobante {$comprobante['folio']} ya está pagado y no se puede editar."
            );
            $this->redirigir('/proveedores/comprobantes');
        }

        return $comprobante;
    }

    /**
     * Lee del POST los datos del comprobante.
     *
     * Recibe: nada.
     * Devuelve: arreglo con los campos del formulario.
     */
    private function leerComprobante(): array {
        return [
            'id_proveedor'      => $this->textoPost('id_proveedor'),
            'folio'             => $this->textoPost('folio'),
            'fecha'             => $this->textoPost('fecha'),
            'fecha_vencimiento' => $this->textoPost('fecha_vencimiento'),
            'monto'             => $this->textoPost('monto'),
            'concepto'          => $this->textoPost('concepto'),
            'pagado'            => ($this->textoPost('pagado') === '1') ? '1' : '0',
            'pagado_en'         => $this->textoPost('pagado_en'),
        ];
    }

    /**
     * Valida los datos del comprobante (CU-12): proveedor activo (o el que
     * ya tenía), folio sin repetir para ese proveedor, fechas, monto mayor
     * a 0, concepto opcional y, si ya está pagado, su fecha de pago.
     *
     * Recibe: $datos, valores capturados; $comprobante, el que se edita o null.
     * Devuelve: errores por campo.
     */
    private function validarComprobante(array $datos, ?array $comprobante): array {
        $errores = [];
        $hoy = date('Y-m-d');

        $proveedor = ctype_digit($datos['id_proveedor'])
            ? (new Proveedor())->buscarPorId((int) $datos['id_proveedor'])
            : null;
        $esElMismo = $comprobante !== null
            && $proveedor !== null
            && (int) $proveedor['id_proveedor'] === (int) $comprobante['id_proveedor'];

        if ($proveedor === null || ((int) $proveedor['activo'] !== 1 && !$esElMismo)) {
            $errores['id_proveedor'] = 'Elige un proveedor de la lista.';
        }

        $errorFolio = Validacion::folio($datos['folio']);

        if ($errorFolio !== null) {
            $errores['folio'] = $errorFolio;
        } elseif ($proveedor !== null) {
            $excluir = ($comprobante !== null) ? (int) $comprobante['id_comprobante_prov'] : null;
            $repetido = (new ComprobanteProveedor())->existeFolio(
                (int) $proveedor['id_proveedor'],
                $datos['folio'],
                $excluir
            );

            // CU-12, A2
            if ($repetido) {
                $errores['folio'] = 'Ese proveedor ya tiene un comprobante con ese folio.';
            }
        }

        if (!$this->fechaValida($datos['fecha'])) {
            $errores['fecha'] = 'Elige la fecha del comprobante.';
        }

        if (!$this->fechaValida($datos['fecha_vencimiento'])) {
            $errores['fecha_vencimiento'] = 'Elige la fecha de vencimiento.';
        } elseif (!isset($errores['fecha']) && $datos['fecha_vencimiento'] < $datos['fecha']) {
            $errores['fecha_vencimiento'] = 'El vencimiento no puede ser anterior a la fecha '
                . 'del comprobante.';
        }

        $error = Validacion::monto($datos['monto'], 'el monto', false, self::MAX_MONTO);

        if ($error !== null) {
            $errores['monto'] = $error;
        }

        $error = Validacion::textoLibre($datos['concepto'], 'el concepto', false, 255);

        if ($error !== null) {
            $errores['concepto'] = $error;
        }

        if ($datos['pagado'] === '1') {
            if (!$this->fechaValida($datos['pagado_en'])) {
                $errores['pagado_en'] = 'Elige la fecha en que se pagó.';
            } elseif ($datos['pagado_en'] > $hoy) {
                $errores['pagado_en'] = 'La fecha de pago no puede ser futura.';
            }
        }

        return $errores;
    }

    /**
     * Arma la fila a guardar del comprobante.
     *
     * Recibe: $datos, valores ya validados; $ruta, ruta del archivo.
     * Devuelve: arreglo con las columnas de comprobante_proveedor.
     */
    private function filaComprobante(array $datos, string $ruta): array {
        $pagado = $datos['pagado'] === '1';

        return [
            'id_proveedor'      => (int) $datos['id_proveedor'],
            'folio'             => $datos['folio'],
            'fecha'             => $datos['fecha'],
            'fecha_vencimiento' => $datos['fecha_vencimiento'],
            'monto'             => number_format(round((float) $datos['monto'], 2), 2, '.', ''),
            'concepto'          => ($datos['concepto'] !== '') ? $datos['concepto'] : null,
            'pagado'            => $pagado ? 1 : 0,
            'pagado_en'         => $pagado ? $datos['pagado_en'] : null,
            'archivo_ruta'      => $ruta,
        ];
    }

    /**
     * Lee los filtros de la lista de comprobantes.
     *
     * Recibe: $fuente, normalmente $_GET.
     * Devuelve: arreglo con id_proveedor, pagado, desde y hasta.
     */
    private function leerFiltros(array $fuente): array {
        $filtros = [
            'id_proveedor' => (string) ($fuente['proveedor'] ?? ''),
            'pagado'       => (string) ($fuente['pagado'] ?? ''),
            'desde'        => (string) ($fuente['desde'] ?? ''),
            'hasta'        => (string) ($fuente['hasta'] ?? ''),
        ];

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

        return $filtros;
    }

    /**
     * Dibuja el formulario de comprobante.
     *
     * Recibe: $comprobante (null si es nuevo); $datos; $errores.
     * Devuelve: nada.
     */
    private function mostrarComprobante(?array $comprobante, array $datos, array $errores): void {
        $proveedores = array_filter(
            (new Proveedor())->listar(true),
            fn(array $proveedor): bool => (int) $proveedor['activo'] === 1
                || ($comprobante !== null
                    && (int) $proveedor['id_proveedor'] === (int) $comprobante['id_proveedor'])
        );

        $this->vista('contador/comprobante_proveedor_formulario', [
            'comprobante' => $comprobante,
            'datos'       => $datos,
            'errores'     => $errores,
            'proveedores' => $proveedores,
            'hoy'         => date('Y-m-d'),
        ], 'panel');
    }

    /**
     * Borra del disco el archivo de un comprobante que se reemplazó.
     *
     * Recibe: $ruta, ruta relativa a public/.
     * Devuelve: nada.
     */
    private function borrarArchivo(string $ruta): void {
        $archivo = RAIZ . '/public/' . $ruta;

        if (str_starts_with($ruta, 'uploads/archivos_prov/') && is_file($archivo)) {
            unlink($archivo);
        }
    }

}
