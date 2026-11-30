<?php
/*
 * =====================================================
 * Carpintería Carpin – app/services/ReporteService.php
 * Cálculos de los reportes que no son una consulta directa:
 * costo por proyecto (HU-11A, RF-57) con la mano de obra
 * repartida al entregar o, si no se ha entregado, la
 * estimada con RN-12 (respuesta 16 de la Fase 4).
 * Los importes se calculan en centavos (enteros).
 * =====================================================
 */

final class ReporteService {

    /* ===== Situaciones del filtro de costos ===== */
    public const SITUACIONES_COSTOS = [
        ''           => 'Todos',
        'ENTREGADOS' => 'Entregados',
        'EN_PROCESO' => 'En proceso',
    ];

    /**
     * Calcula el costo de cada proyecto y lo compara con su precio:
     * Costo total = materiales + mano de obra; Diferencia = precio − costo
     * total (respuesta 16).
     *
     * Recibe: $filtros, arreglo con situacion y busqueda.
     * Devuelve: arreglo con 'filas' (cada una con materiales, mano_obra,
     *           estimada, costo, precio y diferencia) y 'totales'.
     */
    public static function costosPorProyecto(array $filtros): array {
        $filas = [];
        $totales = [
            'materiales' => 0,
            'mano_obra'  => 0,
            'costo'      => 0,
            'precio'     => 0,
            'diferencia' => 0,
        ];

        foreach ((new Proyecto())->listarCostos($filtros) as $proyecto) {
            $entregado = (int) $proyecto['id_fase'] === Fase::ENTREGADO;
            $materiales = PagoService::aCentavos($proyecto['materiales']);

            // Entregado: lo repartido (RN-13); en proceso: la estimada (RN-12)
            $manoObra = $entregado
                ? PagoService::aCentavos($proyecto['mano_obra_repartida'] ?? 0)
                : NominaService::manoDeObra($proyecto);
            $precio = PagoService::aCentavos($proyecto['precio']);
            $costo = $materiales + $manoObra;

            $fila = [
                'materiales' => $materiales,
                'mano_obra'  => $manoObra,
                'costo'      => $costo,
                'precio'     => $precio,
                'diferencia' => $precio - $costo,
            ];

            foreach ($fila as $clave => $centavos) {
                $totales[$clave] += $centavos;
            }

            $filas[] = array_merge($proyecto, self::aPesos($fila), [
                'estimada' => !$entregado,
            ]);
        }

        return [
            'filas'   => $filas,
            'totales' => self::aPesos($totales),
        ];
    }

    /**
     * Convierte a pesos los importes de un arreglo en centavos.
     *
     * Recibe: $importes, arreglo [clave => centavos].
     * Devuelve: el mismo arreglo con los importes en pesos.
     */
    private static function aPesos(array $importes): array {
        return array_map(fn(int $centavos): float => $centavos / 100, $importes);
    }

}
