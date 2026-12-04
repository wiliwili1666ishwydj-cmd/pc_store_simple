<?php

require_once "seguridad.php";
soloUsuario();
require_once "conexion.php";
require_once __DIR__ . "/esquema_v4.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$alias = $_SESSION['alias'] ?? '';
$nombreCliente = $_SESSION['usuario'] ?? $alias;
$rolActual = $_SESSION['rol'] ?? 'usuario';
$esStaff = in_array($rolActual, ['administrador', 'empleado'], true);
$cfgBanco = obtenerConfiguracionSistema($conn);

// Precargar catálogo inicial de productos desde la base de datos
$productosIniciales = [];
$resProd = $conn->query("
    SELECT
        id_producto,
        cod_barras,
        nombre,
        cantidad,
        proveedor,
        especificaciones,
        fecha_caducidad,
        costo_compra,
        costo_venta
    FROM productos
    ORDER BY id_producto DESC
");
if ($resProd) {
    while ($fila = $resProd->fetch_assoc()) {
        $productosIniciales[] = $fila;
    }
}

$versionCss = @filemtime(__DIR__ . '/css/estilos.css') ?: time();
$versionJs = @filemtime(__DIR__ . '/js/funciones.js') ?: time();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>NEXUS PC | Comprar productos</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="css/estilos.css?v=<?php echo $versionCss; ?>">

</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container">

            <a class="navbar-brand" href="panel.php">
                NEXUS PC
            </a>

            <div class="d-flex align-items-center gap-2">
                <span class="navbar-text d-none d-md-inline me-2">
                    Cliente: <strong><?php echo htmlspecialchars($nombreCliente); ?></strong>
                </span>
                <a class="btn btn-outline-info btn-sm" href="productos.php">
                    Catálogo
                </a>
                <a class="btn btn-outline-info btn-sm" href="transferencias.php">
                    Mis transferencias
                </a>
                <a class="btn btn-outline-info btn-sm" href="devoluciones.php">
                    Mis devoluciones
                </a>
                <a class="btn btn-outline-info btn-sm" href="garantias.php">
                    Mis garantías
                </a>
                <?php if ($esStaff) { ?>
                    <a class="btn btn-outline-info btn-sm" href="reportes.php">
                        Reportes
                    </a>
                <?php } ?>
                <a class="btn btn-outline-light btn-sm" href="panel.php">
                    Volver al panel
                </a>
            </div>

        </div>

    </nav>

    <main class="container py-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h2 class="page-title mb-0">
                Comprar productos
            </h2>
            <span class="badge badge-moneda px-3 py-2">
                Tienda en línea · Precios en MXN
            </span>
        </div>

        <div id="mensaje"></div>
        <div id="confirmacionOperacion"></div>

        <div class="row g-4">

            <!-- Catálogo de tarjetas de productos para el cliente -->
            <div class="col-lg-7">

                <div class="card shadow-sm h-100">

                    <div class="card-body">

                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                            <h5 class="mb-0">Catálogo de componentes</h5>
                            <button
                                type="button"
                                class="btn btn-outline-info btn-sm"
                                onclick="cargarCatalogoCompras()">
                                Actualizar catálogo
                            </button>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="buscarProducto" class="form-label mb-0">
                                    Filtrar por nombre, especificaciones o código
                                </label>
                                <small id="contadorResultadosProductos" class="text-info fw-semibold"></small>
                            </div>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="buscarProducto"
                                    class="form-control"
                                    autocomplete="off"
                                    placeholder="Busca componentes (ej. teclado mecanico, mouse, ssd)...">
                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    onclick="ejecutarBusquedaProductos()">
                                    Buscar
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    onclick="limpiarBusquedaProductos()">
                                    Ver todos
                                </button>
                            </div>
                        </div>

                        <div
                            class="row g-3"
                            id="catalogoProductosCliente">
                            <?php foreach ($productosIniciales as $prod) {
                                $existencias = (int)$prod['cantidad'];
                                $sinStock = $existencias <= 0;
                                $idP = (int)$prod['id_producto'];
                            ?>
                                <div class="col-md-6">
                                    <div class="producto-card h-100 d-flex flex-column justify-content-between p-3">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <h6 class="fw-bold text-white mb-0"><?php echo htmlspecialchars((string)$prod['nombre']); ?></h6>
                                                <?php if ($sinStock) { ?>
                                                    <span class="badge bg-danger">Agotado</span>
                                                <?php } else { ?>
                                                    <span class="badge bg-success"><?php echo $existencias; ?> disponibles</span>
                                                <?php } ?>
                                            </div>
                                            <div class="small text-secondary mb-2">
                                                Código: <code><?php echo htmlspecialchars((string)$prod['cod_barras']); ?></code>
                                            </div>
                                            <p class="small text-light mb-3">
                                                <?php echo htmlspecialchars((string)($prod['especificaciones'] ?: 'Componente de computación garantizado.')); ?>
                                            </p>
                                        </div>
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-secondary small">Precio unitario:</span>
                                                <span class="fs-5 fw-bold text-info">$<?php echo number_format((float)$prod['costo_venta'], 2, '.', ','); ?> MXN</span>
                                            </div>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">Cant.</span>
                                                <input
                                                    type="number"
                                                    id="cant_prod_<?php echo $idP; ?>"
                                                    class="form-control text-center"
                                                    value="1"
                                                    min="1"
                                                    max="<?php echo max(1, $existencias); ?>"
                                                    <?php echo $sinStock ? 'disabled' : ''; ?>>
                                                <button
                                                    type="button"
                                                    class="btn btn-primary"
                                                    onclick="agregarAlCarrito(<?php echo $idP; ?>)"
                                                    <?php echo $sinStock ? 'disabled' : ''; ?>>
                                                    Agregar al carrito
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                    </div>

                </div>

            </div>

            <!-- Carrito del cliente, revisión del pedido y pago simulado -->
            <div class="col-lg-5">

                <div class="card shadow-sm">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Mi carrito de compra</h5>
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm"
                                onclick="vaciarCarrito()">
                                Vaciar carrito
                            </button>
                        </div>

                        <div
                            class="table-responsive mb-3"
                            id="contenedorCarrito">
                        </div>

                        <!-- Resumen de revisión del pedido antes de pagar -->
                        <div class="resumen-total-box p-3 mb-3">
                            <h6 class="text-info fw-bold mb-2">Revisión del pedido</h6>
                            <div id="resumenRevisionPedido" class="small text-secondary mb-2">
                                No hay productos seleccionados.
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary fw-semibold">Total de unidades:</span>
                                <span id="totalArticulos" class="fw-bold">0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="text-secondary fw-semibold">Subtotal productos:</span>
                                <span id="subtotalOperacionTexto" class="fw-semibold">$0.00 MXN</span>
                            </div>
                            <div id="filaCargoExtraTarjeta" class="d-flex justify-content-between align-items-center mt-1 d-none">
                                <span id="etiquetaCargoExtraTarjeta" class="text-warning fw-semibold">Cargo extra tarjeta (0.00%):</span>
                                <span id="montoCargoExtraTarjeta" class="text-warning fw-bold">+$0.00 MXN</span>
                            </div>
                            <hr class="border-secondary my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-5 fw-bold">TOTAL DE COMPRA:</span>
                                <span id="totalOperacionTexto" class="fs-4 fw-bold text-info">$0.00 MXN</span>
                            </div>
                        </div>

                        <form id="formPagoCompra" novalidate>

                            <div class="mb-3">
                                <label for="metodoPago" class="form-label">
                                    Método de pago
                                </label>
                                <select id="metodoPago" class="form-select" required>
                                    <option value="tarjeta">Tarjeta bancaria</option>
                                    <option value="transferencia">Transferencia bancaria (SPEI)</option>
                                </select>
                            </div>

                            <div id="bloqueTarjeta" class="pago-box p-3 mb-3">
                                <h6 class="text-white fw-bold mb-2">
                                    Datos de pago con tarjeta bancaria
                                </h6>

                                <div class="aviso-simulacion mb-3">
                                    <strong>Identificación bancaria automática:</strong> El sistema detecta el banco por los primeros 4 dígitos y calcula el cargo por procesamiento:
                                    <div class="small mt-1 text-secondary">
                                        • <strong>0.08% extra:</strong> <code>1000</code> Banorte, <code>1100</code> BBVA, <code>1110</code> Banamex<br>
                                        • <strong>0.10% extra:</strong> <code>1111</code> Banco Azteca, <code>1112</code> Santander, <code>1122</code> American Express<br>
                                        • <strong>0.15% extra:</strong> <code>1123</code> Otro
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="numeroTarjeta" class="form-label mb-0">
                                            Número de tarjeta
                                        </label>
                                        <span id="badgeMarcaTarjeta" class="badge bg-secondary">
                                            Sin detectar
                                        </span>
                                    </div>
                                    <input
                                        type="text"
                                        id="numeroTarjeta"
                                        class="form-control"
                                        maxlength="19"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        placeholder="0000-0000-0000-0000"
                                        required>
                                    <div id="feedbackNumeroTarjeta" class="small mt-1"></div>
                                </div>

                                <div class="mb-2">
                                    <label for="titularTarjeta" class="form-label">
                                        Nombre del titular
                                    </label>
                                    <input
                                        type="text"
                                        id="titularTarjeta"
                                        class="form-control"
                                        autocomplete="off"
                                        value="<?php echo htmlspecialchars($nombreCliente); ?>"
                                        placeholder="Nombre del titular"
                                        required>
                                </div>

                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="vencimientoTarjeta" class="form-label">
                                            Vencimiento (MM/AA)
                                        </label>
                                        <input
                                            type="text"
                                            id="vencimientoTarjeta"
                                            class="form-control"
                                            maxlength="7"
                                            autocomplete="off"
                                            placeholder="12/28"
                                            required>
                                    </div>
                                    <div class="col-6">
                                        <label for="cvvTarjeta" class="form-label">
                                            CVV
                                        </label>
                                        <input
                                            type="password"
                                            id="cvvTarjeta"
                                            class="form-control"
                                            maxlength="4"
                                            autocomplete="off"
                                            placeholder="123"
                                            required>
                                    </div>
                                </div>

                                <div id="feedbackExtraTarjeta" class="small mt-2"></div>
                            </div>

                            <!-- Apartado de pago mediante Transferencia Bancaria -->
                            <div id="bloqueTransferencia" class="pago-box p-3 mb-3 d-none">
                                <h6 class="text-white fw-bold mb-2">
                                    Pago mediante Transferencia Bancaria (SPEI)
                                </h6>

                                <div class="aviso-simulacion mb-3">
                                    <strong>Realiza tu transferencia a la cuenta oficial de NEXUS PC:</strong>
                                    <div class="small mt-2 d-flex flex-column gap-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>Beneficiario: <strong id="trfBeneficiario"><?php echo htmlspecialchars($cfgBanco['banco_beneficiario']); ?></strong></span>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0" onclick="copiarDatoBancario('trfBeneficiario')">Copiar</button>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>Banco receptor: <strong id="trfBancoReceptor"><?php echo htmlspecialchars($cfgBanco['banco_receptor']); ?></strong></span>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0" onclick="copiarDatoBancario('trfBancoReceptor')">Copiar</button>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>CLABE: <code id="trfClabeDestino"><?php echo htmlspecialchars($cfgBanco['banco_clabe']); ?></code></span>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0" onclick="copiarDatoBancario('trfClabeDestino')">Copiar CLABE</button>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>Importe exacto: <strong id="trfImporteExacto" class="text-info">$0.00 MXN</strong></span>
                                            <span>Ref. sugerida: <code id="trfReferenciaSugerida">NX-SPEI</code></span>
                                        </div>
                                    </div>
                                    <div class="small text-warning mt-2">
                                        Tus artículos quedarán reservados mientras nuestro equipo verifica y confirma tu transferencia. No se solicita NIP, CVV ni contraseñas bancarias.
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="cuentaTransferencia" class="form-label mb-0">
                                            Tarjeta (16 dígitos) o CLABE origen (18 dígitos)
                                        </label>
                                        <span id="badgeBancoTransferencia" class="badge bg-secondary">
                                            Sin detectar
                                        </span>
                                    </div>
                                    <input
                                        type="text"
                                        id="cuentaTransferencia"
                                        class="form-control"
                                        maxlength="22"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        placeholder="16 dígitos (0000-0000-0000-0000) o CLABE 18 dígitos">
                                    <div id="feedbackTransferencia" class="small mt-1"></div>
                                </div>

                                <div class="mb-2">
                                    <label for="titularTransferencia" class="form-label">
                                        Nombre del titular ordenante
                                    </label>
                                    <input
                                        type="text"
                                        id="titularTransferencia"
                                        class="form-control"
                                        autocomplete="off"
                                        value="<?php echo htmlspecialchars($nombreCliente); ?>"
                                        placeholder="Nombre de quien realiza la transferencia">
                                </div>

                                <div class="mb-2">
                                    <label for="referenciaTransferencia" class="form-label">
                                        Referencia o clave de rastreo (opcional si se adjunta después)
                                    </label>
                                    <input
                                        type="text"
                                        id="referenciaTransferencia"
                                        class="form-control"
                                        maxlength="60"
                                        autocomplete="off"
                                        placeholder="Ej. SPEI2026120188912">
                                </div>

                                <div class="mb-1">
                                    <label for="comprobanteTransferencia" class="form-label">
                                        Adjuntar comprobante de transferencia (JPG, PNG, WEBP o PDF)
                                    </label>
                                    <input
                                        type="file"
                                        id="comprobanteTransferencia"
                                        class="form-control form-control-sm"
                                        accept=".jpg,.jpeg,.png,.webp,.pdf">
                                </div>
                            </div>

                            <button
                                type="submit"
                                id="btnConfirmarOperacion"
                                class="btn btn-primary w-100 py-2">
                                Finalizar compra
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

        <!-- Historial privado de compras del cliente -->
        <div class="card shadow-sm mt-4">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Mi historial de compras y comprobantes</h5>
                    <button
                        type="button"
                        class="btn btn-outline-info btn-sm"
                        onclick="cargarHistorialCompras()">
                        Actualizar historial
                    </button>
                </div>

                <div
                    class="table-responsive"
                    id="tablaHistorialCompras">
                </div>

            </div>

        </div>

    </main>

    <script>
        window.PRODUCTOS_INICIALES = <?php echo json_encode($productosIniciales, JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="js/funciones.js?v=<?php echo $versionJs; ?>"></script>

</body>

</html>
