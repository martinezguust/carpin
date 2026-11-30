<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/Nomina.php
 * Acceso a las tablas nomina y nomina_detalle: nóminas
 * pagadas por periodo y lo que recibió cada trabajador
 * (HU-13, RF-45, RF-46).
 * =====================================================
 */

class Nomina extends Model {

    /**
     * Devuelve los trabajadores que pueden entrar a la nómina de un
     * periodo, con sus horas y días de asistencia: los activos (menos el
     * Administrador) y los dados de baja que tengan asistencia en el
     * periodo (respuesta 5 de la Fase 4).
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd" (inclusive).
     * Devuelve: lista con datos del trabajador, rol, dias y horas.
     */
    public function trabajadoresDelPeriodo(string $desde, string $hasta): array {
        $consulta = $this->db->prepare(
            'SELECT t.id_trabajador, t.nombre_completo, t.forma_pago, t.tarifa_hora, '
            . 't.salario_dia, t.activo, r.nombre AS rol, '
            . 'COUNT(a.id_asistencia) AS dias, COALESCE(SUM(a.horas), 0) AS horas '
            . 'FROM trabajador t '
            . 'JOIN usuario u ON u.id_usuario = t.id_usuario '
            . 'JOIN rol r ON r.id_rol = u.id_rol '
            . 'LEFT JOIN asistencia a ON a.id_trabajador = t.id_trabajador '
            . 'AND a.fecha BETWEEN ? AND ? '
            . 'WHERE r.nombre <> ? '
            . 'GROUP BY t.id_trabajador, t.nombre_completo, t.forma_pago, t.tarifa_hora, '
            . 't.salario_dia, t.activo, r.nombre '
            . 'ORDER BY t.nombre_completo'
        );
        $consulta->execute([$desde, $hasta, Auth::ADMINISTRADOR]);

        return $consulta->fetchAll();
    }

    /**
     * Busca una nómina registrada cuyo periodo se cruce con otro
     * (respuesta 4: no se pagan dos veces las mismas fechas).
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd".
     * Devuelve: datos de la nómina encontrada, o null si no hay cruce.
     */
    public function buscarTraslape(string $desde, string $hasta): ?array {
        $consulta = $this->db->prepare(
            'SELECT * FROM nomina WHERE periodo_inicio <= ? AND periodo_fin >= ? '
            . 'ORDER BY periodo_inicio LIMIT 1'
        );
        $consulta->execute([$hasta, $desde]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Registra una nómina ya pagada (respuesta 3: un solo paso).
     *
     * Recibe: $desde y $hasta; $total, texto con 2 decimales; $metodo;
     *         $pagadaEn, "aaaa-mm-dd hh:mm:ss"; $idUsuario, el Contador.
     * Devuelve: id de la nómina creada.
     */
    public function crear(
        string $desde,
        string $hasta,
        string $total,
        string $metodo,
        string $pagadaEn,
        int $idUsuario
    ): int {
        $consulta = $this->db->prepare(
            'INSERT INTO nomina '
            . '(periodo_inicio, periodo_fin, total, estado, metodo, pagada_en, id_usuario) '
            . "VALUES (?, ?, ?, 'PAGADA', ?, ?, ?)"
        );
        $consulta->execute([$desde, $hasta, $total, $metodo, $pagadaEn, $idUsuario]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Registra lo que recibe un trabajador en una nómina.
     *
     * Recibe: $idNomina; $fila, arreglo con id_trabajador, forma_pago,
     *         horas, dias, monto_tiempo, monto_proyectos y total.
     * Devuelve: nada.
     */
    public function crearDetalle(int $idNomina, array $fila): void {
        $consulta = $this->db->prepare(
            'INSERT INTO nomina_detalle (id_nomina, id_trabajador, forma_pago, horas, dias, '
            . 'monto_tiempo, monto_proyectos, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $idNomina,
            $fila['id_trabajador'],
            $fila['forma_pago'],
            $fila['horas'],
            $fila['dias'],
            $fila['monto_tiempo'],
            $fila['monto_proyectos'],
            $fila['total'],
        ]);
    }

    /**
     * Lista las nóminas registradas, de la más reciente a la más antigua.
     *
     * Recibe: nada.
     * Devuelve: lista con periodo, total, método, fecha de pago y
     *           número de trabajadores.
     */
    public function listar(): array {
        return $this->db->query(
            'SELECT n.*, (SELECT COUNT(*) FROM nomina_detalle d '
            . 'WHERE d.id_nomina = n.id_nomina) AS trabajadores '
            . 'FROM nomina n '
            . 'ORDER BY n.periodo_inicio DESC'
        )->fetchAll();
    }

    /**
     * Busca una nómina por id, con el nombre de quien la registró.
     *
     * Recibe: $idNomina.
     * Devuelve: datos de la nómina, o null si no existe.
     */
    public function buscarPorId(int $idNomina): ?array {
        $consulta = $this->db->prepare(
            'SELECT n.*, COALESCE(t.nombre_completo, u.username) AS registro_nombre '
            . 'FROM nomina n '
            . 'JOIN usuario u ON u.id_usuario = n.id_usuario '
            . 'LEFT JOIN trabajador t ON t.id_usuario = u.id_usuario '
            . 'WHERE n.id_nomina = ?'
        );
        $consulta->execute([$idNomina]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Busca la nómina registrada con exactamente ese periodo (reporte PDF
     * "Nómina del periodo").
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd".
     * Devuelve: datos de la nómina, o null si no hay.
     */
    public function buscarPorPeriodo(string $desde, string $hasta): ?array {
        $consulta = $this->db->prepare(
            'SELECT id_nomina FROM nomina WHERE periodo_inicio = ? AND periodo_fin = ?'
        );
        $consulta->execute([$desde, $hasta]);

        $idNomina = $consulta->fetchColumn();

        return ($idNomina === false) ? null : $this->buscarPorId((int) $idNomina);
    }

    /**
     * Lista lo que recibió cada trabajador en una nómina.
     *
     * Recibe: $idNomina.
     * Devuelve: lista con datos del trabajador y su rol.
     */
    public function listarDetalle(int $idNomina): array {
        $consulta = $this->db->prepare(
            'SELECT d.*, t.nombre_completo, r.nombre AS rol '
            . 'FROM nomina_detalle d '
            . 'JOIN trabajador t ON t.id_trabajador = d.id_trabajador '
            . 'JOIN usuario u ON u.id_usuario = t.id_usuario '
            . 'JOIN rol r ON r.id_rol = u.id_rol '
            . 'WHERE d.id_nomina = ? '
            . 'ORDER BY t.nombre_completo'
        );
        $consulta->execute([$idNomina]);

        return $consulta->fetchAll();
    }

    /**
     * Busca la fila de un trabajador en una nómina (para su recibo).
     *
     * Recibe: $idNomina; $idTrabajador.
     * Devuelve: datos de la fila con nombre y rol, o null si no está.
     */
    public function buscarDetalle(int $idNomina, int $idTrabajador): ?array {
        foreach ($this->listarDetalle($idNomina) as $fila) {
            if ((int) $fila['id_trabajador'] === $idTrabajador) {
                return $fila;
            }
        }

        return null;
    }

    /**
     * Cuenta los proyectos entregados dentro de un periodo (indicador
     * "Proyectos entregados" del mockup 5).
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd".
     * Devuelve: número de proyectos.
     */
    public function contarEntregados(string $desde, string $hasta): int {
        $consulta = $this->db->prepare(
            'SELECT COUNT(*) FROM proyecto '
            . 'WHERE activo = 1 AND DATE(entregado_en) BETWEEN ? AND ?'
        );
        $consulta->execute([$desde, $hasta]);

        return (int) $consulta->fetchColumn();
    }

}
