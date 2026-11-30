<?php
/*
 * =====================================================
 * Carpintería Carpin – app/services/NominaService.php
 * Reglas de la nómina (HU-13, RF-45, RF-46, CU-10):
 *   - pago por hora (RN-10) y por día (RN-11);
 *   - mano de obra de un proyecto (RN-12) y su reparto
 *     por rol al entregarlo (RN-13, SRS 5.4);
 *   - cálculo y registro de la nómina de un periodo.
 * Todos los importes se calculan en centavos (enteros).
 * =====================================================
 */

final class NominaService {

    /**
     * Calcula la mano de obra de un proyecto (RN-12): la de su
     * presupuesto, o precio × % de mano de obra configurado.
     *
     * Recibe: $proyecto, datos con precio e id_presupuesto.
     * Devuelve: mano de obra en centavos.
     */
    public static function manoDeObra(array $proyecto): int {
        if ($proyecto['id_presupuesto'] !== null) {
            $presupuesto = (new Presupuesto())->buscarPorId((int) $proyecto['id_presupuesto']);

            if ($presupuesto !== null) {
                return PagoService::aCentavos($presupuesto['mano_obra']);
            }
        }

        $negocio = (new Configuracion())->obtener();
        $precioCentavos = PagoService::aCentavos($proyecto['precio']);

        return (int) round($precioCentavos * (float) $negocio['pct_mano_obra'] / 100);
    }

    /**
     * Reparte la mano de obra de un proyecto recién entregado (RN-13):
     * a cada rol le toca MO × % del rol, dividido en partes iguales entre
     * sus trabajadores "por proyecto" con actividad en el proyecto. Si
     * nadie de ese rol cobra por proyecto, ese % no se paga (SRS 5.4).
     * El centavo que sobre al dividir se le suma al primero.
     * Se llama dentro de la transacción del cambio de fase.
     *
     * Recibe: $proyecto, datos del proyecto (antes del cambio).
     * Devuelve: nada.
     */
    public static function generarPagosProyecto(array $proyecto): void {
        $idProyecto = (int) $proyecto['id_proyecto'];
        $manoObra = self::manoDeObra($proyecto);

        // La mano de obra queda guardada (respuesta 2 de la Fase 4)
        $textoManoObra = number_format($manoObra / 100, 2, '.', '');
        (new Proyecto())->actualizarManoObra($idProyecto, $textoManoObra);

        $tipoPorRol = array_flip(Actividad::ROL_POR_TIPO);
        $actividades = new Actividad();
        $pagos = new PagoProyectoTrabajador();

        foreach ((new PorcentajeRol())->listar() as $fila) {
            $tipo = $tipoPorRol[$fila['rol']] ?? null;

            if ($tipo === null) {
                continue;
            }

            $trabajadores = $actividades->trabajadoresPorProyecto($idProyecto, $tipo);
            $montoRol = (int) round($manoObra * (float) $fila['porcentaje'] / 100);

            if ($trabajadores === [] || $montoRol <= 0) {
                continue;
            }

            $parte = intdiv($montoRol, count($trabajadores));
            $sobrante = $montoRol - $parte * count($trabajadores);

            foreach ($trabajadores as $posicion => $idTrabajador) {
                $monto = $parte + (($posicion === 0) ? $sobrante : 0);

                $pagos->crear(
                    $idProyecto,
                    $idTrabajador,
                    (int) $fila['id_rol'],
                    (string) $fila['porcentaje'],
                    number_format($monto / 100, 2, '.', '')
                );
            }
        }
    }

    /**
     * Revisa si un proyecto puede salir de "Entregado": no, si su pago
     * por proyecto ya se pagó en una nómina (respuesta 1 de la Fase 4).
     *
     * Recibe: $idProyecto.
     * Devuelve: nada. Lanza DomainException si no se puede.
     */
    public static function validarSalidaDeEntregado(int $idProyecto): void {
        $nomina = (new PagoProyectoTrabajador())->nominaQuePago($idProyecto);

        if ($nomina !== null) {
            throw new DomainException(
                'No se puede sacar de "Entregado": su pago por proyecto ya se pagó en la '
                . 'nómina del ' . fecha($nomina['periodo_inicio']) . ' al '
                . fecha($nomina['periodo_fin']) . '.'
            );
        }
    }

    /**
     * Quita el reparto de un proyecto que sale de "Entregado"; se vuelve a
     * generar si se entrega otra vez (respuesta 1 de la Fase 4).
     *
     * Recibe: $idProyecto.
     * Devuelve: nada.
     */
    public static function quitarPagosProyecto(int $idProyecto): void {
        (new PagoProyectoTrabajador())->borrarPendientes($idProyecto);
        (new Proyecto())->actualizarManoObra($idProyecto, null);
    }

    /**
     * Calcula la nómina de un periodo (CU-10): por hora, por día y por
     * proyecto (RN-10 a RN-13). Por proyecto entran todos los pagos
     * pendientes de proyectos entregados hasta la fecha fin, para que nada
     * quede fuera (cambio aprobado en la Fase 4). Los trabajadores sin
     * tarifa o salario se señalan y se excluyen (CU-10, A1).
     *
     * Recibe: $desde y $hasta, fechas "aaaa-mm-dd" (inclusive).
     * Devuelve: arreglo con 'filas' (una por trabajador), 'sinConfigurar',
     *           'total', 'horas' y 'proyectos' (entregados en el periodo).
     */
    public static function calcular(string $desde, string $hasta): array {
        $nominas = new Nomina();
        $pendientes = (new PagoProyectoTrabajador())->pendientesPorTrabajador($hasta);

        $filas = [];
        $sinConfigurar = [];
        $totalCentavos = 0;
        $horasCentesimas = 0;

        foreach ($nominas->trabajadoresDelPeriodo($desde, $hasta) as $trabajador) {
            $idTrabajador = (int) $trabajador['id_trabajador'];
            $proyectos = PagoService::aCentavos($pendientes[$idTrabajador] ?? 0);
            $dias = (int) $trabajador['dias'];
            $horas = PagoService::aCentavos($trabajador['horas']);
            $tieneAlgo = $proyectos > 0 || $dias > 0;

            // Los dados de baja solo entran si tienen algo en el periodo
            if ((int) $trabajador['activo'] !== 1 && !$tieneAlgo) {
                continue;
            }

            if (!Trabajador::estaConfigurado($trabajador)) {
                $sinConfigurar[] = $trabajador;
                continue;
            }

            $tiempo = 0;

            if ($trabajador['forma_pago'] === 'HORA') {
                // RN-10: horas (en centésimas) × tarifa (en centavos)
                $tarifa = PagoService::aCentavos($trabajador['tarifa_hora']);
                $tiempo = (int) round($horas * $tarifa / 100);
            } elseif ($trabajador['forma_pago'] === 'DIA') {
                // RN-11: días con asistencia × salario diario
                $tiempo = $dias * PagoService::aCentavos($trabajador['salario_dia']);
            }

            $filas[] = [
                'id_trabajador'   => $idTrabajador,
                'nombre_completo' => $trabajador['nombre_completo'],
                'rol'             => $trabajador['rol'],
                'forma_pago'      => $trabajador['forma_pago'],
                'horas'           => number_format($horas / 100, 2, '.', ''),
                'dias'            => $dias,
                'monto_tiempo'    => number_format($tiempo / 100, 2, '.', ''),
                'monto_proyectos' => number_format($proyectos / 100, 2, '.', ''),
                'total'           => number_format(($tiempo + $proyectos) / 100, 2, '.', ''),
            ];

            $totalCentavos += $tiempo + $proyectos;
            $horasCentesimas += $horas;
        }

        return [
            'filas'         => $filas,
            'sinConfigurar' => $sinConfigurar,
            'total'         => $totalCentavos / 100,
            'horas'         => $horasCentesimas / 100,
            'proyectos'     => $nominas->contarEntregados($desde, $hasta),
        ];
    }

    /**
     * Registra la nómina de un periodo como pagada (CU-10, pasos 3 y 4;
     * respuesta 3): guarda lo que recibe cada trabajador con algo por
     * pagar y liga los pagos por proyecto pendientes hasta la fecha fin.
     * No se permite si
     * el periodo se cruza con otra nómina (respuesta 4).
     *
     * Recibe: $desde y $hasta; $metodo; $fechaPago, "aaaa-mm-dd";
     *         $idUsuario, el Contador.
     * Devuelve: id de la nómina. Lanza DomainException si no se puede.
     */
    public static function registrar(
        string $desde,
        string $hasta,
        string $metodo,
        string $fechaPago,
        int $idUsuario
    ): int {
        $nominas = new Nomina();
        $db = Database::get();

        try {
            $db->beginTransaction();

            $traslape = $nominas->buscarTraslape($desde, $hasta);

            if ($traslape !== null) {
                throw new DomainException(
                    'Ese periodo se cruza con la nómina ya pagada del '
                    . fecha($traslape['periodo_inicio']) . ' al '
                    . fecha($traslape['periodo_fin']) . '.'
                );
            }

            $calculo = self::calcular($desde, $hasta);
            $filas = array_filter(
                $calculo['filas'],
                fn(array $fila): bool => PagoService::aCentavos($fila['total']) > 0
            );

            if ($filas === []) {
                throw new DomainException('No hay montos por pagar en este periodo.');
            }

            $idNomina = $nominas->crear(
                $desde,
                $hasta,
                number_format($calculo['total'], 2, '.', ''),
                $metodo,
                $fechaPago . ' ' . date('H:i:s'),
                $idUsuario
            );

            foreach ($filas as $fila) {
                $nominas->crearDetalle($idNomina, $fila);
            }

            (new PagoProyectoTrabajador())->ligarANomina($idNomina, $hasta);

            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $error;
        }

        return $idNomina;
    }

    /**
     * Devuelve el periodo por omisión: la semana actual de lunes a domingo
     * (respuesta 4 de la Fase 4).
     *
     * Recibe: nada.
     * Devuelve: arreglo [desde, hasta] con fechas "aaaa-mm-dd".
     */
    public static function semanaActual(): array {
        $lunes = new DateTime('monday this week');

        return [$lunes->format('Y-m-d'), $lunes->modify('+6 days')->format('Y-m-d')];
    }

}
