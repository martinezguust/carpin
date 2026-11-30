<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/Proyecto.php
 * Acceso a la tabla proyecto: muebles nuevos a pedido,
 * con su fase actual, avance y status de pago.
 * =====================================================
 */

class Proyecto extends Model {

    /* ===== Consulta base con cliente y fase ===== */
    private const SELECT_COMPLETO = 'SELECT p.*, f.nombre AS fase_nombre, f.orden AS fase_orden, '
        . 'c.nombre_completo AS cliente_nombre, c.telefono AS cliente_telefono, '
        . 'c.correo AS cliente_correo, c.direccion AS cliente_direccion, '
        . 'c.id_usuario AS cliente_id_usuario, '
        . '(SELECT COALESCE(SUM(pc.monto), 0) FROM pago_cliente pc '
        . 'WHERE pc.id_proyecto = p.id_proyecto) AS pagado '
        . 'FROM proyecto p '
        . 'JOIN fase f ON f.id_fase = p.id_fase '
        . 'JOIN cliente c ON c.id_cliente = p.id_cliente ';

    /**
     * Separa la ficha de color guardada como "Producto: Barniz | Notas: …"
     * en sus dos partes (SRS 5.4).
     *
     * Recibe: $fichaColor, texto de proyecto.ficha_color o null.
     * Devuelve: arreglo con 'producto' y 'notas' ("" si no vienen).
     */
    public static function separarFichaColor(?string $fichaColor): array {
        $partes = [
            'producto' => '',
            'notas'    => '',
        ];

        foreach (explode(' | ', (string) $fichaColor) as $parte) {
            if (str_starts_with($parte, 'Producto: ')) {
                $partes['producto'] = substr($parte, strlen('Producto: '));
            } elseif (str_starts_with($parte, 'Notas: ')) {
                $partes['notas'] = substr($parte, strlen('Notas: '));
            }
        }

        return $partes;
    }

    /**
     * Registra un proyecto nuevo en la fase "Cotizado".
     *
     * Recibe: $datos, arreglo con las columnas del proyecto (folio,
     *         id_cliente, id_solicitud, id_presupuesto (opcional),
     *         tipo_mueble, …, precio,
     *         status_pago, id_usuario_registro).
     * Devuelve: id del proyecto creado.
     */
    public function crear(array $datos): int {
        $consulta = $this->db->prepare(
            'INSERT INTO proyecto (folio, id_cliente, id_solicitud, id_presupuesto, tipo_mueble, '
            . 'descripcion, alto_cm, ancho_cm, fondo_cm, madera, acabado, color, granulado_lija, '
            . 'ficha_color, fecha_registro, fecha_entrega, fecha_limite_pago, precio, '
            . 'id_fase, porcentaje_avance, status_pago, id_usuario_registro) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $datos['folio'],
            $datos['id_cliente'],
            $datos['id_solicitud'],
            $datos['id_presupuesto'] ?? null,
            $datos['tipo_mueble'],
            $datos['descripcion'],
            $datos['alto_cm'],
            $datos['ancho_cm'],
            $datos['fondo_cm'],
            $datos['madera'],
            $datos['acabado'],
            $datos['color'],
            $datos['granulado_lija'],
            $datos['ficha_color'],
            $datos['fecha_registro'],
            $datos['fecha_entrega'],
            $datos['fecha_limite_pago'],
            $datos['precio'],
            $datos['id_fase'],
            $datos['porcentaje_avance'],
            $datos['status_pago'],
            $datos['id_usuario_registro'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Busca un proyecto activo por id, con cliente, fase y total pagado.
     *
     * Recibe: $idProyecto, id del proyecto.
     * Devuelve: datos del proyecto, o null si no existe o está dado de baja.
     */
    public function buscarPorId(int $idProyecto): ?array {
        $consulta = $this->db->prepare(
            self::SELECT_COMPLETO . 'WHERE p.id_proyecto = ? AND p.activo = 1'
        );
        $consulta->execute([$idProyecto]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Lista los proyectos activos con filtros (RF-23).
     *
     * Recibe: $filtros, arreglo con las llaves opcionales id_fase,
     *         id_cliente, status_pago, desde y hasta (fecha de entrega).
     * Devuelve: lista de proyectos ordenados por fecha de entrega.
     */
    public function listar(array $filtros): array {
        $sql = self::SELECT_COMPLETO . 'WHERE p.activo = 1';
        $valores = [];

        if (!empty($filtros['id_fase'])) {
            $sql .= ' AND p.id_fase = ?';
            $valores[] = $filtros['id_fase'];
        }

        if (!empty($filtros['id_cliente'])) {
            $sql .= ' AND p.id_cliente = ?';
            $valores[] = $filtros['id_cliente'];
        }

        if (!empty($filtros['status_pago'])) {
            $sql .= ' AND p.status_pago = ?';
            $valores[] = $filtros['status_pago'];
        }

        if (!empty($filtros['desde'])) {
            $sql .= ' AND p.fecha_entrega >= ?';
            $valores[] = $filtros['desde'];
        }

        if (!empty($filtros['hasta'])) {
            $sql .= ' AND p.fecha_entrega <= ?';
            $valores[] = $filtros['hasta'];
        }

        $sql .= ' ORDER BY p.fecha_entrega, p.folio';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    /**
     * Lista los proyectos que aún no se entregan, para el tablero.
     *
     * Recibe: nada.
     * Devuelve: lista de proyectos ordenados por fecha de entrega.
     */
    public function listarEnProduccion(): array {
        $consulta = $this->db->prepare(
            self::SELECT_COMPLETO
            . 'WHERE p.activo = 1 AND p.id_fase <> ? '
            . 'ORDER BY p.fecha_entrega, p.folio'
        );
        $consulta->execute([Fase::ENTREGADO]);

        return $consulta->fetchAll();
    }

    /**
     * Lista los proyectos activos de un cliente (portal del cliente).
     *
     * Recibe: $idCliente, id del cliente.
     * Devuelve: lista de proyectos, los más recientes primero.
     */
    public function listarPorCliente(int $idCliente): array {
        $consulta = $this->db->prepare(
            self::SELECT_COMPLETO
            . 'WHERE p.activo = 1 AND p.id_cliente = ? '
            . 'ORDER BY p.fecha_registro DESC, p.folio DESC'
        );
        $consulta->execute([$idCliente]);

        return $consulta->fetchAll();
    }

    /**
     * Cuenta los proyectos activos que todavía no se entregan.
     *
     * Recibe: nada.
     * Devuelve: número de proyectos activos.
     */
    public function contarActivos(): int {
        $consulta = $this->db->prepare(
            'SELECT COUNT(*) FROM proyecto WHERE activo = 1 AND id_fase <> ?'
        );
        $consulta->execute([Fase::ENTREGADO]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Cuenta los proyectos sin entregar con fecha de entrega en un rango.
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd" (inclusive).
     * Devuelve: número de proyectos.
     */
    public function contarEntregasEntre(string $desde, string $hasta): int {
        $consulta = $this->db->prepare(
            'SELECT COUNT(*) FROM proyecto '
            . 'WHERE activo = 1 AND id_fase <> ? AND fecha_entrega BETWEEN ? AND ?'
        );
        $consulta->execute([Fase::ENTREGADO, $desde, $hasta]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Lista los proyectos que todavía no se entregan con el nombre del
     * cliente (destino de salidas de material).
     *
     * Recibe: $idTrabajadorPintor, si se indica, solo los proyectos donde
     *         ese pintor tiene actividad de Pintura (respuesta 5); o null.
     * Devuelve: lista con id_proyecto, folio, tipo_mueble y cliente_nombre.
     */
    public function listarAbiertos(?int $idTrabajadorPintor = null): array {
        $sql = 'SELECT p.id_proyecto, p.folio, p.tipo_mueble, c.nombre_completo AS cliente_nombre '
            . 'FROM proyecto p JOIN cliente c ON c.id_cliente = p.id_cliente '
            . 'WHERE p.activo = 1 AND p.id_fase <> ?';
        $valores = [Fase::ENTREGADO];

        if ($idTrabajadorPintor !== null) {
            $sql .= ' AND EXISTS (SELECT 1 FROM actividad a WHERE a.id_proyecto = p.id_proyecto '
                . "AND a.id_trabajador = ? AND a.tipo = 'PINTURA')";
            $valores[] = $idTrabajadorPintor;
        }

        $sql .= ' ORDER BY p.folio';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    /**
     * Bloquea la fila del proyecto dentro de una transacción para registrar
     * un pago sin que otro pago se cruce.
     *
     * Recibe: $idProyecto.
     * Devuelve: precio y total pagado, o null si no existe.
     */
    public function bloquearParaPago(int $idProyecto): ?array {
        $consulta = $this->db->prepare(
            'SELECT precio AS importe, (SELECT COALESCE(SUM(monto), 0) FROM pago_cliente '
            . 'WHERE id_proyecto = ?) AS pagado '
            . 'FROM proyecto WHERE id_proyecto = ? AND activo = 1 FOR UPDATE'
        );
        $consulta->execute([$idProyecto, $idProyecto]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Guarda el status de pago (RN-15).
     *
     * Recibe: $idProyecto; $status, PENDIENTE/CON_ANTICIPO/PAGADO.
     * Devuelve: nada.
     */
    public function actualizarStatusPago(int $idProyecto, string $status): void {
        $consulta = $this->db->prepare(
            'UPDATE proyecto SET status_pago = ? WHERE id_proyecto = ?'
        );
        $consulta->execute([$status, $idProyecto]);
    }

    /**
     * Cambia la fase, el avance y la fecha de entrega real de un proyecto.
     *
     * Recibe: $idProyecto; $idFase, nueva fase; $porcentaje, nuevo avance;
     *         $entregadoEn, fecha y hora de entrega o null.
     * Devuelve: nada.
     */
    public function actualizarFase(
        int $idProyecto,
        int $idFase,
        string $porcentaje,
        ?string $entregadoEn
    ): void {
        $consulta = $this->db->prepare(
            'UPDATE proyecto SET id_fase = ?, porcentaje_avance = ?, entregado_en = ? '
            . 'WHERE id_proyecto = ?'
        );
        $consulta->execute([$idFase, $porcentaje, $entregadoEn, $idProyecto]);
    }

    /**
     * Lista los proyectos activos con lo que costaron (RF-57): materiales
     * de sus salidas de inventario, mano de obra repartida al entregar y
     * la del presupuesto, si tiene.
     *
     * Recibe: $filtros, arreglo con situacion ("", "ENTREGADOS" o
     *         "EN_PROCESO") y busqueda (folio o cliente, o "").
     * Devuelve: lista de proyectos con materiales, mano_obra_repartida y
     *           mano_obra_presupuesto.
     */
    public function listarCostos(array $filtros): array {
        $sql = 'SELECT p.id_proyecto, p.folio, p.tipo_mueble, p.precio, p.id_fase, '
            . 'p.id_presupuesto, p.entregado_en, f.nombre AS fase_nombre, '
            . 'c.nombre_completo AS cliente_nombre, '
            . '(SELECT ROUND(COALESCE(SUM(m.cantidad * m.costo_unitario), 0), 2) '
            . 'FROM movimiento_inventario m WHERE m.id_proyecto = p.id_proyecto '
            . "AND m.tipo = 'SALIDA') AS materiales, "
            . '(SELECT SUM(ppt.monto) FROM pago_proyecto_trabajador ppt '
            . 'WHERE ppt.id_proyecto = p.id_proyecto) AS mano_obra_repartida '
            . 'FROM proyecto p '
            . 'JOIN fase f ON f.id_fase = p.id_fase '
            . 'JOIN cliente c ON c.id_cliente = p.id_cliente '
            . 'WHERE p.activo = 1';
        $valores = [];

        if (($filtros['situacion'] ?? '') === 'ENTREGADOS') {
            $sql .= ' AND p.id_fase = ?';
            $valores[] = Fase::ENTREGADO;
        } elseif (($filtros['situacion'] ?? '') === 'EN_PROCESO') {
            $sql .= ' AND p.id_fase <> ?';
            $valores[] = Fase::ENTREGADO;
        }

        if (($filtros['busqueda'] ?? '') !== '') {
            $sql .= ' AND (p.folio LIKE ? OR c.nombre_completo LIKE ?)';
            $patron = '%' . $filtros['busqueda'] . '%';
            array_push($valores, $patron, $patron);
        }

        $consulta = $this->db->prepare($sql . ' ORDER BY p.folio DESC');
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    /**
     * Guarda la mano de obra con la que se repartió el pago por proyecto
     * al entregar (RN-12, respuesta 2 de la Fase 4).
     *
     * Recibe: $idProyecto; $manoObra, texto con 2 decimales o null.
     * Devuelve: nada.
     */
    public function actualizarManoObra(int $idProyecto, ?string $manoObra): void {
        $consulta = $this->db->prepare('UPDATE proyecto SET mano_obra = ? WHERE id_proyecto = ?');
        $consulta->execute([$manoObra, $idProyecto]);
    }

}
