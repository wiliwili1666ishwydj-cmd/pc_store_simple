<?php
/**
 * Motor de reportes dinámicos de NEXUS PC (Diario, Semanal, Quincenal, Mensual y Personalizado).
 * Exclusivo para administradores y empleados.
 * Reglas financieras estrictas:
 * - Las transferencias en estado 'Pendiente de pago', 'Pendiente de verificación' o 'Rechazada'
 *   NO se contabilizan como ingresos confirmados.
 * - Los reemplazos de productos NO se contabilizan como ventas nuevas (solo se suma diferencia de precio positiva cobrada).
 * - Los reembolsos completados (devoluciones o garantías con reembolso) se descuentan de los ingresos netos sin borrar la venta original.
 */

require_once __DIR__ . "/esquema_v4.php";

/**
 * Calcula las fechas de inicio y fin (YYYY-MM-DD) según el tipo de periodo seleccionado.
 */
function resolverRangoPeriodoReporte(string $periodo, string $fechaBase, string $fechaInicioCustom, string $fechaFinCustom): array {
    $periodo = strtolower(trim($periodo));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaBase)) {
        $fechaBase = date('Y-m-d');
    }

    $tsBase = strtotime($fechaBase);

    switch ($periodo) {
        case 'diario':
            $inicio = date('Y-m-d', $tsBase);
            $fin = date('Y-m-d', $tsBase);
            $etiqueta = "Reporte Diario (" . date('d/m/Y', $tsBase) . ")";
            break;

        case 'semanal':
            $inicio = date('Y-m-d', strtotime('-6 days', $tsBase));
            $fin = date('Y-m-d', $tsBase);
            $etiqueta = "Reporte Semanal (" . date('d/m/Y', strtotime($inicio)) . " al " . date('d/m/Y', $tsBase) . ")";
            break;

        case 'quincenal':
            $diaMes = (int)date('j', $tsBase);
            $anioMes = date('Y-m', $tsBase);
            if ($diaMes <= 15) {
                $inicio = $anioMes . '-01';
                $fin = $anioMes . '-15';
            } else {
                $inicio = $anioMes . '-15';
                $fin = date('Y-m-t', $tsBase);
            }
            $etiqueta = "Reporte Quincenal (" . date('d/m/Y', strtotime($inicio)) . " al " . date('d/m/Y', strtotime($fin)) . ")";
            break;

        case 'mensual':
            $inicio = date('Y-m-01', $tsBase);
            $fin = date('Y-m-t', $tsBase);
            $etiqueta = "Reporte Mensual (" . date('d/m/Y', strtotime($inicio)) . " al " . date('d/m/Y', strtotime($fin)) . ")";
            break;

        case 'personalizado':
        default:
            $periodo = 'personalizado';
            $inicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicioCustom) ? $fechaInicioCustom : '2026-11-15';
            $fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFinCustom) ? $fechaFinCustom : date('Y-m-d');
            if ($inicio > $fin) {
                [$inicio, $fin] = [$fin, $inicio];
            }
            $etiqueta = "Rango Personalizado (" . date('d/m/Y', strtotime($inicio)) . " al " . date('d/m/Y', strtotime($fin)) . ")";
            break;
    }

    return [
        'periodo' => $periodo,
        'fecha_base' => $fechaBase,
        'fecha_inicio' => $inicio,
        'fecha_fin' => $fin,
        'fecha_inicio_dt' => $inicio . ' 00:00:00',
        'fecha_fin_dt' => $fin . ' 23:59:59',
        'etiqueta_periodo' => $etiqueta
    ];
}

/**
 * Construye todas las métricas, tablas y estadísticas del módulo de reportes.
 */
function construirDatosReporte(mysqli $conn, array $filtros, string $rol, int $idSesion): array {
    asegurarEsquemaV4($conn);
    ejecutarSeederSimulacionNoviembre2026($conn);

    // Bloqueo defensivo adicional por rol
    if (!in_array($rol, ['administrador', 'empleado'], true)) {
        return [
            'success' => false,
            'message' => 'Acceso denegado: El módulo de reportes es exclusivo para empleados y administradores.'
        ];
    }

    $periodo = (string)($filtros['periodo'] ?? 'quincenal');
    $fechaBase = (string)($filtros['fecha_base'] ?? '2026-11-30');
    $fechaInicioCustom = (string)($filtros['fecha_inicio'] ?? '2026-11-15');
    $fechaFinCustom = (string)($filtros['fecha_fin'] ?? '2026-11-30');

    $rango = resolverRangoPeriodoReporte($periodo, $fechaBase, $fechaInicioCustom, $fechaFinCustom);

    $idEmpleadoFiltro = (int)($filtros['id_empleado'] ?? 0);
    $idClienteFiltro = (int)($filtros['id_cliente'] ?? 0);
    $idProductoFiltro = (int)($filtros['id_producto'] ?? 0);
    $categoriaFiltro = trim((string)($filtros['categoria'] ?? ''));
    $metodoPagoFiltro = trim((string)($filtros['metodo_pago'] ?? ''));

    // Condiciones dinámicas para ventas/detalle_ventas
    $condiciones = ["v.fecha_operacion BETWEEN ? AND ?"];
    $tipos = "ss";
    $valores = [$rango['fecha_inicio_dt'], $rango['fecha_fin_dt']];

    if ($idEmpleadoFiltro > 0) {
        $condiciones[] = "v.id_empleado = ?";
        $tipos .= "i";
        $valores[] = $idEmpleadoFiltro;
    }

    if ($idClienteFiltro > 0) {
        $condiciones[] = "v.id_usuario = ?";
        $tipos .= "i";
        $valores[] = $idClienteFiltro;
    }

    if ($metodoPagoFiltro !== '' && in_array($metodoPagoFiltro, ['efectivo', 'tarjeta', 'transferencia'], true)) {
        $condiciones[] = "v.metodo_pago = ?";
        $tipos .= "s";
        $valores[] = $metodoPagoFiltro;
    }

    if ($idProductoFiltro > 0) {
        $condiciones[] = "EXISTS (SELECT 1 FROM detalle_ventas dx WHERE dx.id_venta = v.id_venta AND dx.id_producto = ?)";
        $tipos .= "i";
        $valores[] = $idProductoFiltro;
    }

    if ($categoriaFiltro !== '') {
        $condiciones[] = "EXISTS (
            SELECT 1
            FROM detalle_ventas dxc
            INNER JOIN productos px ON px.id_producto = dxc.id_producto
            WHERE dxc.id_venta = v.id_venta AND px.categoria = ?
        )";
        $tipos .= "s";
        $valores[] = $categoriaFiltro;
    }

    $whereVentas = implode(" AND ", $condiciones);
    // Condición que excluye transferencias no confirmadas (pendientes o rechazadas) de los ingresos confirmados
    $condConfirmada = "(v.metodo_pago != 'transferencia' OR v.estado_transferencia = 'Confirmada')";

    $condDetalleExtra = "";
    $tiposDetalleExtra = "";
    $valoresDetalleExtra = [];

    if ($idProductoFiltro > 0) {
        $condDetalleExtra .= " AND d.id_producto = ?";
        $tiposDetalleExtra .= "i";
        $valoresDetalleExtra[] = $idProductoFiltro;
    }
    if ($categoriaFiltro !== '') {
        $condDetalleExtra .= " AND p.categoria = ?";
        $tiposDetalleExtra .= "s";
        $valoresDetalleExtra[] = $categoriaFiltro;
    }

    // 1. Operaciones en el periodo (incluyendo estado de transferencia)
    $sqlOperaciones = "
        SELECT
            v.id_venta,
            v.folio,
            v.tipo_operacion,
            v.fecha_operacion,
            v.id_usuario,
            COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
            v.id_empleado,
            COALESCE(ce.usuario, v.nombre_operador) AS nombre_empleado,
            v.nombre_operador,
            v.total,
            v.metodo_pago,
            v.estado_pago,
            v.estado_transferencia,
            v.marca_tarjeta,
            v.banco_transferencia,
            v.ultimos_cuatro,
            v.cuenta_origen_ultimos4,
            v.referencia_transferencia,
            v.es_simulacion,
            COALESCE(SUM(d.cantidad), 0) AS total_unidades,
            COALESCE(SUM(d.subtotal), 0) AS subtotal_productos,
            GROUP_CONCAT(CONCAT(d.nombre_producto, ' (x', d.cantidad, ')') SEPARATOR ', ') AS resumen_productos
        FROM ventas v
        INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
        LEFT JOIN productos p ON p.id_producto = d.id_producto
        LEFT JOIN cuentas cu ON cu.id = v.id_usuario
        LEFT JOIN cuentas ce ON ce.id = v.id_empleado
        WHERE {$whereVentas} {$condDetalleExtra}
        GROUP BY v.id_venta
        ORDER BY v.fecha_operacion DESC, v.id_venta DESC
    ";

    $stmtOp = $conn->prepare($sqlOperaciones);
    $tiposOp = $tipos . $tiposDetalleExtra;
    $valoresOp = array_merge($valores, $valoresDetalleExtra);
    $stmtOp->bind_param($tiposOp, ...$valoresOp);
    $stmtOp->execute();
    $resOp = $stmtOp->get_result();

    $operacionesDetalle = [];
    $totalVentasConfirmadas = 0;
    $ingresosBrutos = 0.00;
    $totalProductosVendidos = 0;
    $mapaPorFecha = [];

    // Estadísticas de transferencias bancarias
    $transfConfirmadasCount = 0;
    $transfConfirmadasMonto = 0.00;
    $transfPendientesCount = 0;
    $transfPendientesMonto = 0.00;
    $transfRechazadasCount = 0;
    $transfRechazadasMonto = 0.00;

    while ($fila = $resOp->fetch_assoc()) {
        $montoOp = ($idProductoFiltro > 0 || $categoriaFiltro !== '')
            ? round((float)$fila['subtotal_productos'], 2)
            : round((float)$fila['total'], 2);

        $unidadesOp = (int)$fila['total_unidades'];
        $esTransferencia = ($fila['metodo_pago'] === 'transferencia');
        $estadoTrf = (string)($fila['estado_transferencia'] ?? '');
        $esIngresoConfirmado = (!$esTransferencia || $estadoTrf === 'Confirmada');

        if ($esTransferencia) {
            if ($estadoTrf === 'Confirmada') {
                $transfConfirmadasCount++;
                $transfConfirmadasMonto = round($transfConfirmadasMonto + $montoOp, 2);
            } elseif ($estadoTrf === 'Rechazada') {
                $transfRechazadasCount++;
                $transfRechazadasMonto = round($transfRechazadasMonto + $montoOp, 2);
            } else {
                $transfPendientesCount++;
                $transfPendientesMonto = round($transfPendientesMonto + $montoOp, 2);
            }
        }

        if ($esIngresoConfirmado) {
            $totalVentasConfirmadas++;
            $ingresosBrutos = round($ingresosBrutos + $montoOp, 2);
            $totalProductosVendidos += $unidadesOp;

            $diaFecha = substr((string)$fila['fecha_operacion'], 0, 10);
            if (!isset($mapaPorFecha[$diaFecha])) {
                $mapaPorFecha[$diaFecha] = [
                    'fecha' => $diaFecha,
                    'fecha_formato' => date('d/m/Y', strtotime($diaFecha)),
                    'cantidad_ventas' => 0,
                    'unidades' => 0,
                    'ingresos' => 0.00
                ];
            }
            $mapaPorFecha[$diaFecha]['cantidad_ventas']++;
            $mapaPorFecha[$diaFecha]['unidades'] += $unidadesOp;
            $mapaPorFecha[$diaFecha]['ingresos'] = round($mapaPorFecha[$diaFecha]['ingresos'] + $montoOp, 2);
        }

        $fila['monto_considerado'] = $montoOp;
        $fila['ingreso_confirmado'] = $esIngresoConfirmado ? 1 : 0;
        $operacionesDetalle[] = $fila;
    }
    $stmtOp->close();

    ksort($mapaPorFecha);
    $ventasPorFecha = array_values($mapaPorFecha);

    // 2. Productos más vendidos (solo operaciones confirmadas)
    $sqlTopProductos = "
        SELECT
            COALESCE(p.id_producto, d.id_producto, 0) AS id_producto,
            COALESCE(p.cod_barras, d.cod_barras, 'N/A') AS cod_barras,
            d.nombre_producto AS nombre,
            COALESCE(p.categoria, 'Componentes') AS categoria,
            COALESCE(p.cantidad, 0) AS existencias_actuales,
            COALESCE(p.stock_reservado, 0) AS stock_reservado,
            COALESCE(p.stock_defectuoso, 0) AS stock_defectuoso,
            SUM(d.cantidad) AS unidades_vendidas,
            ROUND(SUM(d.subtotal), 2) AS ingresos_producto,
            COUNT(DISTINCT v.id_venta) AS num_operaciones
        FROM detalle_ventas d
        INNER JOIN ventas v ON v.id_venta = d.id_venta
        LEFT JOIN productos p ON p.id_producto = d.id_producto
        WHERE {$whereVentas} AND {$condConfirmada} {$condDetalleExtra}
        GROUP BY COALESCE(p.id_producto, d.id_producto, 0), d.nombre_producto
        ORDER BY unidades_vendidas DESC, ingresos_producto DESC
    ";
    $stmtTop = $conn->prepare($sqlTopProductos);
    $stmtTop->bind_param($tiposOp, ...$valoresOp);
    $stmtTop->execute();
    $resTop = $stmtTop->get_result();
    $productosMasVendidos = [];
    while ($fila = $resTop->fetch_assoc()) {
        $productosMasVendidos[] = $fila;
    }
    $stmtTop->close();

    // 3. Ventas por empleado (confirmadas)
    $sqlPorEmpleado = "
        SELECT
            COALESCE(v.id_empleado, 0) AS id_empleado,
            COALESCE(ce.usuario, v.nombre_operador, 'Mostrador General') AS nombre_empleado,
            COALESCE(ce.correo, '-') AS correo_empleado,
            COUNT(DISTINCT v.id_venta) AS total_operaciones,
            COALESCE(SUM(d.cantidad), 0) AS unidades_vendidas,
            ROUND(SUM(d.subtotal), 2) AS total_ingresos
        FROM ventas v
        INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
        LEFT JOIN productos p ON p.id_producto = d.id_producto
        LEFT JOIN cuentas ce ON ce.id = v.id_empleado
        WHERE {$whereVentas} AND {$condConfirmada} {$condDetalleExtra}
        GROUP BY COALESCE(v.id_empleado, 0), COALESCE(ce.usuario, v.nombre_operador, 'Mostrador General')
        ORDER BY total_ingresos DESC
    ";
    $stmtEmp = $conn->prepare($sqlPorEmpleado);
    $stmtEmp->bind_param($tiposOp, ...$valoresOp);
    $stmtEmp->execute();
    $resEmp = $stmtEmp->get_result();
    $ventasPorEmpleado = [];
    while ($fila = $resEmp->fetch_assoc()) {
        $ventasPorEmpleado[] = $fila;
    }
    $stmtEmp->close();

    // 4. Compras por cliente (confirmadas)
    $sqlPorCliente = "
        SELECT
            COALESCE(v.id_usuario, 0) AS id_cliente,
            COALESCE(cu.usuario, v.nombre_operador, 'Cliente Mostrador') AS nombre_cliente,
            COALESCE(cu.correo, '-') AS correo_cliente,
            COUNT(DISTINCT v.id_venta) AS total_compras,
            COALESCE(SUM(d.cantidad), 0) AS unidades_compradas,
            ROUND(SUM(d.subtotal), 2) AS total_gastado
        FROM ventas v
        INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
        LEFT JOIN productos p ON p.id_producto = d.id_producto
        LEFT JOIN cuentas cu ON cu.id = v.id_usuario
        WHERE {$whereVentas} AND {$condConfirmada} {$condDetalleExtra}
        GROUP BY COALESCE(v.id_usuario, 0), COALESCE(cu.usuario, v.nombre_operador, 'Cliente Mostrador')
        ORDER BY total_gastado DESC
    ";
    $stmtCli = $conn->prepare($sqlPorCliente);
    $stmtCli->bind_param($tiposOp, ...$valoresOp);
    $stmtCli->execute();
    $resCli = $stmtCli->get_result();
    $comprasPorCliente = [];
    while ($fila = $resCli->fetch_assoc()) {
        $comprasPorCliente[] = $fila;
    }
    $stmtCli->close();

    // 5. Métodos de pago utilizados (solo ingresos confirmados)
    $mapaMetodos = [];
    foreach ($operacionesDetalle as $opItem) {
        if ((int)$opItem['ingreso_confirmado'] !== 1) {
            continue;
        }
        if ($opItem['metodo_pago'] === 'efectivo') {
            $etiquetaMetodo = 'Efectivo';
        } elseif ($opItem['metodo_pago'] === 'transferencia') {
            $etiquetaMetodo = 'Transferencia - ' . ($opItem['banco_transferencia'] ?: 'Bancaria');
        } else {
            $etiquetaMetodo = 'Tarjeta - ' . ($opItem['marca_tarjeta'] ?: 'Bancaria');
        }

        if (!isset($mapaMetodos[$etiquetaMetodo])) {
            $mapaMetodos[$etiquetaMetodo] = [
                'metodo_detalle' => $etiquetaMetodo,
                'metodo_pago' => $opItem['metodo_pago'],
                'marca_tarjeta' => $opItem['marca_tarjeta'] ?: ($opItem['banco_transferencia'] ?: '-'),
                'cantidad_operaciones' => 0,
                'total_monto' => 0.00,
                'porcentaje' => 0.00
            ];
        }
        $mapaMetodos[$etiquetaMetodo]['cantidad_operaciones']++;
        $mapaMetodos[$etiquetaMetodo]['total_monto'] = round(
            $mapaMetodos[$etiquetaMetodo]['total_monto'] + (float)$opItem['monto_considerado'],
            2
        );
    }

    $metodosPago = array_values($mapaMetodos);
    usort($metodosPago, function($a, $b) {
        return $b['total_monto'] <=> $a['total_monto'];
    });
    foreach ($metodosPago as &$mp) {
        $mp['porcentaje'] = $ingresosBrutos > 0
            ? round(($mp['total_monto'] / $ingresosBrutos) * 100, 2)
            : 0.00;
    }
    unset($mp);

    // 6. Devoluciones y reemplazos en el periodo
    $condDev = ["dev.fecha_devolucion BETWEEN ? AND ?"];
    $tiposDev = "ss";
    $valoresDev = [$rango['fecha_inicio_dt'], $rango['fecha_fin_dt']];

    if ($idEmpleadoFiltro > 0) {
        $condDev[] = "(dev.id_empleado = ? OR v.id_empleado = ?)";
        $tiposDev .= "ii";
        $valoresDev[] = $idEmpleadoFiltro;
        $valoresDev[] = $idEmpleadoFiltro;
    }
    if ($idClienteFiltro > 0) {
        $condDev[] = "(dev.id_cliente = ? OR v.id_usuario = ?)";
        $tiposDev .= "ii";
        $valoresDev[] = $idClienteFiltro;
        $valoresDev[] = $idClienteFiltro;
    }
    if ($idProductoFiltro > 0) {
        $condDev[] = "dev.id_producto = ?";
        $tiposDev .= "i";
        $valoresDev[] = $idProductoFiltro;
    }
    if ($categoriaFiltro !== '') {
        $condDev[] = "p.categoria = ?";
        $tiposDev .= "s";
        $valoresDev[] = $categoriaFiltro;
    }

    $whereDev = implode(" AND ", $condDev);
    $sqlDev = "
        SELECT
            dev.*,
            v.folio AS folio_venta,
            COALESCE(p.categoria, 'Componentes') AS categoria_producto
        FROM devoluciones dev
        INNER JOIN ventas v ON v.id_venta = dev.id_venta
        LEFT JOIN productos p ON p.id_producto = dev.id_producto
        WHERE {$whereDev}
        ORDER BY dev.fecha_devolucion DESC, dev.id_devolucion DESC
    ";
    $stmtDev = $conn->prepare($sqlDev);
    $stmtDev->bind_param($tiposDev, ...$valoresDev);
    $stmtDev->execute();
    $resDev = $stmtDev->get_result();

    $devolucionesDetalle = [];
    $importeReembolsos = 0.00;
    $unidadesDevueltasValidas = 0;
    $totalDevolucionesDinero = 0;
    $totalReemplazosDev = 0;
    $ingresosDiferenciaReemplazos = 0.00;

    while ($fila = $resDev->fetch_assoc()) {
        $esReemplazo = (($fila['tipo_resolucion'] ?? 'Reembolso') === 'Reemplazo');
        if ($esReemplazo) {
            if ($fila['estado'] === 'Completada') {
                $totalReemplazosDev++;
                $dif = round((float)($fila['diferencia_precio'] ?? 0), 2);
                if ($dif > 0) {
                    $ingresosDiferenciaReemplazos = round($ingresosDiferenciaReemplazos + $dif, 2);
                }
            }
        } else {
            if (in_array($fila['estado'], ['Aprobada', 'Completada'], true)) {
                $totalDevolucionesDinero++;
                $importeReembolsos = round($importeReembolsos + (float)$fila['importe'], 2);
                $unidadesDevueltasValidas += (int)$fila['cantidad'];
            }
        }
        $devolucionesDetalle[] = $fila;
    }
    $stmtDev->close();

    // 7. Garantías registradas en el periodo
    $condGar = ["gar.fecha_solicitud BETWEEN ? AND ?"];
    $tiposGar = "ss";
    $valoresGar = [$rango['fecha_inicio_dt'], $rango['fecha_fin_dt']];

    if ($idEmpleadoFiltro > 0) {
        $condGar[] = "(gar.id_empleado = ? OR v.id_empleado = ?)";
        $tiposGar .= "ii";
        $valoresGar[] = $idEmpleadoFiltro;
        $valoresGar[] = $idEmpleadoFiltro;
    }
    if ($idClienteFiltro > 0) {
        $condGar[] = "(gar.id_cliente = ? OR v.id_usuario = ?)";
        $tiposGar .= "ii";
        $valoresGar[] = $idClienteFiltro;
        $valoresGar[] = $idClienteFiltro;
    }
    if ($idProductoFiltro > 0) {
        $condGar[] = "gar.id_producto = ?";
        $tiposGar .= "i";
        $valoresGar[] = $idProductoFiltro;
    }
    if ($categoriaFiltro !== '') {
        $condGar[] = "p.categoria = ?";
        $tiposGar .= "s";
        $valoresGar[] = $categoriaFiltro;
    }

    $whereGar = implode(" AND ", $condGar);
    $sqlGar = "
        SELECT
            gar.*,
            v.folio AS folio_venta,
            COALESCE(p.categoria, 'Componentes') AS categoria_producto
        FROM garantias gar
        INNER JOIN ventas v ON v.id_venta = gar.id_venta
        LEFT JOIN productos p ON p.id_producto = gar.id_producto
        WHERE {$whereGar}
        ORDER BY gar.fecha_solicitud DESC, gar.id_garantia DESC
    ";
    $stmtGar = $conn->prepare($sqlGar);
    $stmtGar->bind_param($tiposGar, ...$valoresGar);
    $stmtGar->execute();
    $resGar = $stmtGar->get_result();

    $garantiasDetalle = [];
    $garantiasReemplazadas = 0;
    $garantiasResueltas = 0;
    while ($fila = $resGar->fetch_assoc()) {
        if ($fila['estado'] === 'Producto reemplazado' || ($fila['tipo_resolucion'] ?? '') === 'Reemplazo') {
            $garantiasReemplazadas++;
            $difGar = round((float)($fila['diferencia_precio'] ?? 0), 2);
            if ($difGar > 0 && in_array($fila['estado'], ['Producto reemplazado', 'Finalizada'], true)) {
                $ingresosDiferenciaReemplazos = round($ingresosDiferenciaReemplazos + $difGar, 2);
            }
        }
        if (in_array($fila['estado'], ['Producto reemplazado', 'Finalizada', 'Rechazada'], true)) {
            $garantiasResueltas++;
        }
        if ((int)($fila['reembolso_aplicado'] ?? 0) === 1 && (float)($fila['importe_reembolso'] ?? 0) > 0) {
            $importeReembolsos = round($importeReembolsos + (float)$fila['importe_reembolso'], 2);
        }
        $garantiasDetalle[] = $fila;
    }
    $stmtGar->close();

    // 8. Transferencias bancarias detalladas en el periodo
    $sqlTrf = "
        SELECT
            t.*,
            COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente
        FROM transferencias_bancarias t
        INNER JOIN ventas v ON v.id_venta = t.id_venta
        LEFT JOIN cuentas cu ON cu.id = v.id_usuario
        WHERE t.fecha_registro BETWEEN ? AND ?
        ORDER BY t.fecha_registro DESC
    ";
    $stmtTrf = $conn->prepare($sqlTrf);
    $stmtTrf->bind_param("ss", $rango['fecha_inicio_dt'], $rango['fecha_fin_dt']);
    $stmtTrf->execute();
    $resTrf = $stmtTrf->get_result();
    $transferenciasDetalle = [];
    while ($t = $resTrf->fetch_assoc()) {
        $transferenciasDetalle[] = $t;
    }
    $stmtTrf->close();

    // 9. Resumen de inventario y productos defectuosos / reservados / en revisión
    $resInv = $conn->query("
        SELECT
            COALESCE(SUM(cantidad), 0) AS total_disponible,
            COALESCE(SUM(stock_reservado), 0) AS total_reservado,
            COALESCE(SUM(stock_defectuoso), 0) AS total_defectuoso,
            COALESCE(SUM(stock_revision), 0) AS total_revision
        FROM productos
    ");
    $resumenInventario = $resInv ? $resInv->fetch_assoc() : [
        'total_disponible' => 0,
        'total_reservado' => 0,
        'total_defectuoso' => 0,
        'total_revision' => 0
    ];

    $productosDefectuosos = [];
    $resDef = $conn->query("
        SELECT id_producto, cod_barras, nombre, categoria, cantidad, stock_reservado, stock_defectuoso, stock_revision
        FROM productos
        WHERE stock_defectuoso > 0 OR stock_reservado > 0 OR stock_revision > 0
        ORDER BY stock_defectuoso DESC, stock_reservado DESC
    ");
    if ($resDef) {
        while ($pd = $resDef->fetch_assoc()) {
            $productosDefectuosos[] = $pd;
        }
    }

    // 10. Movimientos de inventario en el periodo
    $movimientosInventario = [];
    $stmtMov = $conn->prepare("
        SELECT *
        FROM movimientos_inventario
        WHERE fecha_movimiento BETWEEN ? AND ?
        ORDER BY id_movimiento DESC
        LIMIT 60
    ");
    $stmtMov->bind_param("ss", $rango['fecha_inicio_dt'], $rango['fecha_fin_dt']);
    $stmtMov->execute();
    $resMov = $stmtMov->get_result();
    while ($m = $resMov->fetch_assoc()) {
        $movimientosInventario[] = $m;
    }
    $stmtMov->close();

    // 11. Bitácora reciente del sistema
    $bitacoraReciente = [];
    $resBit = $conn->query("SELECT * FROM bitacora ORDER BY id_bitacora DESC LIMIT 30");
    if ($resBit) {
        while ($b = $resBit->fetch_assoc()) {
            $bitacoraReciente[] = $b;
        }
    }

    // 12. Catálogos para filtros dinámicos
    $listaEmpleados = [];
    $resCatEmp = $conn->query("SELECT id, usuario, rol FROM cuentas WHERE rol IN ('empleado', 'administrador') AND activo = 1 ORDER BY usuario ASC");
    if ($resCatEmp) {
        while ($e = $resCatEmp->fetch_assoc()) {
            $listaEmpleados[] = $e;
        }
    }

    $listaClientes = [];
    $resCatCli = $conn->query("SELECT id, usuario FROM cuentas WHERE rol = 'usuario' AND activo = 1 ORDER BY usuario ASC");
    if ($resCatCli) {
        while ($c = $resCatCli->fetch_assoc()) {
            $listaClientes[] = $c;
        }
    }

    $listaProductos = [];
    $listaCategorias = [];
    $resCatProd = $conn->query("SELECT id_producto, cod_barras, nombre, categoria FROM productos ORDER BY nombre ASC");
    if ($resCatProd) {
        while ($pr = $resCatProd->fetch_assoc()) {
            $listaProductos[] = $pr;
            if (!empty($pr['categoria']) && !in_array($pr['categoria'], $listaCategorias, true)) {
                $listaCategorias[] = $pr['categoria'];
            }
        }
    }
    sort($listaCategorias);

    // Ingresos brutos confirmados + diferencias de precio cobradas en reemplazos; ingresos netos descuentan reembolsos
    $ingresosBrutosTotales = round($ingresosBrutos + $ingresosDiferenciaReemplazos, 2);
    $ingresosNetos = round(max(0.00, $ingresosBrutosTotales - $importeReembolsos), 2);

    return [
        'success' => true,
        'rol_consulta' => $rol,
        'rango' => $rango,
        'filtros_aplicados' => [
            'id_empleado' => $idEmpleadoFiltro,
            'id_cliente' => $idClienteFiltro,
            'id_producto' => $idProductoFiltro,
            'categoria' => $categoriaFiltro,
            'metodo_pago' => $metodoPagoFiltro
        ],
        'resumen' => [
            'total_ventas' => $totalVentasConfirmadas,
            'ingresos_brutos' => $ingresosBrutosTotales,
            'ingresos_diferencia_reemplazos' => $ingresosDiferenciaReemplazos,
            'productos_vendidos' => $totalProductosVendidos,
            'total_devoluciones' => count($devolucionesDetalle),
            'total_devoluciones_dinero' => $totalDevolucionesDinero,
            'total_reemplazos' => $totalReemplazosDev + $garantiasReemplazadas,
            'unidades_devueltas' => $unidadesDevueltasValidas,
            'importe_devoluciones' => $importeReembolsos,
            'ingresos_netos' => $ingresosNetos,
            'total_garantias' => count($garantiasDetalle),
            'garantias_resueltas' => $garantiasResueltas,
            'garantias_reemplazadas' => $garantiasReemplazadas,
            'transferencias_confirmadas' => $transfConfirmadasCount,
            'transferencias_confirmadas_monto' => $transfConfirmadasMonto,
            'transferencias_pendientes' => $transfPendientesCount,
            'transferencias_pendientes_monto' => $transfPendientesMonto,
            'transferencias_rechazadas' => $transfRechazadasCount,
            'transferencias_rechazadas_monto' => $transfRechazadasMonto,
            'stock_disponible_total' => (int)$resumenInventario['total_disponible'],
            'stock_reservado_total' => (int)$resumenInventario['total_reservado'],
            'stock_defectuoso_total' => (int)$resumenInventario['total_defectuoso'],
            'stock_revision_total' => (int)$resumenInventario['total_revision']
        ],
        'ventas_por_fecha' => $ventasPorFecha,
        'productos_mas_vendidos' => $productosMasVendidos,
        'ventas_por_empleado' => $ventasPorEmpleado,
        'compras_por_cliente' => $comprasPorCliente,
        'metodos_pago' => $metodosPago,
        'transferencias_detalle' => $transferenciasDetalle,
        'devoluciones_detalle' => $devolucionesDetalle,
        'garantias_detalle' => $garantiasDetalle,
        'productos_defectuosos' => $productosDefectuosos,
        'movimientos_inventario' => $movimientosInventario,
        'operaciones_detalle' => $operacionesDetalle,
        'bitacora_reciente' => $bitacoraReciente,
        'catalogos_filtros' => [
            'empleados' => $listaEmpleados,
            'clientes' => $listaClientes,
            'productos' => $listaProductos,
            'categorias' => $listaCategorias
        ]
    ];
}
