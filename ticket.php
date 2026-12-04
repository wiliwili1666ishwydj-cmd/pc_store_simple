<?php
ob_start();

require_once "seguridad.php";
require_once "conexion.php";
require_once __DIR__ . "/fpdf/fpdf.php";

$idVenta = (int)($_GET['id'] ?? 0);
$folioParam = trim((string)($_GET['folio'] ?? ''));
$descargar = isset($_GET['descargar']) && (int)$_GET['descargar'] === 1;

if ($idVenta <= 0 && $folioParam === '') {
    http_response_code(400);
    die("Identificador de comprobante no válido.");
}

// Consultar encabezado de la operación desde la base de datos
if ($idVenta > 0) {
    $sqlVenta = "
        SELECT
            id_venta,
            folio,
            id_usuario,
            id_empleado,
            nombre_operador,
            tipo_operacion,
            fecha_operacion,
            total,
            metodo_pago,
            estado_pago,
            estado_transferencia,
            monto_recibido,
            cambio,
            marca_tarjeta,
            banco_transferencia,
            cuenta_origen_ultimos4,
            ultimos_cuatro,
            referencia_simulada,
            referencia_transferencia
        FROM ventas
        WHERE id_venta = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sqlVenta);
    $stmt->bind_param("i", $idVenta);
} else {
    $sqlVenta = "
        SELECT
            id_venta,
            folio,
            id_usuario,
            id_empleado,
            nombre_operador,
            tipo_operacion,
            fecha_operacion,
            total,
            metodo_pago,
            estado_pago,
            estado_transferencia,
            monto_recibido,
            cambio,
            marca_tarjeta,
            banco_transferencia,
            cuenta_origen_ultimos4,
            ultimos_cuatro,
            referencia_simulada,
            referencia_transferencia
        FROM ventas
        WHERE folio = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sqlVenta);
    $stmt->bind_param("s", $folioParam);
}

$stmt->execute();
$venta = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$venta) {
    $conn->close();
    http_response_code(404);
    die("No se encontró el comprobante solicitado.");
}

// Control de permisos según el rol en sesión
$rolActual = $_SESSION['rol'] ?? '';
$idSesion = (int)($_SESSION['id'] ?? 0);

if ($rolActual === 'usuario') {
    // Los clientes únicamente pueden consultar y descargar sus propias compras
    if ($venta['tipo_operacion'] !== 'compra' || (int)$venta['id_usuario'] !== $idSesion) {
        $conn->close();
        http_response_code(403);
        die("Acceso denegado: No tienes permiso para consultar comprobantes de otros usuarios.");
    }
} elseif (!in_array($rolActual, ['empleado', 'administrador'], true)) {
    $conn->close();
    http_response_code(403);
    die("Sin permiso para generar el comprobante.");
}

// Consultar productos adquiridos en esta operación
$sqlDetalle = "
    SELECT
        cod_barras,
        nombre_producto,
        cantidad,
        precio_unitario,
        subtotal
    FROM detalle_ventas
    WHERE id_venta = ?
    ORDER BY id_detalle ASC
";
$stmtDet = $conn->prepare($sqlDetalle);
$idVentaReal = (int)$venta['id_venta'];
$stmtDet->bind_param("i", $idVentaReal);
$stmtDet->execute();
$resDet = $stmtDet->get_result();

$detalles = [];
while ($fila = $resDet->fetch_assoc()) {
    $detalles[] = $fila;
}
$stmtDet->close();
$conn->close();

/**
 * Convierte cadenas UTF-8 a Windows-1252 para impresión correcta de acentos y signos en FPDF.
 */
function txtPdf(string $texto): string {
    $convertido = @iconv('UTF-8', 'windows-1252//TRANSLIT', $texto);
    if ($convertido !== false) {
        return $convertido;
    }
    return function_exists('mb_convert_encoding')
        ? mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8')
        : $texto;
}

// Calcular altura dinámica del ticket térmico de 80 mm según la cantidad de productos
$lineasProductos = 0;
foreach ($detalles as $item) {
    $longitudNombre = mb_strlen((string)$item['nombre_producto']);
    $lineasNombre = max(1, (int)ceil($longitudNombre / 28));
    // Línea(s) de nombre + línea de cantidad x precio unitario = subtotal
    $lineasProductos += ($lineasNombre + 1);
}

$alturaBase = 84; // Encabezado + datos de pago + pie de ticket
$alturaProductos = $lineasProductos * 4.2;
$alturaExtraPago = ($venta['metodo_pago'] === 'tarjeta') ? 8 : 4;
// Garantizamos que la altura sea siempre mayor a 85 mm para mantener orientación vertical de 80 mm de ancho
$alturaTotalMm = max(92, (int)ceil($alturaBase + $alturaProductos + $alturaExtraPago));

$pdf = new FPDF('P', 'mm', [80, $alturaTotalMm]);
$pdf->SetCompression(false);
$pdf->SetMargins(4, 4, 4);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$anchoUtil = 72; // 80 mm - 4 mm margen izq - 4 mm margen der
$separadorDoble = str_repeat('=', 36);
$separadorSimple = str_repeat('-', 36);

// ===== ENCABEZADO =====
$pdf->SetFont('Courier', 'B', 9);
$pdf->Cell($anchoUtil, 3.8, $separadorDoble, 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 13);
$pdf->Cell($anchoUtil, 5.5, txtPdf('NEXUS PC'), 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 9);
$pdf->Cell($anchoUtil, 3.8, $separadorDoble, 0, 1, 'C');

$tituloTicket = ($venta['tipo_operacion'] === 'venta') ? 'TICKET DE VENTA' : 'TICKET DE COMPRA';
$pdf->SetFont('Courier', 'B', 10);
$pdf->Cell($anchoUtil, 5, txtPdf($tituloTicket), 0, 1, 'C');
$pdf->Ln(1);

// ===== DATOS DE LA OPERACIÓN =====
$fechaFormateada = date('d/m/Y H:i:s', strtotime($venta['fecha_operacion']));
$etiquetaOperador = ($venta['tipo_operacion'] === 'venta') ? 'Empleado' : 'Cliente';

$pdf->SetFont('Courier', '', 8.5);
$pdf->Cell($anchoUtil, 4, txtPdf('Folio: ' . $venta['folio']), 0, 1, 'L');
$pdf->Cell($anchoUtil, 4, txtPdf('Fecha: ' . $fechaFormateada), 0, 1, 'L');
$pdf->Cell($anchoUtil, 4, txtPdf($etiquetaOperador . ': ' . $venta['nombre_operador']), 0, 1, 'L');

// ===== ENCABEZADO DE PRODUCTOS =====
$pdf->SetFont('Courier', '', 8.5);
$pdf->Cell($anchoUtil, 3.8, $separadorSimple, 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 8);
$pdf->Cell(34, 4, txtPdf('PRODUCTO'), 0, 0, 'L');
$pdf->Cell(10, 4, txtPdf('CANT.'), 0, 0, 'C');
$pdf->Cell(13, 4, txtPdf('P.UNIT'), 0, 0, 'R');
$pdf->Cell(15, 4, txtPdf('IMPORTE'), 0, 1, 'R');

$pdf->SetFont('Courier', '', 8.5);
$pdf->Cell($anchoUtil, 3.8, $separadorSimple, 0, 1, 'C');

// ===== DETALLE DE PRODUCTOS =====
$subtotalProductos = 0.00;
foreach ($detalles as $item) {
    $nombreProd = (string)$item['nombre_producto'];
    $cantidad = (int)$item['cantidad'];
    $precioUnit = '$' . number_format((float)$item['precio_unitario'], 2, '.', ',');
    $subtotal = '$' . number_format((float)$item['subtotal'], 2, '.', ',');
    $subtotalProductos = round($subtotalProductos + (float)$item['subtotal'], 2);

    $pdf->SetFont('Courier', 'B', 8);
    $pdf->MultiCell($anchoUtil, 3.8, txtPdf($nombreProd), 0, 'L');

    $pdf->SetFont('Courier', '', 8);
    $pdf->Cell(34, 4, txtPdf('  Código: ' . ($item['cod_barras'] ?: 'N/A')), 0, 0, 'L');
    $pdf->Cell(10, 4, (string)$cantidad, 0, 0, 'C');
    $pdf->Cell(13, 4, $precioUnit, 0, 0, 'R');
    $pdf->Cell(15, 4, $subtotal, 0, 1, 'R');
}

// ===== TOTAL GENERAL =====
$pdf->SetFont('Courier', '', 8.5);
$pdf->Cell($anchoUtil, 3.8, $separadorSimple, 0, 1, 'C');

$totalVenta = round((float)$venta['total'], 2);
$cargoExtraTicket = round(max(0.00, $totalVenta - $subtotalProductos), 2);

if ($venta['metodo_pago'] === 'tarjeta' && $cargoExtraTicket > 0) {
    $subtotalTexto = '$' . number_format($subtotalProductos, 2, '.', ',') . ' MXN';
    $cargoTexto = '+$' . number_format($cargoExtraTicket, 2, '.', ',') . ' MXN';

    $pdf->SetFont('Courier', '', 8.5);
    $pdf->Cell(32, 4, txtPdf('Subtotal:'), 0, 0, 'L');
    $pdf->Cell(40, 4, txtPdf($subtotalTexto), 0, 1, 'R');

    $pdf->Cell(32, 4, txtPdf('Cargo tarjeta:'), 0, 0, 'L');
    $pdf->Cell(40, 4, txtPdf($cargoTexto), 0, 1, 'R');
}

$totalFormateado = '$' . number_format($totalVenta, 2, '.', ',') . ' MXN';
$pdf->SetFont('Courier', 'B', 10);
$pdf->Cell(32, 5, txtPdf('TOTAL:'), 0, 0, 'L');
$pdf->Cell(40, 5, txtPdf($totalFormateado), 0, 1, 'R');

$pdf->Ln(1);

// ===== INFORMACIÓN DEL PAGO =====
$pdf->SetFont('Courier', '', 8.5);
if ($venta['metodo_pago'] === 'efectivo') {
    $metodoTexto = 'Efectivo';
} elseif ($venta['metodo_pago'] === 'transferencia') {
    $metodoTexto = 'Transferencia bancaria';
} else {
    $metodoTexto = 'Tarjeta bancaria';
}
$pdf->Cell(30, 4, txtPdf('Método:'), 0, 0, 'L');
$pdf->Cell(42, 4, txtPdf($metodoTexto), 0, 1, 'R');

$pagadoTexto = '$' . number_format((float)$venta['total'], 2, '.', ',');
$pdf->Cell(35, 4, txtPdf('Importe total:'), 0, 0, 'L');
$pdf->Cell(37, 4, txtPdf($pagadoTexto), 0, 1, 'R');

if ($venta['metodo_pago'] === 'efectivo') {
    $recibidoTexto = '$' . number_format((float)$venta['monto_recibido'], 2, '.', ',');
    $cambioTexto = '$' . number_format((float)$venta['cambio'], 2, '.', ',');

    $pdf->Cell(35, 4, txtPdf('Recibido:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($recibidoTexto), 0, 1, 'R');

    $pdf->Cell(35, 4, txtPdf('Cambio:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($cambioTexto), 0, 1, 'R');
} elseif ($venta['metodo_pago'] === 'transferencia') {
    $bancoTrf = $venta['banco_transferencia'] ?: 'Banco emisor';
    $ult4Trf = $venta['cuenta_origen_ultimos4'] ? ('**** ' . $venta['cuenta_origen_ultimos4']) : 'N/A';

    $pdf->Cell(35, 4, txtPdf('Banco origen:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($bancoTrf), 0, 1, 'R');

    $pdf->Cell(35, 4, txtPdf('Cuenta/CLABE:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($ult4Trf), 0, 1, 'R');

    if (!empty($venta['referencia_transferencia'])) {
        $pdf->Cell(30, 4, txtPdf('Referencia:'), 0, 0, 'L');
        $pdf->Cell(42, 4, txtPdf($venta['referencia_transferencia']), 0, 1, 'R');
    }
} else {
    $marcaTexto = $venta['marca_tarjeta'] ?: 'Tarjeta';
    $ultimosCuatro = $venta['ultimos_cuatro'] ? ('**** ' . $venta['ultimos_cuatro']) : 'N/A';

    $pdf->Cell(35, 4, txtPdf('Banco tarjeta:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($marcaTexto), 0, 1, 'R');

    $pdf->Cell(35, 4, txtPdf('Terminación:'), 0, 0, 'L');
    $pdf->Cell(37, 4, txtPdf($ultimosCuatro), 0, 1, 'R');

    if (!empty($venta['referencia_simulada'])) {
        $pdf->Cell(35, 4, txtPdf('Autorización:'), 0, 0, 'L');
        $pdf->Cell(37, 4, txtPdf($venta['referencia_simulada']), 0, 1, 'R');
    }
}

$pdf->Cell(30, 4, txtPdf('Estado:'), 0, 0, 'L');
$pdf->Cell(42, 4, txtPdf($venta['estado_pago']), 0, 1, 'R');

// ===== PIE DEL TICKET =====
$pdf->Ln(1);
$pdf->SetFont('Courier', 'B', 9);
$pdf->Cell($anchoUtil, 3.8, $separadorDoble, 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 9.5);
$pdf->Cell($anchoUtil, 4.5, txtPdf('¡Gracias por tu compra!'), 0, 1, 'C');

$pdf->SetFont('Courier', 'B', 9);
$pdf->Cell($anchoUtil, 4, txtPdf('NEXUS PC'), 0, 1, 'C');
$pdf->Cell($anchoUtil, 3.8, $separadorDoble, 0, 1, 'C');

$nombreArchivo = 'Ticket_' . $venta['folio'] . '.pdf';
$destino = $descargar ? 'D' : 'I';

while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output($destino, $nombreArchivo, true);
exit;
