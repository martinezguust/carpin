<?php
/*
 * =====================================================
 * Carpintería Carpin – app/services/PresupuestoService.php
 * Cálculo y registro de presupuestos (HU-14A, RF-56, CU-13)
 * con la fórmula RN-14:
 *   M = Σ (cantidad × costo unitario de materiales)
 *   MO = M × %MO
 *   Ganancia = (M + MO) × %G
 *   Total = M + MO + Ganancia
 * Los importes se calculan en centavos (enteros).
 * =====================================================
 */

final class PresupuestoService {

    /**
     * Calcula los importes de un presupuesto (RN-14).
     *
     * Recibe: $renglones, lista con cantidad y costo_unitario;
     *         $pctManoObra y $pctGanancia, porcentajes configurados.
     * Devuelve: arreglo con 'renglones' (cada uno con su subtotal) y los
     *           textos con 2 decimales costo_materiales, mano_obra,
     *           ganancia y total.
     */
    public static function calcular(
        array $renglones,
        mixed $pctManoObra,
        mixed $pctGanancia
    ): array {
        $materiales = 0;

        foreach ($renglones as $indice => $renglon) {
            $cantidad = PagoService::aCentavos($renglon['cantidad']);
            $costo = PagoService::aCentavos($renglon['costo_unitario']);
            $subtotal = (int) round($cantidad * $costo / 100);

            $renglones[$indice]['subtotal'] = self::texto($subtotal);
            $materiales += $subtotal;
        }

        $manoObra = (int) round($materiales * (float) $pctManoObra / 100);
        $ganancia = (int) round(($materiales + $manoObra) * (float) $pctGanancia / 100);

        return [
            'renglones'        => $renglones,
            'costo_materiales' => self::texto($materiales),
            'mano_obra'        => self::texto($manoObra),
            'ganancia'         => self::texto($ganancia),
            'total'            => self::texto($materiales + $manoObra + $ganancia),
        ];
    }

    /**
     * Registra un presupuesto con folio PRE-AAAA-NNNN y sus materiales,
     * con los porcentajes configurados en ese momento (RF-55). Todo va en
     * una transacción.
     *
     * Recibe: $datos, arreglo con id_solicitud, id_cliente, nombre_cliente
     *         y descripcion; $renglones, lista con id_material, cantidad y
     *         costo_unitario; $idUsuario, quien lo registra.
     * Devuelve: id del presupuesto creado.
     */
    public static function crear(array $datos, array $renglones, int $idUsuario): int {
        $negocio = (new Configuracion())->obtener();
        $calculo = self::calcular(
            $renglones,
            $negocio['pct_mano_obra'],
            $negocio['pct_ganancia']
        );
        $modelo = new Presupuesto();
        $db = Database::get();

        try {
            $db->beginTransaction();

            $idPresupuesto = $modelo->crear([
                'folio'            => FolioService::siguiente('PRE'),
                'id_solicitud'     => $datos['id_solicitud'],
                'id_cliente'       => $datos['id_cliente'],
                'nombre_cliente'   => $datos['nombre_cliente'],
                'descripcion'      => $datos['descripcion'],
                'costo_materiales' => $calculo['costo_materiales'],
                'pct_mano_obra'    => (string) $negocio['pct_mano_obra'],
                'mano_obra'        => $calculo['mano_obra'],
                'pct_ganancia'     => (string) $negocio['pct_ganancia'],
                'ganancia'         => $calculo['ganancia'],
                'total'            => $calculo['total'],
                'id_usuario'       => $idUsuario,
            ]);

            foreach ($calculo['renglones'] as $renglon) {
                $modelo->crearDetalle($idPresupuesto, $renglon);
            }

            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $error;
        }

        return $idPresupuesto;
    }

    /**
     * Convierte centavos a texto con 2 decimales para la base.
     *
     * Recibe: $centavos.
     * Devuelve: texto como "1820.00".
     */
    private static function texto(int $centavos): string {
        return number_format($centavos / 100, 2, '.', '');
    }

}
