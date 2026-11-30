<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/ComprobanteCliente.php
 * Acceso a la tabla comprobante_cliente: el comprobante PDF
 * de pagos de cada proyecto o reparación (HU-28, RF-50).
 * Hay uno solo por pedido, con folio COM fijo; el PDF se
 * regenera con los pagos al día (SRS 5.4).
 * =====================================================
 */

class ComprobanteCliente extends Model {

    /* ===== Consulta base con el pedido y su cliente ===== */
    private const SELECT_COMPLETO = 'SELECT cc.*, '
        . "IF(cc.id_proyecto IS NULL, 'REP', 'PRY') AS tipo, "
        . 'COALESCE(cc.id_proyecto, cc.id_reparacion) AS id_pedido, '
        . 'COALESCE(p.folio, r.folio) AS folio_pedido, '
        . 'COALESCE(p.tipo_mueble, r.descripcion_mueble) AS mueble, '
        . 'c.nombre_completo AS cliente_nombre, c.id_usuario AS cliente_id_usuario '
        . 'FROM comprobante_cliente cc '
        . 'LEFT JOIN proyecto p ON p.id_proyecto = cc.id_proyecto '
        . 'LEFT JOIN reparacion r ON r.id_reparacion = cc.id_reparacion '
        . 'JOIN cliente c ON c.id_cliente = COALESCE(p.id_cliente, r.id_cliente) ';

    /**
     * Busca el comprobante de un pedido.
     *
     * Recibe: $tipo, "PRY" o "REP"; $idPedido.
     * Devuelve: datos del comprobante, o null si todavía no se genera.
     */
    public function buscarDePedido(string $tipo, int $idPedido): ?array {
        $columna = ($tipo === 'REP') ? 'cc.id_reparacion' : 'cc.id_proyecto';
        $consulta = $this->db->prepare(self::SELECT_COMPLETO . "WHERE {$columna} = ? LIMIT 1");
        $consulta->execute([$idPedido]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Busca un comprobante por id, con su pedido y su cliente.
     *
     * Recibe: $idComprobante.
     * Devuelve: datos del comprobante, o null si no existe.
     */
    public function buscarPorId(int $idComprobante): ?array {
        $consulta = $this->db->prepare(self::SELECT_COMPLETO . 'WHERE cc.id_comprobante = ?');
        $consulta->execute([$idComprobante]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Lista los comprobantes generados, del más reciente al más antiguo
     * ("Comprobantes a clientes" del Contador, SRS 10.3).
     *
     * Recibe: nada.
     * Devuelve: lista de comprobantes con pedido y cliente.
     */
    public function listar(): array {
        return $this->db->query(self::SELECT_COMPLETO . 'ORDER BY cc.generada_en DESC')->fetchAll();
    }

    /**
     * Registra el comprobante de un pedido (la primera vez que se genera).
     *
     * Recibe: $folio, "COM-AAAA-NNNN"; $tipo, "PRY" o "REP"; $idPedido;
     *         $rutaPdf, ruta relativa a public/; $idUsuario, el Contador.
     * Devuelve: id del comprobante.
     */
    public function crear(
        string $folio,
        string $tipo,
        int $idPedido,
        string $rutaPdf,
        int $idUsuario
    ): int {
        $consulta = $this->db->prepare(
            'INSERT INTO comprobante_cliente '
            . '(folio, id_proyecto, id_reparacion, ruta_pdf, id_usuario) VALUES (?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $folio,
            ($tipo === 'PRY') ? $idPedido : null,
            ($tipo === 'REP') ? $idPedido : null,
            $rutaPdf,
            $idUsuario,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Registra que el PDF se volvió a generar (mismo folio y archivo).
     *
     * Recibe: $idComprobante; $idUsuario, quien lo generó.
     * Devuelve: nada.
     */
    public function marcarRegenerado(int $idComprobante, int $idUsuario): void {
        $consulta = $this->db->prepare(
            'UPDATE comprobante_cliente SET generada_en = NOW(), id_usuario = ? '
            . 'WHERE id_comprobante = ?'
        );
        $consulta->execute([$idUsuario, $idComprobante]);
    }

}
