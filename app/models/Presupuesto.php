<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/Presupuesto.php
 * Acceso a las tablas presupuesto y presupuesto_detalle:
 * presupuestos calculados con RN-14 y sus materiales
 * (HU-14A, RF-56, CU-13). No se editan ni se borran
 * (respuesta 12 de la Fase 4).
 * =====================================================
 */

class Presupuesto extends Model {

    /* ===== Consulta base con cliente y proyecto ligado ===== */
    private const SELECT_COMPLETO = 'SELECT pr.*, '
        . 'COALESCE(c.nombre_completo, pr.nombre_cliente) AS cliente_nombre, '
        . 'COALESCE(t.nombre_completo, u.username) AS registro_nombre, '
        . 'py.id_proyecto, py.folio AS folio_proyecto '
        . 'FROM presupuesto pr '
        . 'LEFT JOIN cliente c ON c.id_cliente = pr.id_cliente '
        . 'JOIN usuario u ON u.id_usuario = pr.id_usuario '
        . 'LEFT JOIN trabajador t ON t.id_usuario = u.id_usuario '
        . 'LEFT JOIN proyecto py ON py.id_presupuesto = pr.id_presupuesto ';

    /**
     * Registra un presupuesto con sus importes ya calculados.
     *
     * Recibe: $datos, arreglo con folio, id_solicitud, id_cliente,
     *         nombre_cliente, descripcion, costo_materiales,
     *         pct_mano_obra, mano_obra, pct_ganancia, ganancia, total e
     *         id_usuario.
     * Devuelve: id del presupuesto creado.
     */
    public function crear(array $datos): int {
        $consulta = $this->db->prepare(
            'INSERT INTO presupuesto (folio, id_solicitud, id_cliente, nombre_cliente, '
            . 'descripcion, costo_materiales, pct_mano_obra, mano_obra, pct_ganancia, '
            . 'ganancia, total, id_usuario) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $datos['folio'],
            $datos['id_solicitud'],
            $datos['id_cliente'],
            $datos['nombre_cliente'],
            $datos['descripcion'],
            $datos['costo_materiales'],
            $datos['pct_mano_obra'],
            $datos['mano_obra'],
            $datos['pct_ganancia'],
            $datos['ganancia'],
            $datos['total'],
            $datos['id_usuario'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Registra un renglón de material del presupuesto.
     *
     * Recibe: $idPresupuesto; $renglon, arreglo con id_material,
     *         cantidad, costo_unitario y subtotal (textos con 2 decimales).
     * Devuelve: nada.
     */
    public function crearDetalle(int $idPresupuesto, array $renglon): void {
        $consulta = $this->db->prepare(
            'INSERT INTO presupuesto_detalle '
            . '(id_presupuesto, id_material, cantidad, costo_unitario, subtotal) '
            . 'VALUES (?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $idPresupuesto,
            $renglon['id_material'],
            $renglon['cantidad'],
            $renglon['costo_unitario'],
            $renglon['subtotal'],
        ]);
    }

    /**
     * Busca un presupuesto por id, con su cliente y el proyecto en que
     * se convirtió (si ya se convirtió).
     *
     * Recibe: $idPresupuesto.
     * Devuelve: datos del presupuesto, o null si no existe.
     */
    public function buscarPorId(int $idPresupuesto): ?array {
        $consulta = $this->db->prepare(self::SELECT_COMPLETO . 'WHERE pr.id_presupuesto = ?');
        $consulta->execute([$idPresupuesto]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Lista los presupuestos, del más reciente al más antiguo, con
     * búsqueda opcional por folio, cliente o descripción.
     *
     * Recibe: $busqueda, texto o "".
     * Devuelve: lista de presupuestos.
     */
    public function listar(string $busqueda): array {
        $sql = self::SELECT_COMPLETO;
        $valores = [];

        if ($busqueda !== '') {
            $sql .= 'WHERE pr.folio LIKE ? '
                . 'OR COALESCE(c.nombre_completo, pr.nombre_cliente) LIKE ? '
                . 'OR pr.descripcion LIKE ? ';
            $patron = '%' . $busqueda . '%';
            $valores = [$patron, $patron, $patron];
        }

        $consulta = $this->db->prepare($sql . 'ORDER BY pr.id_presupuesto DESC');
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    /**
     * Lista los materiales de un presupuesto.
     *
     * Recibe: $idPresupuesto.
     * Devuelve: renglones con nombre y unidad del material.
     */
    public function listarDetalle(int $idPresupuesto): array {
        $consulta = $this->db->prepare(
            'SELECT d.*, m.nombre AS material_nombre, m.unidad '
            . 'FROM presupuesto_detalle d '
            . 'JOIN material m ON m.id_material = d.id_material '
            . 'WHERE d.id_presupuesto = ? '
            . 'ORDER BY d.id_detalle'
        );
        $consulta->execute([$idPresupuesto]);

        return $consulta->fetchAll();
    }

}
