<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/PagoProyectoTrabajador.php
 * Acceso a la tabla pago_proyecto_trabajador: la parte de
 * la mano de obra que le toca a cada trabajador "por
 * proyecto" al entregar un mueble (RN-13). Se paga cuando
 * entra en una nómina (id_nomina).
 * =====================================================
 */

class PagoProyectoTrabajador extends Model {

    /**
     * Registra la parte de un trabajador en un proyecto entregado.
     *
     * Recibe: $idProyecto; $idTrabajador; $idRol; $porcentajeRol, texto
     *         con 2 decimales; $monto, texto con 2 decimales.
     * Devuelve: nada.
     */
    public function crear(
        int $idProyecto,
        int $idTrabajador,
        int $idRol,
        string $porcentajeRol,
        string $monto
    ): void {
        $consulta = $this->db->prepare(
            'INSERT INTO pago_proyecto_trabajador '
            . '(id_proyecto, id_trabajador, id_rol, porcentaje_rol, monto) '
            . 'VALUES (?, ?, ?, ?, ?)'
        );
        $consulta->execute([$idProyecto, $idTrabajador, $idRol, $porcentajeRol, $monto]);
    }

    /**
     * Indica si alguna parte del proyecto ya se pagó en una nómina.
     *
     * Recibe: $idProyecto.
     * Devuelve: datos de la nómina que la pagó, o null si nada se ha pagado.
     */
    public function nominaQuePago(int $idProyecto): ?array {
        $consulta = $this->db->prepare(
            'SELECT n.id_nomina, n.periodo_inicio, n.periodo_fin '
            . 'FROM pago_proyecto_trabajador ppt '
            . 'JOIN nomina n ON n.id_nomina = ppt.id_nomina '
            . 'WHERE ppt.id_proyecto = ? '
            . 'LIMIT 1'
        );
        $consulta->execute([$idProyecto]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Borra las partes de un proyecto que todavía no se pagan (al sacarlo
     * de "Entregado", respuesta 1 de la Fase 4).
     *
     * Recibe: $idProyecto.
     * Devuelve: nada.
     */
    public function borrarPendientes(int $idProyecto): void {
        $consulta = $this->db->prepare(
            'DELETE FROM pago_proyecto_trabajador WHERE id_proyecto = ? AND id_nomina IS NULL'
        );
        $consulta->execute([$idProyecto]);
    }

    /**
     * Suma por trabajador todas las partes aún no pagadas de los proyectos
     * entregados hasta la fecha fin del periodo: lo que no entró en una
     * nómina entra en la siguiente (cambio aprobado en la Fase 4).
     *
     * Recibe: $hasta, fecha fin del periodo "aaaa-mm-dd" (inclusive).
     * Devuelve: arreglo [id_trabajador => monto].
     */
    public function pendientesPorTrabajador(string $hasta): array {
        $consulta = $this->db->prepare(
            'SELECT id_trabajador, SUM(monto) AS monto '
            . 'FROM pago_proyecto_trabajador '
            . 'WHERE id_nomina IS NULL AND DATE(generado_en) <= ? '
            . 'GROUP BY id_trabajador'
        );
        $consulta->execute([$hasta]);

        $montos = [];

        foreach ($consulta->fetchAll() as $fila) {
            $montos[(int) $fila['id_trabajador']] = $fila['monto'];
        }

        return $montos;
    }

    /**
     * Liga a una nómina todas las partes pendientes de proyectos entregados
     * hasta la fecha fin del periodo (quedan pagadas).
     *
     * Recibe: $idNomina; $hasta, fecha fin del periodo "aaaa-mm-dd".
     * Devuelve: nada.
     */
    public function ligarANomina(int $idNomina, string $hasta): void {
        $consulta = $this->db->prepare(
            'UPDATE pago_proyecto_trabajador SET id_nomina = ? '
            . 'WHERE id_nomina IS NULL AND DATE(generado_en) <= ?'
        );
        $consulta->execute([$idNomina, $hasta]);
    }

    /**
     * Lista los proyectos pagados a un trabajador en una nómina (para su
     * recibo).
     *
     * Recibe: $idNomina; $idTrabajador.
     * Devuelve: lista con folio, mueble, porcentaje del rol y monto.
     */
    public function listarDeNomina(int $idNomina, int $idTrabajador): array {
        $consulta = $this->db->prepare(
            'SELECT ppt.*, p.folio, p.tipo_mueble, p.mano_obra '
            . 'FROM pago_proyecto_trabajador ppt '
            . 'JOIN proyecto p ON p.id_proyecto = ppt.id_proyecto '
            . 'WHERE ppt.id_nomina = ? AND ppt.id_trabajador = ? '
            . 'ORDER BY p.folio'
        );
        $consulta->execute([$idNomina, $idTrabajador]);

        return $consulta->fetchAll();
    }

}
