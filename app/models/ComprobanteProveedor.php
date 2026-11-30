<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/ComprobanteProveedor.php
 * Acceso a la tabla comprobante_proveedor: comprobantes de
 * los proveedores con su archivo adjunto (HU-12A, HU-12B,
 * RF-53, RF-54, CU-12). No se borran (RN-18).
 * =====================================================
 */

class ComprobanteProveedor extends Model {

    /* ===== Días de anticipación del aviso de vencimiento (SRS 5.2) ===== */
    public const DIAS_AVISO = 3;

    /* ===== Consulta base con el proveedor y su situación ===== */
    private const SELECT_COMPLETO = 'SELECT c.*, p.nombre AS proveedor_nombre, '
        . 'p.activo AS proveedor_activo, '
        . '(c.pagado = 0 AND c.fecha_vencimiento < CURDATE()) AS vencido, '
        . '(c.pagado = 0 AND c.fecha_vencimiento BETWEEN CURDATE() '
        . 'AND CURDATE() + INTERVAL ' . self::DIAS_AVISO . ' DAY) AS por_vencer '
        . 'FROM comprobante_proveedor c '
        . 'JOIN proveedor p ON p.id_proveedor = c.id_proveedor ';

    /**
     * Lista los comprobantes con filtros (RF-54): proveedor, pagado y
     * periodo por la fecha del comprobante (respuesta 10).
     *
     * Recibe: $filtros, arreglo con id_proveedor, pagado ("", "1" o "0"),
     *         desde y hasta ("aaaa-mm-dd" o "").
     * Devuelve: lista ordenada por vencimiento.
     */
    public function listar(array $filtros): array {
        $condiciones = [];
        $valores = [];

        if (($filtros['id_proveedor'] ?? '') !== '') {
            $condiciones[] = 'c.id_proveedor = ?';
            $valores[] = $filtros['id_proveedor'];
        }

        if (($filtros['pagado'] ?? '') !== '') {
            $condiciones[] = 'c.pagado = ?';
            $valores[] = $filtros['pagado'];
        }

        if (($filtros['desde'] ?? '') !== '') {
            $condiciones[] = 'c.fecha >= ?';
            $valores[] = $filtros['desde'];
        }

        if (($filtros['hasta'] ?? '') !== '') {
            $condiciones[] = 'c.fecha <= ?';
            $valores[] = $filtros['hasta'];
        }

        $sql = self::SELECT_COMPLETO;

        if ($condiciones !== []) {
            $sql .= 'WHERE ' . implode(' AND ', $condiciones) . ' ';
        }

        $consulta = $this->db->prepare($sql . 'ORDER BY c.pagado, c.fecha_vencimiento, c.folio');
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    /**
     * Lista los comprobantes sin pagar que vencen de hoy a 3 días
     * (aviso al Contador y panel, respuesta 9).
     *
     * Recibe: nada.
     * Devuelve: lista ordenada por vencimiento.
     */
    public function listarPorVencer(): array {
        return $this->db->query(
            self::SELECT_COMPLETO . 'WHERE c.pagado = 0 AND c.fecha_vencimiento BETWEEN CURDATE() '
            . 'AND CURDATE() + INTERVAL ' . self::DIAS_AVISO . ' DAY '
            . 'ORDER BY c.fecha_vencimiento, c.folio'
        )->fetchAll();
    }

    /**
     * Busca un comprobante por id, con su proveedor.
     *
     * Recibe: $idComprobante.
     * Devuelve: datos del comprobante, o null si no existe.
     */
    public function buscarPorId(int $idComprobante): ?array {
        $consulta = $this->db->prepare(self::SELECT_COMPLETO . 'WHERE c.id_comprobante_prov = ?');
        $consulta->execute([$idComprobante]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Indica si un proveedor ya tiene un comprobante con ese folio
     * (CU-12, A2).
     *
     * Recibe: $idProveedor; $folio; $excluir, id del comprobante que se
     *         edita (o null).
     * Devuelve: true si el folio está repetido.
     */
    public function existeFolio(int $idProveedor, string $folio, ?int $excluir): bool {
        $consulta = $this->db->prepare(
            'SELECT COUNT(*) FROM comprobante_proveedor '
            . 'WHERE id_proveedor = ? AND folio = ? AND id_comprobante_prov <> ?'
        );
        $consulta->execute([$idProveedor, $folio, $excluir ?? 0]);

        return (int) $consulta->fetchColumn() > 0;
    }

    /**
     * Registra un comprobante (CU-12).
     *
     * Recibe: $datos, arreglo con id_proveedor, folio, fecha,
     *         fecha_vencimiento, monto, concepto, pagado, pagado_en,
     *         archivo_ruta e id_usuario.
     * Devuelve: id del comprobante creado.
     */
    public function crear(array $datos): int {
        $consulta = $this->db->prepare(
            'INSERT INTO comprobante_proveedor (id_proveedor, folio, fecha, fecha_vencimiento, '
            . 'monto, concepto, pagado, pagado_en, archivo_ruta, id_usuario) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $datos['id_proveedor'],
            $datos['folio'],
            $datos['fecha'],
            $datos['fecha_vencimiento'],
            $datos['monto'],
            $datos['concepto'],
            $datos['pagado'],
            $datos['pagado_en'],
            $datos['archivo_ruta'],
            $datos['id_usuario'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un comprobante que todavía no se paga (respuesta 8).
     *
     * Recibe: $idComprobante; $datos, igual que en crear() sin id_usuario.
     * Devuelve: nada.
     */
    public function actualizar(int $idComprobante, array $datos): void {
        $consulta = $this->db->prepare(
            'UPDATE comprobante_proveedor SET id_proveedor = ?, folio = ?, fecha = ?, '
            . 'fecha_vencimiento = ?, monto = ?, concepto = ?, pagado = ?, pagado_en = ?, '
            . 'archivo_ruta = ? WHERE id_comprobante_prov = ? AND pagado = 0'
        );
        $consulta->execute([
            $datos['id_proveedor'],
            $datos['folio'],
            $datos['fecha'],
            $datos['fecha_vencimiento'],
            $datos['monto'],
            $datos['concepto'],
            $datos['pagado'],
            $datos['pagado_en'],
            $datos['archivo_ruta'],
            $idComprobante,
        ]);
    }

    /**
     * Marca un comprobante como pagado con su fecha de pago (RF-54).
     *
     * Recibe: $idComprobante; $fechaPago, "aaaa-mm-dd".
     * Devuelve: nada.
     */
    public function marcarPagado(int $idComprobante, string $fechaPago): void {
        $consulta = $this->db->prepare(
            'UPDATE comprobante_proveedor SET pagado = 1, pagado_en = ? '
            . 'WHERE id_comprobante_prov = ? AND pagado = 0'
        );
        $consulta->execute([$fechaPago, $idComprobante]);
    }

}
