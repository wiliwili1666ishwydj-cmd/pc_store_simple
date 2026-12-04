<?php
require_once "seguridad.php";
adminEmpleado();
require_once "conexion.php";
require_once __DIR__ . "/funciones_reportes.php";

$rolActual = $_SESSION['rol'] ?? 'usuario';
$idSesion = (int)($_SESSION['id'] ?? 0);
$nombreSesion = $_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario';

// Pre-cargar el reporte quincenal (15 al 30 de noviembre de 2026) desde el servidor para visualización inmediata
$reporteInicial = construirDatosReporte($conn, [
    'periodo' => 'quincenal',
    'fecha_base' => '2026-11-30',
    'fecha_inicio' => '2026-11-15',
    'fecha_fin' => '2026-11-30'
], $rolActual, $idSesion);

$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS PC | Módulo de Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo $versionCss; ?>">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark no-print">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php">NEXUS PC</a>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="navbar-text me-2">
                    <?php echo htmlspecialchars($nombreSesion); ?> · <strong><?php echo htmlspecialchars($rolActual); ?></strong>
                </span>
                <a class="btn btn-outline-info btn-sm" href="ventas.php">Ventas</a>
                <a class="btn btn-outline-info btn-sm" href="transferencias.php">Transferencias</a>
                <a class="btn btn-outline-info btn-sm" href="devoluciones.php">Devoluciones</a>
                <a class="btn btn-outline-info btn-sm" href="garantias.php">Garantías</a>
                <a class="btn btn-outline-light btn-sm" href="panel.php">Panel</a>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-4 py-4">

        <!-- Encabezado y botones de exportación / impresión -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h1 class="page-title mb-1">Módulo de Reportes y Estadísticas</h1>
                <div id="subtituloPeriodoReporte" class="text-info fw-semibold">
                    <?php echo htmlspecialchars($reporteInicial['rango']['etiqueta_periodo']); ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 no-print">
                <button type="button" class="btn btn-primary btn-sm" onclick="exportarReporte('pdf', 0)">
                    Ver Reporte PDF
                </button>
                <button type="button" class="btn btn-outline-info btn-sm" onclick="exportarReporte('pdf', 1)">
                    Descargar PDF
                </button>
                <button type="button" class="btn btn-success btn-sm" onclick="exportarReporte('excel', 1)">
                    Exportar Excel (.xls)
                </button>
                <button type="button" class="btn btn-outline-light btn-sm" onclick="window.print()">
                    Imprimir Reporte
                </button>
            </div>
        </div>

        <!-- Panel de filtros dinámicos -->
        <div class="card shadow-sm mb-4 no-print">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h5 class="mb-0">Filtros dinámicos de consulta</h5>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-info" onclick="seleccionarPeriodoRapido('diario')">Diario</button>
                        <button type="button" class="btn btn-outline-info" onclick="seleccionarPeriodoRapido('semanal')">Semanal</button>
                        <button type="button" class="btn btn-outline-info active" id="btnPerQuincenal" onclick="seleccionarPeriodoRapido('quincenal')">Quincenal</button>
                        <button type="button" class="btn btn-outline-info" onclick="seleccionarPeriodoRapido('mensual')">Mensual</button>
                        <button type="button" class="btn btn-outline-info" onclick="seleccionarPeriodoRapido('personalizado')">Personalizado</button>
                    </div>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label for="repPeriodo" class="form-label small mb-1">Periodo</label>
                        <select id="repPeriodo" class="form-select form-select-sm" onchange="sincronizarCamposFechaReporte()">
                            <option value="diario">Diario</option>
                            <option value="semanal">Semanal (7 días)</option>
                            <option value="quincenal" selected>Quincenal (15-30 Nov)</option>
                            <option value="mensual">Mensual</option>
                            <option value="personalizado">Rango personalizado</option>
                        </select>
                    </div>

                    <div class="col-md-2" id="bloqueFechaBase">
                        <label for="repFechaBase" class="form-label small mb-1">Fecha de referencia</label>
                        <input type="date" id="repFechaBase" class="form-control form-control-sm" value="2026-11-30" onchange="consultarReporte()">
                    </div>

                    <div class="col-md-2 d-none" id="bloqueFechaInicio">
                        <label for="repFechaInicio" class="form-label small mb-1">Fecha inicio</label>
                        <input type="date" id="repFechaInicio" class="form-control form-control-sm" value="2026-11-15" onchange="consultarReporte()">
                    </div>

                    <div class="col-md-2 d-none" id="bloqueFechaFin">
                        <label for="repFechaFin" class="form-label small mb-1">Fecha fin</label>
                        <input type="date" id="repFechaFin" class="form-control form-control-sm" value="2026-11-30" onchange="consultarReporte()">
                    </div>

                    <?php if ($rolActual === 'administrador') { ?>
                        <div class="col-md-2">
                            <label for="repEmpleado" class="form-label small mb-1">Empleado</label>
                            <select id="repEmpleado" class="form-select form-select-sm" onchange="consultarReporte()">
                                <option value="0">Todos los empleados</option>
                                <?php foreach ($reporteInicial['catalogos_filtros']['empleados'] as $emp) { ?>
                                    <option value="<?php echo (int)$emp['id']; ?>"><?php echo htmlspecialchars($emp['usuario']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>

                    <?php if ($rolActual !== 'usuario') { ?>
                        <div class="col-md-2">
                            <label for="repCliente" class="form-label small mb-1">Cliente</label>
                            <select id="repCliente" class="form-select form-select-sm" onchange="consultarReporte()">
                                <option value="0">Todos los clientes</option>
                                <?php foreach ($reporteInicial['catalogos_filtros']['clientes'] as $cli) { ?>
                                    <option value="<?php echo (int)$cli['id']; ?>"><?php echo htmlspecialchars($cli['usuario']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>

                    <div class="col-md-2">
                        <label for="repCategoria" class="form-label small mb-1">Categoría</label>
                        <select id="repCategoria" class="form-select form-select-sm" onchange="consultarReporte()">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($reporteInicial['catalogos_filtros']['categorias'] as $cat) { ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="repProducto" class="form-label small mb-1">Producto</label>
                        <select id="repProducto" class="form-select form-select-sm" onchange="consultarReporte()">
                            <option value="0">Todos los productos</option>
                            <?php foreach ($reporteInicial['catalogos_filtros']['productos'] as $pr) { ?>
                                <option value="<?php echo (int)$pr['id_producto']; ?>"><?php echo htmlspecialchars($pr['nombre']); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="repMetodoPago" class="form-label small mb-1">Método de pago</label>
                        <select id="repMetodoPago" class="form-select form-select-sm" onchange="consultarReporte()">
                            <option value="">Todos</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="tarjeta">Tarjeta bancaria</option>
                            <option value="transferencia">Transferencia bancaria</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-primary btn-sm w-100" onclick="consultarReporte()">Actualizar</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="limpiarFiltrosReporte()">Limpiar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas informativas (KPIs) -->
        <div class="row g-3 mb-4">
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Total de ventas</div>
                    <div id="kpiTotalVentas" class="fs-3 fw-bold text-white mt-1">0</div>
                    <small class="text-info">Operaciones en periodo</small>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Ingresos brutos</div>
                    <div id="kpiIngresosBrutos" class="fs-4 fw-bold text-info mt-1">$0.00</div>
                    <small class="text-secondary">Antes de devoluciones</small>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Productos vendidos</div>
                    <div id="kpiProductosVendidos" class="fs-3 fw-bold text-white mt-1">0</div>
                    <small class="text-info">Unidades totales</small>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Devoluciones</div>
                    <div id="kpiImporteDevoluciones" class="fs-4 fw-bold text-warning mt-1">-$0.00</div>
                    <small id="kpiConteoDevoluciones" class="text-secondary">0 registradas</small>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Garantías registradas</div>
                    <div id="kpiTotalGarantias" class="fs-3 fw-bold text-white mt-1">0</div>
                    <small id="kpiGarantiasReemplazo" class="text-info">0 con reemplazo</small>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="kpi-card kpi-neto p-3 h-100">
                    <div class="text-info small fw-bold">TOTAL INGRESOS NETOS</div>
                    <div id="kpiIngresosNetos" class="fs-4 fw-bold text-success mt-1">$0.00</div>
                    <small class="text-light">Bruto menos devoluciones</small>
                </div>
            </div>
        </div>

        <!-- Tarjetas informativas secundarias: Transferencias, Reemplazos e Inventario -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Transferencias confirmadas</div>
                    <div id="kpiTrfConfirmadas" class="fs-5 fw-bold text-success mt-1">0 ($0.00)</div>
                    <small class="text-secondary">Contabilizadas en ingresos</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Transferencias pendientes</div>
                    <div id="kpiTrfPendientes" class="fs-5 fw-bold text-warning mt-1">0 ($0.00)</div>
                    <small class="text-secondary">Excluidas de ingresos confirmados</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Transferencias rechazadas / Reemplazos</div>
                    <div id="kpiTrfRechazadasReemp" class="fs-6 fw-bold text-light mt-1">0 rechazadas · 0 reemplazos</div>
                    <small id="kpiDifReemplazos" class="text-info">Dif. cobrada: $0.00</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="kpi-card p-3 h-100">
                    <div class="text-secondary small fw-semibold">Estado global de inventario</div>
                    <div id="kpiEstadoInventario" class="small fw-bold text-info mt-1">Disp: 0 · Res: 0 · Def: 0</div>
                    <small id="kpiStockRevision" class="text-secondary">En revisión: 0 uds.</small>
                </div>
            </div>
        </div>

        <!-- Gráficas visuales dinámicas -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Gráfica de ingresos y ventas por día</h5>
                        <div id="graficaVentasPorDia" class="chart-container"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Gráfica de productos más vendidos</h5>
                        <div id="graficaTopProductos" class="chart-container"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tablas de análisis detallado -->
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Productos más vendidos</h5>
                        <div class="table-responsive" id="tablaTopProductos"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Métodos de pago utilizados</h5>
                        <div id="graficaMetodosPago" class="mb-3"></div>
                        <div class="table-responsive" id="tablaMetodosPago"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Ventas realizadas por cada empleado</h5>
                        <div class="table-responsive" id="tablaVentasEmpleado"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Compras realizadas por cada cliente</h5>
                        <div class="table-responsive" id="tablaComprasCliente"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Devoluciones en el periodo</h5>
                        <div class="table-responsive" id="tablaDevolucionesReporte"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Garantías registradas en el periodo</h5>
                        <div class="table-responsive" id="tablaGarantiasReporte"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transferencias y Productos defectuosos / reservados -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Transferencias bancarias en el periodo</h5>
                        <div class="table-responsive" id="tablaTransferenciasReporte"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Inventario defectuoso, reservado y en revisión</h5>
                        <div class="table-responsive" id="tablaDefectuososReporte"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Movimientos de inventario en el periodo -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="mb-3">Movimientos de inventario en el periodo</h5>
                <div class="table-responsive" id="tablaMovimientosInvReporte"></div>
            </div>
        </div>

        <!-- Listado de operaciones del periodo -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="mb-3">Detalle de ventas y compras registradas en el periodo</h5>
                <div class="table-responsive" id="tablaOperacionesReporte"></div>
            </div>
        </div>

        <?php if ($rolActual !== 'usuario') { ?>
            <!-- Bitácora del sistema -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="mb-3">Bitácora de operaciones del sistema</h5>
                    <div class="table-responsive" id="tablaBitacoraReporte"></div>
                </div>
            </div>
        <?php } ?>

    </main>

    <script>
        window.REPORTE_INICIAL = <?php echo json_encode($reporteInicial, JSON_UNESCAPED_UNICODE); ?>;

        function monedaMXN(valor) {
            return '$' + Number(valor || 0).toLocaleString('es-MX', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' MXN';
        }

        function esc(texto) {
            if (texto === null || texto === undefined) return '';
            return String(texto)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function obtenerQueryFiltrosReporte() {
            const params = new URLSearchParams();
            params.set('periodo', document.getElementById('repPeriodo').value);
            params.set('fecha_base', document.getElementById('repFechaBase').value);
            params.set('fecha_inicio', document.getElementById('repFechaInicio').value);
            params.set('fecha_fin', document.getElementById('repFechaFin').value);

            const emp = document.getElementById('repEmpleado');
            if (emp) params.set('id_empleado', emp.value);

            const cli = document.getElementById('repCliente');
            if (cli) params.set('id_cliente', cli.value);

            params.set('categoria', document.getElementById('repCategoria').value);
            params.set('id_producto', document.getElementById('repProducto').value);
            params.set('metodo_pago', document.getElementById('repMetodoPago').value);

            return params.toString();
        }

        function sincronizarCamposFechaReporte() {
            const per = document.getElementById('repPeriodo').value;
            const bBase = document.getElementById('bloqueFechaBase');
            const bIni = document.getElementById('bloqueFechaInicio');
            const bFin = document.getElementById('bloqueFechaFin');

            if (per === 'personalizado') {
                bBase.classList.add('d-none');
                bIni.classList.remove('d-none');
                bFin.classList.remove('d-none');
            } else {
                bBase.classList.remove('d-none');
                bIni.classList.add('d-none');
                bFin.classList.add('d-none');
            }
            consultarReporte();
        }

        function seleccionarPeriodoRapido(periodo) {
            document.getElementById('repPeriodo').value = periodo;
            sincronizarCamposFechaReporte();
        }

        function limpiarFiltrosReporte() {
            document.getElementById('repPeriodo').value = 'quincenal';
            document.getElementById('repFechaBase').value = '2026-11-30';
            document.getElementById('repFechaInicio').value = '2026-11-15';
            document.getElementById('repFechaFin').value = '2026-11-30';
            if (document.getElementById('repEmpleado')) document.getElementById('repEmpleado').value = '0';
            if (document.getElementById('repCliente')) document.getElementById('repCliente').value = '0';
            document.getElementById('repCategoria').value = '';
            document.getElementById('repProducto').value = '0';
            document.getElementById('repMetodoPago').value = '';
            sincronizarCamposFechaReporte();
        }

        function exportarReporte(formato, descargar) {
            const qs = obtenerQueryFiltrosReporte();
            const url = `reporte_exportar.php?formato=${formato}&descargar=${descargar}&${qs}`;
            window.open(url, '_blank');
        }

        function consultarReporte() {
            const qs = obtenerQueryFiltrosReporte();
            fetch('api.php?accion=obtener_reporte&' + qs)
                .then(r => r.json())
                .then(data => {
                    if (data && data.success) {
                        renderizarVistaReporte(data);
                    }
                });
        }

        function renderizarVistaReporte(data) {
            const res = data.resumen || {};
            document.getElementById('subtituloPeriodoReporte').textContent = data.rango?.etiqueta_periodo || '';

            document.getElementById('kpiTotalVentas').textContent = res.total_ventas || 0;
            document.getElementById('kpiIngresosBrutos').textContent = monedaMXN(res.ingresos_brutos);
            document.getElementById('kpiProductosVendidos').textContent = res.productos_vendidos || 0;
            document.getElementById('kpiImporteDevoluciones').textContent = '-' + monedaMXN(res.importe_devoluciones);
            document.getElementById('kpiConteoDevoluciones').textContent = `${res.total_devoluciones || 0} registradas (${res.unidades_devueltas || 0} uds. aprob./compl.)`;
            document.getElementById('kpiTotalGarantias').textContent = res.total_garantias || 0;
            document.getElementById('kpiGarantiasReemplazo').textContent = `${res.garantias_resueltas || 0} resueltas · ${res.garantias_reemplazadas || 0} reemplazos`;
            document.getElementById('kpiIngresosNetos').textContent = monedaMXN(res.ingresos_netos);

            const elTrfC = document.getElementById('kpiTrfConfirmadas');
            if (elTrfC) elTrfC.textContent = `${res.transferencias_confirmadas || 0} (${monedaMXN(res.transferencias_confirmadas_monto)})`;
            const elTrfP = document.getElementById('kpiTrfPendientes');
            if (elTrfP) elTrfP.textContent = `${res.transferencias_pendientes || 0} (${monedaMXN(res.transferencias_pendientes_monto)})`;
            const elTrfR = document.getElementById('kpiTrfRechazadasReemp');
            if (elTrfR) elTrfR.textContent = `${res.transferencias_rechazadas || 0} rechazadas · ${res.total_reemplazos || 0} reemplazos`;
            const elDif = document.getElementById('kpiDifReemplazos');
            if (elDif) elDif.textContent = `Dif. cobrada en reemplazos: ${monedaMXN(res.ingresos_diferencia_reemplazos)}`;
            const elInv = document.getElementById('kpiEstadoInventario');
            if (elInv) elInv.textContent = `Disp: ${res.stock_disponible_total || 0} · Res: ${res.stock_reservado_total || 0} · Def: ${res.stock_defectuoso_total || 0}`;
            const elRev = document.getElementById('kpiStockRevision');
            if (elRev) elRev.textContent = `En revisión: ${res.stock_revision_total || 0} unidad(es)`;

            // 1. Gráfica de ventas por día
            const contDia = document.getElementById('graficaVentasPorDia');
            const dias = data.ventas_por_fecha || [];
            if (dias.length === 0) {
                contDia.innerHTML = '<div class="p-3 text-center text-secondary">Sin operaciones en el periodo seleccionado.</div>';
            } else {
                const maxIngresoDia = Math.max(...dias.map(d => Number(d.ingresos)), 1);
                let htmlBarrasDia = '';
                dias.forEach(d => {
                    const pct = Math.max(4, Math.round((Number(d.ingresos) / maxIngresoDia) * 100));
                    htmlBarrasDia += `
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold text-light">${esc(d.fecha_formato)} <span class="text-secondary">(${d.cantidad_ventas} ventas · ${d.unidades} uds.)</span></span>
                                <span class="fw-bold text-info">${monedaMXN(d.ingresos)}</span>
                            </div>
                            <div class="progress bg-dark" style="height: 10px;">
                                <div class="progress-bar bg-info" style="width: ${pct}%"></div>
                            </div>
                        </div>
                    `;
                });
                contDia.innerHTML = htmlBarrasDia;
            }

            // 2. Gráfica y tabla de productos más vendidos
            const topProds = data.productos_mas_vendidos || [];
            const contGrafTop = document.getElementById('graficaTopProductos');
            const contTablaTop = document.getElementById('tablaTopProductos');

            if (topProds.length === 0) {
                contGrafTop.innerHTML = '<div class="p-3 text-center text-secondary">Sin productos vendidos en este rango.</div>';
                contTablaTop.innerHTML = '<div class="p-3 text-center text-secondary">Sin datos disponibles.</div>';
            } else {
                const maxUds = Math.max(...topProds.map(p => Number(p.unidades_vendidas)), 1);
                let htmlGrafProd = '';
                topProds.slice(0, 7).forEach(p => {
                    const pct = Math.max(5, Math.round((Number(p.unidades_vendidas) / maxUds) * 100));
                    htmlGrafProd += `
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold text-light">${esc(p.nombre)} <span class="badge bg-secondary">${esc(p.categoria)}</span></span>
                                <span class="fw-bold text-info">${p.unidades_vendidas} uds. (${monedaMXN(p.ingresos_producto)})</span>
                            </div>
                            <div class="progress bg-dark" style="height: 10px;">
                                <div class="progress-bar bg-primary" style="width: ${pct}%"></div>
                            </div>
                        </div>
                    `;
                });
                contGrafTop.innerHTML = htmlGrafProd;

                let filasTop = '';
                topProds.forEach(p => {
                    filasTop += `
                        <tr>
                            <td><code>${esc(p.cod_barras)}</code></td>
                            <td class="fw-semibold">${esc(p.nombre)}</td>
                            <td><span class="badge bg-secondary">${esc(p.categoria)}</span></td>
                            <td class="text-center fw-bold text-info">${p.unidades_vendidas}</td>
                            <td class="text-end fw-bold">${monedaMXN(p.ingresos_producto)}</td>
                            <td class="text-center">${p.existencias_actuales}</td>
                        </tr>
                    `;
                });
                contTablaTop.innerHTML = `
                    <table class="table table-bordered table-hover table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th class="text-center">Vendidos</th>
                                <th class="text-end">Ingresos</th>
                                <th class="text-center">Stock actual</th>
                            </tr>
                        </thead>
                        <tbody>${filasTop}</tbody>
                    </table>
                `;
            }

            // 3. Métodos de pago
            const metodos = data.metodos_pago || [];
            const contGrafMP = document.getElementById('graficaMetodosPago');
            const contTablaMP = document.getElementById('tablaMetodosPago');
            if (metodos.length === 0) {
                contGrafMP.innerHTML = '';
                contTablaMP.innerHTML = '<div class="p-3 text-center text-secondary">Sin registros de pago.</div>';
            } else {
                let htmlBarrasMP = '';
                let filasMP = '';
                metodos.forEach(m => {
                    htmlBarrasMP += `
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>${esc(m.metodo_detalle)} (${m.cantidad_operaciones} op.)</span>
                                <span class="text-info fw-bold">${m.porcentaje}%</span>
                            </div>
                            <div class="progress bg-dark" style="height: 8px;">
                                <div class="progress-bar bg-info" style="width: ${Math.max(4, m.porcentaje)}%"></div>
                            </div>
                        </div>
                    `;
                    filasMP += `
                        <tr>
                            <td class="fw-semibold">${esc(m.metodo_detalle)}</td>
                            <td class="text-center">${m.cantidad_operaciones}</td>
                            <td class="text-end fw-bold text-info">${monedaMXN(m.total_monto)}</td>
                            <td class="text-end">${m.porcentaje}%</td>
                        </tr>
                    `;
                });
                contGrafMP.innerHTML = htmlBarrasMP;
                contTablaMP.innerHTML = `
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Método / Banco</th>
                                <th class="text-center">Operaciones</th>
                                <th class="text-end">Monto</th>
                                <th class="text-end">%</th>
                            </tr>
                        </thead>
                        <tbody>${filasMP}</tbody>
                    </table>
                `;
            }

            // 4. Ventas por empleado
            const emps = data.ventas_por_empleado || [];
            const contEmp = document.getElementById('tablaVentasEmpleado');
            if (emps.length === 0) {
                contEmp.innerHTML = '<div class="p-3 text-center text-secondary">Sin ventas por empleado en este periodo.</div>';
            } else {
                let filasEmp = '';
                emps.forEach(e => {
                    filasEmp += `
                        <tr>
                            <td class="fw-semibold">${esc(e.nombre_empleado)}</td>
                            <td class="text-center">${e.total_operaciones}</td>
                            <td class="text-center">${e.unidades_vendidas}</td>
                            <td class="text-end fw-bold text-info">${monedaMXN(e.total_ingresos)}</td>
                        </tr>
                    `;
                });
                contEmp.innerHTML = `
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Empleado</th>
                                <th class="text-center">Ventas</th>
                                <th class="text-center">Unidades</th>
                                <th class="text-end">Ingresos generados</th>
                            </tr>
                        </thead>
                        <tbody>${filasEmp}</tbody>
                    </table>
                `;
            }

            // 5. Compras por cliente
            const clis = data.compras_por_cliente || [];
            const contCli = document.getElementById('tablaComprasCliente');
            if (clis.length === 0) {
                contCli.innerHTML = '<div class="p-3 text-center text-secondary">Sin compras de clientes en este periodo.</div>';
            } else {
                let filasCli = '';
                clis.forEach(c => {
                    filasCli += `
                        <tr>
                            <td class="fw-semibold">${esc(c.nombre_cliente)}</td>
                            <td class="text-center">${c.total_compras}</td>
                            <td class="text-center">${c.unidades_compradas}</td>
                            <td class="text-end fw-bold text-info">${monedaMXN(c.total_gastado)}</td>
                        </tr>
                    `;
                });
                contCli.innerHTML = `
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th class="text-center">Operaciones</th>
                                <th class="text-center">Unidades</th>
                                <th class="text-end">Total comprado</th>
                            </tr>
                        </thead>
                        <tbody>${filasCli}</tbody>
                    </table>
                `;
            }

            // 6. Devoluciones en el periodo
            const devs = data.devoluciones_detalle || [];
            const contDev = document.getElementById('tablaDevolucionesReporte');
            if (devs.length === 0) {
                contDev.innerHTML = '<div class="p-3 text-center text-secondary">No hay devoluciones registradas en este periodo.</div>';
            } else {
                let filasDev = '';
                devs.forEach(d => {
                    filasDev += `
                        <tr>
                            <td class="fw-bold text-info">${esc(d.folio_devolucion)}</td>
                            <td><code>${esc(d.folio_venta)}</code></td>
                            <td>${esc(d.nombre_producto)} (x${d.cantidad})</td>
                            <td>${esc(d.nombre_cliente)}</td>
                            <td class="text-end text-warning fw-bold">${monedaMXN(d.importe)}</td>
                            <td><span class="badge bg-secondary">${esc(d.estado)}</span></td>
                        </tr>
                    `;
                });
                contDev.innerHTML = `
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Venta</th>
                                <th>Producto</th>
                                <th>Cliente</th>
                                <th class="text-end">Importe</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>${filasDev}</tbody>
                    </table>
                `;
            }

            // 7. Garantías en el periodo
            const gars = data.garantias_detalle || [];
            const contGar = document.getElementById('tablaGarantiasReporte');
            if (gars.length === 0) {
                contGar.innerHTML = '<div class="p-3 text-center text-secondary">No hay garantías registradas en este periodo.</div>';
            } else {
                let filasGar = '';
                gars.forEach(g => {
                    filasGar += `
                        <tr>
                            <td class="fw-bold text-info">${esc(g.folio_garantia)}</td>
                            <td><code>${esc(g.folio_venta)}</code></td>
                            <td>${esc(g.nombre_producto)}</td>
                            <td>${esc(g.nombre_cliente)}</td>
                            <td>${esc(g.fecha_vencimiento)}</td>
                            <td><span class="badge bg-info text-dark">${esc(g.estado)}</span></td>
                        </tr>
                    `;
                });
                contGar.innerHTML = `
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Venta</th>
                                <th>Producto</th>
                                <th>Cliente</th>
                                <th>Vencimiento</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>${filasGar}</tbody>
                    </table>
                `;
            }

            // 7b. Transferencias bancarias en el periodo
            const trfs = data.transferencias_detalle || [];
            const contTrf = document.getElementById('tablaTransferenciasReporte');
            if (contTrf) {
                if (trfs.length === 0) {
                    contTrf.innerHTML = '<div class="p-3 text-center text-secondary">No hay transferencias bancarias registradas en este periodo.</div>';
                } else {
                    let filasTrf = '';
                    trfs.forEach(t => {
                        const badgeEst = t.estado === 'Confirmada' ? 'bg-success' : (t.estado === 'Rechazada' ? 'bg-danger' : 'bg-warning text-dark');
                        filasTrf += `
                            <tr>
                                <td class="fw-bold text-info">${esc(t.folio_venta)}</td>
                                <td>${esc(t.nombre_cliente)}</td>
                                <td>${esc(t.banco_origen)} (**** ${esc(t.ultimos_cuatro)})</td>
                                <td><code>${esc(t.referencia_pago)}</code></td>
                                <td class="text-end fw-bold">${monedaMXN(t.importe)}</td>
                                <td><span class="badge ${badgeEst}">${esc(t.estado)}</span></td>
                            </tr>
                        `;
                    });
                    contTrf.innerHTML = `
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Cliente</th>
                                    <th>Banco</th>
                                    <th>Referencia</th>
                                    <th class="text-end">Importe</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>${filasTrf}</tbody>
                        </table>
                    `;
                }
            }

            // 7c. Productos defectuosos / reservados / en revisión
            const defs = data.productos_defectuosos || [];
            const contDef = document.getElementById('tablaDefectuososReporte');
            if (contDef) {
                if (defs.length === 0) {
                    contDef.innerHTML = '<div class="p-3 text-center text-secondary">No hay productos defectuosos, reservados o en revisión actualmente.</div>';
                } else {
                    let filasDef = '';
                    defs.forEach(p => {
                        filasDef += `
                            <tr>
                                <td><code>${esc(p.cod_barras)}</code></td>
                                <td class="fw-semibold">${esc(p.nombre)}</td>
                                <td class="text-center"><span class="badge bg-success">${p.cantidad}</span></td>
                                <td class="text-center"><span class="badge bg-warning text-dark">${p.stock_reservado}</span></td>
                                <td class="text-center"><span class="badge bg-danger">${p.stock_defectuoso}</span></td>
                                <td class="text-center"><span class="badge bg-info text-dark">${p.stock_revision}</span></td>
                            </tr>
                        `;
                    });
                    contDef.innerHTML = `
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th class="text-center">Disp.</th>
                                    <th class="text-center">Reserv.</th>
                                    <th class="text-center">Defect.</th>
                                    <th class="text-center">Rev.</th>
                                </tr>
                            </thead>
                            <tbody>${filasDef}</tbody>
                        </table>
                    `;
                }
            }

            // 7d. Movimientos de inventario
            const movs = data.movimientos_inventario || [];
            const contMov = document.getElementById('tablaMovimientosInvReporte');
            if (contMov) {
                if (movs.length === 0) {
                    contMov.innerHTML = '<div class="p-3 text-center text-secondary">No hay movimientos de inventario registrados en este periodo.</div>';
                } else {
                    let filasMov = '';
                    movs.forEach(m => {
                        filasMov += `
                            <tr>
                                <td><small>${esc(m.fecha_movimiento)}</small></td>
                                <td><span class="badge bg-secondary">${esc(m.tipo_movimiento)}</span></td>
                                <td class="fw-semibold">${esc(m.nombre_producto)}</td>
                                <td class="text-center fw-bold">${m.cantidad}</td>
                                <td class="text-center">${m.stock_disponible_anterior} → <strong>${m.stock_disponible_nuevo}</strong></td>
                                <td><small>${esc(m.condicion_producto || '-')}</small></td>
                                <td><code>${esc(m.referencia_folio || '-')}</code></td>
                                <td><small>${esc(m.nombre_usuario)}</small></td>
                            </tr>
                        `;
                    });
                    contMov.innerHTML = `
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cant.</th>
                                    <th class="text-center">Stock Disp.</th>
                                    <th>Condición</th>
                                    <th>Folio</th>
                                    <th>Usuario</th>
                                </tr>
                            </thead>
                            <tbody>${filasMov}</tbody>
                        </table>
                    `;
                }
            }

            // 8. Operaciones detalladas
            const ops = data.operaciones_detalle || [];
            const contOps = document.getElementById('tablaOperacionesReporte');
            if (ops.length === 0) {
                contOps.innerHTML = '<div class="p-3 text-center text-secondary">No hay operaciones en el periodo seleccionado.</div>';
            } else {
                let filasOps = '';
                ops.forEach(o => {
                    let pagoTxt = '';
                    if (o.metodo_pago === 'efectivo') {
                        pagoTxt = 'Efectivo';
                    } else if (o.metodo_pago === 'transferencia') {
                        const badgeEstTrf = o.estado_transferencia === 'Confirmada' ? 'bg-success' : (o.estado_transferencia === 'Rechazada' ? 'bg-danger' : 'bg-warning text-dark');
                        pagoTxt = `Transferencia ${esc(o.banco_transferencia || '')} (**** ${esc(o.cuenta_origen_ultimos4 || '')}) <span class="badge ${badgeEstTrf}">${esc(o.estado_transferencia || '')}</span>`;
                    } else {
                        pagoTxt = `Tarjeta ${esc(o.marca_tarjeta || '')} (**** ${esc(o.ultimos_cuatro || '')})`;
                    }
                    filasOps += `
                        <tr>
                            <td class="fw-bold text-info">
                                ${esc(o.folio)}
                                ${Number(o.es_simulacion) === 1 ? '<span class="badge bg-secondary ms-1">Histórico</span>' : ''}
                            </td>
                            <td>${esc(o.fecha_operacion)}</td>
                            <td>${esc(o.nombre_empleado)}</td>
                            <td>${esc(o.nombre_cliente)}</td>
                            <td><small>${esc(o.resumen_productos)}</small></td>
                            <td><small>${pagoTxt}</small></td>
                            <td class="text-end fw-bold">${monedaMXN(o.monto_considerado)}${Number(o.ingreso_confirmado) === 0 ? '<small class="d-block text-warning">No contabilizado</small>' : ''}</td>
                            <td class="text-center no-print">
                                <a href="ticket.php?id=${o.id_venta}" target="_blank" class="btn btn-outline-info btn-sm py-0">Ticket 80mm</a>
                            </td>
                        </tr>
                    `;
                });
                contOps.innerHTML = `
                    <table class="table table-bordered table-hover table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Fecha y hora</th>
                                <th>Empleado</th>
                                <th>Cliente</th>
                                <th>Productos</th>
                                <th>Método de pago</th>
                                <th class="text-end">Total</th>
                                <th class="text-center no-print">Ticket</th>
                            </tr>
                        </thead>
                        <tbody>${filasOps}</tbody>
                    </table>
                `;
            }

            // 9. Bitácora
            const contBit = document.getElementById('tablaBitacoraReporte');
            if (contBit) {
                const bits = data.bitacora_reciente || [];
                if (bits.length === 0) {
                    contBit.innerHTML = '<div class="p-3 text-center text-secondary">Sin registros en bitácora.</div>';
                } else {
                    let filasBit = '';
                    bits.forEach(b => {
                        filasBit += `
                            <tr>
                                <td><small>${esc(b.fecha_registro)}</small></td>
                                <td><span class="badge bg-secondary">${esc(b.modulo)}</span></td>
                                <td>${esc(b.nombre_usuario)} <small class="text-secondary">(${esc(b.rol)})</small></td>
                                <td class="fw-semibold text-info">${esc(b.accion)}</td>
                                <td><small>${esc(b.descripcion)}</small></td>
                                <td><code>${esc(b.referencia_folio || '-')}</code></td>
                            </tr>
                        `;
                    });
                    contBit.innerHTML = `
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Módulo</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Detalle</th>
                                    <th>Referencia</th>
                                </tr>
                            </thead>
                            <tbody>${filasBit}</tbody>
                        </table>
                    `;
                }
            }
        }

        renderizarVistaReporte(window.REPORTE_INICIAL);
    </script>
</body>
</html>
