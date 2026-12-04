<?php
require_once "seguridad.php";
require_once "conexion.php";
require_once __DIR__ . "/esquema_v4.php";

asegurarEsquemaV4($conn);

$rolActual = $_SESSION['rol'] ?? 'usuario';
$esStaff = in_array($rolActual, ['administrador', 'empleado'], true);
$nombreSesion = $_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario';
$cfgBanco = obtenerConfiguracionSistema($conn);
$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS PC | Transferencias Bancarias</title>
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
                    <a class="btn btn-outline-info btn-sm" href="reportes.php">Reportes</a>
                <?php } else { ?>
                    <a class="btn btn-outline-info btn-sm" href="compras.php">Comprar productos</a>
                <?php } ?>
                <a class="btn btn-outline-info btn-sm" href="devoluciones.php">Devoluciones</a>
                <a class="btn btn-outline-info btn-sm" href="garantias.php">Garantías</a>
                <a class="btn btn-outline-light btn-sm" href="panel.php">Panel</a>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-4 py-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h1 class="page-title mb-0">
                <?php echo $esStaff ? 'Verificación de Transferencias Bancarias' : 'Mis Pagos por Transferencia Bancaria'; ?>
            </h1>
            <span class="badge badge-moneda px-3 py-2">
                Verificación manual y control de inventario reservado
            </span>
        </div>

        <div id="mensaje"></div>

        <!-- Datos bancarios de NEXUS PC para realizar transferencias -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="mb-3">Datos bancarios oficiales de NEXUS PC para transferencias</h5>
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="p-3 rounded bg-dark border border-secondary h-100">
                            <small class="text-secondary d-block">Beneficiario</small>
                            <div class="fw-bold text-white" id="datoBeneficiario"><?php echo htmlspecialchars($cfgBanco['banco_beneficiario']); ?></div>
                            <button type="button" class="btn btn-outline-info btn-sm py-0 mt-2" onclick="copiarTextoBanco('datoBeneficiario')">Copiar</button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded bg-dark border border-secondary h-100">
                            <small class="text-secondary d-block">Banco receptor</small>
                            <div class="fw-bold text-info" id="datoBancoRec"><?php echo htmlspecialchars($cfgBanco['banco_receptor']); ?></div>
                            <button type="button" class="btn btn-outline-info btn-sm py-0 mt-2" onclick="copiarTextoBanco('datoBancoRec')">Copiar</button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded bg-dark border border-secondary h-100">
                            <small class="text-secondary d-block">CLABE interbancaria (18 dígitos)</small>
                            <div class="fw-bold text-info" id="datoClabe"><?php echo htmlspecialchars($cfgBanco['banco_clabe']); ?></div>
                            <button type="button" class="btn btn-outline-info btn-sm py-0 mt-2" onclick="copiarTextoBanco('datoClabe')">Copiar CLABE</button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded bg-dark border border-secondary h-100">
                            <small class="text-secondary d-block">Número de cuenta</small>
                            <div class="fw-bold text-white" id="datoCuenta"><?php echo htmlspecialchars($cfgBanco['banco_cuenta']); ?></div>
                            <button type="button" class="btn btn-outline-info btn-sm py-0 mt-2" onclick="copiarTextoBanco('datoCuenta')">Copiar cuenta</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros y tabla de transferencias -->
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h5 class="mb-0">Historial y estado de transferencias</h5>
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="cargarTransferencias()">
                        Actualizar listado
                    </button>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" id="filtroTrfBusqueda" class="form-control form-control-sm" placeholder="Buscar por folio, referencia, banco o cliente...">
                    </div>
                    <div class="col-md-4">
                        <select id="filtroTrfEstado" class="form-select form-select-sm">
                            <option value="">Todos los estados</option>
                            <option value="Pendiente de pago">Pendiente de pago</option>
                            <option value="Pendiente de verificación">Pendiente de verificación</option>
                            <option value="Confirmada">Confirmada</option>
                            <option value="Rechazada">Rechazada</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-primary btn-sm w-100" onclick="cargarTransferencias()">Filtrar</button>
                    </div>
                </div>

                <div class="table-responsive" id="contenedorTablaTransferencias">
                    <div class="p-4 text-center text-secondary">Cargando transferencias...</div>
                </div>
            </div>
        </div>

    </main>

    <script>
        window.ES_STAFF_TRF = <?php echo $esStaff ? 'true' : 'false'; ?>;

        function mostrarAlertaTrf(msg, tipo = 'info') {
            document.getElementById('mensaje').innerHTML = `<div class="alert alert-${tipo}">${msg}</div>`;
        }

        function copiarTextoBanco(idElem) {
            const el = document.getElementById(idElem);
            if (!el) return;
            const txt = el.textContent.trim();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(txt).then(() => {
                    mostrarAlertaTrf(`Dato copiado al portapapeles: <strong>${txt}</strong>`, 'info');
                });
            }
        }

        function badgeEstadoTrf(estado) {
            const mapa = {
                'Pendiente de pago': 'bg-warning text-dark',
                'Pendiente de verificación': 'bg-info text-dark',
                'Confirmada': 'bg-success',
                'Rechazada': 'bg-danger'
            };
            return `<span class="badge ${mapa[estado] || 'bg-secondary'}">${estado}</span>`;
        }

        function cargarTransferencias() {
            const busq = encodeURIComponent(document.getElementById('filtroTrfBusqueda').value.trim());
            const est = encodeURIComponent(document.getElementById('filtroTrfEstado').value);

            fetch(`api.php?accion=listar_transferencias&busqueda=${busq}&estado=${est}`)
                .then(r => r.json())
                .then(data => {
                    const cont = document.getElementById('contenedorTablaTransferencias');
                    const lista = data.transferencias || [];
                    if (lista.length === 0) {
                        cont.innerHTML = '<div class="p-4 text-center text-secondary">No hay transferencias bancarias registradas con estos criterios.</div>';
                        return;
                    }

                    let filas = '';
                    lista.forEach(t => {
                        const esPendiente = (t.estado === 'Pendiente de pago' || t.estado === 'Pendiente de verificación');
                        const compLink = t.comprobante_archivo
                            ? `<a href="${t.comprobante_archivo}" target="_blank" class="btn btn-outline-info btn-sm py-0">Ver comprobante</a>`
                            : '<span class="text-secondary small">Sin archivo adjunto</span>';

                        let columnaAccion = '';
                        if (window.ES_STAFF_TRF) {
                            if (esPendiente) {
                                columnaAccion = `
                                    <div class="d-flex flex-column gap-1">
                                        <input type="text" id="obs_trf_${t.id_transferencia}" class="form-control form-control-sm" placeholder="Nota de verificación...">
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-success btn-sm flex-fill py-0" onclick="verificarTransferencia(${t.id_transferencia}, 'confirmar', '${t.folio_venta}')">
                                                Confirmar pago
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm flex-fill py-0" onclick="verificarTransferencia(${t.id_transferencia}, 'rechazar', '${t.folio_venta}')">
                                                Rechazar
                                            </button>
                                        </div>
                                    </div>
                                `;
                            } else {
                                columnaAccion = `<small class="text-secondary">Verificada por: <strong>${t.nombre_verificador || 'Sistema'}</strong><br>${t.fecha_verificacion || ''}</small>`;
                            }
                        } else {
                            if (esPendiente) {
                                columnaAccion = `
                                    <form onsubmit="enviarComprobanteCliente(event, ${t.id_transferencia})" class="d-flex flex-column gap-1">
                                        <input type="text" id="ref_cli_${t.id_transferencia}" class="form-control form-control-sm" value="${(t.referencia_cliente || '').replace(/"/g, '&quot;')}" placeholder="Referencia de tu transferencia">
                                        <input type="file" id="file_cli_${t.id_transferencia}" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                        <div class="d-flex gap-1">
                                            <button type="submit" class="btn btn-primary btn-sm flex-fill py-0">Enviar comprobante</button>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0" onclick="cancelarTransferencia(${t.id_transferencia}, '${t.folio_venta}')">Cancelar</button>
                                        </div>
                                    </form>
                                `;
                            } else {
                                columnaAccion = `<a href="ticket.php?id=${t.id_venta}" target="_blank" class="btn btn-outline-info btn-sm py-0">Ver Ticket PDF</a>`;
                            }
                        }

                        filas += `
                            <tr>
                                <td class="fw-bold text-info">
                                    ${t.folio_venta}
                                    <small class="d-block text-secondary">${t.fecha_registro}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">${t.nombre_cliente}</div>
                                    <small class="text-secondary">${t.resumen_productos || ''}</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary">${t.banco_origen}</span>
                                    <small class="d-block text-secondary">${t.tipo_identificador.toUpperCase()} **** ${t.ultimos_cuatro}</small>
                                </td>
                                <td>
                                    <div><small class="text-secondary">Ref. pedido:</small> <code>${t.referencia_pago}</code></div>
                                    <div><small class="text-secondary">Ref. bancaria:</small> <span class="text-light">${t.referencia_cliente || 'No capturada'}</span></div>
                                    <div class="mt-1">${compLink}</div>
                                </td>
                                <td class="fw-bold text-info text-end">$${Number(t.importe).toFixed(2)} MXN</td>
                                <td>
                                    ${badgeEstadoTrf(t.estado)}
                                    ${Number(t.inventario_reservado) === 1 ? '<span class="badge bg-secondary d-block mt-1">Stock reservado</span>' : ''}
                                </td>
                                <td style="min-width: 220px;">${columnaAccion}</td>
                            </tr>
                        `;
                    });

                    cont.innerHTML = `
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Folio / Fecha</th>
                                    <th>Cliente y Productos</th>
                                    <th>Banco Origen</th>
                                    <th>Referencias y Comprobante</th>
                                    <th class="text-end">Importe</th>
                                    <th>Estado</th>
                                    <th>${window.ES_STAFF_TRF ? 'Verificación' : 'Acciones'}</th>
                                </tr>
                            </thead>
                            <tbody>${filas}</tbody>
                        </table>
                    `;
                });
        }

        function verificarTransferencia(idTransferencia, accion, folio) {
            const textoConfirm = accion === 'confirmar'
                ? `¿Confirmas que se recibió el depósito bancario de la operación ${folio}? Esta acción validará el pago como ingreso confirmado.`
                : `¿Seguro que deseas RECHAZAR la transferencia de ${folio}? Las unidades reservadas se liberarán automáticamente al inventario disponible.`;

            if (!confirm(textoConfirm)) {
                return;
            }

            const obs = document.getElementById('obs_trf_' + idTransferencia)?.value.trim() || '';

            fetch('api.php?accion=verificar_transferencia', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_transferencia: idTransferencia,
                    accion_verificacion: accion,
                    observaciones: obs
                })
            })
            .then(r => r.json())
            .then(data => {
                mostrarAlertaTrf(data.message, data.success ? 'success' : 'danger');
                if (data.success) {
                    cargarTransferencias();
                }
            });
        }

        function enviarComprobanteCliente(e, idTransferencia) {
            e.preventDefault();
            const fd = new FormData();
            fd.append('id_transferencia', String(idTransferencia));
            fd.append('referencia_cliente', document.getElementById('ref_cli_' + idTransferencia).value.trim());
            const archivo = document.getElementById('file_cli_' + idTransferencia).files[0];
            if (archivo) {
                fd.append('comprobante', archivo);
            }

            fetch('api.php?accion=adjuntar_comprobante_transferencia', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                mostrarAlertaTrf(data.message, data.success ? 'success' : 'danger');
                if (data.success) {
                    cargarTransferencias();
                }
            });
        }

        function cancelarTransferencia(idTransferencia, folio) {
            if (!confirm(`¿Deseas cancelar el pago pendiente de ${folio}? Se liberarán las unidades reservadas.`)) {
                return;
            }
            fetch('api.php?accion=cancelar_transferencia_pendiente', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_transferencia: idTransferencia })
            })
            .then(r => r.json())
            .then(data => {
                mostrarAlertaTrf(data.message, data.success ? 'success' : 'danger');
                if (data.success) {
                    cargarTransferencias();
                }
            });
        }

        document.getElementById('filtroTrfBusqueda').addEventListener('input', cargarTransferencias);
        document.getElementById('filtroTrfEstado').addEventListener('change', cargarTransferencias);
        cargarTransferencias();
    </script>
</body>
</html>
