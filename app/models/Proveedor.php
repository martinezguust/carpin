<?php
/*
 * =====================================================
 * Carpintería Carpin – app/models/Proveedor.php
 * Acceso a la tabla proveedor: quienes surten el material
 * (HU-12A, RF-52). Baja lógica con opción a reactivar
 * (respuesta 11 de la Fase 4).
 * =====================================================
 */

class Proveedor extends Model {

    /**
     * Lista los proveedores con el número de comprobantes sin pagar.
     *
     * Recibe: $incluirBajas, true para mostrar también los dados de baja.
     * Devuelve: lista ordenada por nombre.
     */
    public function listar(bool $incluirBajas): array {
        $sql = 'SELECT p.*, (SELECT COUNT(*) FROM comprobante_proveedor c '
            . 'WHERE c.id_proveedor = p.id_proveedor AND c.pagado = 0) AS sin_pagar '
            . 'FROM proveedor p ';

        if (!$incluirBajas) {
            $sql .= 'WHERE p.activo = 1 ';
        }

        return $this->db->query($sql . 'ORDER BY p.nombre')->fetchAll();
    }

    /**
     * Busca un proveedor por id.
     *
     * Recibe: $idProveedor.
     * Devuelve: datos del proveedor, o null si no existe.
     */
    public function buscarPorId(int $idProveedor): ?array {
        $consulta = $this->db->prepare('SELECT * FROM proveedor WHERE id_proveedor = ?');
        $consulta->execute([$idProveedor]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Registra un proveedor.
     *
     * Recibe: $datos, arreglo con nombre, contacto, telefono, correo y
     *         productos (null en los opcionales vacíos).
     * Devuelve: id del proveedor creado.
     */
    public function crear(array $datos): int {
        $consulta = $this->db->prepare(
            'INSERT INTO proveedor (nombre, contacto, telefono, correo, productos) '
            . 'VALUES (?, ?, ?, ?, ?)'
        );
        $consulta->execute([
            $datos['nombre'],
            $datos['contacto'],
            $datos['telefono'],
            $datos['correo'],
            $datos['productos'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza los datos de un proveedor.
     *
     * Recibe: $idProveedor; $datos, igual que en crear().
     * Devuelve: nada.
     */
    public function actualizar(int $idProveedor, array $datos): void {
        $consulta = $this->db->prepare(
            'UPDATE proveedor SET nombre = ?, contacto = ?, telefono = ?, correo = ?, '
            . 'productos = ? WHERE id_proveedor = ?'
        );
        $consulta->execute([
            $datos['nombre'],
            $datos['contacto'],
            $datos['telefono'],
            $datos['correo'],
            $datos['productos'],
            $idProveedor,
        ]);
    }

    /**
     * Da de baja o reactiva un proveedor (RN-18: no se borra).
     *
     * Recibe: $idProveedor; $activo, true para reactivar.
     * Devuelve: nada.
     */
    public function cambiarEstado(int $idProveedor, bool $activo): void {
        $consulta = $this->db->prepare('UPDATE proveedor SET activo = ? WHERE id_proveedor = ?');
        $consulta->execute([$activo ? 1 : 0, $idProveedor]);
    }

}
