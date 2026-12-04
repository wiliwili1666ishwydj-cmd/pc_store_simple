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
    <title>NEXUS PC | Módulo de Garantías</title>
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
                    <a class="btn btn-outline-info btn-sm" href="devoluciones.php">Devoluciones</a>
                    <a class="btn btn-outline-info btn-sm" href="reportes.php">Reportes</a>
                <?php } else { ?>
                    <a class="btn btn-outline-info btn-sm" href="compras.php">Comprar</a>
                    <a class="btn btn-outline-info btn-sm" href="transferencias.php">Mis transferencias</a>
                    <a class="btn btn-outline-info btn-sm" href="devoluciones.php">Mis devoluciones</a>
                <?php } ?>
                <a class="btn btn-outline-light btn-sm" href="panel.php">Panel</a>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-4 py-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h1 class="page-title mb-0">Módulo de Garantías y Soporte Técnico</h1>
            <span class="badge badge-moneda px-3 py-2">
                Reparación, reemplazo con verificación de stock, reembolso y comprobantes PDF
            </span>
        </div>

        <div id="mensaje"></div>

        <!-- Verificador rápido de vigencia -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="mb-2">Consultar vigencia de garantía de un producto vendido</h5>
                <div class="input-group mb-2">
                    <input type="text" id="inputVerificarVigencia" class="form-control" placeholder="Escribe el folio de venta (ej. V-000010, C-000012), código de barras o nombre del producto...">
                    <button type="button" class="btn btn-primary" onclick="verificarVigenciaGarantia()">
                        Verificar vigencia
                    </button>
                </div>
                <div id="resultadoVigenciaGarantia"></div>
            </div>
        </div>

        <div class="row g-4">

            <!-- Formulario de solicitud -->
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3">
                            <?php echo $esStaff ? 'Registrar solicitud de garantía' : 'Solicitar garantía de mi compra'; ?>
                        </h5>

                        <form id="formGarantia" novalidate>
                            <div class="mb-3">
                                <label for="garVentaSelect" class="form-label">1. Venta / compra confirmada</label>
                                <select id="garVentaSelect" class="form-select" required>
                                    <option value="">Cargando ventas...</option>
                                </select>
                                <small id="infoClienteGarantia" class="text-info d-block mt-1"></small>
                            </div>

                            <div class="mb-3">
                                <label for="garDetalleSelect" class="form-label">2. Producto en garantía</label>
                                <select id="garDetalleSelect" class="form-select" required disabled>
                                    <option value="">Selecciona primero una venta...</option>
                                </select>
                                <div id="infoVigenciaProductoGar" class="small mt-1"></div>
                            </div>

                            <div class="mb-3">
                                <label for="garDescripcionFalla" class="form-label">Descripción detallada de la falla</label>
                                <textarea id="garDescripcionFalla" class="form-control" rows="2" placeholder="Describe el síntoma o falla presentada..." required></textarea>
                            </div>

                            <?php if ($esStaff) { ?>
                                <div class="mb-3">
                                    <label for="garCondicion" class="form-label">Condición física recibida</label>
                                    <select id="garCondicion" class="form-select">
                                        <option value="Defectuoso" selected>Defectuoso (Inventario defectuoso)</option>
                                        <option value="Dañado">Dañado</option>
                                        <option value="En revisión">En revisión</option>
                                        <option value="No apto para venta">No apto para venta</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="garResolucion" class="form-label">Tipo de resolución</label>
                                    <select id="garResolucion" class="form-select">
                                        <option value="Pendiente">Pendiente de diagnóstico</option>
                                        <option value="Reparación">Reparación del producto</option>
                                        <option value="Reemplazo">Reemplazo del producto</option>
                                        <option value="Reembolso">Reembolso</option>
                                        <option value="Rechazo justificado">Rechazo justificado</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="garEstado" class="form-label">Estado de la garantía</label>
                                    <select id="garEstado" class="form-select">
                                        <option value="Pendiente">Pendiente</option>
                                        <option value="En revisión">En revisión</option>
                                        <option value="En reparación">En reparación</option>
                                        <option value="Aprobada">Aprobada</option>
                                        <option value="Producto reemplazado">Producto reemplazado</option>
                                        <option value="Rechazada">Rechazada</option>
                                        <option value="Finalizada">Finalizada</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="garSolucion" class="form-label">Solución técnica aplicada</label>
                                    <input type="text" id="garSolucion" class="form-control" placeholder="Diagnóstico, reparación o reemplazo...">
                                </div>
                            <?php } ?>

                            <div class="mb-3">
                                <label for="garObservaciones" class="form-label">Observaciones</label>
                                <input type="text" id="garObservaciones" class="form-control" placeholder="Accesorios entregados, número de serie...">
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Registrar solicitud de garantía
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Historial y gestión -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                            <h5 class="mb-0">
                                <?php echo $esStaff ? 'Historial y resolución de garantías' : 'Seguimiento de mis solicitudes de garantía'; ?>
                            </h5>
                            <button type="button" class="btn btn-outline-info btn-sm" onclick="cargarGarantias()">
                                Actualizar lista
                            </button>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <input type="text" id="filtroGarBusqueda" class="form-control form-control-sm" placeholder="Buscar por folio, venta, cliente, producto o falla...">
                            </div>
                            <div class="col-md-3">
                                <select id="filtroGarEstado" class="form-select form-select-sm">
                                    <option value="">Todos los estados</option>
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="En revisión">En revisión</option>
                                    <option value="En reparación">En reparación</option>
                                    <option value="Aprobada">Aprobada</option>
                                    <option value="Producto reemplazado">Producto reemplazado</option>
                                    <option value="Finalizada">Finalizada</option>
                                    <option value="Rechazada">Rechazada</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" id="filtroGarInicio" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <input type="date" id="filtroGarFin" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-primary btn-sm w-100" onclick="cargarGarantias()">Filtrar</button>
                            </div>
                        </div>

                        <div class="table-responsive" id="contenedorTablaGarantias">
                            <div class="p-3 text-center text-secondary">Cargando garantías...</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </main>

    <script>
        window.ES_STAFF_GARANTIAS = <?php echo $esStaff ? 'true' : 'false'; ?>;
        let catalogoVentasGar = [];

        function mostrarAlertaGarantia(texto, tipo = 'info') {
            const div = document.getElementById('mensaje');
            if (div) div.innerHTML = `<div class="alert alert-${tipo}">${texto}</div>`;
        }

        function badgeEstadoGarantia(estado) {
            const mapa = {
                'Pendiente': 'bg-warning text-dark',
                'En revisión': 'bg-info text-dark',
                'En reparación': 'bg-primary',
                'Aprobada': 'bg-info text-dark',
                'Producto reemplazado': 'bg-success',
                'Finalizada': 'bg-success',
                'Rechazada': 'bg-danger'
            };
            return `<span class="badge ${mapa[estado] || 'bg-secondary'}">${estado}</span>`;
        }

        function verificarVigenciaGarantia() {
            const termino = document.getElementById('inputVerificarVigencia').value.trim();
            const cont = document.getElementById('resultadoVigenciaGarantia');
            if (!termino) {
                cont.innerHTML = '<div class="text-warning small">Ingresa un folio de venta o nombre de producto para consultar.</div>';
                return;
            }

            fetch('api.php?accion=consultar_vigencia_garantia&folio=' + encodeURIComponent(termino))
                .then(r => r.json())
                .then(data => {
                    const lista = data.resultados || [];
                    if (lista.length === 0) {
                        cont.innerHTML = '<div class="alert alert-secondary py-2 mb-0 small">No se encontraron artículos vendidos que coincidan con la búsqueda.</div>';
                        return;
                    }

                    let html = '<div class="table-responsive mt-2"><table class="table table-sm table-bordered align-middle mb-0"><thead><tr><th>Venta</th><th>Cliente</th><th>Producto</th><th>Fecha Compra</th><th>Cobertura</th><th>Vencimiento</th><th>Estado Vigencia</th></tr></thead><tbody>';
                    lista.forEach(item => {
                        const badgeVig = item.vigente
                            ? `<span class="badge bg-success">VIGENTE (${item.dias_restantes} días restantes)</span>`
                            : `<span class="badge bg-danger">VENCIDA</span>`;
                        html += `
                            <tr>
                                <td><code>${item.folio}</code></td>
                                <td>${item.nombre_cliente}</td>
                                <td>${item.nombre_producto} (x${item.cantidad})</td>
                                <td>${item.fecha_operacion}</td>
                                <td>${item.meses_garantia} meses</td>
                                <td>${item.fecha_vencimiento}</td>
                                <td>${badgeVig}</td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table></div>';
                    cont.innerHTML = html;
                });
        }

        function cargarVentasParaGarantia() {
            fetch('api.php?accion=ventas_para_postventa')
                .then(r => r.json())
                .then(data => {
                    catalogoVentasGar = data.ventas || [];
                    const selectV = document.getElementById('garVentaSelect');
                    let opts = '<option value="">-- Selecciona un folio de venta --</option>';
                    catalogoVentasGar.forEach(v => {
                        opts += `<option value="${v.id_venta}">${v.folio} | ${v.fecha_operacion} | Cliente: ${v.nombre_cliente}</option>`;
                    });
                    selectV.innerHTML = opts;
                });
        }

        function actualizarDetallesVentaGarantia() {
            const idVenta = Number(document.getElementById('garVentaSelect').value);
            const selectDet = document.getElementById('garDetalleSelect');
            const infoCli = document.getElementById('infoClienteGarantia');
            const infoVig = document.getElementById('infoVigenciaProductoGar');

            if (!idVenta) {
                selectDet.innerHTML = '<option value="">Selecciona primero una venta...</option>';
                selectDet.disabled = true;
                if (infoCli) infoCli.textContent = '';
                if (infoVig) infoVig.innerHTML = '';
                return;
            }

            const venta = catalogoVentasGar.find(v => Number(v.id_venta) === idVenta);
            if (!venta) return;

            if (infoCli) infoCli.textContent = `Cliente: ${venta.nombre_cliente} · Fecha de compra: ${venta.fecha_operacion}`;

            let opts = '<option value="">-- Selecciona el producto --</option>';
            (venta.detalles || []).forEach(d => {
                const estVig = d.garantia_vigente ? `Vigente hasta ${d.fecha_vencimiento_garantia}` : `Vencida el ${d.fecha_vencimiento_garantia}`;
                opts += `<option value="${d.id_detalle}" data-venc="${d.fecha_vencimiento_garantia}" data-vigente="${d.garantia_vigente ? '1' : '0'}" data-dias="${d.dias_restantes_garantia}" data-meses="${d.meses_garantia}">${d.nombre_producto} (${estVig})</option>`;
            });

            selectDet.innerHTML = opts;
            selectDet.disabled = false;
            mostrarInfoVigenciaSeleccionada();
        }

        function mostrarInfoVigenciaSeleccionada() {
            const selectDet = document.getElementById('garDetalleSelect');
            const infoVig = document.getElementById('infoVigenciaProductoGar');
            const opt = selectDet.options[selectDet.selectedIndex];

            if (!opt || !opt.value) {
                infoVig.innerHTML = '';
                return;
            }

            const vigente = opt.getAttribute('data-vigente') === '1';
            const venc = opt.getAttribute('data-venc');
            const dias = opt.getAttribute('data-dias');
            const meses = opt.getAttribute('data-meses');

            infoVig.innerHTML = vigente
                ? `<span class="text-info">✓ Garantía <strong>VIGENTE</strong> (${meses} meses · vence ${venc} · ${dias} días restantes).</span>`
                : `<span class="text-danger">⚠ Garantía <strong>VENCIDA</strong> el ${venc}.</span>`;
        }

        function cargarGarantias() {
            const busqueda = encodeURIComponent(document.getElementById('filtroGarBusqueda').value.trim());
            const estado = encodeURIComponent(document.getElementById('filtroGarEstado').value);
            const inicio = encodeURIComponent(document.getElementById('filtroGarInicio').value);
            const fin = encodeURIComponent(document.getElementById('filtroGarFin').value);

            fetch(`api.php?accion=listar_garantias&busqueda=${busqueda}&estado=${estado}&fecha_inicio=${inicio}&fecha_fin=${fin}`)
                .then(r => r.json())
                .then(data => {
                    const cont = document.getElementById('contenedorTablaGarantias');
                    const lista = data.garantias || [];
                    if (lista.length === 0) {
                        cont.innerHTML = '<div class="p-4 text-center text-secondary">No se encontraron registros de garantía con los filtros seleccionados.</div>';
                        return;
                    }

                    let filas = '';
                    lista.forEach(g => {
                        const badgeVig = g.garantia_vigente
                            ? `<span class="badge bg-success">Vigente (${g.fecha_vencimiento})</span>`
                            : `<span class="badge bg-danger">Vencida (${g.fecha_vencimiento})</span>`;

                        const badgeStock = Number(g.inventario_descontado) === 1
                            ? `<span class="badge bg-info text-dark d-block mt-1">Stock -${g.cantidad} reemplazo</span>`
                            : (Number(g.inventario_defectuoso_registrado) === 1 ? `<span class="badge bg-danger d-block mt-1">${g.condicion_producto} (No vendible)</span>` : '');

                        const esResuelta = (['Producto reemplazado', 'Finalizada', 'Rechazada'].includes(g.estado) && g.folio_comprobante);
                        const botonesComp = esResuelta
                            ? `
                                <div class="mt-2 d-flex flex-wrap gap-1">
                                    <a href="comprobante.php?tipo=garantia&id=${g.id_garantia}&vista=html" target="_blank" class="btn btn-outline-info btn-sm py-0">Ver comprobante</a>
                                    <a href="comprobante.php?tipo=garantia&id=${g.id_garantia}&descargar=1" class="btn btn-primary btn-sm py-0">PDF</a>
                                </div>
                              `
                            : '';

                        let accionesStaff = '';
                        if (window.ES_STAFF_GARANTIAS) {
                            accionesStaff = `
                                <td style="min-width: 235px;">
                                    <select id="est_gar_${g.id_garantia}" class="form-select form-select-sm mb-1">
                                        <option value="Pendiente" ${g.estado === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                                        <option value="En revisión" ${g.estado === 'En revisión' ? 'selected' : ''}>En revisión</option>
                                        <option value="En reparación" ${g.estado === 'En reparación' ? 'selected' : ''}>En reparación</option>
                                        <option value="Aprobada" ${g.estado === 'Aprobada' ? 'selected' : ''}>Aprobada</option>
                                        <option value="Producto reemplazado" ${g.estado === 'Producto reemplazado' ? 'selected' : ''}>Producto reemplazado</option>
                                        <option value="Finalizada" ${g.estado === 'Finalizada' ? 'selected' : ''}>Finalizada</option>
                                        <option value="Rechazada" ${g.estado === 'Rechazada' ? 'selected' : ''}>Rechazada</option>
                                    </select>
                                    <select id="res_gar_${g.id_garantia}" class="form-select form-select-sm mb-1">
                                        <option value="Pendiente" ${g.tipo_resolucion === 'Pendiente' ? 'selected' : ''}>Resolución: Pendiente</option>
                                        <option value="Reparación" ${g.tipo_resolucion === 'Reparación' ? 'selected' : ''}>Resolución: Reparación</option>
                                        <option value="Reemplazo" ${g.tipo_resolucion === 'Reemplazo' ? 'selected' : ''}>Resolución: Reemplazo (Stock: ${g.stock_disponible_producto})</option>
                                        <option value="Reembolso" ${g.tipo_resolucion === 'Reembolso' ? 'selected' : ''}>Resolución: Reembolso</option>
                                        <option value="Rechazo justificado" ${g.tipo_resolucion === 'Rechazo justificado' ? 'selected' : ''}>Resolución: Rechazo justificado</option>
                                    </select>
                                    <input type="text" id="sol_gar_${g.id_garantia}" class="form-control form-control-sm mb-1" value="${(g.solucion_aplicada || '').replace(/"/g, '&quot;')}" placeholder="Solución aplicada...">
                                    <button type="button" class="btn btn-primary btn-sm w-100 py-0" onclick="actualizarGarantia(${g.id_garantia}, '${g.folio_garantia}')">
                                        Guardar resolución
                                    </button>
                                </td>
                            `;
                        }

                        filas += `
                            <tr>
                                <td class="fw-bold text-info">
                                    ${g.folio_garantia}
                                    <small class="d-block text-secondary">${g.tipo_resolucion || ''}</small>
                                </td>
                                <td>
                                    <code>${g.folio_venta}</code>
                                    <small class="d-block text-secondary">Compra: ${g.fecha_compra.substring(0, 10)}</small>
                                    ${badgeVig}
                                </td>
                                <td>
                                    ${g.nombre_cliente}
                                    <small class="d-block text-secondary">Resp: ${g.nombre_empleado}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">${g.nombre_producto}</div>
                                    <small class="text-warning d-block">Falla: ${g.descripcion_falla}</small>
                                    <small class="text-info d-block">Solución: ${g.solucion_aplicada || 'En proceso'}</small>
                                    ${botonesComp}
                                </td>
                                <td>${badgeEstadoGarantia(g.estado)}${badgeStock}</td>
                                ${accionesStaff}
                            </tr>
                        `;
                    });

                    cont.innerHTML = `
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Folio / Res.</th>
                                    <th>Venta / Vigencia</th>
                                    <th>Cliente / Resp.</th>
                                    <th>Producto, Falla y Comprobante</th>
                                    <th>Estado</th>
                                    ${window.ES_STAFF_GARANTIAS ? '<th>Actualizar resolución</th>' : ''}
                                </tr>
                            </thead>
                            <tbody>${filas}</tbody>
                        </table>
                    `;
                });
        }

        function actualizarGarantia(idGarantia, folio) {
            const estado = document.getElementById('est_gar_' + idGarantia).value;
            const tipoRes = document.getElementById('res_gar_' + idGarantia).value;
            const solucion = document.getElementById('sol_gar_' + idGarantia).value.trim();

            if (['Producto reemplazado', 'Finalizada', 'Rechazada'].includes(estado)) {
                if (!confirm(`¿Confirmas actualizar la garantía ${folio} a "${estado}" (${tipoRes})?`)) return;
            }

            fetch('api.php?accion=actualizar_estado_garantia', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_garantia: idGarantia,
                    estado: estado,
                    tipo_resolucion: tipoRes,
                    condicion_producto: 'Defectuoso',
                    solucion_aplicada: solucion
                })
            })
            .then(r => r.json())
            .then(data => {
                let htmlMsg = data.message;
                if (data.success && data.comprobante_url) {
                    htmlMsg += ` <a href="${data.comprobante_url}&vista=html" target="_blank" class="btn btn-sm btn-primary ms-2">Ver comprobante PDF</a>`;
                }
                mostrarAlertaGarantia(htmlMsg, data.success ? 'success' : 'danger');
                if (data.success) {
                    cargarGarantias();
                    cargarVentasParaGarantia();
                }
            });
        }

        document.getElementById('garVentaSelect').addEventListener('change', actualizarDetallesVentaGarantia);
        document.getElementById('garDetalleSelect').addEventListener('change', mostrarInfoVigenciaSeleccionada);
        document.getElementById('filtroGarBusqueda').addEventListener('input', cargarGarantias);
        document.getElementById('filtroGarEstado').addEventListener('change', cargarGarantias);

        document.getElementById('formGarantia').addEventListener('submit', function(e) {
            e.preventDefault();
            const idVenta = Number(document.getElementById('garVentaSelect').value);
            const idDetalle = Number(document.getElementById('garDetalleSelect').value);
            const falla = document.getElementById('garDescripcionFalla').value.trim();
            const obs = document.getElementById('garObservaciones').value.trim();
            const estElem = document.getElementById('garEstado');
            const solElem = document.getElementById('garSolucion');
            const resElem = document.getElementById('garResolucion');
            const condElem = document.getElementById('garCondicion');

            if (!idVenta || !idDetalle) {
                mostrarAlertaGarantia('Selecciona una venta y el producto para la garantía.', 'warning');
                return;
            }
            if (falla.length < 5) {
                mostrarAlertaGarantia('Describe detalladamente la falla presentada.', 'warning');
                return;
            }

            fetch('api.php?accion=registrar_garantia', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_venta: idVenta,
                    id_detalle: idDetalle,
                    cantidad: 1,
                    descripcion_falla: falla,
                    estado: estElem ? estElem.value : 'Pendiente',
                    tipo_resolucion: resElem ? resElem.value : 'Pendiente',
                    condicion_producto: condElem ? condElem.value : 'En revisión',
                    solucion_aplicada: solElem ? solElem.value.trim() : '',
                    observaciones: obs
                })
            })
            .then(r => r.json())
            .then(data => {
                let htmlMsg = data.message;
                if (data.success && data.comprobante_url) {
                    htmlMsg += ` <a href="${data.comprobante_url}&vista=html" target="_blank" class="btn btn-sm btn-primary ms-2">Ver comprobante PDF</a>`;
                }
                mostrarAlertaGarantia(htmlMsg, data.success ? 'success' : 'danger');
                if (data.success) {
                    document.getElementById('formGarantia').reset();
                    document.getElementById('garDetalleSelect').disabled = true;
                    document.getElementById('infoVigenciaProductoGar').innerHTML = '';
                    cargarGarantias();
                    cargarVentasParaGarantia();
                }
            });
        });

        cargarVentasParaGarantia();
        cargarGarantias();
    </script>
</body>
</html>
