<?php
/**
 * Exportador de reportes dinámicos de NEXUS PC en formatos PDF y Excel (.xls)
 * respetando los filtros seleccionados y los permisos del rol en sesión.
 */
ob_start();

require_once __DIR__ . "/seguridad.php";
adminEmpleado();
require_once __DIR__ . "/conexion.php";
require_once __DIR__ . "/funciones_reportes.php";

$formato = strtolower(trim((string)($_GET['formato'] ?? 'pdf')));
$rolActual = $_SESSION['rol'] ?? 'usuario';
$idSesion = (int)($_SESSION['id'] ?? 0);

$datosReporte = construirDatosReporte($conn, $_GET, $rolActual, $idSesion);
$conn->close();

$rango = $datosReporte['rango'];
$resumen = $datosReporte['resumen'];
$fechaGeneracion = date('d/m/Y H:i:s');

if ($formato === 'excel') {
    if (ob_get_length()) {
        ob_end_clean();
    }

    $nombreArchivo = 'Reporte_NexusPC_' . $rango['periodo'] . '_' . $rango['fecha_inicio'] . '_a_' . $rango['fecha_fin'] . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 18px; }
            th { background-color: #0d2b49; color: #ffffff; border: 1px solid #1e354d; padding: 6px; text-align: left; }
            td { border: 1px solid #cccccc; padding: 5px; }
            .titulo { font-size: 16px; font-weight: bold; color: #0d2b49; }
            .subtitulo { font-size: 13px; font-weight: bold; background-color: #d9edf7; color: #0d2b49; padding: 6px; }
            .moneda { text-align: right; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="titulo">NEXUS PC - REPORTE EJECUTIVO DE OPERACIONES</div>
        <div><strong>Periodo:</strong> <?php echo htmlspecialchars($rango['etiqueta_periodo']); ?></div>
        <div><strong>Generado por:</strong> <?php echo htmlspecialchars($_SESSION['usuario'] ?? $_SESSION['alias'] ?? ''); ?> (<?php echo htmlspecialchars($rolActual); ?>)</div>
        <div><strong>Fecha de emisión:</strong> <?php echo $fechaGeneracion; ?></div>
        <br>

        <table>
            <thead>
                <tr>
                    <th colspan="6">RESUMEN FINANCIERO Y OPERATIVO</th>
                </tr>
                <tr>
                    <th>Total de ventas</th>
                    <th>Productos vendidos</th>
                    <th>Ingresos brutos</th>
                    <th>Devoluciones (Aprob./Compl.)</th>
                    <th>Importe devoluciones</th>
                    <th>Total ingresos netos</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo (int)$resumen['total_ventas']; ?></td>
                    <td><?php echo (int)$resumen['productos_vendidos']; ?> unidades</td>
                    <td class="moneda">$<?php echo number_format((float)$resumen['ingresos_brutos'], 2, '.', ','); ?> MXN</td>
                    <td><?php echo (int)$resumen['total_devoluciones']; ?> (<?php echo (int)$resumen['unidades_devueltas']; ?> uds.)</td>
                    <td class="moneda">-$<?php echo number_format((float)$resumen['importe_devoluciones'], 2, '.', ','); ?> MXN</td>
                    <td class="moneda">$<?php echo number_format((float)$resumen['ingresos_netos'], 2, '.', ','); ?> MXN</td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="6">PRODUCTOS MÁS VENDIDOS</th></tr>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Unidades vendidas</th>
                    <th>Ingresos generados</th>
                    <th>Stock actual</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['productos_mas_vendidos'] as $p) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$p['cod_barras']); ?></td>
                        <td><?php echo htmlspecialchars((string)$p['nombre']); ?></td>
                        <td><?php echo htmlspecialchars((string)$p['categoria']); ?></td>
                        <td><?php echo (int)$p['unidades_vendidas']; ?></td>
                        <td class="moneda">$<?php echo number_format((float)$p['ingresos_producto'], 2, '.', ','); ?> MXN</td>
                        <td><?php echo (int)$p['existencias_actuales']; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="4">VENTAS POR EMPLEADO</th></tr>
                <tr>
                    <th>Empleado</th>
                    <th>Operaciones</th>
                    <th>Unidades vendidas</th>
                    <th>Ingresos generados</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['ventas_por_empleado'] as $emp) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$emp['nombre_empleado']); ?></td>
                        <td><?php echo (int)$emp['total_operaciones']; ?></td>
                        <td><?php echo (int)$emp['unidades_vendidas']; ?></td>
                        <td class="moneda">$<?php echo number_format((float)$emp['total_ingresos'], 2, '.', ','); ?> MXN</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="4">COMPRAS POR CLIENTE</th></tr>
                <tr>
                    <th>Cliente</th>
                    <th>Compras</th>
                    <th>Unidades adquiridas</th>
                    <th>Total comprado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['compras_por_cliente'] as $cli) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$cli['nombre_cliente']); ?></td>
                        <td><?php echo (int)$cli['total_compras']; ?></td>
                        <td><?php echo (int)$cli['unidades_compradas']; ?></td>
                        <td class="moneda">$<?php echo number_format((float)$cli['total_gastado'], 2, '.', ','); ?> MXN</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="4">MÉTODOS DE PAGO UTILIZADOS</th></tr>
                <tr>
                    <th>Método / Banco</th>
                    <th>Operaciones</th>
                    <th>Monto total</th>
                    <th>Participación (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['metodos_pago'] as $mp) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$mp['metodo_detalle']); ?></td>
                        <td><?php echo (int)$mp['cantidad_operaciones']; ?></td>
                        <td class="moneda">$<?php echo number_format((float)$mp['total_monto'], 2, '.', ','); ?> MXN</td>
                        <td><?php echo number_format((float)$mp['porcentaje'], 2); ?>%</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="7">DEVOLUCIONES REGISTRADAS EN EL PERIODO</th></tr>
                <tr>
                    <th>Folio Dev.</th>
                    <th>Venta Orig.</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Producto</th>
                    <th>Cant.</th>
                    <th>Importe / Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['devoluciones_detalle'] as $dev) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$dev['folio_devolucion']); ?></td>
                        <td><?php echo htmlspecialchars((string)$dev['folio_venta']); ?></td>
                        <td><?php echo htmlspecialchars((string)$dev['fecha_devolucion']); ?></td>
                        <td><?php echo htmlspecialchars((string)$dev['nombre_cliente']); ?></td>
                        <td><?php echo htmlspecialchars((string)$dev['nombre_producto']); ?></td>
                        <td><?php echo (int)$dev['cantidad']; ?></td>
                        <td class="moneda">$<?php echo number_format((float)$dev['importe'], 2, '.', ','); ?> MXN (<?php echo htmlspecialchars((string)$dev['estado']); ?>)</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <table>
            <thead>
                <tr><th colspan="7">GARANTÍAS REGISTRADAS EN EL PERIODO</th></tr>
                <tr>
                    <th>Folio Gar.</th>
                    <th>Venta</th>
                    <th>Fecha Solicitud</th>
                    <th>Cliente</th>
                    <th>Producto</th>
                    <th>Vencimiento</th>
                    <th>Estado / Solución</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datosReporte['garantias_detalle'] as $gar) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$gar['folio_garantia']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['folio_venta']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['fecha_solicitud']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['nombre_cliente']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['nombre_producto']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['fecha_vencimiento']); ?></td>
                        <td><?php echo htmlspecialchars((string)$gar['estado'] . ' - ' . ($gar['solucion_aplicada'] ?? '')); ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

// ===== EXPORTACIÓN EN FORMATO PDF CON FPDF =====
require_once __DIR__ . "/fpdf/fpdf.php";

function pdfTexto(string $cadena): string {
    $conv = @iconv('UTF-8', 'windows-1252//TRANSLIT', $cadena);
    if ($conv !== false) {
        return $conv;
    }
    return function_exists('mb_convert_encoding')
        ? mb_convert_encoding($cadena, 'ISO-8859-1', 'UTF-8')
        : $cadena;
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetCompression(false);
$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();

// Encabezado del documento PDF
$pdf->SetFillColor(13, 43, 73);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(186, 10, pdfTexto('NEXUS PC - REPORTE EJECUTIVO DEL SISTEMA'), 0, 1, 'C', true);

$pdf->SetTextColor(20, 35, 55);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(2);
$pdf->Cell(186, 6, pdfTexto($rango['etiqueta_periodo']), 0, 1, 'C');
$pdf->SetFont('Arial', '', 8.5);
$pdf->Cell(186, 5, pdfTexto('Fecha de emisión: ' . $fechaGeneracion . ' | Emitido por: ' . ($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario') . ' (' . $rolActual . ')'), 0, 1, 'C');
$pdf->Ln(3);

// 1. Resumen Financiero
$pdf->SetFillColor(220, 235, 248);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('1. RESUMEN FINANCIERO Y OPERATIVO'), 1, 1, 'L', true);

$pdf->SetFont('Arial', 'B', 8.5);
$pdf->Cell(31, 6, pdfTexto('Total Ventas'), 1, 0, 'C');
$pdf->Cell(31, 6, pdfTexto('Uds. Vendidas'), 1, 0, 'C');
$pdf->Cell(33, 6, pdfTexto('Ingresos Brutos'), 1, 0, 'C');
$pdf->Cell(28, 6, pdfTexto('Devoluciones'), 1, 0, 'C');
$pdf->Cell(30, 6, pdfTexto('Importe Dev.'), 1, 0, 'C');
$pdf->Cell(33, 6, pdfTexto('Ingresos Netos'), 1, 1, 'C');

$pdf->SetFont('Arial', '', 8.5);
$pdf->Cell(31, 6, (string)$resumen['total_ventas'], 1, 0, 'C');
$pdf->Cell(31, 6, (string)$resumen['productos_vendidos'], 1, 0, 'C');
$pdf->Cell(33, 6, '$' . number_format((float)$resumen['ingresos_brutos'], 2, '.', ','), 1, 0, 'R');
$pdf->Cell(28, 6, $resumen['total_devoluciones'] . ' (' . $resumen['unidades_devueltas'] . ' uds)', 1, 0, 'C');
$pdf->Cell(30, 6, '-$' . number_format((float)$resumen['importe_devoluciones'], 2, '.', ','), 1, 0, 'R');
$pdf->SetFont('Arial', 'B', 8.5);
$pdf->Cell(33, 6, '$' . number_format((float)$resumen['ingresos_netos'], 2, '.', ','), 1, 1, 'R');
$pdf->Ln(4);

// 2. Productos más vendidos
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('2. PRODUCTOS MÁS VENDIDOS'), 1, 1, 'L', true);

$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(28, 6, pdfTexto('Código'), 1, 0, 'L');
$pdf->Cell(68, 6, pdfTexto('Producto'), 1, 0, 'L');
$pdf->Cell(36, 6, pdfTexto('Categoría'), 1, 0, 'L');
$pdf->Cell(22, 6, pdfTexto('Vendidos'), 1, 0, 'C');
$pdf->Cell(32, 6, pdfTexto('Ingresos'), 1, 1, 'R');

$pdf->SetFont('Arial', '', 8);
foreach (array_slice($datosReporte['productos_mas_vendidos'], 0, 12) as $p) {
    $pdf->Cell(28, 5.5, pdfTexto((string)$p['cod_barras']), 1, 0, 'L');
    $pdf->Cell(68, 5.5, pdfTexto(mb_strimwidth((string)$p['nombre'], 0, 38, '...')), 1, 0, 'L');
    $pdf->Cell(36, 5.5, pdfTexto(mb_strimwidth((string)$p['categoria'], 0, 20, '...')), 1, 0, 'L');
    $pdf->Cell(22, 5.5, (string)$p['unidades_vendidas'], 1, 0, 'C');
    $pdf->Cell(32, 5.5, '$' . number_format((float)$p['ingresos_producto'], 2, '.', ','), 1, 1, 'R');
}
$pdf->Ln(4);

// 3. Ventas por empleado y métodos de pago
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('3. VENTAS POR EMPLEADO'), 1, 1, 'L', true);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(86, 6, pdfTexto('Empleado'), 1, 0, 'L');
$pdf->Cell(32, 6, pdfTexto('Operaciones'), 1, 0, 'C');
$pdf->Cell(32, 6, pdfTexto('Unidades'), 1, 0, 'C');
$pdf->Cell(36, 6, pdfTexto('Total Ingresos'), 1, 1, 'R');

$pdf->SetFont('Arial', '', 8);
foreach ($datosReporte['ventas_por_empleado'] as $emp) {
    $pdf->Cell(86, 5.5, pdfTexto((string)$emp['nombre_empleado']), 1, 0, 'L');
    $pdf->Cell(32, 5.5, (string)$emp['total_operaciones'], 1, 0, 'C');
    $pdf->Cell(32, 5.5, (string)$emp['unidades_vendidas'], 1, 0, 'C');
    $pdf->Cell(36, 5.5, '$' . number_format((float)$emp['total_ingresos'], 2, '.', ','), 1, 1, 'R');
}
$pdf->Ln(4);

// 4. Compras por cliente
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('4. COMPRAS POR CLIENTE'), 1, 1, 'L', true);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(86, 6, pdfTexto('Cliente'), 1, 0, 'L');
$pdf->Cell(32, 6, pdfTexto('Operaciones'), 1, 0, 'C');
$pdf->Cell(32, 6, pdfTexto('Unidades'), 1, 0, 'C');
$pdf->Cell(36, 6, pdfTexto('Total Comprado'), 1, 1, 'R');

$pdf->SetFont('Arial', '', 8);
foreach ($datosReporte['compras_por_cliente'] as $cli) {
    $pdf->Cell(86, 5.5, pdfTexto((string)$cli['nombre_cliente']), 1, 0, 'L');
    $pdf->Cell(32, 5.5, (string)$cli['total_compras'], 1, 0, 'C');
    $pdf->Cell(32, 5.5, (string)$cli['unidades_compradas'], 1, 0, 'C');
    $pdf->Cell(36, 5.5, '$' . number_format((float)$cli['total_gastado'], 2, '.', ','), 1, 1, 'R');
}
$pdf->Ln(4);

// 5. Métodos de pago
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('5. MÉTODOS DE PAGO UTILIZADOS'), 1, 1, 'L', true);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(86, 6, pdfTexto('Método / Institución Bancaria'), 1, 0, 'L');
$pdf->Cell(32, 6, pdfTexto('Operaciones'), 1, 0, 'C');
$pdf->Cell(36, 6, pdfTexto('Monto Total'), 1, 0, 'R');
$pdf->Cell(32, 6, pdfTexto('% Participación'), 1, 1, 'R');

$pdf->SetFont('Arial', '', 8);
foreach ($datosReporte['metodos_pago'] as $mp) {
    $pdf->Cell(86, 5.5, pdfTexto((string)$mp['metodo_detalle']), 1, 0, 'L');
    $pdf->Cell(32, 5.5, (string)$mp['cantidad_operaciones'], 1, 0, 'C');
    $pdf->Cell(36, 5.5, '$' . number_format((float)$mp['total_monto'], 2, '.', ','), 1, 0, 'R');
    $pdf->Cell(32, 5.5, number_format((float)$mp['porcentaje'], 2) . '%', 1, 1, 'R');
}
$pdf->Ln(4);

// 6. Devoluciones y Garantías
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(186, 7, pdfTexto('6. DEVOLUCIONES Y GARANTÍAS REGISTRADAS'), 1, 1, 'L', true);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(26, 6, pdfTexto('Folio'), 1, 0, 'L');
$pdf->Cell(24, 6, pdfTexto('Venta'), 1, 0, 'L');
$pdf->Cell(58, 6, pdfTexto('Producto'), 1, 0, 'L');
$pdf->Cell(36, 6, pdfTexto('Cliente'), 1, 0, 'L');
$pdf->Cell(42, 6, pdfTexto('Estado / Importe'), 1, 1, 'R');

$pdf->SetFont('Arial', '', 8);
foreach (array_slice($datosReporte['devoluciones_detalle'], 0, 10) as $dev) {
    $pdf->Cell(26, 5.5, pdfTexto((string)$dev['folio_devolucion']), 1, 0, 'L');
    $pdf->Cell(24, 5.5, pdfTexto((string)$dev['folio_venta']), 1, 0, 'L');
    $pdf->Cell(58, 5.5, pdfTexto(mb_strimwidth((string)$dev['nombre_producto'], 0, 32, '...')), 1, 0, 'L');
    $pdf->Cell(36, 5.5, pdfTexto(mb_strimwidth((string)$dev['nombre_cliente'], 0, 20, '...')), 1, 0, 'L');
    $pdf->Cell(42, 5.5, pdfTexto($dev['estado'] . ' ($' . number_format((float)$dev['importe'], 2) . ')'), 1, 1, 'R');
}
foreach (array_slice($datosReporte['garantias_detalle'], 0, 10) as $gar) {
    $pdf->Cell(26, 5.5, pdfTexto((string)$gar['folio_garantia']), 1, 0, 'L');
    $pdf->Cell(24, 5.5, pdfTexto((string)$gar['folio_venta']), 1, 0, 'L');
    $pdf->Cell(58, 5.5, pdfTexto(mb_strimwidth((string)$gar['nombre_producto'], 0, 32, '...')), 1, 0, 'L');
    $pdf->Cell(36, 5.5, pdfTexto(mb_strimwidth((string)$gar['nombre_cliente'], 0, 20, '...')), 1, 0, 'L');
    $pdf->Cell(42, 5.5, pdfTexto('Gar: ' . $gar['estado']), 1, 1, 'R');
}

if (ob_get_length()) {
    ob_end_clean();
}

$nombrePdf = 'Reporte_NexusPC_' . $rango['periodo'] . '_' . $rango['fecha_inicio'] . '.pdf';
$destinoPdf = (isset($_GET['descargar']) && (int)$_GET['descargar'] === 1) ? 'D' : 'I';
$pdf->Output($destinoPdf, $nombrePdf);
exit;
