<?php
/*
 * =====================================================
 * Carpintería Carpin – app/controllers/ConfigController.php
 * Datos de la carpintería por el Administrador (HU-21,
 * RF-13): nombre, "Quiénes somos", dirección, horario,
 * teléfono, WhatsApp, mapa y logo. Los cambios se ven en
 * todo el sistema.
 * =====================================================
 */

class ConfigController extends Controller {

    /* ===== Inicio válido de la URL del mapa (respuesta 12) ===== */
    private const PREFIJO_MAPA = 'https://www.google.com/maps/embed';

    /**
     * Muestra el formulario de datos de la carpintería y del logo.
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function editar(): void {
        Auth::requireRol([Auth::ADMINISTRADOR]);

        $negocio = (new Configuracion())->obtener();

        $this->mostrar($this->datosDeConfiguracion($negocio), []);
    }

    /**
     * Guarda los datos de la carpintería (RF-13).
     *
     * Recibe: nada (usa $_POST).
     * Devuelve: nada.
     */
    public function guardar(): void {
        Auth::requireRol([Auth::ADMINISTRADOR]);

        $campos = [
            'nombre_negocio', 'descripcion', 'direccion', 'horario',
            'telefono', 'whatsapp', 'mensaje_whatsapp', 'mapa_url',
        ];
        $datos = [];

        foreach ($campos as $campo) {
            $datos[$campo] = $this->textoPost($campo);
        }

        // La lada de cada teléfono llega aparte (Validacion::LADAS)
        $datos['telefono_lada'] = $this->textoPost('telefono_lada');
        $datos['whatsapp_lada'] = $this->textoPost('whatsapp_lada');

        $errores = $this->validar($datos);

        if ($errores !== []) {
            $this->mostrar($datos, $errores);
            return;
        }

        // Los campos opcionales vacíos se guardan como null
        $paraGuardar = [];

        foreach ($campos as $campo) {
            $valor = $datos[$campo];
            $paraGuardar[$campo] = ($valor === '' && $campo !== 'nombre_negocio') ? null : $valor;
        }

        // Teléfono y WhatsApp se guardan con su lada, ej. "+52 2281234567"
        foreach (['telefono', 'whatsapp'] as $campo) {
            $lada = $datos[$campo . '_lada'];
            $paraGuardar[$campo] = Validacion::unirTelefono($lada, $datos[$campo]);
        }

        (new Configuracion())->actualizarDatos($paraGuardar);

        Flash::agregar('exito', 'Los datos de la carpintería se guardaron.');
        $this->redirigir('/admin/configuracion');
    }

    /**
     * Cambia el logo por una imagen nueva (JPG, PNG o WEBP de máximo
     * 5 MB) y borra la anterior.
     *
     * Recibe: nada (usa $_FILES['logo']).
     * Devuelve: nada.
     */
    public function cambiarLogo(): void {
        Auth::requireRol([Auth::ADMINISTRADOR]);

        try {
            $ruta = Upload::guardar($_FILES['logo'] ?? [], 'logo', Upload::IMAGENES);
        } catch (RuntimeException $error) {
            Flash::agregar('error', 'Logo: ' . $error->getMessage());
            $this->redirigir('/admin/configuracion');
        }

        $configuracion = new Configuracion();
        $anterior = $configuracion->obtener()['logo_ruta'] ?? null;

        $configuracion->actualizarLogo($ruta);
        $this->borrarLogo($anterior);

        Flash::agregar('exito', 'El logo se cambió en todo el sistema.');
        $this->redirigir('/admin/configuracion');
    }

    /**
     * Quita el logo y vuelve al logo provisional (respuesta 12).
     *
     * Recibe: nada.
     * Devuelve: nada.
     */
    public function quitarLogo(): void {
        Auth::requireRol([Auth::ADMINISTRADOR]);

        $configuracion = new Configuracion();
        $anterior = $configuracion->obtener()['logo_ruta'] ?? null;

        $configuracion->actualizarLogo(null);
        $this->borrarLogo($anterior);

        Flash::agregar('exito', 'Se quitó el logo: se muestra el logo provisional "Carpin".');
        $this->redirigir('/admin/configuracion');
    }

    /* ===== Funciones internas ===== */

    /**
     * Dibuja la pantalla de configuración.
     *
     * Recibe: $datos, valores del formulario; $errores, errores por campo.
     * Devuelve: nada.
     */
    private function mostrar(array $datos, array $errores): void {
        $this->vista('admin/configuracion', [
            'datos'   => $datos,
            'errores' => $errores,
            'negocio' => (new Configuracion())->obtener(),
        ], 'panel');
    }

    /**
     * Convierte la fila de configuración en valores del formulario.
     *
     * Recibe: $negocio, fila de la tabla configuracion.
     * Devuelve: valores como texto ("" para los nulos).
     */
    private function datosDeConfiguracion(array $negocio): array {
        $campos = [
            'nombre_negocio', 'descripcion', 'direccion', 'horario',
            'telefono', 'whatsapp', 'mensaje_whatsapp', 'mapa_url',
        ];
        $datos = [];

        foreach ($campos as $campo) {
            $datos[$campo] = (string) ($negocio[$campo] ?? '');
        }

        // Teléfonos guardados con lada: se separan para el formulario
        foreach (['telefono', 'whatsapp'] as $campo) {
            [$lada, $numero] = Validacion::separarTelefono($negocio[$campo] ?? null);
            $datos[$campo . '_lada'] = $lada;
            $datos[$campo] = $numero;
        }

        return $datos;
    }

    /**
     * Valida los datos de la carpintería (respuesta 12 de la Fase 2).
     *
     * Recibe: $datos, valores capturados.
     * Devuelve: errores por campo.
     */
    private function validar(array $datos): array {
        $errores = [];

        $error = Validacion::texto(
            $datos['nombre_negocio'],
            'el nombre de la carpintería',
            true,
            100
        );

        if ($error !== null) {
            $errores['nombre_negocio'] = $error;
        }

        if (mb_strlen($datos['descripcion']) > 2000) {
            $errores['descripcion'] = '"Quiénes somos" no puede pasar de 2000 caracteres.';
        }

        if (mb_strlen($datos['direccion']) > 255) {
            $errores['direccion'] = 'La dirección no puede pasar de 255 caracteres.';
        }

        $error = Validacion::texto($datos['horario'], 'el horario', false, 150);

        if ($error !== null) {
            $errores['horario'] = $error;
        }

        // Teléfono y WhatsApp opcionales: lada aparte y 10 dígitos
        $error = Validacion::telefono($datos['telefono_lada'], $datos['telefono'], false);

        if ($error !== null) {
            $errores['telefono'] = $error;
        }

        $error = Validacion::telefono($datos['whatsapp_lada'], $datos['whatsapp'], false);

        if ($error !== null) {
            $errores['whatsapp'] = $error;
        }

        if (mb_strlen($datos['mensaje_whatsapp']) > 255) {
            $errores['mensaje_whatsapp'] = 'El mensaje no puede pasar de 255 caracteres.';
        }

        $mapa = $datos['mapa_url'];
        $mapaValido = str_starts_with($mapa, self::PREFIJO_MAPA)
            && filter_var($mapa, FILTER_VALIDATE_URL) !== false
            && mb_strlen($mapa) <= 2000;

        if ($mapa !== '' && !$mapaValido) {
            $errores['mapa_url'] = 'Pega la dirección "Insertar un mapa" de Google Maps; debe '
                . 'empezar con ' . self::PREFIJO_MAPA . '.';
        }

        return $errores;
    }

    /**
     * Borra del disco un logo que ya no se usa.
     *
     * Recibe: $ruta, ruta relativa a public/ (o null).
     * Devuelve: nada.
     */
    private function borrarLogo(?string $ruta): void {
        if ($ruta === null || !str_starts_with($ruta, 'uploads/logo/')) {
            return;
        }

        $archivo = RAIZ . '/public/' . $ruta;

        if (is_file($archivo)) {
            unlink($archivo);
        }
    }

}
