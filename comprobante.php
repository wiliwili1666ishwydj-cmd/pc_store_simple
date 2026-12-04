<?php
/**
 * NEXUS PC - Generador oficial de comprobantes y tickets:
 * - tipo=devolucion : Comprobante de devolución de dinero (reembolso)
 * - tipo=reemplazo  : Comprobante de reemplazo de producto
 * - tipo=garantia   : Comprobante de garantía resuelta
 *
 * Modos:
 * - vista=html      : Visualización dentro del sistema con botones de Impresión y Descarga PDF
 * - (predeterminado): PDF térmico/ticket de 80 mm en línea (o descarga con &descargar=1)
 */
ob_start();

require_once __DIR__ . "/seguridad.php";
require_once __DIR__ . "/conexion.php";
require_once __DIR__ . "/esquema_v4.php";

asegurarEsquemaV4($conn);

$tipo = strtolower(trim((string)($_GET['tipo'] ?? 'devolucion')));
$id = (int)($_GET['id'] ?? 0);
$vistaHtml = (strtolower(trim((string)($_GET['vista'] ?? ''))) === 'html');
$descargar = (isset($_GET['descargar']) && (int)$_GET['descargar'] === 1);

if ($id <= 0 || !in_array($tipo, ['devolucion', 'reemplazo', 'garantia'], true)) {
    http_response_code(400);
    die("Parámetros de comprobante inválidos.");
}

$rolActual = $_SESSION['rol'] ?? '';
$idSesion = (int)($_SESSION['id'] ?? 0);

$registro = null;
$tituloDoc = '';
$subtituloDoc = '';
$folioComp = '';
$folioOperacion = '';
$folioVentaOrig = '';
$fechaOp = '';
$clienteNombre = '';
$responsableNombre = '';
$lineasDatos = [];
$observaciones = '';

if ($tipo === 'devolucion' || $tipo === 'reemplazo') {
    $stmt = $conn->prepare("
        SELECT
            dev.*,
            v.folio AS folio_venta,
            v.fecha_operacion AS fecha_venta,
            v.id_usuario AS id_usuario_venta,
            COALESCE(d.precio_unitario, 0) AS precio_unitario
        FROM devoluciones dev
        INNER JOIN ventas v ON v.id_venta = dev.id_venta
        LEFT JOIN detalle_ventas d ON d.id_detalle = dev.id_detalle
        WHERE dev.id_devolucion = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $registro = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$registro) {
        $conn->close();
        http_response_code(404);
        die("No se encontró el registro solicitado.");
    }

    if ($rolActual === 'usuario') {
        $dueno = ((int)$registro['id_cliente'] === $idSesion || (int)$registro['id_usuario_venta'] === $idSesion);
        if (!$dueno) {
            $conn->close();
            responderAccesoDenegado("No tienes permiso para consultar comprobantes de otros clientes.");
        }
    } elseif (!in_array($rolActual, ['administrador', 'empleado'], true)) {
        $conn->close();
        responderAccesoDenegado("Sin permiso para consultar comprobantes.");
    }

    if ($registro['estado'] !== 'Completada' || empty($registro['folio_comprobante'])) {
        $conn->close();
        http_response_code(400);
        die("El comprobante definitivo únicamente se genera cuando la devolución o reemplazo ha sido completada.");
    }

    $esReemplazo = (($registro['tipo_resolucion'] ?? 'Reembolso') === 'Reemplazo');
    $folioComp = (string)$registro['folio_comprobante'];
    $folioOperacion = (string)$registro['folio_devolucion'];
    $folioVentaOrig = (string)$registro['folio_venta'];
    $fechaOp = date('d/m/Y H:i:s', strtotime((string)$registro['fecha_devolucion']));
    $clienteNombre = (string)$registro['nombre_cliente'];
    $responsableNombre = (string)$registro['nombre_empleado'];
    $observaciones = (string)($registro['observaciones'] ?: 'Sin observaciones adicionales.');

    if ($esReemplazo) {
        $tituloDoc = 'COMPROBANTE DE REEMPLAZO DE PRODUCTO';
        $subtituloDoc = 'Cambio de artículo verificado en inventario';
        $difPrecio = (float)($registro['diferencia_precio'] ?? 0);
        $difTexto = ($difPrecio > 0)
            ? ('+$' . number_format($difPrecio, 2, '.', ',') . ' MXN (Diferencia cobrada)')
            : (($difPrecio < 0)
                ? ('-$' . number_format(abs($difPrecio), 2, '.', ',') . ' MXN (A favor del cliente)')
                : '$0.00 MXN (Mismo valor)');

        $lineasDatos = [
            ['Folio de comprobante', $folioComp],
            ['Folio del reemplazo', $folioOperacion],
            ['Ticket de compra original', $folioVentaOrig],
            ['Fecha y hora', $fechaOp],
            ['Cliente', $clienteNombre],
            ['Responsable', $responsableNombre],
            ['Producto devuelto', (string)$registro['nombre_producto']],
            ['Producto entregado (reemplazo)', (string)($registro['nombre_producto_reemplazo'] ?: $registro['nombre_producto'])],
            ['Cantidad reemplazada', (string)$registro['cantidad'] . ' unidad(es)'],
            ['Motivo del cambio', (string)$registro['motivo']],
            ['Condición del producto recibido', (string)$registro['condicion_producto']],
            ['Diferencia de precio', $difTexto],
            ['Estado de la operación', (string)$registro['estado']]
        ];
    } else {
        $tituloDoc = 'COMPROBANTE DE DEVOLUCIÓN DE DINERO';
        $subtituloDoc = 'Ticket oficial de reembolso autorizado';
        $precioUnit = (float)$registro['precio_unitario'];
        if ($precioUnit <= 0 && (int)$registro['cantidad'] > 0) {
            $precioUnit = round((float)$registro['importe'] / (int)$registro['cantidad'], 2);
        }

        $lineasDatos = [
            ['Folio de comprobante', $folioComp],
            ['Folio de devolución', $folioOperacion],
            ['Ticket de compra original', $folioVentaOrig],
            ['Fecha y hora', $fechaOp],
            ['Cliente', $clienteNombre],
            ['Responsable', $responsableNombre],
            ['Producto devuelto', (string)$registro['nombre_producto']],
            ['Cantidad devuelta', (string)$registro['cantidad'] . ' unidad(es)'],
            ['Precio unitario', '$' . number_format($precioUnit, 2, '.', ',') . ' MXN'],
            ['Motivo de la devolución', (string)$registro['motivo']],
            ['Condición física del producto', (string)$registro['condicion_producto']],
            ['Método de pago original', (string)($registro['metodo_pago_original'] ?: 'No especificado')],
            ['Método de reembolso', (string)($registro['metodo_reembolso'] ?: 'Efectivo')],
            ['Importe total devuelto', '$' . number_format((float)$registro['importe'], 2, '.', ',') . ' MXN'],
            ['Estado de la devolución', (string)$registro['estado']]
        ];
    }
} else {
    // tipo === 'garantia'
    $stmt = $conn->prepare("
        SELECT
            g.*,
            v.folio AS folio_venta,
            v.id_usuario AS id_usuario_venta
        FROM garantias g
        INNER JOIN ventas v ON v.id_venta = g.id_venta
        WHERE g.id_garantia = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $registro = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$registro) {
        $conn->close();
        http_response_code(404);
        die("No se encontró el registro de garantía.");
    }

    if ($rolActual === 'usuario') {
        $dueno = ((int)$registro['id_cliente'] === $idSesion || (int)$registro['id_usuario_venta'] === $idSesion);
        if (!$dueno) {
            $conn->close();
            responderAccesoDenegado("No tienes permiso para consultar comprobantes de garantía de otros clientes.");
        }
    } elseif (!in_array($rolActual, ['administrador', 'empleado'], true)) {
        $conn->close();
        responderAccesoDenegado("Sin permiso para consultar comprobantes de garantía.");
    }

    $estadosResueltos = ['Producto reemplazado', 'Finalizada', 'Rechazada'];
    if (!in_array($registro['estado'], $estadosResueltos, true) || empty($registro['folio_comprobante'])) {
        $conn->close();
        http_response_code(400);
        die("El comprobante de garantía se genera únicamente cuando la solicitud ha sido resuelta o finalizada.");
    }

    $folioComp = (string)$registro['folio_comprobante'];
    $folioOperacion = (string)$registro['folio_garantia'];
    $folioVentaOrig = (string)$registro['folio_venta'];
    $fechaOp = date('d/m/Y H:i:s', strtotime((string)$registro['fecha_solicitud']));
    $clienteNombre = (string)$registro['nombre_cliente'];
    $responsableNombre = (string)$registro['nombre_empleado'];
    $observaciones = (string)($registro['observaciones'] ?: 'Sin observaciones adicionales.');

    $tituloDoc = 'COMPROBANTE DE RESOLUCIÓN DE GARANTÍA';
    $subtituloDoc = 'Resolución: ' . (string)($registro['tipo_resolucion'] ?: $registro['estado']);

    $lineasDatos = [
        ['Folio de comprobante', $folioComp],
        ['Folio de garantía', $folioOperacion],
        ['Ticket de compra original', $folioVentaOrig],
        ['Fecha de solicitud', $fechaOp],
        ['Fecha de compra', date('d/m/Y', strtotime((string)$registro['fecha_compra']))],
        ['Vigencia de garantía', date('d/m/Y', strtotime((string)$registro['fecha_vencimiento']))],
        ['Cliente', $clienteNombre],
        ['Responsable técnico', $responsableNombre],
        ['Producto', (string)$registro['nombre_producto'] . ' (x' . (int)$registro['cantidad'] . ')'],
        ['Descripción de la falla', (string)$registro['descripcion_falla']],
        ['Condición física recibida', (string)($registro['condicion_producto'] ?: 'Defectuoso')],
        ['Tipo de resolución', (string)($registro['tipo_resolucion'] ?: $registro['estado'])],
        ['Solución aplicada', (string)($registro['solucion_aplicada'] ?: 'Atendida')]
    ];

    if (!empty($registro['nombre_producto_reemplazo'])) {
        $lineasDatos[] = ['Producto entregado (reemplazo)', (string)$registro['nombre_producto_reemplazo']];
        $difG = (float)($registro['diferencia_precio'] ?? 0);
        $lineasDatos[] = ['Diferencia de precio', '$' . number_format($difG, 2, '.', ',') . ' MXN'];
    }
    if ((float)($registro['importe_reembolso'] ?? 0) > 0) {
        $lineasDatos[] = ['Método de reembolso', (string)($registro['metodo_reembolso'] ?: 'Transferencia bancaria')];
        $lineasDatos[] = ['Importe reembolsado', '$' . number_format((float)$registro['importe_reembolso'], 2, '.', ',') . ' MXN'];
    }
    $lineasDatos[] = ['Estado de la garantía', (string)$registro['estado']];
}

$conn->close();

// ===== MODO 1: VISUALIZACIÓN DENTRO DEL SISTEMA (HTML + IMPRESIÓN + DESCARGA PDF) =====
if ($vistaHtml) {
    if (ob_get_length()) {
        ob_end_clean();
    }
    $versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>NEXUS PC | <?php echo htmlspecialchars($folioComp); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="css/estilos.css?v=<?php echo $versionCss; ?>">
        <style>
            .ticket-preview {
                max-width: 560px;
                margin: 0 auto;
                background: #0d192a;
                border: 1px solid #2b4e70;
                border-top: 4px solid #31d7ff;
                border-radius: 12px;
                padding: 28px;
            }
            .ticket-logo-mark {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 44px;
                height: 44px;
                border-radius: 10px;
                background: linear-gradient(135deg, #0d8df0, #31d7ff);
                color: #07111f;
                font-weight: 900;
                font-size: 1.15rem;
                letter-spacing: 1px;
            }
            @media print {
                body { background: #fff !important; color: #000 !important; }
                .no-print { display: none !important; }
                .ticket-preview {
                    background: #fff !important;
                    color: #000 !important;
                    border: 1px solid #999 !important;
                    box-shadow: none !important;
                }
                .ticket-preview * { color: #000 !important; }
            }
        </style>
    </head>
    <body class="py-4">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-3 no-print">
                <a href="comprobante.php?tipo=<?php echo urlencode($tipo); ?>&id=<?php echo $id; ?>&descargar=1" class="btn btn-primary btn-sm">
                    Descargar PDF
                </a>
                <a href="comprobante.php?tipo=<?php echo urlencode($tipo); ?>&id=<?php echo $id; ?>" target="_blank" class="btn btn-outline-info btn-sm">
                    Abrir PDF en pestaña
                </a>
                <button type="button" class="btn btn-outline-light btn-sm" onclick="window.print()">
                    Imprimir comprobante
                </button>
                <a href="<?php echo ($tipo === 'garantia') ? 'garantias.php' : 'devoluciones.php'; ?>" class="btn btn-secondary btn-sm">
                    Volver
                </a>
            </div>

            <div class="ticket-preview shadow">
                <div class="text-center border-bottom border-secondary pb-3 mb-3">
                    <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                        <span class="ticket-logo-mark">NX</span>
                        <div class="text-start">
                            <div class="fs-4 fw-bold text-white lh-1">NEXUS PC</div>
                            <small class="text-info">Tecnología y Componentes de Cómputo</small>
                        </div>
                    </div>
                    <h5 class="text-info fw-bold mb-1 mt-2"><?php echo htmlspecialchars($tituloDoc); ?></h5>
                    <div class="small text-secondary"><?php echo htmlspecialchars($subtituloDoc); ?></div>
                </div>

                <table class="table table-sm table-bordered align-middle mb-3">
                    <tbody>
                        <?php foreach ($lineasDatos as $par) { ?>
                            <tr>
                                <th class="w-45 text-secondary" style="width: 44%;"><?php echo htmlspecialchars($par[0]); ?></th>
                                <td class="fw-semibold text-white"><?php echo htmlspecialchars($par[1]); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <div class="p-2 rounded bg-dark border border-secondary mb-3">
                    <div class="small text-info fw-bold">Observaciones:</div>
                    <div class="small text-light"><?php echo htmlspecialchars($observaciones); ?></div>
                </div>

                <div class="text-center small text-secondary border-top border-secondary pt-3">
                    Documento oficial emitido por <strong>NEXUS PC</strong> · Folio único <code><?php echo htmlspecialchars($folioComp); ?></code><br>
                    Conserva este comprobante para cualquier aclaración posterior.
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ===== MODO 2: GENERACIÓN DE TICKET PDF (80 MM TÉRMICO) CON FPDF =====
require_once __DIR__ . "/fpdf/fpdf.php";

function txtCompPdf(string $texto): string {
    $conv = @iconv('UTF-8', 'windows-1252//TRANSLIT', $texto);
    if ($conv !== false) {
        return $conv;
    }
    return function_exists('mb_convert_encoding')
        ? mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8')
        : $texto;
}

// Calcular altura dinámica en mm según cantidad de líneas de información
$lineasEstimadas = 14;
foreach ($lineasDatos as $par) {
    $lenVal = mb_strlen($par[0] . ': ' . $par[1]);
    $lineasEstimadas += max(1, (int)ceil($lenVal / 33));
}
$lineasEstimadas += max(2, (int)ceil(mb_strlen($observaciones) / 34));
$alturaMm = max(125, (int)ceil(36 + ($lineasEstimadas * 4.3)));

$pdf = new FPDF('P', 'mm', [80, $alturaMm]);
$pdf->SetCompression(false);
$pdf->SetMargins(4, 4, 4);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$anchoUtil = 72;
$sepDoble = str_repeat('=', 36);
$sepSimple = str_repeat('-', 36);

// Logotipo geométrico NEXUS PC en encabezado del ticket PDF
$pdf->SetFillColor(13, 141, 240);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Courier', 'B', 11);
$pdf->Cell(12, 7, 'NX', 0, 0, 'C', true);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Courier', 'B', 13);
$pdf->Cell(60, 7, txtCompPdf('  NEXUS PC'), 0, 1, 'L');

$pdf->SetFont('Courier', '', 7.5);
$pdf->Cell($anchoUtil, 3.5, txtCompPdf('Equipos y Componentes de Cómputo'), 0, 1, 'C');
$pdf->SetFont('Courier', 'B', 8.5);
$pdf->Cell($anchoUtil, 3.8, $sepDoble, 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 9);
$pdf->MultiCell($anchoUtil, 4.2, txtCompPdf($tituloDoc), 0, 'C');
$pdf->SetFont('Courier', '', 7.5);
$pdf->MultiCell($anchoUtil, 3.5, txtCompPdf($subtituloDoc), 0, 'C');
$pdf->Cell($anchoUtil, 3.5, $sepSimple, 0, 1, 'C');

// Datos estructurados del comprobante
foreach ($lineasDatos as $par) {
    $pdf->SetFont('Courier', 'B', 7.8);
    $pdf->MultiCell($anchoUtil, 3.6, txtCompPdf($par[0] . ':'), 0, 'L');
    $pdf->SetFont('Courier', '', 8);
    $pdf->MultiCell($anchoUtil, 3.8, txtCompPdf('  ' . $par[1]), 0, 'L');
}

$pdf->Cell($anchoUtil, 3.5, $sepSimple, 0, 1, 'C');
$pdf->SetFont('Courier', 'B', 8);
$pdf->Cell($anchoUtil, 3.8, txtCompPdf('Observaciones:'), 0, 1, 'L');
$pdf->SetFont('Courier', '', 7.8);
$pdf->MultiCell($anchoUtil, 3.6, txtCompPdf($observaciones), 0, 'L');

$pdf->Ln(1);
$pdf->SetFont('Courier', 'B', 8.5);
$pdf->Cell($anchoUtil, 3.8, $sepDoble, 0, 1, 'C');
$pdf->SetFont('Courier', '', 7.5);
$pdf->MultiCell($anchoUtil, 3.5, txtCompPdf('Comprobante oficial único · ' . $folioComp), 0, 'C');
$pdf->SetFont('Courier', 'B', 8.5);
$pdf->Cell($anchoUtil, 4, txtCompPdf('NEXUS PC'), 0, 1, 'C');
$pdf->Cell($anchoUtil, 3.8, $sepDoble, 0, 1, 'C');

if (ob_get_length()) {
    ob_end_clean();
}

$nombreArchivo = 'Comprobante_' . preg_replace('/[^A-Za-z0-9\-\_]/', '', $folioComp) . '.pdf';
$destino = $descargar ? 'D' : 'I';
$pdf->Output($destino, $nombreArchivo);
exit;
