<?php
/*
 * =====================================================
 * Carpintería Carpin – app/core/Validacion.php
 * Reglas de formato de los campos de todos los formularios
 * (observación de la maestra, Fase 4). Cada regla regresa
 * un mensaje de error claro, o null si el valor es válido.
 * Los patrones PATRON_* son los mismos que usan las vistas
 * en el atributo pattern y app.js para bloquear al escribir;
 * el servidor siempre vuelve a validar.
 *
 * Teléfono: la lada se elige aparte (+52 por omisión) y se
 * guarda junto al número en la misma columna, ej.
 * "+52 2281234567" (respuesta de la Fase 4, sin cambiar la
 * base de datos).
 * =====================================================
 */

final class Validacion {

    /* ===== Ladas permitidas (lista corta, respuesta de la Fase 4) ===== */
    public const LADAS = [
        '+52' => 'México (+52)',
        '+1'  => 'EE. UU. y Canadá (+1)',
    ];
    public const LADA_OMISION = '+52';

    /* ===== Patrones compartidos con el atributo pattern de HTML ===== */
    public const PATRON_NOMBRE = "[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' \\-]+";
    public const PATRON_TELEFONO = '[0-9]{10}';
    public const PATRON_MONTO = '[0-9]+(\\.[0-9]{1,2})?';
    public const PATRON_MEDIDA = '[0-9]+(\\.[0-9])?';
    public const PATRON_FOLIO = '[A-Za-z0-9\\-\\/.]+';
    public const PATRON_REFERENCIA = '[A-Za-z0-9 \\-\\/.]+';
    public const PATRON_GRANULADO = '[0-9]{2,4}([ \\-][0-9]{2,4})*';
    public const PATRON_TEXTO = "[\\p{L}0-9 .,;:\\-–_\\/\\(\\)#\"'°%&+×]+";

    /* ===== Letras válidas en nombres de persona ===== */
    private const LETRAS = 'A-Za-zÁÉÍÓÚÜÑáéíóúüñ';

    /**
     * Nombre de persona o de contacto: solo letras (con acentos, ñ y ü),
     * espacios, apóstrofo y guion; mínimo 2 letras.
     *
     * Recibe: $valor; $sujeto, ej. "El nombre"; $obligatorio; $maximo.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function nombre(
        string $valor,
        string $sujeto,
        bool $obligatorio = true,
        int $maximo = 120
    ): ?string {
        if ($valor === '') {
            return $obligatorio ? "Escribe {$sujeto}." : null;
        }

        if (preg_match('/^[' . self::LETRAS . "' \\-]+$/u", $valor) !== 1) {
            return self::inicio($sujeto) . " solo puede contener letras.";
        }

        if (preg_match_all('/[' . self::LETRAS . ']/u', $valor) < 2) {
            return self::inicio($sujeto) . " debe tener al menos 2 letras.";
        }

        if (mb_strlen($valor) > $maximo) {
            return self::inicio($sujeto) . " no puede pasar de {$maximo} caracteres.";
        }

        return null;
    }

    /**
     * Teléfono: lada de la lista y exactamente 10 dígitos, sin espacios
     * ni guiones (la lada no cuenta en los 10).
     *
     * Recibe: $lada, ej. "+52"; $numero; $obligatorio.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function telefono(
        string $lada,
        string $numero,
        bool $obligatorio = true
    ): ?string {
        if ($numero === '') {
            return $obligatorio ? 'Escribe el teléfono (10 dígitos).' : null;
        }

        if (!isset(self::LADAS[$lada])) {
            return 'Elige la lada del teléfono.';
        }

        if (preg_match('/^' . self::PATRON_TELEFONO . '$/', $numero) !== 1) {
            return 'El teléfono debe tener exactamente 10 dígitos.';
        }

        return null;
    }

    /**
     * Une la lada y el número para guardarlos, ej. "+52 2281234567".
     *
     * Recibe: $lada; $numero (ya validados).
     * Devuelve: el teléfono completo, o null si no se capturó número.
     */
    public static function unirTelefono(string $lada, string $numero): ?string {
        return ($numero === '') ? null : $lada . ' ' . $numero;
    }

    /**
     * Separa un teléfono guardado en lada y número para el formulario.
     * Acepta también el formato anterior sin lada (10 dígitos) y el de
     * WhatsApp con lada pegada (ej. "522281234567").
     *
     * Recibe: $telefono, valor guardado o null.
     * Devuelve: [lada, número].
     */
    public static function separarTelefono(?string $telefono): array {
        $telefono = trim((string) $telefono);

        if (preg_match('/^(\+[0-9]{1,3}) ([0-9]{10})$/', $telefono, $partes) === 1) {
            return [$partes[1], $partes[2]];
        }

        $digitos = preg_replace('/[^0-9]/', '', $telefono);

        if (strlen($digitos) > 10) {
            return ['+' . substr($digitos, 0, -10), substr($digitos, -10)];
        }

        return [self::LADA_OMISION, $digitos];
    }

    /**
     * Correo electrónico (FILTER_VALIDATE_EMAIL, máximo 120 caracteres).
     *
     * Recibe: $valor; $obligatorio.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function correo(string $valor, bool $obligatorio = false): ?string {
        if ($valor === '') {
            return $obligatorio ? 'Escribe el correo electrónico.' : null;
        }

        if (mb_strlen($valor) > 120 || filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            return 'Escribe un correo electrónico válido (ej. nombre@correo.com).';
        }

        return null;
    }

    /**
     * Monto, precio, costo, tarifa o salario: solo números con máximo 2
     * decimales; mayor a 0, o mayor o igual a 0 si se permite el cero.
     *
     * Recibe: $valor; $sujeto, ej. "El precio"; $permiteCero; $maximo.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function monto(
        string $valor,
        string $sujeto,
        bool $permiteCero = false,
        float $maximo = 99999999.99
    ): ?string {
        if ($valor === '') {
            return "Escribe {$sujeto}.";
        }

        if (preg_match('/^' . self::PATRON_MONTO . '$/', $valor) !== 1) {
            return self::inicio($sujeto) . " solo puede contener números, con máximo 2 decimales.";
        }

        if ((float) $valor > $maximo) {
            return self::inicio($sujeto) . " no puede pasar de " . dinero($maximo) . '.';
        }

        if (!$permiteCero && PagoService::aCentavos($valor) <= 0) {
            return self::inicio($sujeto) . " debe ser mayor a $0.00.";
        }

        return null;
    }

    /**
     * Cantidad o existencia: solo números con máximo 2 decimales, mayor a
     * 0 (o mayor o igual a 0 si se permite el cero).
     *
     * Recibe: $valor; $sujeto, ej. "La cantidad"; $permiteCero; $maximo.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function cantidad(
        string $valor,
        string $sujeto,
        bool $permiteCero = false,
        float $maximo = 99999999.99
    ): ?string {
        if ($valor === '') {
            return "Escribe {$sujeto}.";
        }

        if (preg_match('/^' . self::PATRON_MONTO . '$/', $valor) !== 1) {
            return self::inicio($sujeto) . " solo puede contener números, con máximo 2 decimales.";
        }

        if ((float) $valor > $maximo) {
            return self::inicio($sujeto) . " es demasiado grande.";
        }

        if (!$permiteCero && PagoService::aCentavos($valor) <= 0) {
            return self::inicio($sujeto) . " debe ser mayor a 0.";
        }

        return null;
    }

    /**
     * Porcentaje: número de 0 a 100 con máximo 2 decimales.
     *
     * Recibe: $valor.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function porcentaje(string $valor): ?string {
        if (preg_match('/^' . self::PATRON_MONTO . '$/', $valor) !== 1 || (float) $valor > 100) {
            return 'Escribe un porcentaje de 0 a 100, con máximo 2 decimales.';
        }

        return null;
    }

    /**
     * Medida en centímetros (DECIMAL(6,1)): número mayor a 0 con máximo
     * 1 decimal; vacía si es opcional.
     *
     * Recibe: $valor; $sujeto, ej. "El alto".
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function medida(string $valor, string $sujeto): ?string {
        if ($valor === '') {
            return null;
        }

        $valida = preg_match('/^' . self::PATRON_MEDIDA . '$/', $valor) === 1
            && (float) $valor > 0
            && (float) $valor <= 99999.9;

        return $valida
            ? null
            : self::inicio($sujeto) . ' debe ser un número mayor a 0, con máximo 1 decimal.';
    }

    /**
     * Texto con formato sencillo (tipo de mueble, madera, color, nombres
     * de producto, material, negocio o empresa): letras, números,
     * espacios y signos básicos.
     *
     * Recibe: $valor; $sujeto; $obligatorio; $maximo.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function texto(
        string $valor,
        string $sujeto,
        bool $obligatorio,
        int $maximo
    ): ?string {
        if ($valor === '') {
            return $obligatorio ? "Escribe {$sujeto}." : null;
        }

        if (preg_match('/^' . self::PATRON_TEXTO . '$/u', $valor) !== 1) {
            return self::inicio($sujeto)
                . ' solo puede contener letras, números y los signos . , - / ( ) # "';
        }

        if (mb_strlen($valor) > $maximo) {
            return self::inicio($sujeto) . " no puede pasar de {$maximo} caracteres.";
        }

        return null;
    }

    /**
     * Texto libre (descripciones, notas, motivos): solo se limita el largo.
     *
     * Recibe: $valor; $sujeto; $obligatorio; $maximo.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function textoLibre(
        string $valor,
        string $sujeto,
        bool $obligatorio,
        int $maximo
    ): ?string {
        if ($valor === '') {
            return $obligatorio ? "Escribe {$sujeto}." : null;
        }

        if (mb_strlen($valor) > $maximo) {
            return self::inicio($sujeto) . " no puede pasar de {$maximo} caracteres.";
        }

        return null;
    }

    /**
     * Folio de comprobante de proveedor: letras, números, guion, punto y
     * diagonal, sin espacios.
     *
     * Recibe: $valor.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function folio(string $valor): ?string {
        if ($valor === '') {
            return 'Escribe el folio del comprobante.';
        }

        if (preg_match('/^' . self::PATRON_FOLIO . '$/', $valor) !== 1) {
            return 'El folio solo puede contener letras, números, guion, punto y diagonal.';
        }

        if (mb_strlen($valor) > 40) {
            return 'El folio no puede pasar de 40 caracteres.';
        }

        return null;
    }

    /**
     * Referencia de un pago (opcional): letras, números, espacios, guion,
     * punto y diagonal; máximo 60 caracteres.
     *
     * Recibe: $valor.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function referencia(string $valor): ?string {
        if ($valor === '') {
            return null;
        }

        if (preg_match('/^' . self::PATRON_REFERENCIA . '$/', $valor) !== 1) {
            return 'La referencia solo puede contener letras, números, espacios, guion, punto '
                . 'y diagonal.';
        }

        if (mb_strlen($valor) > 60) {
            return 'La referencia no puede pasar de 60 caracteres.';
        }

        return null;
    }

    /**
     * Granulado de lija (opcional): números de 2 a 4 dígitos separados por
     * guion o espacio, ej. "80-120-220".
     *
     * Recibe: $valor.
     * Devuelve: mensaje de error, o null si es válido.
     */
    public static function granulado(string $valor): ?string {
        if ($valor === '') {
            return null;
        }

        $valido = preg_match('/^' . self::PATRON_GRANULADO . '$/', $valor) === 1
            && mb_strlen($valor) <= 40;

        return $valido
            ? null
            : 'El granulado solo puede tener números separados por guiones (ej. 80-120-220).';
    }

    /**
     * Pone en mayúscula la primera letra del sujeto para iniciar una
     * oración, ej. "el nombre" → "El nombre".
     *
     * Recibe: $sujeto.
     * Devuelve: el sujeto con mayúscula inicial.
     */
    private static function inicio(string $sujeto): string {
        return mb_strtoupper(mb_substr($sujeto, 0, 1)) . mb_substr($sujeto, 1);
    }

}
