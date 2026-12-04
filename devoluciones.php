<?php
require_once "seguridad.php";
require_once "conexion.php";
require_once __DIR__ . "/esquema_v4.php";

asegurarEsquemaV4($conn);
ejecutarSeederSimulacionNoviembre2026($conn);

$rolActual = $_SESSION['rol'] ?? 'usuario';
$esStaff = in_array($rolActual, ['administrador', 'empleado'], true);
$nombreSesion = $_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario';
$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS PC | Módulo de Devoluciones y Reemplazos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo $versionCss; ?>">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php">NEXUS PC</a>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="navbar-text me-2">
                    <?php echo htmlspecialchars($nombreSesion); ?> · <strong><?php echo htmlspecialchars($rolActual); ?></strong>
                </span>
                <?php if ($esStaff) { ?>
                    <a class="btn btn-outline-info btn-sm" href="ventas.php">Ventas</a>
                    <a class="btn btn-outline-info btn-sm" href="transferencias.php">Transferencias</a>
                    <a class="btn btn-outline-info btn-sm" href="garantias.php">Garantías</a>
                    <a class="btn btn-outline-info btn-sm" href="reportes.php">Reportes</a>
                <?php } else { ?>
                    <a class="btn btn-outline-info btn-sm" href="compras.php">Comprar</a>
                    <a class="btn btn-outline-info btn-sm" href="transferencias.php">Mis transferencias</a>
                    <a class="btn btn-outline-info btn-sm" href="garantias.php">Mis garantías</a>
                <?php } ?>
                <a class="btn btn-outline-light btn-sm" href="panel.php">Panel</a>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-4 py-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h1 class="page-title mb-0">Módulo de Devoluciones y Reemplazos</h1>
            <span class="badge badge-moneda px-3 py-2">
                Control de condición física, inventario y comprobantes PDF
            </span>
        </div>

        <div id="mensaje"></div>

        <div class="row g-4">

            <!-- Formulario de registro -->
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3">
                            <?php echo $esStaff ? 'Registrar devolución o reemplazo' : 'Solicitar devolución de compra'; ?>
                        </h5>

                        <form id="formDevolucion" novalidate>
                            <div class="mb-3">
                                <label for="devVentaSelect" class="form-label">1. Venta / compra confirmada</label>
                                <select id="devVentaSelect" class="form-select" required>
                                    <option value="">Cargando operaciones...</option>
                                </select>
                                <small id="infoClienteVentaDev" class="text-info d-block mt-1"></small>
                            </div>

                            <div class="mb-3">
                                <label for="devDetalleSelect" class="form-label">2. Producto de la compra</label>
                                <select id="devDetalleSelect" class="form-select" required disabled>
                                    <option value="">Selecciona primero una venta...</option>
                                </select>
                                <small id="infoDisponibilidadDev" class="text-secondary d-block mt-1"></small>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="devCantidad" class="form-label">Cantidad</label>
                                    <input type="number" id="devCantidad" class="form-control" min="1" value="1" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Importe</label>
                                    <div id="devImporteCalculado" class="form-control bg-dark text-info fw-bold">$0.00 MXN</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="devTipoResolucion" class="form-label">Tipo de operación</label>
                                <select id="devTipoResolucion" class="form-select" onchange="sincronizarCamposResolucionDev()">
                                    <option value="Reembolso">Devolución de dinero (Reembolso)</option>
                                    <option value="Reemplazo">Reemplazo de producto</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="devCondicionProducto" class="form-label">Condición física del producto</label>
                                <select id="devCondicionProducto" class="form-select" onchange="sincronizarCondicionInventarioDev()">
                                    <option value="Buenas condiciones">Buenas condiciones (Apto para venta)</option>
                                    <option value="Defectuoso">Defectuoso (NO ingresa a stock disponible)</option>
                                    <option value="Dañado">Dañado (NO ingresa a stock disponible)</option>
                                    <option value="En revisión">En revisión técnica</option>
                                    <option value="No apto para venta">No apto para venta</option>
                                </select>
                            </div>

                            <div id="bloqueMetodoReembolsoDev" class="mb-3">
                                <label for="devMetodoReembolso" class="form-label">Método de reembolso</label>
                                <select id="devMetodoReembolso" class="form-select">
                                    <option value="Efectivo">Efectivo</option>
                                    <option value="Transferencia bancaria">Transferencia bancaria</option>
                                    <option value="Reverso a tarjeta">Reverso a tarjeta</option>
                                    <option value="Nota de crédito">Nota de crédito</option>
                                </select>
                            </div>

                            <div id="bloqueProductoReemplazoDev" class="mb-3 d-none">
                                <label for="devProductoReemplazo" class="form-label">Producto entregado como reemplazo</label>
                                <select id="devProductoReemplazo" class="form-select"></select>
                                <small id="infoDiferenciaReemplazoDev" class="text-warning d-block mt-1"></small>
                            </div>

                            <div class="mb-3">
                                <label for="devMotivo" class="form-label">Motivo de la devolución o cambio</label>
                                <input type="text" id="devMotivo" class="form-control" placeholder="Ej. Producto defectuoso, cambio de modelo..." required>
                            </div>

                            <?php if ($esStaff) { ?>
                                <div class="mb-3">
                                    <label for="devEstado" class="form-label">Estado de la operación</label>
                                    <select id="devEstado" class="form-select">
                                        <option value="Pendiente">Pendiente</option>
                                        <option value="Aprobada">Aprobada</option>
                                        <option value="Completada" selected>Completada (Genera comprobante PDF)</option>
                                        <option value="Rechazada">Rechazada</option>
                                    </select>
                                </div>
                            <?php } ?>

                            <div class="mb-3">
                                <label for="devObservaciones" class="form-label">Observaciones adicionales</label>
                                <textarea id="devObservaciones" class="form-control" rows="2" placeholder="Empaque, número de serie, notas de inspección..."></textarea>
                            </div>

                            <button type="submit" id="btnGuardarDevolucion" class="btn btn-primary w-100">
                                Registrar operación
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Historial de devoluciones -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                            <h5 class="mb-0">Historial de devoluciones, reemplazos y comprobantes</h5>
                            <button type="button" class="btn btn-outline-info btn-sm" onclick="cargarDevoluciones()">
                                Actualizar lista
                            </button>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <input type="text" id="filtroDevBusqueda" class="form-control form-control-sm" placeholder="Buscar por folio, venta, cliente o producto...">
                            </div>
                            <div class="col-md-3">
                                <select id="filtroDevEstado" class="form-select form-select-sm">
                                    <option value="">Todos los estados</option>
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="Aprobada">Aprobada</option>
                                    <option value="Completada">Completada</option>
                                    <option value="Rechazada">Rechazada</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" id="filtroDevInicio" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <input type="date" id="filtroDevFin" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-primary btn-sm w-100" onclick="cargarDevoluciones()">Filtrar</button>
                            </div>
                        </div>

                        <div class="table-responsive" id="contenedorTablaDevoluciones">
                            <div class="p-3 text-center text-secondary">Cargando registros...</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </main>

    <script>
        window.ES_STAFF_POSTVENTA = <?php echo $esStaff ? 'true' : 'false'; ?>;
        let catalogoVentasPostventa = [];
        let catalogoProductosReemplazo = [];

        function mostrarMensajePostventa(texto, tipo = 'info') {
            const div = document.getElementById('mensaje');
            if (div) div.innerHTML = `<div class="alert alert-${tipo}">${texto}</div>`;
        }

        function badgeEstadoDevolucion(estado) {
            const mapa = {
                'Pendiente': 'bg-warning text-dark',
                'Aprobada': 'bg-info text-dark',
                'Completada': 'bg-success',
                'Rechazada': 'bg-danger'
            };
            return `<span class="badge ${mapa[estado] || 'bg-secondary'}">${estado}</span>`;
        }

        function sincronizarCamposResolucionDev() {
            const tipo = document.getElementById('devTipoResolucion').value;
            const bReem = document.getElementById('bloqueMetodoReembolsoDev');
            const bProdRep = document.getElementById('bloqueProductoReemplazoDev');
            if (tipo === 'Reemplazo') {
                bReem.classList.add('d-none');
                bProdRep.classList.remove('d-none');
                actualizarDiferenciaReemplazo();
            } else {
                bReem.classList.remove('d-none');
                bProdRep.classList.add('d-none');
            }
        }

        function sincronizarCondicionInventarioDev() {
            // Informativo visual si el producto no es apto para venta
        }

        function cargarVentasParaDevolucion() {
            fetch('api.php?accion=ventas_para_postventa')
                .then(r => r.json())
                .then(data => {
                    catalogoVentasPostventa = data.ventas || [];
                    catalogoProductosReemplazo = data.productos || [];

                    const selectV = document.getElementById('devVentaSelect');
                    let opts = '<option value="">-- Selecciona un folio de venta --</option>';
                    catalogoVentasPostventa.forEach(v => {
                        opts += `<option value="${v.id_venta}">${v.folio} | ${v.fecha_operacion} | Cliente: ${v.nombre_cliente} ($${Number(v.total).toFixed(2)})</option>`;
                    });
                    selectV.innerHTML = opts;

                    const selectPR = document.getElementById('devProductoReemplazo');
                    let optsPR = '<option value="0">-- Mismo producto comprado --</option>';
                    catalogoProductosReemplazo.forEach(p => {
                        optsPR += `<option value="${p.id_producto}" data-precio="${p.costo_venta}" data-stock="${p.cantidad}">${p.nombre} (Disp: ${p.cantidad} · $${Number(p.costo_venta).toFixed(2)})</option>`;
                    });
                    selectPR.innerHTML = optsPR;
                });
        }

        function actualizarDetallesVentaSeleccionada() {
            const idVenta = Number(document.getElementById('devVentaSelect').value);
            const selectDet = document.getElementById('devDetalleSelect');
            const infoCli = document.getElementById('infoClienteVentaDev');

            if (!idVenta) {
                selectDet.innerHTML = '<option value="">Selecciona primero una venta...</option>';
                selectDet.disabled = true;
                if (infoCli) infoCli.textContent = '';
                actualizarImporteEstimadoDev();
                return;
            }

            const venta = catalogoVentasPostventa.find(v => Number(v.id_venta) === idVenta);
            if (!venta) return;

            if (infoCli) {
                infoCli.textContent = `Cliente: ${venta.nombre_cliente} · Empleado: ${venta.nombre_empleado} · Pago original: ${venta.metodo_pago}`;
            }

            let opts = '<option value="">-- Selecciona el producto --</option>';
            (venta.detalles || []).forEach(d => {
                const disp = Number(d.cantidad_disponible_devolver);
                const textoDisp = disp > 0 ? `(Elegibles: ${disp} de ${d.cantidad} · Stock tienda: ${d.stock_disponible_actual})` : '(Sin unidades elegibles)';
                opts += `<option value="${d.id_detalle}" data-idprod="${d.id_producto}" data-precio="${d.precio_unitario}" data-disp="${disp}" ${disp <= 0 ? 'disabled' : ''}>${d.nombre_producto} - $${Number(d.precio_unitario).toFixed(2)} ${textoDisp}</option>`;
            });

            selectDet.innerHTML = opts;
            selectDet.disabled = false;
            actualizarImporteEstimadoDev();
        }

        function actualizarImporteEstimadoDev() {
            const selectDet = document.getElementById('devDetalleSelect');
            const inputCant = document.getElementById('devCantidad');
            const divImp = document.getElementById('devImporteCalculado');
            const infoDisp = document.getElementById('infoDisponibilidadDev');

            const opt = selectDet.options[selectDet.selectedIndex];
            if (!opt || !opt.value) {
                divImp.textContent = '$0.00 MXN';
                if (infoDisp) infoDisp.textContent = '';
                return;
            }

            const precio = Number(opt.getAttribute('data-precio') || 0);
            const maxDisp = Number(opt.getAttribute('data-disp') || 1);
            inputCant.max = maxDisp;
            if (Number(inputCant.value) > maxDisp) inputCant.value = maxDisp;
            const cant = Math.max(1, Number(inputCant.value || 1));
            divImp.textContent = '$' + (precio * cant).toFixed(2) + ' MXN';
            if (infoDisp) infoDisp.textContent = `Máximo elegible para devolución o reemplazo: ${maxDisp} unidad(es).`;
            actualizarDiferenciaReemplazo();
        }

        function actualizarDiferenciaReemplazo() {
            const infoDif = document.getElementById('infoDiferenciaReemplazoDev');
            const selectDet = document.getElementById('devDetalleSelect');
            const selectPR = document.getElementById('devProductoReemplazo');
            if (!infoDif || !selectDet || !selectPR) return;

            const optDet = selectDet.options[selectDet.selectedIndex];
            const optPR = selectPR.options[selectPR.selectedIndex];
            if (!optDet || !optDet.value || !optPR || Number(optPR.value) === 0) {
                infoDif.textContent = 'Se verificará que existan unidades disponibles del mismo producto en inventario.';
                return;
            }

            const precioOrig = Number(optDet.getAttribute('data-precio') || 0);
            const precioRep = Number(optPR.getAttribute('data-precio') || 0);
            const stockRep = Number(optPR.getAttribute('data-stock') || 0);
            const cant = Math.max(1, Number(document.getElementById('devCantidad').value || 1));
            const dif = ((precioRep - precioOrig) * cant).toFixed(2);
            infoDif.textContent = `Stock disponible del reemplazo: ${stockRep} ud(s). Diferencia de precio: $${dif} MXN.`;
        }

        function cargarDevoluciones() {
            const busqueda = encodeURIComponent(document.getElementById('filtroDevBusqueda').value.trim());
            const estado = encodeURIComponent(document.getElementById('filtroDevEstado').value);
            const inicio = encodeURIComponent(document.getElementById('filtroDevInicio').value);
            const fin = encodeURIComponent(document.getElementById('filtroDevFin').value);

            fetch(`api.php?accion=listar_devoluciones&busqueda=${busqueda}&estado=${estado}&fecha_inicio=${inicio}&fecha_fin=${fin}`)
                .then(r => r.json())
                .then(data => {
                    const cont = document.getElementById('contenedorTablaDevoluciones');
                    const lista = data.devoluciones || [];
                    if (lista.length === 0) {
                        cont.innerHTML = '<div class="p-4 text-center text-secondary">No se encontraron devoluciones con los filtros seleccionados.</div>';
                        return;
                    }

                    let filas = '';
                    lista.forEach(dev => {
                        const esReemplazo = (dev.tipo_resolucion === 'Reemplazo');
                        const tipoComp = esReemplazo ? 'reemplazo' : 'devolucion';
                        const badgeTipo = esReemplazo
                            ? '<span class="badge bg-primary">Reemplazo</span>'
                            : '<span class="badge bg-info text-dark">Reembolso</span>';

                        let badgeStock = '';
                        if (Number(dev.inventario_actualizado) === 1) {
                            badgeStock = `<span class="badge bg-success d-block mt-1">Stock +${dev.cantidad} disponible</span>`;
                        } else if (Number(dev.inventario_defectuoso_registrado) === 1) {
                            badgeStock = `<span class="badge bg-danger d-block mt-1">${dev.condicion_producto} (No vendible)</span>`;
                        } else {
                            badgeStock = `<small class="text-secondary d-block">${dev.condicion_producto || 'Pendiente'}</small>`;
                        }

                        const botonesComprobante = (dev.estado === 'Completada' && dev.folio_comprobante)
                            ? `
                                <div class="mt-2 d-flex flex-wrap gap-1">
                                    <a href="comprobante.php?tipo=${tipoComp}&id=${dev.id_devolucion}&vista=html" target="_blank" class="btn btn-outline-info btn-sm py-0">Ver comprobante</a>
                                    <a href="comprobante.php?tipo=${tipoComp}&id=${dev.id_devolucion}&descargar=1" class="btn btn-primary btn-sm py-0">PDF</a>
                                </div>
                              `
                            : '<small class="text-secondary d-block mt-1">Comprobante disponible al completar</small>';

                        let accionesStaff = '';
                        if (window.ES_STAFF_POSTVENTA) {
                            if (dev.estado === 'Completada') {
                                accionesStaff = `<td><span class="badge bg-success">Operación cerrada</span><small class="d-block text-secondary mt-1">${dev.folio_comprobante || ''}</small></td>`;
                            } else {
                                accionesStaff = `
                                    <td style="min-width: 215px;">
                                        <select id="est_dev_${dev.id_devolucion}" class="form-select form-select-sm mb-1">
                                            <option value="Pendiente" ${dev.estado === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                                            <option value="Aprobada" ${dev.estado === 'Aprobada' ? 'selected' : ''}>Aprobada</option>
                                            <option value="Completada">Completada</option>
                                            <option value="Rechazada" ${dev.estado === 'Rechazada' ? 'selected' : ''}>Rechazada</option>
                                        </select>
                                        <select id="cond_dev_${dev.id_devolucion}" class="form-select form-select-sm mb-1">
                                            <option value="Buenas condiciones" ${dev.condicion_producto === 'Buenas condiciones' ? 'selected' : ''}>Buenas condiciones</option>
                                            <option value="Defectuoso" ${dev.condicion_producto === 'Defectuoso' ? 'selected' : ''}>Defectuoso</option>
                                            <option value="Dañado" ${dev.condicion_producto === 'Dañado' ? 'selected' : ''}>Dañado</option>
                                            <option value="En revisión" ${dev.condicion_producto === 'En revisión' ? 'selected' : ''}>En revisión</option>
                                            <option value="No apto para venta" ${dev.condicion_producto === 'No apto para venta' ? 'selected' : ''}>No apto para venta</option>
                                        </select>
                                        <select id="res_dev_${dev.id_devolucion}" class="form-select form-select-sm mb-1">
                                            <option value="Reembolso" ${dev.tipo_resolucion === 'Reembolso' ? 'selected' : ''}>Reembolso</option>
                                            <option value="Reemplazo" ${dev.tipo_resolucion === 'Reemplazo' ? 'selected' : ''}>Reemplazo (Stock: ${dev.stock_disponible_producto})</option>
                                        </select>
                                        <button type="button" class="btn btn-primary btn-sm w-100 py-0" onclick="cambiarEstadoDevolucion(${dev.id_devolucion}, '${dev.folio_devolucion}')">
                                            Guardar y aplicar
                                        </button>
                                    </td>
                                `;
                            }
                        }

                        filas += `
                            <tr>
                                <td class="fw-bold text-info">
                                    ${dev.folio_devolucion}
                                    <div class="mt-1">${badgeTipo}</div>
                                </td>
                                <td><code>${dev.folio_venta}</code><small class="d-block text-secondary">${dev.fecha_devolucion}</small></td>
                                <td>${dev.nombre_cliente}<small class="d-block text-secondary">Resp: ${dev.nombre_empleado}</small></td>
                                <td>
                                    <div class="fw-semibold">${dev.nombre_producto} (x${dev.cantidad})</div>
                                    ${esReemplazo && dev.nombre_producto_reemplazo ? `<small class="text-info d-block">Reemplazo: ${dev.nombre_producto_reemplazo}</small>` : ''}
                                    <small class="text-secondary">Motivo: ${dev.motivo}</small>
                                    ${botonesComprobante}
                                </td>
                                <td class="fw-bold text-warning text-end">$${Number(dev.importe).toFixed(2)} MXN</td>
                                <td>${badgeEstadoDevolucion(dev.estado)}${badgeStock}</td>
                                ${accionesStaff}
                            </tr>
                        `;
                    });

                    cont.innerHTML = `
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Folio / Tipo</th>
                                    <th>Venta / Fecha</th>
                                    <th>Cliente / Resp.</th>
                                    <th>Producto y Comprobante</th>
                                    <th class="text-end">Importe</th>
                                    <th>Estado / Condición</th>
                                    ${window.ES_STAFF_POSTVENTA ? '<th>Gestión</th>' : ''}
                                </tr>
                            </thead>
                            <tbody>${filas}</tbody>
                        </table>
                    `;
                });
        }

        function cambiarEstadoDevolucion(idDevolucion, folio) {
            const estado = document.getElementById('est_dev_' + idDevolucion).value;
            const condicion = document.getElementById('cond_dev_' + idDevolucion).value;
            const tipoRes = document.getElementById('res_dev_' + idDevolucion).value;

            if (estado === 'Completada') {
                const msgConf = tipoRes === 'Reemplazo'
                    ? `¿Confirmas completar el REEMPLAZO ${folio}? Se verificará y descontará inventario disponible y se emitirá el comprobante oficial.`
                    : `¿Confirmas completar el REEMBOLSO ${folio} (condición: ${condicion})? Se emitirá el comprobante oficial de devolución.`;
                if (!confirm(msgConf)) return;
            }

            fetch('api.php?accion=actualizar_estado_devolucion', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_devolucion: idDevolucion,
                    estado: estado,
                    condicion_producto: condicion,
                    tipo_resolucion: tipoRes,
                    reintegrar_inventario: (condicion === 'Buenas condiciones') ? 1 : 0
                })
            })
            .then(r => r.json())
            .then(data => {
                let htmlMsg = data.message;
                if (data.success && data.comprobante_url) {
                    htmlMsg += ` <a href="${data.comprobante_url}&vista=html" target="_blank" class="btn btn-sm btn-primary ms-2">Ver comprobante PDF</a>`;
                }
                mostrarMensajePostventa(htmlMsg, data.success ? 'success' : 'danger');
                if (data.success) {
                    cargarDevoluciones();
                    cargarVentasParaDevolucion();
                }
            });
        }

        document.getElementById('devVentaSelect').addEventListener('change', actualizarDetallesVentaSeleccionada);
        document.getElementById('devDetalleSelect').addEventListener('change', actualizarImporteEstimadoDev);
        document.getElementById('devCantidad').addEventListener('input', actualizarImporteEstimadoDev);
        document.getElementById('devProductoReemplazo').addEventListener('change', actualizarDiferenciaReemplazo);
        document.getElementById('filtroDevBusqueda').addEventListener('input', cargarDevoluciones);
        document.getElementById('filtroDevEstado').addEventListener('change', cargarDevoluciones);

        document.getElementById('formDevolucion').addEventListener('submit', function(e) {
            e.preventDefault();
            const idVenta = Number(document.getElementById('devVentaSelect').value);
            const idDetalle = Number(document.getElementById('devDetalleSelect').value);
            const cantidad = Number(document.getElementById('devCantidad').value);
            const motivo = document.getElementById('devMotivo').value.trim();
            const observaciones = document.getElementById('devObservaciones').value.trim();
            const tipoResolucion = document.getElementById('devTipoResolucion').value;
            const condicion = document.getElementById('devCondicionProducto').value;
            const metodoReembolso = document.getElementById('devMetodoReembolso').value;
            const idProdReemp = Number(document.getElementById('devProductoReemplazo').value || 0);
            const estadoElem = document.getElementById('devEstado');
            const estadoVal = estadoElem ? estadoElem.value : 'Pendiente';

            if (!idVenta || !idDetalle) {
                mostrarMensajePostventa('Selecciona una venta y el producto correspondiente.', 'warning');
                return;
            }
            if (!motivo || motivo.length < 4) {
                mostrarMensajePostventa('Ingresa el motivo de la operación (mínimo 4 caracteres).', 'warning');
                return;
            }
            if (estadoVal === 'Completada') {
                if (!confirm(`¿Confirmas registrar y completar esta operación de ${tipoResolucion} (${condicion})?`)) {
                    return;
                }
            }

            fetch('api.php?accion=registrar_devolucion', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_venta: idVenta,
                    id_detalle: idDetalle,
                    cantidad: cantidad,
                    motivo: motivo,
                    tipo_resolucion: tipoResolucion,
                    condicion_producto: condicion,
                    metodo_reembolso: metodoReembolso,
                    id_producto_reemplazo: idProdReemp,
                    observaciones: observaciones,
                    estado: estadoVal,
                    reintegrar_inventario: (condicion === 'Buenas condiciones') ? 1 : 0
                })
            })
            .then(r => r.json())
            .then(data => {
                let htmlMsg = data.message;
                if (data.success && data.comprobante_url) {
                    htmlMsg += ` <a href="${data.comprobante_url}&vista=html" target="_blank" class="btn btn-sm btn-primary ms-2">Abrir comprobante oficial</a>`;
                }
                mostrarMensajePostventa(htmlMsg, data.success ? 'success' : 'danger');
                if (data.success) {
                    document.getElementById('formDevolucion').reset();
                    sincronizarCamposResolucionDev();
                    document.getElementById('devDetalleSelect').disabled = true;
                    document.getElementById('devImporteCalculado').textContent = '$0.00 MXN';
                    cargarVentasParaDevolucion();
                    cargarDevoluciones();
                }
            });
        });

        cargarVentasParaDevolucion();
        cargarDevoluciones();
    </script>
</body>
</html>
