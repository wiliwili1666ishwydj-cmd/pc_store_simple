<?php

// Controlador único para las peticiones del sistema.
$accion = $_GET["accion"] ?? "";

// Compatibilidad por si algún enlace envía ?id= pegado a la acción
if (strpos($accion, '?id=') !== false) {
    [$accion, $idExtra] = explode('?id=', $accion, 2);
    if (!isset($_GET['id'])) {
        $_GET['id'] = $idExtra;
    }
}

/**
 * Identifica automáticamente el banco de una tarjeta mediante los primeros 4 dígitos ingresados
 * y devuelve su porcentaje adicional correspondiente:
 * - 1000: Banorte (0.08% extra)
 * - 1100: BBVA (0.08% extra)
 * - 1110: Banamex (0.08% extra)
 * - 1111: Banco Azteca (0.10% extra)
 * - 1112: Santander (0.10% extra)
 * - 1122: American Express (0.10% extra)
 * - 1123: Otro (0.15% extra)
 */
function detectarMarcaTarjeta(string $numeroLimpio): ?array {
    if (strlen($numeroLimpio) < 4) {
        return null;
    }

    $prefijo = substr($numeroLimpio, 0, 4);

    $bancos = [
        '1000' => [
            'marca' => 'Banorte',
            'porcentaje_extra' => 0.08,
            'tasa_extra' => 0.0008,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1100' => [
            'marca' => 'BBVA',
            'porcentaje_extra' => 0.08,
            'tasa_extra' => 0.0008,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1110' => [
            'marca' => 'Banamex',
            'porcentaje_extra' => 0.08,
            'tasa_extra' => 0.0008,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1111' => [
            'marca' => 'Banco Azteca',
            'porcentaje_extra' => 0.10,
            'tasa_extra' => 0.0010,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1112' => [
            'marca' => 'Santander',
            'porcentaje_extra' => 0.10,
            'tasa_extra' => 0.0010,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1122' => [
            'marca' => 'American Express',
            'porcentaje_extra' => 0.10,
            'tasa_extra' => 0.0010,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ],
        '1123' => [
            'marca' => 'Otro',
            'porcentaje_extra' => 0.15,
            'tasa_extra' => 0.0015,
            'longitudes' => [16],
            'cvv_longitud' => [3, 4]
        ]
    ];

    return $bancos[$prefijo] ?? null;
}

/**
 * Valida la estructura del número de tarjeta mediante el algoritmo de Luhn.
 */
function validarAlgoritmoLuhn(string $numeroLimpio): bool {
    if (!preg_match('/^\d+$/', $numeroLimpio)) {
        return false;
    }

    $suma = 0;
    $alternar = false;
    $longitud = strlen($numeroLimpio);

    for ($i = $longitud - 1; $i >= 0; $i--) {
        $digito = (int)$numeroLimpio[$i];

        if ($alternar) {
            $digito *= 2;
            if ($digito > 9) {
                $digito -= 9;
            }
        }

        $suma += $digito;
        $alternar = !$alternar;
    }

    return ($suma > 0) && ($suma % 10 === 0);
}

/**
 * Verifica que la fecha de vencimiento (MM/AA o MM/AAAA) sea válida y no haya expirado.
 */
function validarFechaVencimientoTarjeta(string $vencimiento): array {
    $vencimiento = trim($vencimiento);

    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/', $vencimiento, $coincidencias)) {
        return [
            'valido' => false,
            'mensaje' => 'Formato de fecha de vencimiento inválido. Utiliza MM/AA (ejemplo: 08/28).'
        ];
    }

    $mes = (int)$coincidencias[1];
    $anio = (int)$coincidencias[2];

    if ($anio < 100) {
        $anio += 2000;
    }

    $anioActual = (int)date('Y');
    $mesActual = (int)date('n');

    if ($anio < $anioActual || ($anio === $anioActual && $mes < $mesActual)) {
        return [
            'valido' => false,
            'mensaje' => 'La tarjeta ingresada se encuentra vencida.'
        ];
    }

    if ($anio > $anioActual + 25) {
        return [
            'valido' => false,
            'mensaje' => 'El año de vencimiento de la tarjeta no es válido.'
        ];
    }

    return ['valido' => true];
}

/**
 * Valida todos los datos de pago simulado con tarjeta sin almacenar datos sensibles.
 */
function validarPagoTarjetaSimulado(array $tarjeta): array {
    $numeroOriginal = trim((string)($tarjeta['numero'] ?? ''));
    $vencimiento = trim((string)($tarjeta['vencimiento'] ?? ''));
    $cvv = trim((string)($tarjeta['cvv'] ?? ''));
    $titular = trim((string)($tarjeta['titular'] ?? ''));

    if ($numeroOriginal === '' || $vencimiento === '' || $cvv === '') {
        return [
            'valido' => false,
            'mensaje' => 'Completa todos los datos requeridos de la tarjeta para el pago simulado.'
        ];
    }

    if ($titular !== '' && mb_strlen($titular) < 3) {
        return [
            'valido' => false,
            'mensaje' => 'El nombre del titular de la tarjeta debe tener al menos 3 caracteres.'
        ];
    }

    // Permitir únicamente números y el formato 0000-0000-0000-0000
    if (!preg_match('/^[\d\-]+$/', $numeroOriginal)) {
        return [
            'valido' => false,
            'mensaje' => 'El número de tarjeta solo debe contener números con el formato 0000-0000-0000-0000.'
        ];
    }

    $numeroLimpio = preg_replace('/\D/', '', $numeroOriginal);
    $infoMarca = detectarMarcaTarjeta($numeroLimpio);

    if ($infoMarca === null) {
        return [
            'valido' => false,
            'mensaje' => 'Banco no identificado. Verifica los primeros 4 dígitos de la tarjeta.'
        ];
    }

    $longitudActual = strlen($numeroLimpio);
    if (!in_array($longitudActual, $infoMarca['longitudes'], true)) {
        return [
            'valido' => false,
            'mensaje' => "El número de tarjeta para {$infoMarca['marca']} debe tener 16 dígitos con formato 0000-0000-0000-0000."
        ];
    }

    $estadoVencimiento = validarFechaVencimientoTarjeta($vencimiento);
    if (!$estadoVencimiento['valido']) {
        return $estadoVencimiento;
    }

    if (!preg_match('/^\d+$/', $cvv) || !in_array(strlen($cvv), $infoMarca['cvv_longitud'], true)) {
        return [
            'valido' => false,
            'mensaje' => 'El código de seguridad (CVV) no tiene un formato válido.'
        ];
    }

    // Solo retornamos información no sensible (banco, porcentaje extra, últimos 4 dígitos y referencia simulada)
    return [
        'valido' => true,
        'marca' => $infoMarca['marca'],
        'porcentaje_extra' => $infoMarca['porcentaje_extra'],
        'tasa_extra' => $infoMarca['tasa_extra'],
        'ultimos_cuatro' => substr($numeroLimpio, -4),
        'referencia' => 'SIM-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 8))
    ];
}

/**
 * Guarda de forma segura un comprobante de transferencia bancaria (JPG, PNG, WEBP o PDF, máx. 5 MB).
 */
function guardarArchivoComprobanteTransferencia(?array $archivo): array {
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['valido' => true, 'ruta' => null];
    }

    if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['valido' => false, 'mensaje' => 'Error al subir el archivo del comprobante de transferencia.'];
    }

    $tamano = (int)($archivo['size'] ?? 0);
    if ($tamano <= 0 || $tamano > 5 * 1024 * 1024) {
        return ['valido' => false, 'mensaje' => 'El comprobante debe pesar máximo 5 MB.'];
    }

    $nombreOrig = (string)($archivo['name'] ?? '');
    $ext = strtolower(pathinfo($nombreOrig, PATHINFO_EXTENSION));
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    if (!in_array($ext, $extensionesPermitidas, true)) {
        return ['valido' => false, 'mensaje' => 'Formato de comprobante no permitido. Utiliza JPG, PNG, WEBP o PDF.'];
    }

    $dirDestino = __DIR__ . '/uploads/comprobantes';
    if (!is_dir($dirDestino)) {
        @mkdir($dirDestino, 0775, true);
    }

    $nombreSeguro = 'comp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $rutaAbsoluta = $dirDestino . '/' . $nombreSeguro;

    $movido = is_uploaded_file($archivo['tmp_name'])
        ? move_uploaded_file($archivo['tmp_name'], $rutaAbsoluta)
        : @copy($archivo['tmp_name'], $rutaAbsoluta);

    if (!$movido) {
        return ['valido' => false, 'mensaje' => 'No se pudo guardar el comprobante en el servidor.'];
    }

    return ['valido' => true, 'ruta' => 'uploads/comprobantes/' . $nombreSeguro];
}

/**
 * Lee los datos de entrada de una operación (JSON directo o multipart/form-data con comprobante adjunto).
 */
function leerPayloadOperacion(): array {
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'multipart/form-data') !== false && isset($_POST['payload'])) {
        $decodificado = json_decode((string)$_POST['payload'], true);
        return is_array($decodificado) ? $decodificado : [];
    }
    $decodificado = json_decode((string)file_get_contents('php://input'), true);
    return is_array($decodificado) ? $decodificado : [];
}

/**
 * Procesa de forma transaccional el registro de una venta (empleado/admin) o compra (cliente).
 * Soporta pagos en efectivo, tarjeta bancaria y transferencia bancaria con reserva de inventario.
 */
function procesarOperacionTienda(mysqli $conn, string $tipoOperacion, array $datos, ?array $archivoComprobante = null): array {
    require_once __DIR__ . "/esquema_v4.php";
    asegurarEsquemaV4($conn);

    $productosSolicitados = $datos['productos'] ?? [];
    $metodoPago = strtolower(trim((string)($datos['metodo_pago'] ?? '')));
    $tokenOperacion = trim((string)($datos['token_operacion'] ?? ''));

    if (!is_array($productosSolicitados) || count($productosSolicitados) === 0) {
        return [
            'success' => false,
            'message' => 'No puedes registrar una operación sin productos en el carrito.'
        ];
    }

    if ($tipoOperacion === 'venta') {
        if (!in_array($metodoPago, ['efectivo', 'tarjeta', 'transferencia'], true)) {
            return [
                'success' => false,
                'message' => 'Selecciona un método de pago válido (efectivo, tarjeta o transferencia bancaria).'
            ];
        }
    } else {
        if (!in_array($metodoPago, ['tarjeta', 'transferencia'], true)) {
            $metodoPago = 'tarjeta';
        }
    }

    // Protección contra doble envío mediante token de operación en sesión
    if ($tokenOperacion !== '') {
        if (!isset($_SESSION['tokens_operacion']) || !is_array($_SESSION['tokens_operacion'])) {
            $_SESSION['tokens_operacion'] = [];
        }
        if (in_array($tokenOperacion, $_SESSION['tokens_operacion'], true)) {
            return [
                'success' => false,
                'message' => 'Esta operación ya fue procesada. Se evitó el registro duplicado.'
            ];
        }
    } else {
        $tokenOperacion = bin2hex(random_bytes(16));
    }

    // Agrupar cantidades por producto y validar que sean enteros positivos
    $cantidadesPorProducto = [];
    $preciosCliente = [];

    foreach ($productosSolicitados as $item) {
        $idProd = (int)($item['id_producto'] ?? 0);
        $cant = (int)($item['cantidad'] ?? 0);

        if ($idProd <= 0 || $cant <= 0) {
            return [
                'success' => false,
                'message' => 'Todos los productos deben tener una cantidad válida mayor a cero.'
            ];
        }

        if (!isset($cantidadesPorProducto[$idProd])) {
            $cantidadesPorProducto[$idProd] = 0;
        }
        $cantidadesPorProducto[$idProd] += $cant;

        if (isset($item['precio'])) {
            $preciosCliente[$idProd] = round((float)$item['precio'], 2);
        }
    }

    $rutaComprobante = null;
    if ($metodoPago === 'transferencia' && $archivoComprobante !== null) {
        $resSubida = guardarArchivoComprobanteTransferencia($archivoComprobante);
        if (!$resSubida['valido']) {
            return [
                'success' => false,
                'message' => $resSubida['mensaje']
            ];
        }
        $rutaComprobante = $resSubida['ruta'];
    }

    $conn->begin_transaction();

    try {
        // Verificar si el token ya existe en la base de datos
        $stmtToken = $conn->prepare("SELECT id_venta FROM ventas WHERE token_operacion = ? LIMIT 1");
        $stmtToken->bind_param("s", $tokenOperacion);
        $stmtToken->execute();
        if ($stmtToken->get_result()->fetch_assoc()) {
            $stmtToken->close();
            $conn->rollback();
            return [
                'success' => false,
                'message' => 'Esta operación ya fue registrada anteriormente.'
            ];
        }
        $stmtToken->close();

        // Consultar productos bloqueando las filas involucradas (FOR UPDATE)
        $stmtProd = $conn->prepare("
            SELECT id_producto, cod_barras, nombre, cantidad, costo_venta
            FROM productos
            WHERE id_producto = ?
            FOR UPDATE
        ");

        $detallesParaInsertar = [];
        $totalServidor = 0.00;

        foreach ($cantidadesPorProducto as $idProd => $cantidadSolicitada) {
            $stmtProd->bind_param("i", $idProd);
            $stmtProd->execute();
            $productoBD = $stmtProd->get_result()->fetch_assoc();

            if (!$productoBD) {
                $stmtProd->close();
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "El producto con ID #{$idProd} no existe en el inventario."
                ];
            }

            $existenciasActuales = (int)$productoBD['cantidad'];
            if ($existenciasActuales <= 0) {
                $stmtProd->close();
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "El producto \"{$productoBD['nombre']}\" está agotado (0 existencias disponibles para venta)."
                ];
            }

            if ($cantidadSolicitada > $existenciasActuales) {
                $stmtProd->close();
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "Existencias insuficientes para \"{$productoBD['nombre']}\". Disponibles: {$existenciasActuales}, solicitadas: {$cantidadSolicitada}."
                ];
            }

            $precioUnitarioReal = round((float)$productoBD['costo_venta'], 2);
            if ($precioUnitarioReal <= 0) {
                $stmtProd->close();
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "El producto \"{$productoBD['nombre']}\" tiene un precio inválido en el sistema."
                ];
            }

            // Verificar que el cliente no haya intentado manipular el precio unitario desde el navegador
            if (isset($preciosCliente[$idProd]) && abs($preciosCliente[$idProd] - $precioUnitarioReal) > 0.01) {
                $stmtProd->close();
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "Se detectó una alteración manual en el precio de \"{$productoBD['nombre']}\". Operación rechazada."
                ];
            }

            $subtotalReal = round($precioUnitarioReal * $cantidadSolicitada, 2);
            $totalServidor = round($totalServidor + $subtotalReal, 2);

            $detallesParaInsertar[] = [
                'id_producto' => (int)$productoBD['id_producto'],
                'cod_barras' => $productoBD['cod_barras'],
                'nombre_producto' => $productoBD['nombre'],
                'cantidad' => $cantidadSolicitada,
                'stock_anterior' => $existenciasActuales,
                'precio_unitario' => $precioUnitarioReal,
                'subtotal' => $subtotalReal
            ];
        }
        $stmtProd->close();

        if ($totalServidor <= 0) {
            $conn->rollback();
            return [
                'success' => false,
                'message' => 'El importe total de la operación debe ser mayor a $0.00 MXN.'
            ];
        }

        $subtotalProductos = $totalServidor;
        $porcentajeExtra = 0.00;
        $cargoExtra = 0.00;

        // Validar pago según el método seleccionado
        $montoRecibido = 0.00;
        $cambio = 0.00;
        $marcaTarjeta = null;
        $bancoTransferencia = null;
        $cuentaOrigenUltimos4 = null;
        $ultimosCuatro = null;
        $referenciaSimulada = null;
        $referenciaTransferencia = null;
        $estadoPago = 'Pagado';
        $estadoTransferencia = null;
        $inventarioReservado = 0;
        $tipoIdentificadorTrf = 'clabe';
        $referenciaClienteTrf = null;

        if ($metodoPago === 'efectivo') {
            if (isset($datos['total_esperado'])) {
                $totalEsperadoCliente = round((float)$datos['total_esperado'], 2);
                if (abs($totalEsperadoCliente - $totalServidor) > 0.02) {
                    $conn->rollback();
                    return [
                        'success' => false,
                        'message' => 'El importe enviado no coincide con el total calculado por el servidor. No se permite alterar precios manualmente.'
                    ];
                }
            }

            if (!isset($datos['monto_recibido']) || $datos['monto_recibido'] === '' || !is_numeric($datos['monto_recibido'])) {
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => 'Ingresa una cantidad válida de dinero recibido en efectivo.'
                ];
            }

            $montoRecibido = round((float)$datos['monto_recibido'], 2);

            if ($montoRecibido < $totalServidor) {
                $faltante = number_format($totalServidor - $montoRecibido, 2, '.', ',');
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => "El dinero recibido es insuficiente. Faltan \${$faltante} para completar el pago."
                ];
            }

            $cambio = round($montoRecibido - $totalServidor, 2);
            $estadoPago = 'Pagado';
        } elseif ($metodoPago === 'tarjeta') {
            $datosTarjeta = is_array($datos['tarjeta'] ?? null) ? $datos['tarjeta'] : [];
            $validacionTarjeta = validarPagoTarjetaSimulado($datosTarjeta);

            if (!$validacionTarjeta['valido']) {
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => $validacionTarjeta['mensaje']
                ];
            }

            $porcentajeExtra = (float)($validacionTarjeta['porcentaje_extra'] ?? 0.00);
            $tasaExtra = (float)($validacionTarjeta['tasa_extra'] ?? 0.00);
            $cargoExtra = round($subtotalProductos * $tasaExtra, 2);
            $totalServidor = round($subtotalProductos + $cargoExtra, 2);

            if (isset($datos['total_esperado'])) {
                $totalEsperadoCliente = round((float)$datos['total_esperado'], 2);
                if (abs($totalEsperadoCliente - $totalServidor) > 0.02 && abs($totalEsperadoCliente - $subtotalProductos) > 0.02) {
                    $conn->rollback();
                    return [
                        'success' => false,
                        'message' => 'El importe enviado no coincide con el total calculado por el servidor. No se permite alterar precios manualmente.'
                    ];
                }
            }

            $montoRecibido = $totalServidor;
            $cambio = 0.00;
            $marcaTarjeta = $validacionTarjeta['marca'];
            $ultimosCuatro = $validacionTarjeta['ultimos_cuatro'];
            $referenciaSimulada = $validacionTarjeta['referencia'];
            $estadoPago = 'Aprobado';
        } else {
            // Transferencia bancaria: nunca se marca como pagada automáticamente; requiere verificación manual
            $datosTransferencia = is_array($datos['transferencia'] ?? null) ? $datos['transferencia'] : [];
            $valTrf = validarDatosTransferenciaBancaria($datosTransferencia);

            if (!$valTrf['valido']) {
                $conn->rollback();
                return [
                    'success' => false,
                    'message' => $valTrf['mensaje']
                ];
            }

            if (isset($datos['total_esperado'])) {
                $totalEsperadoCliente = round((float)$datos['total_esperado'], 2);
                if (abs($totalEsperadoCliente - $totalServidor) > 0.02) {
                    $conn->rollback();
                    return [
                        'success' => false,
                        'message' => 'El importe enviado no coincide con el total calculado por el servidor.'
                    ];
                }
            }

            $bancoTransferencia = $valTrf['banco'];
            $cuentaOrigenUltimos4 = $valTrf['ultimos_cuatro'];
            $tipoIdentificadorTrf = $valTrf['tipo_identificador'];
            $referenciaClienteTrf = $valTrf['referencia_cliente'] !== '' ? $valTrf['referencia_cliente'] : null;

            $referenciaTransferencia = 'NX-TRF-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            // Si el cliente o empleado adjuntó comprobante o ingresó referencia bancaria, pasa a "Pendiente de verificación"; si no, queda en "Pendiente de pago"
            $estadoTransferencia = ($referenciaClienteTrf !== null || $rutaComprobante !== null)
                ? 'Pendiente de verificación'
                : 'Pendiente de pago';

            $estadoPago = $estadoTransferencia;
            $inventarioReservado = 1;
            $montoRecibido = 0.00;
            $cambio = 0.00;
            $referenciaSimulada = $referenciaTransferencia;
        }

        // Determinar usuario / empleado de la sesión
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $rolSesion = (string)($_SESSION['rol'] ?? $tipoOperacion);
        $nombreOperador = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Operador'));

        $idClienteSeleccionado = (int)($datos['id_cliente'] ?? 0);
        $idUsuario = ($tipoOperacion === 'compra') ? $idSesion : ($idClienteSeleccionado > 0 ? $idClienteSeleccionado : null);
        $idEmpleado = ($tipoOperacion === 'venta') ? $idSesion : null;

        $folioTemporal = 'TMP-' . uniqid('', true);

        $sqlVenta = "
            INSERT INTO ventas (
                folio,
                id_usuario,
                id_empleado,
                nombre_operador,
                tipo_operacion,
                total,
                metodo_pago,
                estado_pago,
                estado_transferencia,
                inventario_reservado,
                monto_recibido,
                cambio,
                marca_tarjeta,
                banco_transferencia,
                cuenta_origen_ultimos4,
                ultimos_cuatro,
                referencia_simulada,
                referencia_transferencia,
                comprobante_transferencia,
                token_operacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmtVenta = $conn->prepare($sqlVenta);
        $stmtVenta->bind_param(
            "siissdsssidddsssssss",
            $folioTemporal,
            $idUsuario,
            $idEmpleado,
            $nombreOperador,
            $tipoOperacion,
            $totalServidor,
            $metodoPago,
            $estadoPago,
            $estadoTransferencia,
            $inventarioReservado,
            $montoRecibido,
            $cambio,
            $marcaTarjeta,
            $bancoTransferencia,
            $cuentaOrigenUltimos4,
            $ultimosCuatro,
            $referenciaSimulada,
            $referenciaTransferencia,
            $rutaComprobante,
            $tokenOperacion
        );

        if (!$stmtVenta->execute()) {
            throw new Exception('No se pudo registrar el encabezado de la operación.');
        }

        $idVenta = (int)$conn->insert_id;
        $stmtVenta->close();

        $prefijo = ($tipoOperacion === 'venta') ? 'V-' : 'C-';
        $folioFinal = $prefijo . str_pad((string)$idVenta, 6, '0', STR_PAD_LEFT);

        $stmtFolio = $conn->prepare("UPDATE ventas SET folio = ? WHERE id_venta = ?");
        $stmtFolio->bind_param("si", $folioFinal, $idVenta);
        if (!$stmtFolio->execute()) {
            throw new Exception('No se pudo asignar el folio único a la operación.');
        }
        $stmtFolio->close();

        // Insertar detalles y descontar/reservar inventario
        $sqlDetalle = "
            INSERT INTO detalle_ventas (
                id_venta,
                id_producto,
                cod_barras,
                nombre_producto,
                cantidad,
                precio_unitario,
                subtotal
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ";
        $stmtDetalle = $conn->prepare($sqlDetalle);

        $sqlStockUpdate = ($metodoPago === 'transferencia')
            ? "UPDATE productos SET cantidad = cantidad - ?, stock_reservado = stock_reservado + ? WHERE id_producto = ? AND cantidad >= ?"
            : "UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?";
        $stmtStock = $conn->prepare($sqlStockUpdate);

        foreach ($detallesParaInsertar as $det) {
            $stmtDetalle->bind_param(
                "iissidd",
                $idVenta,
                $det['id_producto'],
                $det['cod_barras'],
                $det['nombre_producto'],
                $det['cantidad'],
                $det['precio_unitario'],
                $det['subtotal']
            );

            if (!$stmtDetalle->execute()) {
                throw new Exception('Error al guardar el detalle de los productos.');
            }

            if ($metodoPago === 'transferencia') {
                $stmtStock->bind_param("iiii", $det['cantidad'], $det['cantidad'], $det['id_producto'], $det['cantidad']);
            } else {
                $stmtStock->bind_param("iii", $det['cantidad'], $det['id_producto'], $det['cantidad']);
            }

            if (!$stmtStock->execute() || $stmtStock->affected_rows !== 1) {
                throw new Exception("No se pudo actualizar el inventario de \"{$det['nombre_producto']}\".");
            }

            $stockNuevo = $det['stock_anterior'] - $det['cantidad'];
            registrarMovimientoInventario(
                $conn,
                $det['id_producto'],
                $det['nombre_producto'],
                ($metodoPago === 'transferencia') ? 'reserva_transferencia' : 'venta',
                $det['cantidad'],
                $det['stock_anterior'],
                $stockNuevo,
                ($metodoPago === 'transferencia') ? 'Reservado por transferencia pendiente' : 'Vendido',
                $folioFinal,
                $idSesion,
                $nombreOperador,
                ($metodoPago === 'transferencia')
                    ? "Unidades reservadas por transferencia {$estadoTransferencia} ({$folioFinal})."
                    : "Salida de inventario por {$tipoOperacion} {$folioFinal}."
            );
        }

        $stmtDetalle->close();
        $stmtStock->close();

        // Si es transferencia bancaria, registrar el registro de control en `transferencias_bancarias`
        $idTransferencia = null;
        if ($metodoPago === 'transferencia') {
            $cfgBanco = obtenerConfiguracionSistema($conn);
            $benefDestino = (string)$cfgBanco['banco_beneficiario'];
            $bancoDestino = (string)$cfgBanco['banco_receptor'];
            $clabeDestino = (string)$cfgBanco['banco_clabe'];
            $obsTrf = trim((string)($datos['transferencia']['observaciones'] ?? ''));

            $stmtTrf = $conn->prepare("
                INSERT INTO transferencias_bancarias (
                    id_venta,
                    folio_venta,
                    banco_origen,
                    tipo_identificador,
                    ultimos_cuatro,
                    beneficiario_destino,
                    banco_destino,
                    clabe_destino,
                    importe,
                    referencia_pago,
                    referencia_cliente,
                    comprobante_archivo,
                    estado,
                    observaciones
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtTrf->bind_param(
                "isssssssdsssss",
                $idVenta,
                $folioFinal,
                $bancoTransferencia,
                $tipoIdentificadorTrf,
                $cuentaOrigenUltimos4,
                $benefDestino,
                $bancoDestino,
                $clabeDestino,
                $totalServidor,
                $referenciaTransferencia,
                $referenciaClienteTrf,
                $rutaComprobante,
                $estadoTransferencia,
                $obsTrf
            );
            if (!$stmtTrf->execute()) {
                throw new Exception('No se pudo registrar el control de la transferencia bancaria.');
            }
            $idTransferencia = (int)$conn->insert_id;
            $stmtTrf->close();
        }

        registrarBitacoraSistema(
            $conn,
            $idSesion,
            $nombreOperador,
            $rolSesion,
            ($metodoPago === 'transferencia') ? 'Transferencias' : (($tipoOperacion === 'venta') ? 'Ventas' : 'Compras'),
            ($metodoPago === 'transferencia')
                ? "Registro de pago por transferencia ({$estadoTransferencia})"
                : (($tipoOperacion === 'venta') ? 'Registro de venta en mostrador' : 'Registro de compra de cliente'),
            "Operación {$folioFinal} registrada por \${$totalServidor} MXN mediante {$metodoPago}." . ($metodoPago === 'transferencia' ? " Banco origen: {$bancoTransferencia} (**** {$cuentaOrigenUltimos4}). Inventario reservado." : ""),
            $folioFinal
        );

        $conn->commit();

        $_SESSION['tokens_operacion'][] = $tokenOperacion;

        if ($metodoPago === 'transferencia') {
            $mensajeExito = "Operación {$folioFinal} registrada con pago por transferencia bancaria ({$estadoTransferencia}). Las unidades han quedado reservadas hasta que el personal verifique y confirme el pago.";
        } else {
            $mensajeExito = ($tipoOperacion === 'venta')
                ? "Venta registrada correctamente con el folio {$folioFinal}."
                : "¡Compra realizada con éxito! Tu folio de pedido es {$folioFinal}.";
        }

        return [
            'success' => true,
            'message' => $mensajeExito,
            'operacion' => [
                'id_venta' => $idVenta,
                'id_transferencia' => $idTransferencia,
                'folio' => $folioFinal,
                'tipo_operacion' => $tipoOperacion,
                'subtotal' => $subtotalProductos,
                'porcentaje_extra' => $porcentajeExtra,
                'cargo_extra' => $cargoExtra,
                'total' => $totalServidor,
                'metodo_pago' => $metodoPago,
                'estado_pago' => $estadoPago,
                'estado_transferencia' => $estadoTransferencia,
                'monto_recibido' => $montoRecibido,
                'cambio' => $cambio,
                'marca_tarjeta' => $marcaTarjeta,
                'banco_transferencia' => $bancoTransferencia,
                'cuenta_origen_ultimos4' => $cuentaOrigenUltimos4,
                'ultimos_cuatro' => $ultimosCuatro ?: $cuentaOrigenUltimos4,
                'referencia_simulada' => $referenciaSimulada,
                'referencia_transferencia' => $referenciaTransferencia,
                'comprobante_transferencia' => $rutaComprobante,
                'ticket_url' => 'ticket.php?id=' . $idVenta
            ]
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return [
            'success' => false,
            'message' => 'No se pudo completar la operación: ' . $e->getMessage()
        ];
    }
}

switch ($accion) {

    case "login":
        session_start();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $datos = json_decode(
            file_get_contents('php://input'),
            true
        ) ?? [];

        $usuario = trim($datos['usuario'] ?? '');
        $clave = $datos['clave'] ?? '';

        if ($usuario === '' || $clave === '') {
            echo json_encode([
                'success' => false,
                'message' => 'Completa todos los campos.'
            ]);
            exit;
        }

        $sql = "SELECT
                    id,
                    usuario,
                    alias,
                    clave,
                    rol
                FROM cuentas
                WHERE (alias = ? OR usuario = ?)
                AND activo = 1
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $usuario, $usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $cuenta = $resultado->fetch_assoc();

        if (!$cuenta || !password_verify($clave, $cuenta['clave'])) {

            $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;

            echo json_encode([
                'success' => false,
                'message' => 'Usuario o contraseña incorrectos. Intento ' . $_SESSION['intentos'] . ' de 3.',
                'bloqueado' => $_SESSION['intentos'] >= 3
            ]);

            exit;
        }

        $_SESSION['id'] = $cuenta['id'];
        $_SESSION['usuario'] = $cuenta['usuario'];
        $_SESSION['alias'] = $cuenta['alias'];
        $_SESSION['rol'] = $cuenta['rol'];
        $_SESSION['intentos'] = 0;

        echo json_encode([
            'success' => true,
            'message' => 'Inicio de sesión exitoso.'
        ]);

        $stmt->close();
        $conn->close();
        break;

    case "lista_productos":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";
        asegurarEsquemaV4($conn);

        header('Content-Type: application/json; charset=utf-8');

        $sql = "SELECT
                    id_producto,
                    cod_barras,
                    nombre,
                    cantidad,
                    stock_reservado,
                    stock_defectuoso,
                    stock_revision,
                    proveedor,
                    categoria,
                    especificaciones,
                    fecha_caducidad,
                    costo_compra,
                    costo_venta,
                    meses_garantia
                FROM productos
                ORDER BY id_producto DESC";

        $resultado = $conn->query($sql);

        $datos = [];

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }
        }

        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE
        );

        $conn->close();
        break;

    case "lista_usuarios":
        require_once "seguridad.php";
        adminEmpleado();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $sql = "SELECT
                    id,
                    usuario,
                    alias,
                    telefono,
                    correo,
                    sexo
                FROM cuentas
                WHERE rol = 'usuario'
                ORDER BY id DESC";

        $resultado = $conn->query($sql);

        $datos = [];

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }
        }

        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE
        );

        $conn->close();
        break;

    case "lista_empleados":
        require_once "seguridad.php";
        soloAdmin();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $sql = "SELECT
                    id,
                    usuario,
                    alias,
                    telefono,
                    correo,
                    sexo,
                    rol
                FROM cuentas
                WHERE rol IN ('administrador', 'empleado')
                ORDER BY id DESC";

        $resultado = $conn->query($sql);

        $datos = [];

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }
        }

        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE
        );

        $conn->close();
        break;

    case "guardar_producto":
        require_once "seguridad.php";
        adminEmpleado();

        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";
        asegurarEsquemaV4($conn);

        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id_producto'] ?? 0);
        $codigo = trim($_POST['cod_barras'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $cantidad = (int)($_POST['cantidad'] ?? 0);
        $proveedor = trim($_POST['proveedor'] ?? '');
        $categoria = trim($_POST['categoria'] ?? 'Componentes');
        if ($categoria === '') {
            $categoria = 'Componentes';
        }
        $especificaciones = trim($_POST['especificaciones'] ?? '');
        $fecha = trim($_POST['fecha_caducidad'] ?? '');
        $costoCompra = (float)($_POST['costo_compra'] ?? 0);
        $costoVenta = (float)($_POST['costo_venta'] ?? 0);
        $mesesGarantia = max(1, (int)($_POST['meses_garantia'] ?? 12));

        $fechaCaducidad = $fecha === '' ? null : $fecha;

        if ($codigo === '' || $nombre === '') {
            echo json_encode([
                'success' => false,
                'message' => 'Código de barras y nombre son obligatorios.'
            ]);
            exit;
        }

        if ($cantidad < 0 || $costoCompra < 0 || $costoVenta < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Cantidad y costos no pueden ser negativos.'
            ]);
            exit;
        }

        try {
            $idSesion = (int)($_SESSION['id'] ?? 0);
            $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Personal'));
            $rolSesion = (string)($_SESSION['rol'] ?? 'empleado');

            if ($id > 0) {
                $stmtPrev = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ? LIMIT 1");
                $stmtPrev->bind_param("i", $id);
                $stmtPrev->execute();
                $prevRow = $stmtPrev->get_result()->fetch_assoc();
                $stmtPrev->close();
                $stockAnterior = $prevRow ? (int)$prevRow['cantidad'] : 0;

                $sql = "UPDATE productos
                        SET cod_barras = ?,
                            nombre = ?,
                            cantidad = ?,
                            proveedor = ?,
                            categoria = ?,
                            especificaciones = ?,
                            fecha_caducidad = ?,
                            costo_compra = ?,
                            costo_venta = ?,
                            meses_garantia = ?
                        WHERE id_producto = ?";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "ssissssddii",
                    $codigo,
                    $nombre,
                    $cantidad,
                    $proveedor,
                    $categoria,
                    $especificaciones,
                    $fechaCaducidad,
                    $costoCompra,
                    $costoVenta,
                    $mesesGarantia,
                    $id
                );
                $stmt->execute();

                if ($stockAnterior !== $cantidad) {
                    registrarMovimientoInventario(
                        $conn,
                        $id,
                        $nombre,
                        'ajuste_manual',
                        abs($cantidad - $stockAnterior),
                        $stockAnterior,
                        $cantidad,
                        'Disponible para venta',
                        'PROD-' . $id,
                        $idSesion,
                        $nombreSesion,
                        "Ajuste manual de inventario de {$stockAnterior} a {$cantidad} unidades."
                    );
                }
            } else {
                $sql = "INSERT INTO productos
                            (cod_barras, nombre, cantidad, proveedor, categoria, especificaciones,
                             fecha_caducidad, costo_compra, costo_venta, meses_garantia)
                        VALUES
                            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "ssissssddi",
                    $codigo,
                    $nombre,
                    $cantidad,
                    $proveedor,
                    $categoria,
                    $especificaciones,
                    $fechaCaducidad,
                    $costoCompra,
                    $costoVenta,
                    $mesesGarantia
                );
                $stmt->execute();
                $nuevoId = (int)$conn->insert_id;

                registrarMovimientoInventario(
                    $conn,
                    $nuevoId,
                    $nombre,
                    'alta_producto',
                    $cantidad,
                    0,
                    $cantidad,
                    'Disponible para venta',
                    'PROD-' . $nuevoId,
                    $idSesion,
                    $nombreSesion,
                    "Alta de producto nuevo con {$cantidad} unidades iniciales."
                );
            }

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolSesion,
                'Productos',
                $id > 0 ? 'Actualización de producto' : 'Registro de producto',
                "Producto \"{$nombre}\" ({$codigo}) guardado con stock disponible: {$cantidad}.",
                $codigo
            );

            echo json_encode([
                'success' => true,
                'message' => 'Producto guardado correctamente.'
            ]);

        } catch (Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => 'No se pudo guardar el producto. Verifica que el código de barras no esté repetido.'
            ]);
        }
        break;

    case "guardar_cuenta":
        require_once "seguridad.php";
        adminEmpleado();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $rolSesion = $_SESSION['rol'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $usuario = trim($_POST['usuario'] ?? '');
        $alias = trim($_POST['alias'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $telefono = trim($_POST['telefono'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $sexo = $_POST['sexo'] ?? '';
        $rol = $_POST['rol'] ?? 'usuario';

        $rolesPermitidos = [
            'administrador',
            'empleado',
            'usuario'
        ];

        if (!in_array($rol, $rolesPermitidos, true)) {
            $rol = 'usuario';
        }

        // Un empleado únicamente puede crear/editar cuentas de tipo 'usuario' (cliente), nunca modificar roles ni cuentas administrativas
        if ($rolSesion === 'empleado') {
            $rol = 'usuario';
            if ($id > 0) {
                $stmtCheck = $conn->prepare("SELECT rol FROM cuentas WHERE id = ? LIMIT 1");
                $stmtCheck->bind_param("i", $id);
                $stmtCheck->execute();
                $cuentaObj = $stmtCheck->get_result()->fetch_assoc();
                $stmtCheck->close();
                if ($cuentaObj && $cuentaObj['rol'] !== 'usuario') {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Acceso denegado: Un empleado no puede modificar cuentas de empleados o administradores.'
                    ]);
                    exit;
                }
            }
        }

        if (
            $usuario === '' ||
            $alias === '' ||
            $telefono === '' ||
            $correo === '' ||
            $sexo === ''
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'Completa los campos obligatorios.'
            ]);
            exit;
        }

        if (
            $clave !== '' &&
            !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*]).{8,}$/', $clave)
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'La clave requiere mínimo 8 caracteres, mayúscula, minúscula, número y carácter especial.'
            ]);
            exit;
        }

        try {

            if ($id > 0) {

                if ($clave !== '') {

                    $claveHash = password_hash(
                        $clave,
                        PASSWORD_DEFAULT
                    );

                    $sql = "UPDATE cuentas
                            SET usuario = ?,
                                alias = ?,
                                clave = ?,
                                telefono = ?,
                                correo = ?,
                                sexo = ?,
                                rol = ?
                            WHERE id = ?";

                    $stmt = $conn->prepare($sql);

                    $stmt->bind_param(
                        "sssssssi",
                        $usuario,
                        $alias,
                        $claveHash,
                        $telefono,
                        $correo,
                        $sexo,
                        $rol,
                        $id
                    );

                } else {

                    $sql = "UPDATE cuentas
                            SET usuario = ?,
                                alias = ?,
                                telefono = ?,
                                correo = ?,
                                sexo = ?,
                                rol = ?
                            WHERE id = ?";

                    $stmt = $conn->prepare($sql);

                    $stmt->bind_param(
                        "ssssssi",
                        $usuario,
                        $alias,
                        $telefono,
                        $correo,
                        $sexo,
                        $rol,
                        $id
                    );
                }

            } else {

                if ($clave === '') {
                    echo json_encode([
                        'success' => false,
                        'message' => 'La clave es obligatoria.'
                    ]);
                    exit;
                }

                $claveHash = password_hash(
                    $clave,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO cuentas
                            (usuario, alias, clave, telefono, correo, sexo, rol)
                        VALUES
                            (?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sssssss",
                    $usuario,
                    $alias,
                    $claveHash,
                    $telefono,
                    $correo,
                    $sexo,
                    $rol
                );
            }

            $stmt->execute();

            echo json_encode([
                'success' => true,
                'message' => 'Información guardada correctamente.'
            ]);

        } catch (Throwable $e) {

            echo json_encode([
                'success' => false,
                'message' => 'No se pudo guardar. Verifica que el alias y correo no estén repetidos.'
            ]);
        }
        break;

    case "eliminar_producto":
        require_once "seguridad.php";
        soloAdmin();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'ID no válido.'
            ]);
            exit;
        }

        $sql = "DELETE FROM productos
                WHERE id_producto = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Producto eliminado correctamente.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No se pudo eliminar el producto.'
            ]);
        }
        break;

    case "eliminar_cuenta":
        require_once "seguridad.php";
        soloAdmin();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'ID no válido.'
            ]);
            exit;
        }

        if ($id === (int)($_SESSION['id'] ?? 0)) {
            echo json_encode([
                'success' => false,
                'message' => 'No puedes eliminar tu propia cuenta.'
            ]);
            exit;
        }

        $sql = "DELETE FROM cuentas
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Cuenta eliminada correctamente.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No se pudo eliminar la cuenta.'
            ]);
        }
        break;

    case "registrar_venta":
        require_once "seguridad.php";
        adminEmpleado();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $datos = leerPayloadOperacion();
        $archivoComp = $_FILES['comprobante'] ?? null;

        $respuesta = procesarOperacionTienda($conn, 'venta', $datos, $archivoComp);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "registrar_compra":
        require_once "seguridad.php";
        soloUsuario();

        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');

        $datos = leerPayloadOperacion();
        $archivoComp = $_FILES['comprobante'] ?? null;

        $respuesta = procesarOperacionTienda($conn, 'compra', $datos, $archivoComp);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "historial_ventas":
        require_once "seguridad.php";
        adminEmpleado();

        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";
        asegurarEsquemaV4($conn);

        header('Content-Type: application/json; charset=utf-8');

        $sql = "
            SELECT
                v.id_venta,
                v.folio,
                v.nombre_operador,
                v.fecha_operacion,
                v.total,
                v.metodo_pago,
                v.estado_pago,
                v.estado_transferencia,
                v.monto_recibido,
                v.cambio,
                v.marca_tarjeta,
                v.banco_transferencia,
                v.cuenta_origen_ultimos4,
                v.ultimos_cuatro,
                v.referencia_transferencia,
                v.comprobante_transferencia,
                COALESCE(SUM(d.cantidad), 0) AS total_articulos,
                GROUP_CONCAT(CONCAT(d.nombre_producto, ' (x', d.cantidad, ')') SEPARATOR ', ') AS resumen_productos
            FROM ventas v
            LEFT JOIN detalle_ventas d ON d.id_venta = v.id_venta
            WHERE v.tipo_operacion = 'venta'
            GROUP BY v.id_venta
            ORDER BY v.id_venta DESC
        ";

        $resultado = $conn->query($sql);
        $datos = [];

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }
        }

        echo json_encode($datos, JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "historial_compras":
        require_once "seguridad.php";
        soloUsuario();

        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";
        asegurarEsquemaV4($conn);

        header('Content-Type: application/json; charset=utf-8');

        $idUsuario = (int)($_SESSION['id'] ?? 0);

        $sql = "
            SELECT
                v.id_venta,
                v.folio,
                v.nombre_operador,
                v.fecha_operacion,
                v.total,
                v.metodo_pago,
                v.estado_pago,
                v.estado_transferencia,
                v.marca_tarjeta,
                v.banco_transferencia,
                v.cuenta_origen_ultimos4,
                v.ultimos_cuatro,
                v.referencia_simulada,
                v.referencia_transferencia,
                v.comprobante_transferencia,
                t.id_transferencia,
                COALESCE(SUM(d.cantidad), 0) AS total_articulos,
                GROUP_CONCAT(CONCAT(d.nombre_producto, ' (x', d.cantidad, ')') SEPARATOR ', ') AS resumen_productos
            FROM ventas v
            LEFT JOIN detalle_ventas d ON d.id_venta = v.id_venta
            LEFT JOIN transferencias_bancarias t ON t.id_venta = v.id_venta
            WHERE v.tipo_operacion = 'compra'
              AND v.id_usuario = ?
            GROUP BY v.id_venta
            ORDER BY v.id_venta DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $datos = [];

        while ($fila = $resultado->fetch_assoc()) {
            $datos[] = $fila;
        }

        echo json_encode($datos, JSON_UNESCAPED_UNICODE);

        $stmt->close();
        $conn->close();
        break;

    case "ventas_para_postventa":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);
        ejecutarSeederSimulacionNoviembre2026($conn);

        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);

        $conds = ["(v.metodo_pago != 'transferencia' OR v.estado_transferencia = 'Confirmada')"];
        if ($rolActual === 'usuario') {
            $conds[] = "v.id_usuario = " . $idSesion;
        }
        $whereRol = "WHERE " . implode(" AND ", $conds);

        $sqlVentas = "
            SELECT
                v.id_venta,
                v.folio,
                v.tipo_operacion,
                v.fecha_operacion,
                v.id_usuario,
                COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
                v.id_empleado,
                COALESCE(ce.usuario, v.nombre_operador) AS nombre_empleado,
                v.total,
                v.metodo_pago,
                v.marca_tarjeta,
                v.banco_transferencia
            FROM ventas v
            LEFT JOIN cuentas cu ON cu.id = v.id_usuario
            LEFT JOIN cuentas ce ON ce.id = v.id_empleado
            {$whereRol}
            ORDER BY v.fecha_operacion DESC, v.id_venta DESC
            LIMIT 150
        ";

        $resV = $conn->query($sqlVentas);
        $listaVentas = [];

        $sqlDet = "
            SELECT
                d.id_detalle,
                d.id_venta,
                d.id_producto,
                d.cod_barras,
                d.nombre_producto,
                d.cantidad,
                d.precio_unitario,
                d.subtotal,
                COALESCE(p.meses_garantia, 12) AS meses_garantia,
                COALESCE(p.cantidad, 0) AS stock_disponible_actual,
                COALESCE((
                    SELECT SUM(dev.cantidad)
                    FROM devoluciones dev
                    WHERE dev.id_detalle = d.id_detalle
                      AND dev.estado != 'Rechazada'
                ), 0) AS cantidad_devuelta,
                COALESCE((
                    SELECT SUM(gar.cantidad)
                    FROM garantias gar
                    WHERE gar.id_detalle = d.id_detalle
                      AND gar.estado != 'Rechazada'
                      AND gar.tipo_resolucion IN ('Reembolso', 'Reemplazo')
                ), 0) AS cantidad_garantia_resuelta
            FROM detalle_ventas d
            LEFT JOIN productos p ON p.id_producto = d.id_producto
            WHERE d.id_venta = ?
            ORDER BY d.id_detalle ASC
        ";
        $stmtDet = $conn->prepare($sqlDet);

        if ($resV && $stmtDet) {
            $hoy = date('Y-m-d');
            while ($v = $resV->fetch_assoc()) {
                $idV = (int)$v['id_venta'];
                $stmtDet->bind_param("i", $idV);
                $stmtDet->execute();
                $resD = $stmtDet->get_result();
                $items = [];
                while ($d = $resD->fetch_assoc()) {
                    $cantComprada = (int)$d['cantidad'];
                    $cantAfectada = (int)$d['cantidad_devuelta'] + (int)$d['cantidad_garantia_resuelta'];
                    $d['cantidad_disponible_devolver'] = max(0, $cantComprada - $cantAfectada);

                    $mesesGar = max(1, (int)$d['meses_garantia']);
                    $fechaVenc = date('Y-m-d', strtotime($v['fecha_operacion'] . " +{$mesesGar} months"));
                    $d['fecha_vencimiento_garantia'] = $fechaVenc;
                    $d['garantia_vigente'] = ($hoy <= $fechaVenc);
                    $diasRestantes = (int)floor((strtotime($fechaVenc) - strtotime($hoy)) / 86400);
                    $d['dias_restantes_garantia'] = $diasRestantes;

                    $items[] = $d;
                }
                $v['detalles'] = $items;
                $listaVentas[] = $v;
            }
            $stmtDet->close();
        }

        // Incluir lista de productos con existencias para reemplazos autorizados
        $productosReemplazo = [];
        $resPR = $conn->query("SELECT id_producto, cod_barras, nombre, cantidad, costo_venta, categoria FROM productos ORDER BY nombre ASC");
        if ($resPR) {
            while ($pr = $resPR->fetch_assoc()) {
                $productosReemplazo[] = $pr;
            }
        }

        echo json_encode([
            'success' => true,
            'ventas' => $listaVentas,
            'productos' => $productosReemplazo
        ], JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "listar_devoluciones":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);
        ejecutarSeederSimulacionNoviembre2026($conn);

        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);

        $estadoFiltro = trim((string)($_GET['estado'] ?? ''));
        $fechaInicio = trim((string)($_GET['fecha_inicio'] ?? ''));
        $fechaFin = trim((string)($_GET['fecha_fin'] ?? ''));
        $busqueda = trim((string)($_GET['busqueda'] ?? ''));

        $condiciones = ["1=1"];
        $tipos = "";
        $valores = [];

        if ($rolActual === 'usuario') {
            $condiciones[] = "(dev.id_cliente = ? OR v.id_usuario = ?)";
            $tipos .= "ii";
            $valores[] = $idSesion;
            $valores[] = $idSesion;
        }

        if ($estadoFiltro !== '' && in_array($estadoFiltro, ['Pendiente', 'Aprobada', 'Rechazada', 'Completada'], true)) {
            $condiciones[] = "dev.estado = ?";
            $tipos .= "s";
            $valores[] = $estadoFiltro;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
            $condiciones[] = "dev.fecha_devolucion >= ?";
            $tipos .= "s";
            $valores[] = $fechaInicio . ' 00:00:00';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
            $condiciones[] = "dev.fecha_devolucion <= ?";
            $tipos .= "s";
            $valores[] = $fechaFin . ' 23:59:59';
        }

        if ($busqueda !== '') {
            $condiciones[] = "(dev.folio_devolucion LIKE ? OR v.folio LIKE ? OR dev.nombre_producto LIKE ? OR dev.nombre_cliente LIKE ? OR dev.motivo LIKE ?)";
            $tipos .= "sssss";
            $like = '%' . $busqueda . '%';
            array_push($valores, $like, $like, $like, $like, $like);
        }

        $whereSQL = implode(" AND ", $condiciones);
        $sql = "
            SELECT
                dev.*,
                v.folio AS folio_venta,
                v.fecha_operacion AS fecha_venta_original,
                v.metodo_pago AS metodo_pago_venta,
                d.cantidad AS cantidad_comprada_original,
                d.precio_unitario,
                COALESCE(p.cantidad, 0) AS stock_disponible_producto
            FROM devoluciones dev
            INNER JOIN ventas v ON v.id_venta = dev.id_venta
            LEFT JOIN detalle_ventas d ON d.id_detalle = dev.id_detalle
            LEFT JOIN productos p ON p.id_producto = dev.id_producto
            WHERE {$whereSQL}
            ORDER BY dev.fecha_devolucion DESC, dev.id_devolucion DESC
        ";

        $stmt = $conn->prepare($sql);
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$valores);
        }
        $stmt->execute();
        $res = $stmt->get_result();

        $devoluciones = [];
        while ($f = $res->fetch_assoc()) {
            $devoluciones[] = $f;
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'devoluciones' => $devoluciones
        ], JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "registrar_devolucion":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idVenta = (int)($datos['id_venta'] ?? 0);
        $idDetalle = (int)($datos['id_detalle'] ?? 0);
        $cantidadDev = (int)($datos['cantidad'] ?? 0);
        $motivo = trim((string)($datos['motivo'] ?? ''));
        $observaciones = trim((string)($datos['observaciones'] ?? ''));

        $tipoResolucion = trim((string)($datos['tipo_resolucion'] ?? 'Reembolso'));
        if (!in_array($tipoResolucion, ['Reembolso', 'Reemplazo'], true)) {
            $tipoResolucion = 'Reembolso';
        }

        $condicionesValidas = ['Buenas condiciones', 'Defectuoso', 'Dañado', 'En revisión', 'No apto para venta'];
        $condicionProducto = trim((string)($datos['condicion_producto'] ?? 'Buenas condiciones'));
        if (!in_array($condicionProducto, $condicionesValidas, true)) {
            $condicionProducto = 'Buenas condiciones';
        }

        $metodoReembolso = trim((string)($datos['metodo_reembolso'] ?? 'Efectivo'));
        $idProductoReemplazoReq = (int)($datos['id_producto_reemplazo'] ?? 0);

        // Regla estricta de inventario: solo productos en "Buenas condiciones" pueden reintegrarse como disponibles para venta
        $reintegrarInv = ($condicionProducto === 'Buenas condiciones')
            ? (isset($datos['reintegrar_inventario']) ? ((int)$datos['reintegrar_inventario'] ? 1 : 0) : 1)
            : 0;

        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario'));

        // Un cliente nunca puede aprobar o completar su propia devolución
        $estadoInicial = trim((string)($datos['estado'] ?? 'Pendiente'));
        if ($rolActual === 'usuario' || !in_array($estadoInicial, ['Pendiente', 'Aprobada', 'Rechazada', 'Completada'], true)) {
            $estadoInicial = 'Pendiente';
        }

        if ($idVenta <= 0 || $idDetalle <= 0) {
            echo json_encode(['success' => false, 'message' => 'Selecciona una venta registrada y un producto válido.']);
            exit;
        }

        if ($cantidadDev <= 0) {
            echo json_encode(['success' => false, 'message' => 'La cantidad a devolver debe ser mayor a cero.']);
            exit;
        }

        if (mb_strlen($motivo) < 4) {
            echo json_encode(['success' => false, 'message' => 'Describe el motivo de la devolución (mínimo 4 caracteres).']);
            exit;
        }

        $conn->begin_transaction();

        try {
            $stmtVer = $conn->prepare("
                SELECT
                    v.id_venta,
                    v.folio,
                    v.metodo_pago,
                    v.marca_tarjeta,
                    v.banco_transferencia,
                    v.estado_transferencia,
                    v.id_usuario,
                    COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
                    v.id_empleado,
                    COALESCE(ce.usuario, v.nombre_operador) AS nombre_empleado,
                    d.id_detalle,
                    d.id_producto,
                    d.nombre_producto,
                    d.cantidad AS cantidad_comprada,
                    d.precio_unitario
                FROM ventas v
                INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
                LEFT JOIN cuentas cu ON cu.id = v.id_usuario
                LEFT JOIN cuentas ce ON ce.id = v.id_empleado
                WHERE v.id_venta = ? AND d.id_detalle = ?
                FOR UPDATE
            ");
            $stmtVer->bind_param("ii", $idVenta, $idDetalle);
            $stmtVer->execute();
            $infoOriginal = $stmtVer->get_result()->fetch_assoc();
            $stmtVer->close();

            if (!$infoOriginal) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'El producto indicado no pertenece a la venta seleccionada.']);
                exit;
            }

            if ($infoOriginal['metodo_pago'] === 'transferencia' && $infoOriginal['estado_transferencia'] !== 'Confirmada') {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No es posible procesar una devolución sobre una transferencia que aún no ha sido confirmada.']);
                exit;
            }

            if ($rolActual === 'usuario' && (int)$infoOriginal['id_usuario'] !== $idSesion) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Solo puedes solicitar devoluciones de tus propias compras.']);
                exit;
            }

            // Verificar devoluciones previas Y garantías con reembolso/reemplazo previas sobre este mismo detalle
            $stmtPrev = $conn->prepare("
                SELECT COALESCE(SUM(cantidad), 0) AS ya_devueltas
                FROM devoluciones
                WHERE id_detalle = ?
                  AND estado != 'Rechazada'
                FOR UPDATE
            ");
            $stmtPrev->bind_param("i", $idDetalle);
            $stmtPrev->execute();
            $yaDevueltas = (int)($stmtPrev->get_result()->fetch_assoc()['ya_devueltas'] ?? 0);
            $stmtPrev->close();

            $stmtPrevGar = $conn->prepare("
                SELECT COALESCE(SUM(cantidad), 0) AS ya_garantia
                FROM garantias
                WHERE id_detalle = ?
                  AND estado != 'Rechazada'
                  AND tipo_resolucion IN ('Reembolso', 'Reemplazo')
                FOR UPDATE
            ");
            $stmtPrevGar->bind_param("i", $idDetalle);
            $stmtPrevGar->execute();
            $yaGarantia = (int)($stmtPrevGar->get_result()->fetch_assoc()['ya_garantia'] ?? 0);
            $stmtPrevGar->close();

            $cantidadComprada = (int)$infoOriginal['cantidad_comprada'];
            $totalPrevio = $yaDevueltas + $yaGarantia;
            $disponiblesDevolver = $cantidadComprada - $totalPrevio;

            if ($disponiblesDevolver <= 0) {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => "Este artículo ya agotó las unidades disponibles para devolución o reemplazo ({$totalPrevio} de {$cantidadComprada}). Se evitó una devolución duplicada."
                ]);
                exit;
            }

            if ($cantidadDev > $disponiblesDevolver) {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => "No se puede devolver una cantidad superior a la comprada. Compradas: {$cantidadComprada}, ya registradas: {$totalPrevio}, máximo disponible: {$disponiblesDevolver}."
                ]);
                exit;
            }

            $idProd = (int)$infoOriginal['id_producto'];
            $nomProd = (string)$infoOriginal['nombre_producto'];
            $precioUnitOrig = round((float)$infoOriginal['precio_unitario'], 2);
            $importeDevolucion = round($precioUnitOrig * $cantidadDev, 2);

            $metodoPagoOriginal = ($infoOriginal['metodo_pago'] === 'efectivo')
                ? 'Efectivo'
                : (($infoOriginal['metodo_pago'] === 'transferencia')
                    ? ('Transferencia (' . ($infoOriginal['banco_transferencia'] ?: 'Bancaria') . ')')
                    : ('Tarjeta (' . ($infoOriginal['marca_tarjeta'] ?: 'Bancaria') . ')'));

            if ($tipoResolucion === 'Reemplazo') {
                $metodoReembolso = 'No aplica (Reemplazo)';
            } elseif ($metodoReembolso === '') {
                $metodoReembolso = $metodoPagoOriginal;
            }

            // Resolver producto de reemplazo y diferencia de precio si aplica
            $idProdReemplazo = null;
            $nomProdReemplazo = null;
            $diferenciaPrecio = 0.00;
            $reemplazoDescontado = 0;

            if ($tipoResolucion === 'Reemplazo') {
                $idObjetivoReemplazo = ($idProductoReemplazoReq > 0) ? $idProductoReemplazoReq : $idProd;
                $stmtRep = $conn->prepare("SELECT id_producto, nombre, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtRep->bind_param("i", $idObjetivoReemplazo);
                $stmtRep->execute();
                $prodReempBD = $stmtRep->get_result()->fetch_assoc();
                $stmtRep->close();

                if (!$prodReempBD) {
                    $conn->rollback();
                    echo json_encode(['success' => false, 'message' => 'El producto seleccionado para reemplazo no existe.']);
                    exit;
                }

                $idProdReemplazo = (int)$prodReempBD['id_producto'];
                $nomProdReemplazo = (string)$prodReempBD['nombre'];
                $diferenciaPrecio = round(((float)$prodReempBD['costo_venta'] - $precioUnitOrig) * $cantidadDev, 2);

                // Si se completa inmediatamente el reemplazo, verificar existencias disponibles
                if ($estadoInicial === 'Completada') {
                    $stockReemp = (int)$prodReempBD['cantidad'];
                    if ($stockReemp < $cantidadDev) {
                        $conn->rollback();
                        echo json_encode([
                            'success' => false,
                            'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                        ]);
                        exit;
                    }
                    $stmtDescRep = $conn->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?");
                    $stmtDescRep->bind_param("iii", $cantidadDev, $idProdReemplazo, $cantidadDev);
                    $stmtDescRep->execute();
                    if ($stmtDescRep->affected_rows !== 1) {
                        $stmtDescRep->close();
                        $conn->rollback();
                        echo json_encode([
                            'success' => false,
                            'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                        ]);
                        exit;
                    }
                    $stmtDescRep->close();
                    $reemplazoDescontado = 1;
                }
            }

            // Bloquear producto original para actualizar stock disponible / defectuoso / en revisión según condición física
            $invActualizado = 0;
            $invDefectuosoReg = 0;
            $reembolsoAplicado = ($estadoInicial === 'Completada' && $tipoResolucion === 'Reembolso') ? 1 : 0;

            $stockOrigAntes = 0;
            if ($idProd > 0) {
                $stmtLockOrig = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtLockOrig->bind_param("i", $idProd);
                $stmtLockOrig->execute();
                $rowOrig = $stmtLockOrig->get_result()->fetch_assoc();
                $stmtLockOrig->close();
                $stockOrigAntes = $rowOrig ? (int)$rowOrig['cantidad'] : 0;
            }

            $idCliente = $infoOriginal['id_usuario'] ? (int)$infoOriginal['id_usuario'] : null;
            $nombreCliente = (string)$infoOriginal['nombre_cliente'];
            $idEmpleadoResp = ($rolActual !== 'usuario') ? $idSesion : ($infoOriginal['id_empleado'] ? (int)$infoOriginal['id_empleado'] : null);
            $nombreEmpleadoResp = ($rolActual !== 'usuario') ? $nombreSesion : (string)$infoOriginal['nombre_empleado'];

            $folioTemp = 'TMP-DEV-' . uniqid('', true);

            $stmtIns = $conn->prepare("
                INSERT INTO devoluciones (
                    folio_devolucion,
                    id_venta,
                    id_detalle,
                    id_producto,
                    nombre_producto,
                    id_cliente,
                    nombre_cliente,
                    id_empleado,
                    nombre_empleado,
                    cantidad,
                    motivo,
                    tipo_resolucion,
                    condicion_producto,
                    metodo_pago_original,
                    metodo_reembolso,
                    id_producto_reemplazo,
                    nombre_producto_reemplazo,
                    diferencia_precio,
                    importe,
                    estado,
                    reintegrar_inventario,
                    inventario_actualizado,
                    inventario_defectuoso_registrado,
                    reemplazo_descontado,
                    reembolso_aplicado,
                    observaciones,
                    es_simulacion
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
            ");
            $stmtIns->bind_param(
                "siiisisisisssssisddsiiiiis",
                $folioTemp,
                $idVenta,
                $idDetalle,
                $idProd,
                $nomProd,
                $idCliente,
                $nombreCliente,
                $idEmpleadoResp,
                $nombreEmpleadoResp,
                $cantidadDev,
                $motivo,
                $tipoResolucion,
                $condicionProducto,
                $metodoPagoOriginal,
                $metodoReembolso,
                $idProdReemplazo,
                $nomProdReemplazo,
                $diferenciaPrecio,
                $importeDevolucion,
                $estadoInicial,
                $reintegrarInv,
                $invActualizado,
                $invDefectuosoReg,
                $reemplazoDescontado,
                $reembolsoAplicado,
                $observaciones
            );

            if (!$stmtIns->execute()) {
                throw new Exception('No se pudo guardar el registro de devolución.');
            }

            $idDevolucion = (int)$conn->insert_id;
            $stmtIns->close();

            $prefFolio = ($tipoResolucion === 'Reemplazo') ? 'REM-' : 'DEV-';
            $folioDev = $prefFolio . str_pad((string)$idDevolucion, 6, '0', STR_PAD_LEFT);
            $folioComprobante = ($estadoInicial === 'Completada') ? ('CMP-' . $folioDev) : null;

            $mensajeInventario = "";
            if ($estadoInicial === 'Completada' && $idProd > 0) {
                if ($condicionProducto === 'Buenas condiciones' && $reintegrarInv === 1) {
                    $stmtStock = $conn->prepare("UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?");
                    $stmtStock->bind_param("ii", $cantidadDev, $idProd);
                    $stmtStock->execute();
                    $stmtStock->close();
                    $invActualizado = 1;
                    $mensajeInventario .= " Se reintegraron {$cantidadDev} unidad(es) al inventario disponible.";
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        $nomProd,
                        'devolucion_apta',
                        $cantidadDev,
                        $stockOrigAntes,
                        $stockOrigAntes + $cantidadDev,
                        $condicionProducto,
                        $folioDev,
                        $idSesion,
                        $nombreSesion,
                        "Devolución completada en buenas condiciones ({$folioDev})."
                    );
                } elseif (in_array($condicionProducto, ['Defectuoso', 'Dañado', 'No apto para venta'], true)) {
                    $stmtDef = $conn->prepare("UPDATE productos SET stock_defectuoso = stock_defectuoso + ? WHERE id_producto = ?");
                    $stmtDef->bind_param("ii", $cantidadDev, $idProd);
                    $stmtDef->execute();
                    $stmtDef->close();
                    $invDefectuosoReg = 1;
                    $mensajeInventario .= " Producto clasificado como {$condicionProducto} (NO incrementa existencias disponibles para venta).";
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        $nomProd,
                        'ingreso_defectuoso',
                        $cantidadDev,
                        $stockOrigAntes,
                        $stockOrigAntes,
                        $condicionProducto,
                        $folioDev,
                        $idSesion,
                        $nombreSesion,
                        "Producto recibido como {$condicionProducto}; registrado en inventario defectuoso sin sumar a stock disponible."
                    );
                } elseif ($condicionProducto === 'En revisión') {
                    $stmtRev = $conn->prepare("UPDATE productos SET stock_revision = stock_revision + ? WHERE id_producto = ?");
                    $stmtRev->bind_param("ii", $cantidadDev, $idProd);
                    $stmtRev->execute();
                    $stmtRev->close();
                    $invDefectuosoReg = 1;
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        $nomProd,
                        'ingreso_revision',
                        $cantidadDev,
                        $stockOrigAntes,
                        $stockOrigAntes,
                        $condicionProducto,
                        $folioDev,
                        $idSesion,
                        $nombreSesion,
                        "Producto recibido en revisión técnica ({$folioDev})."
                    );
                }
            }

            if ($reemplazoDescontado === 1 && $idProdReemplazo > 0) {
                $stmtNewStk = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ?");
                $stmtNewStk->bind_param("i", $idProdReemplazo);
                $stmtNewStk->execute();
                $stkDesp = (int)($stmtNewStk->get_result()->fetch_assoc()['cantidad'] ?? 0);
                $stmtNewStk->close();
                $mensajeInventario .= " Se descontó {$cantidadDev} unidad(es) del inventario por entrega de reemplazo ({$nomProdReemplazo}).";
                registrarMovimientoInventario(
                    $conn,
                    $idProdReemplazo,
                    (string)$nomProdReemplazo,
                    'reemplazo_salida',
                    $cantidadDev,
                    $stkDesp + $cantidadDev,
                    $stkDesp,
                    'Entregado como reemplazo',
                    $folioDev,
                    $idSesion,
                    $nombreSesion,
                    "Entrega de reemplazo {$folioDev} correspondiente a venta {$infoOriginal['folio']}."
                );
            }

            $stmtUpFolio = $conn->prepare("
                UPDATE devoluciones
                SET folio_devolucion = ?,
                    folio_comprobante = ?,
                    inventario_actualizado = ?,
                    inventario_defectuoso_registrado = ?
                WHERE id_devolucion = ?
            ");
            $stmtUpFolio->bind_param("ssiii", $folioDev, $folioComprobante, $invActualizado, $invDefectuosoReg, $idDevolucion);
            $stmtUpFolio->execute();
            $stmtUpFolio->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Devoluciones',
                "Registro de {$tipoResolucion} ({$estadoInicial})",
                "Folio {$folioDev} sobre venta {$infoOriginal['folio']}: {$nomProd} (x{$cantidadDev}), condición: {$condicionProducto}.{$mensajeInventario}",
                $folioDev
            );

            $conn->commit();

            $tipoComp = ($tipoResolucion === 'Reemplazo') ? 'reemplazo' : 'devolucion';
            echo json_encode([
                'success' => true,
                'message' => "Operación registrada correctamente con el folio {$folioDev}.{$mensajeInventario}",
                'folio_devolucion' => $folioDev,
                'id_devolucion' => $idDevolucion,
                'comprobante_url' => ($folioComprobante !== null) ? ("comprobante.php?tipo={$tipoComp}&id={$idDevolucion}") : null
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Error al registrar devolución: ' . $e->getMessage()
            ]);
        }

        $conn->close();
        break;

    case "actualizar_estado_devolucion":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idDevolucion = (int)($datos['id_devolucion'] ?? 0);
        $nuevoEstado = trim((string)($datos['estado'] ?? ''));
        $condicionProducto = trim((string)($datos['condicion_producto'] ?? ''));
        $tipoResolucion = trim((string)($datos['tipo_resolucion'] ?? ''));
        $metodoReembolso = trim((string)($datos['metodo_reembolso'] ?? ''));
        $idProductoReemplazoReq = (int)($datos['id_producto_reemplazo'] ?? 0);
        $observaciones = trim((string)($datos['observaciones'] ?? ''));

        if ($idDevolucion <= 0 || !in_array($nuevoEstado, ['Pendiente', 'Aprobada', 'Rechazada', 'Completada'], true)) {
            echo json_encode(['success' => false, 'message' => 'Datos de actualización de devolución no válidos.']);
            exit;
        }

        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Empleado'));
        $rolActual = $_SESSION['rol'] ?? 'empleado';

        $conn->begin_transaction();

        try {
            $stmtDev = $conn->prepare("SELECT * FROM devoluciones WHERE id_devolucion = ? FOR UPDATE");
            $stmtDev->bind_param("i", $idDevolucion);
            $stmtDev->execute();
            $devActual = $stmtDev->get_result()->fetch_assoc();
            $stmtDev->close();

            if (!$devActual) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No se encontró la devolución solicitada.']);
                exit;
            }

            // Proteger contra doble reembolso / re-procesamiento de una operación ya completada
            if ($devActual['estado'] === 'Completada' && $nuevoEstado === 'Completada' && ((int)$devActual['reembolso_aplicado'] === 1 || (int)$devActual['reemplazo_descontado'] === 1)) {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => "La operación {$devActual['folio_devolucion']} ya fue completada previamente (Comprobante: {$devActual['folio_comprobante']}). Se evitó duplicar el reembolso o movimiento de inventario."
                ]);
                exit;
            }

            $condicionesValidas = ['Buenas condiciones', 'Defectuoso', 'Dañado', 'En revisión', 'No apto para venta'];
            if (!in_array($condicionProducto, $condicionesValidas, true)) {
                $condicionProducto = (string)($devActual['condicion_producto'] ?: 'Buenas condiciones');
            }

            if (!in_array($tipoResolucion, ['Reembolso', 'Reemplazo'], true)) {
                $tipoResolucion = (string)($devActual['tipo_resolucion'] ?: 'Reembolso');
            }

            if ($metodoReembolso === '') {
                $metodoReembolso = ($tipoResolucion === 'Reemplazo')
                    ? 'No aplica (Reemplazo)'
                    : (string)($devActual['metodo_reembolso'] ?: 'Efectivo');
            }

            // Solo un producto en buenas condiciones puede reintegrarse al stock disponible
            $reintegrarInv = ($condicionProducto === 'Buenas condiciones')
                ? (isset($datos['reintegrar_inventario']) ? ((int)$datos['reintegrar_inventario'] ? 1 : 0) : 1)
                : 0;

            $invYaActualizado = (int)$devActual['inventario_actualizado'];
            $invDefectuosoReg = (int)($devActual['inventario_defectuoso_registrado'] ?? 0);
            $reemplazoDescontado = (int)($devActual['reemplazo_descontado'] ?? 0);
            $reembolsoAplicado = (int)($devActual['reembolso_aplicado'] ?? 0);

            $idProd = (int)$devActual['id_producto'];
            $cant = (int)$devActual['cantidad'];
            $idProdReemplazo = $devActual['id_producto_reemplazo'] ? (int)$devActual['id_producto_reemplazo'] : null;
            $nomProdReemplazo = $devActual['nombre_producto_reemplazo'];
            $diferenciaPrecio = round((float)($devActual['diferencia_precio'] ?? 0.00), 2);
            $folioComprobante = $devActual['folio_comprobante'];
            $mensajeInventario = "";

            // 1. Validar stock si se va a completar un REEMPLAZO (antes de cualquier otro cambio)
            if ($nuevoEstado === 'Completada' && $tipoResolucion === 'Reemplazo' && $reemplazoDescontado === 0) {
                $idObjReemp = ($idProductoReemplazoReq > 0) ? $idProductoReemplazoReq : ($idProdReemplazo ?: $idProd);
                $stmtRep = $conn->prepare("SELECT id_producto, nombre, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtRep->bind_param("i", $idObjReemp);
                $stmtRep->execute();
                $prodReempBD = $stmtRep->get_result()->fetch_assoc();
                $stmtRep->close();

                if (!$prodReempBD || (int)$prodReempBD['cantidad'] < $cant) {
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                    ]);
                    exit;
                }

                $idProdReemplazo = (int)$prodReempBD['id_producto'];
                $nomProdReemplazo = (string)$prodReempBD['nombre'];
                $precioUnitOrig = $cant > 0 ? round((float)$devActual['importe'] / $cant, 2) : 0.00;
                $diferenciaPrecio = round(((float)$prodReempBD['costo_venta'] - $precioUnitOrig) * $cant, 2);

                $stkReempAntes = (int)$prodReempBD['cantidad'];
                $stmtDescRep = $conn->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?");
                $stmtDescRep->bind_param("iii", $cant, $idProdReemplazo, $cant);
                $stmtDescRep->execute();
                if ($stmtDescRep->affected_rows !== 1) {
                    $stmtDescRep->close();
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                    ]);
                    exit;
                }
                $stmtDescRep->close();
                $reemplazoDescontado = 1;
                $mensajeInventario .= " Se descontó {$cant} unidad(es) por entrega de reemplazo ({$nomProdReemplazo}).";

                registrarMovimientoInventario(
                    $conn,
                    $idProdReemplazo,
                    $nomProdReemplazo,
                    'reemplazo_salida',
                    $cant,
                    $stkReempAntes,
                    $stkReempAntes - $cant,
                    'Entregado como reemplazo',
                    $devActual['folio_devolucion'],
                    $idSesion,
                    $nombreSesion,
                    "Reemplazo completado ({$devActual['folio_devolucion']})."
                );
            }

            // 2. Clasificación del producto recibido (Disponible vs Defectuoso vs Revisión)
            if ($nuevoEstado === 'Completada' && $idProd > 0) {
                $stmtLock = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtLock->bind_param("i", $idProd);
                $stmtLock->execute();
                $stkOrigAntes = (int)($stmtLock->get_result()->fetch_assoc()['cantidad'] ?? 0);
                $stmtLock->close();

                if ($condicionProducto === 'Buenas condiciones' && $reintegrarInv === 1 && $invYaActualizado === 0) {
                    $stmtSum = $conn->prepare("UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?");
                    $stmtSum->bind_param("ii", $cant, $idProd);
                    $stmtSum->execute();
                    $stmtSum->close();
                    $invYaActualizado = 1;
                    $mensajeInventario .= " Se reintegraron {$cant} unidad(es) al inventario disponible de \"{$devActual['nombre_producto']}\".";
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        (string)$devActual['nombre_producto'],
                        'devolucion_apta',
                        $cant,
                        $stkOrigAntes,
                        $stkOrigAntes + $cant,
                        $condicionProducto,
                        $devActual['folio_devolucion'],
                        $idSesion,
                        $nombreSesion,
                        "Producto devuelto apto para venta; reintegrado al stock."
                    );
                } elseif (in_array($condicionProducto, ['Defectuoso', 'Dañado', 'No apto para venta'], true) && $invDefectuosoReg === 0) {
                    $stmtDef = $conn->prepare("UPDATE productos SET stock_defectuoso = stock_defectuoso + ? WHERE id_producto = ?");
                    $stmtDef->bind_param("ii", $cant, $idProd);
                    $stmtDef->execute();
                    $stmtDef->close();
                    $invDefectuosoReg = 1;
                    $mensajeInventario .= " Producto clasificado como {$condicionProducto} (no se suma a existencias disponibles).";
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        (string)$devActual['nombre_producto'],
                        'ingreso_defectuoso',
                        $cant,
                        $stkOrigAntes,
                        $stkOrigAntes,
                        $condicionProducto,
                        $devActual['folio_devolucion'],
                        $idSesion,
                        $nombreSesion,
                        "Artículo registrado como {$condicionProducto} en devolución {$devActual['folio_devolucion']}."
                    );
                } elseif ($condicionProducto === 'En revisión' && $invDefectuosoReg === 0) {
                    $stmtRev = $conn->prepare("UPDATE productos SET stock_revision = stock_revision + ? WHERE id_producto = ?");
                    $stmtRev->bind_param("ii", $cant, $idProd);
                    $stmtRev->execute();
                    $stmtRev->close();
                    $invDefectuosoReg = 1;
                    registrarMovimientoInventario(
                        $conn,
                        $idProd,
                        (string)$devActual['nombre_producto'],
                        'ingreso_revision',
                        $cant,
                        $stkOrigAntes,
                        $stkOrigAntes,
                        $condicionProducto,
                        $devActual['folio_devolucion'],
                        $idSesion,
                        $nombreSesion,
                        "Artículo enviado a revisión técnica ({$devActual['folio_devolucion']})."
                    );
                }
            }

            if ($nuevoEstado === 'Completada') {
                if ($tipoResolucion === 'Reembolso') {
                    $reembolsoAplicado = 1;
                }
                if (empty($folioComprobante)) {
                    $folioComprobante = 'CMP-' . $devActual['folio_devolucion'];
                }
            }

            $obsFinal = ($observaciones !== '') ? $observaciones : (string)($devActual['observaciones'] ?? '');

            $stmtUp = $conn->prepare("
                UPDATE devoluciones
                SET estado = ?,
                    tipo_resolucion = ?,
                    condicion_producto = ?,
                    metodo_reembolso = ?,
                    id_producto_reemplazo = ?,
                    nombre_producto_reemplazo = ?,
                    diferencia_precio = ?,
                    reintegrar_inventario = ?,
                    inventario_actualizado = ?,
                    inventario_defectuoso_registrado = ?,
                    reemplazo_descontado = ?,
                    reembolso_aplicado = ?,
                    folio_comprobante = ?,
                    observaciones = ?,
                    id_empleado = ?,
                    nombre_empleado = ?
                WHERE id_devolucion = ?
            ");
            $stmtUp->bind_param(
                "ssssisdiiiiissisi",
                $nuevoEstado,
                $tipoResolucion,
                $condicionProducto,
                $metodoReembolso,
                $idProdReemplazo,
                $nomProdReemplazo,
                $diferenciaPrecio,
                $reintegrarInv,
                $invYaActualizado,
                $invDefectuosoReg,
                $reemplazoDescontado,
                $reembolsoAplicado,
                $folioComprobante,
                $obsFinal,
                $idSesion,
                $nombreSesion,
                $idDevolucion
            );
            $stmtUp->execute();
            $stmtUp->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Devoluciones',
                "Actualización {$tipoResolucion} a {$nuevoEstado}",
                "Operación {$devActual['folio_devolucion']} actualizada a '{$nuevoEstado}' (condición: {$condicionProducto}).{$mensajeInventario}",
                $devActual['folio_devolucion']
            );

            $conn->commit();

            $tipoComp = ($tipoResolucion === 'Reemplazo') ? 'reemplazo' : 'devolucion';
            echo json_encode([
                'success' => true,
                'message' => "Operación {$devActual['folio_devolucion']} actualizada a \"{$nuevoEstado}\".{$mensajeInventario}",
                'folio_comprobante' => $folioComprobante,
                'comprobante_url' => ($nuevoEstado === 'Completada' && !empty($folioComprobante))
                    ? ("comprobante.php?tipo={$tipoComp}&id={$idDevolucion}")
                    : null
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar la devolución: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    case "consultar_vigencia_garantia":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);
        ejecutarSeederSimulacionNoviembre2026($conn);

        $termino = trim((string)($_GET['folio'] ?? ''));
        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);

        if ($termino === '') {
            echo json_encode(['success' => false, 'message' => 'Ingresa un folio de venta o código de barras para verificar vigencia.']);
            exit;
        }

        $condRol = ($rolActual === 'usuario') ? "AND v.id_usuario = {$idSesion}" : "";
        $like = '%' . $termino . '%';

        $sql = "
            SELECT
                v.id_venta,
                v.folio,
                v.fecha_operacion,
                COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
                d.id_detalle,
                d.id_producto,
                d.cod_barras,
                d.nombre_producto,
                d.cantidad,
                d.precio_unitario,
                COALESCE(p.meses_garantia, 12) AS meses_garantia
            FROM ventas v
            INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
            LEFT JOIN productos p ON p.id_producto = d.id_producto
            LEFT JOIN cuentas cu ON cu.id = v.id_usuario
            WHERE (v.folio LIKE ? OR d.cod_barras LIKE ? OR d.nombre_producto LIKE ?)
              AND (v.metodo_pago != 'transferencia' OR v.estado_transferencia = 'Confirmada')
              {$condRol}
            ORDER BY v.fecha_operacion DESC
            LIMIT 25
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();

        $resultados = [];
        $hoy = date('Y-m-d');

        while ($f = $res->fetch_assoc()) {
            $meses = max(1, (int)$f['meses_garantia']);
            $fechaVenc = date('Y-m-d', strtotime($f['fecha_operacion'] . " +{$meses} months"));
            $vigente = ($hoy <= $fechaVenc);
            $diasRestantes = (int)floor((strtotime($fechaVenc) - strtotime($hoy)) / 86400);

            $f['fecha_vencimiento'] = $fechaVenc;
            $f['vigente'] = $vigente;
            $f['dias_restantes'] = $diasRestantes;
            $resultados[] = $f;
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'resultados' => $resultados
        ], JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "listar_garantias":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);
        ejecutarSeederSimulacionNoviembre2026($conn);

        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);

        $estadoFiltro = trim((string)($_GET['estado'] ?? ''));
        $fechaInicio = trim((string)($_GET['fecha_inicio'] ?? ''));
        $fechaFin = trim((string)($_GET['fecha_fin'] ?? ''));
        $busqueda = trim((string)($_GET['busqueda'] ?? ''));

        $estadosValidos = ['Pendiente', 'En revisión', 'En reparación', 'Aprobada', 'Rechazada', 'Producto reemplazado', 'Finalizada'];

        $condiciones = ["1=1"];
        $tipos = "";
        $valores = [];

        if ($rolActual === 'usuario') {
            $condiciones[] = "(g.id_cliente = ? OR v.id_usuario = ?)";
            $tipos .= "ii";
            $valores[] = $idSesion;
            $valores[] = $idSesion;
        }

        if ($estadoFiltro !== '' && in_array($estadoFiltro, $estadosValidos, true)) {
            $condiciones[] = "g.estado = ?";
            $tipos .= "s";
            $valores[] = $estadoFiltro;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
            $condiciones[] = "g.fecha_solicitud >= ?";
            $tipos .= "s";
            $valores[] = $fechaInicio . ' 00:00:00';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
            $condiciones[] = "g.fecha_solicitud <= ?";
            $tipos .= "s";
            $valores[] = $fechaFin . ' 23:59:59';
        }

        if ($busqueda !== '') {
            $condiciones[] = "(g.folio_garantia LIKE ? OR v.folio LIKE ? OR g.nombre_producto LIKE ? OR g.nombre_cliente LIKE ? OR g.descripcion_falla LIKE ?)";
            $tipos .= "sssss";
            $like = '%' . $busqueda . '%';
            array_push($valores, $like, $like, $like, $like, $like);
        }

        $whereSQL = implode(" AND ", $condiciones);
        $sql = "
            SELECT
                g.*,
                v.folio AS folio_venta,
                COALESCE(p.meses_garantia, 12) AS meses_garantia_producto,
                COALESCE(p.cantidad, 0) AS stock_disponible_producto
            FROM garantias g
            INNER JOIN ventas v ON v.id_venta = g.id_venta
            LEFT JOIN productos p ON p.id_producto = g.id_producto
            WHERE {$whereSQL}
            ORDER BY g.fecha_solicitud DESC, g.id_garantia DESC
        ";

        $stmt = $conn->prepare($sql);
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$valores);
        }
        $stmt->execute();
        $res = $stmt->get_result();

        $hoy = date('Y-m-d');
        $garantias = [];
        while ($f = $res->fetch_assoc()) {
            $f['garantia_vigente'] = ($hoy <= (string)$f['fecha_vencimiento']);
            $garantias[] = $f;
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'garantias' => $garantias
        ], JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "registrar_garantia":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idVenta = (int)($datos['id_venta'] ?? 0);
        $idDetalle = (int)($datos['id_detalle'] ?? 0);
        $cantidadGar = max(1, (int)($datos['cantidad'] ?? 1));
        $descripcionFalla = trim((string)($datos['descripcion_falla'] ?? ''));
        $solucionAplicada = trim((string)($datos['solucion_aplicada'] ?? ''));
        $observaciones = trim((string)($datos['observaciones'] ?? ''));
        $tipoResolucion = trim((string)($datos['tipo_resolucion'] ?? 'Pendiente'));
        $condicionProducto = trim((string)($datos['condicion_producto'] ?? 'En revisión'));
        $idProdReempReq = (int)($datos['id_producto_reemplazo'] ?? 0);

        $rolActual = $_SESSION['rol'] ?? '';
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario'));

        $estadosValidos = ['Pendiente', 'En revisión', 'En reparación', 'Aprobada', 'Rechazada', 'Producto reemplazado', 'Finalizada'];
        $resolucionesValidas = ['Pendiente', 'Reparación', 'Reemplazo', 'Reembolso', 'Rechazo justificado'];
        $condicionesValidas = ['Defectuoso', 'Dañado', 'En revisión', 'No apto para venta', 'Buenas condiciones'];

        $estadoInicial = trim((string)($datos['estado'] ?? 'Pendiente'));
        if ($rolActual === 'usuario' || !in_array($estadoInicial, $estadosValidos, true)) {
            $estadoInicial = 'Pendiente';
            $tipoResolucion = 'Pendiente';
            $condicionProducto = 'En revisión';
        }
        if (!in_array($tipoResolucion, $resolucionesValidas, true)) {
            $tipoResolucion = ($estadoInicial === 'Producto reemplazado') ? 'Reemplazo' : 'Pendiente';
        }
        if (!in_array($condicionProducto, $condicionesValidas, true)) {
            $condicionProducto = 'En revisión';
        }

        if ($idVenta <= 0 || $idDetalle <= 0) {
            echo json_encode(['success' => false, 'message' => 'Selecciona una venta y producto válidos para la solicitud de garantía.']);
            exit;
        }

        if (mb_strlen($descripcionFalla) < 5) {
            echo json_encode(['success' => false, 'message' => 'Describe detalladamente la falla presentada por el producto (mínimo 5 caracteres).']);
            exit;
        }

        $conn->begin_transaction();

        try {
            $stmtVer = $conn->prepare("
                SELECT
                    v.id_venta,
                    v.folio,
                    v.fecha_operacion,
                    v.metodo_pago,
                    v.estado_transferencia,
                    v.id_usuario,
                    COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
                    v.id_empleado,
                    COALESCE(ce.usuario, v.nombre_operador) AS nombre_empleado,
                    d.id_detalle,
                    d.id_producto,
                    d.nombre_producto,
                    d.cantidad AS cantidad_comprada,
                    d.precio_unitario,
                    COALESCE(p.meses_garantia, 12) AS meses_garantia,
                    COALESCE(p.cantidad, 0) AS stock_actual
                FROM ventas v
                INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
                LEFT JOIN productos p ON p.id_producto = d.id_producto
                LEFT JOIN cuentas cu ON cu.id = v.id_usuario
                LEFT JOIN cuentas ce ON ce.id = v.id_empleado
                WHERE v.id_venta = ? AND d.id_detalle = ?
                FOR UPDATE
            ");
            $stmtVer->bind_param("ii", $idVenta, $idDetalle);
            $stmtVer->execute();
            $infoOriginal = $stmtVer->get_result()->fetch_assoc();
            $stmtVer->close();

            if (!$infoOriginal) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'El producto seleccionado no corresponde a la venta indicada.']);
                exit;
            }

            if ($infoOriginal['metodo_pago'] === 'transferencia' && $infoOriginal['estado_transferencia'] !== 'Confirmada') {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No se puede solicitar garantía sobre una compra cuya transferencia bancaria no ha sido confirmada.']);
                exit;
            }

            if ($rolActual === 'usuario' && (int)$infoOriginal['id_usuario'] !== $idSesion) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Solo puedes registrar solicitudes de garantía de tus propias compras.']);
                exit;
            }

            // Verificar que las unidades no hayan sido devueltas o reembolsadas ya
            $stmtDevPrev = $conn->prepare("
                SELECT COALESCE(SUM(cantidad), 0) AS dev_prev
                FROM devoluciones
                WHERE id_detalle = ? AND estado != 'Rechazada'
                FOR UPDATE
            ");
            $stmtDevPrev->bind_param("i", $idDetalle);
            $stmtDevPrev->execute();
            $devPrev = (int)($stmtDevPrev->get_result()->fetch_assoc()['dev_prev'] ?? 0);
            $stmtDevPrev->close();

            $stmtGarPrev = $conn->prepare("
                SELECT COALESCE(SUM(cantidad), 0) AS gar_prev
                FROM garantias
                WHERE id_detalle = ? AND estado != 'Rechazada' AND tipo_resolucion IN ('Reembolso', 'Reemplazo')
                FOR UPDATE
            ");
            $stmtGarPrev->bind_param("i", $idDetalle);
            $stmtGarPrev->execute();
            $garPrev = (int)($stmtGarPrev->get_result()->fetch_assoc()['gar_prev'] ?? 0);
            $stmtGarPrev->close();

            $disponiblesGar = (int)$infoOriginal['cantidad_comprada'] - ($devPrev + $garPrev);
            if ($cantidadGar > $disponiblesGar) {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => 'No hay unidades elegibles para garantía sobre esta partida (ya existen devoluciones, reembolsos o reemplazos registrados).'
                ]);
                exit;
            }

            $fechaCompra = (string)$infoOriginal['fecha_operacion'];
            $mesesGar = max(1, (int)$infoOriginal['meses_garantia']);
            $fechaVencimiento = date('Y-m-d', strtotime($fechaCompra . " +{$mesesGar} months"));
            $hoy = date('Y-m-d');

            if ($hoy > $fechaVencimiento && $estadoInicial !== 'Rechazada') {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => "La garantía de este producto venció el {$fechaVencimiento} ({$mesesGar} meses desde la compra)."
                ]);
                exit;
            }

            $idProd = (int)$infoOriginal['id_producto'];
            $nomProd = (string)$infoOriginal['nombre_producto'];
            $invDescontado = 0;
            $invDefectuosoReg = 0;
            $reembolsoAplicado = 0;
            $idProdReemplazo = null;
            $nomProdReemplazo = null;
            $diferenciaPrecio = 0.00;
            $importeReembolso = 0.00;
            $metodoReembolso = null;
            $mensajeExtra = "";

            if ($estadoInicial === 'Producto reemplazado' || ($tipoResolucion === 'Reemplazo' && $estadoInicial === 'Finalizada')) {
                $tipoResolucion = 'Reemplazo';
                $idObjReemp = ($idProdReempReq > 0) ? $idProdReempReq : $idProd;
                $stmtRep = $conn->prepare("SELECT id_producto, nombre, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtRep->bind_param("i", $idObjReemp);
                $stmtRep->execute();
                $prodReemp = $stmtRep->get_result()->fetch_assoc();
                $stmtRep->close();

                if (!$prodReemp || (int)$prodReemp['cantidad'] < $cantidadGar) {
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                    ]);
                    exit;
                }

                $idProdReemplazo = (int)$prodReemp['id_producto'];
                $nomProdReemplazo = (string)$prodReemp['nombre'];
                $diferenciaPrecio = round(((float)$prodReemp['costo_venta'] - (float)$infoOriginal['precio_unitario']) * $cantidadGar, 2);

                $stmtRestar = $conn->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?");
                $stmtRestar->bind_param("iii", $cantidadGar, $idProdReemplazo, $cantidadGar);
                $stmtRestar->execute();
                $stmtRestar->close();
                $invDescontado = 1;
                $mensajeExtra .= " Se descontó {$cantidadGar} unidad(es) del inventario por reemplazo.";
            }

            if ($idProd > 0 && in_array($condicionProducto, ['Defectuoso', 'Dañado', 'No apto para venta'], true)) {
                $stmtDef = $conn->prepare("UPDATE productos SET stock_defectuoso = stock_defectuoso + ? WHERE id_producto = ?");
                $stmtDef->bind_param("ii", $cantidadGar, $idProd);
                $stmtDef->execute();
                $stmtDef->close();
                $invDefectuosoReg = 1;
                $mensajeExtra .= " Unidad recibida registrada en inventario defectuoso (no disponible para venta).";
            }

            $idCliente = $infoOriginal['id_usuario'] ? (int)$infoOriginal['id_usuario'] : null;
            $nombreCliente = (string)$infoOriginal['nombre_cliente'];
            $idEmpleadoResp = ($rolActual !== 'usuario') ? $idSesion : ($infoOriginal['id_empleado'] ? (int)$infoOriginal['id_empleado'] : null);
            $nombreEmpleadoResp = ($rolActual !== 'usuario') ? $nombreSesion : (string)$infoOriginal['nombre_empleado'];
            if ($solucionAplicada === '') {
                $solucionAplicada = 'En espera de diagnóstico técnico.';
            }

            $folioTemp = 'TMP-GAR-' . uniqid('', true);
            $stmtIns = $conn->prepare("
                INSERT INTO garantias (
                    folio_garantia,
                    id_venta,
                    id_detalle,
                    id_producto,
                    nombre_producto,
                    id_cliente,
                    nombre_cliente,
                    cantidad,
                    fecha_compra,
                    fecha_vencimiento,
                    descripcion_falla,
                    id_empleado,
                    nombre_empleado,
                    estado,
                    tipo_resolucion,
                    condicion_producto,
                    solucion_aplicada,
                    id_producto_reemplazo,
                    nombre_producto_reemplazo,
                    diferencia_precio,
                    importe_reembolso,
                    metodo_reembolso,
                    observaciones,
                    inventario_descontado,
                    inventario_defectuoso_registrado,
                    reembolso_aplicado,
                    es_simulacion
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
            ");
            $stmtIns->bind_param(
                "siiisisisssisssssisddssiii",
                $folioTemp,
                $idVenta,
                $idDetalle,
                $idProd,
                $nomProd,
                $idCliente,
                $nombreCliente,
                $cantidadGar,
                $fechaCompra,
                $fechaVencimiento,
                $descripcionFalla,
                $idEmpleadoResp,
                $nombreEmpleadoResp,
                $estadoInicial,
                $tipoResolucion,
                $condicionProducto,
                $solucionAplicada,
                $idProdReemplazo,
                $nomProdReemplazo,
                $diferenciaPrecio,
                $importeReembolso,
                $metodoReembolso,
                $observaciones,
                $invDescontado,
                $invDefectuosoReg,
                $reembolsoAplicado
            );

            if (!$stmtIns->execute()) {
                throw new Exception('No se pudo guardar la solicitud de garantía.');
            }

            $idGarantia = (int)$conn->insert_id;
            $stmtIns->close();

            $folioGar = 'GAR-' . str_pad((string)$idGarantia, 6, '0', STR_PAD_LEFT);
            $esResuelta = in_array($estadoInicial, ['Producto reemplazado', 'Finalizada', 'Rechazada'], true);
            $folioComp = $esResuelta ? ('CMP-' . $folioGar) : null;

            $stmtUpFolio = $conn->prepare("UPDATE garantias SET folio_garantia = ?, folio_comprobante = ? WHERE id_garantia = ?");
            $stmtUpFolio->bind_param("ssi", $folioGar, $folioComp, $idGarantia);
            $stmtUpFolio->execute();
            $stmtUpFolio->close();

            if ($invDescontado === 1 && $idProdReemplazo > 0) {
                $stkRepDesp = (int)($conn->query("SELECT cantidad FROM productos WHERE id_producto = {$idProdReemplazo}")->fetch_assoc()['cantidad'] ?? 0);
                registrarMovimientoInventario(
                    $conn,
                    $idProdReemplazo,
                    (string)$nomProdReemplazo,
                    'reemplazo_salida',
                    $cantidadGar,
                    $stkRepDesp + $cantidadGar,
                    $stkRepDesp,
                    'Reemplazo por garantía',
                    $folioGar,
                    $idSesion,
                    $nombreSesion,
                    "Reemplazo entregado en garantía {$folioGar}."
                );
            }

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Garantías',
                "Registro de garantía ({$estadoInicial})",
                "Folio {$folioGar} sobre venta {$infoOriginal['folio']} ({$nomProd}). Vigencia: {$fechaVencimiento}.{$mensajeExtra}",
                $folioGar
            );

            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => "Garantía registrada correctamente con el folio {$folioGar} (vigencia hasta {$fechaVencimiento}).{$mensajeExtra}",
                'folio_garantia' => $folioGar,
                'id_garantia' => $idGarantia,
                'comprobante_url' => ($folioComp !== null) ? ("comprobante.php?tipo=garantia&id={$idGarantia}") : null
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Error al registrar garantía: ' . $e->getMessage()
            ]);
        }

        $conn->close();
        break;

    case "actualizar_estado_garantia":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idGarantia = (int)($datos['id_garantia'] ?? 0);
        $nuevoEstado = trim((string)($datos['estado'] ?? ''));
        $tipoResolucion = trim((string)($datos['tipo_resolucion'] ?? ''));
        $condicionProducto = trim((string)($datos['condicion_producto'] ?? ''));
        $solucionAplicada = trim((string)($datos['solucion_aplicada'] ?? ''));
        $observaciones = trim((string)($datos['observaciones'] ?? ''));
        $idProdReempReq = (int)($datos['id_producto_reemplazo'] ?? 0);
        $metodoReembolso = trim((string)($datos['metodo_reembolso'] ?? 'Transferencia bancaria'));

        $estadosValidos = ['Pendiente', 'En revisión', 'En reparación', 'Aprobada', 'Rechazada', 'Producto reemplazado', 'Finalizada'];
        $resolucionesValidas = ['Pendiente', 'Reparación', 'Reemplazo', 'Reembolso', 'Rechazo justificado'];
        $condicionesValidas = ['Defectuoso', 'Dañado', 'En revisión', 'No apto para venta', 'Buenas condiciones'];

        if ($idGarantia <= 0 || !in_array($nuevoEstado, $estadosValidos, true)) {
            echo json_encode(['success' => false, 'message' => 'Datos de actualización de garantía no válidos.']);
            exit;
        }

        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Empleado'));
        $rolActual = $_SESSION['rol'] ?? 'empleado';

        $conn->begin_transaction();

        try {
            $stmtGar = $conn->prepare("
                SELECT g.*, COALESCE(p.cantidad, 0) AS stock_actual, COALESCE(d.precio_unitario, 0) AS precio_unitario_original
                FROM garantias g
                LEFT JOIN productos p ON p.id_producto = g.id_producto
                LEFT JOIN detalle_ventas d ON d.id_detalle = g.id_detalle
                WHERE g.id_garantia = ?
                FOR UPDATE
            ");
            $stmtGar->bind_param("i", $idGarantia);
            $stmtGar->execute();
            $garActual = $stmtGar->get_result()->fetch_assoc();
            $stmtGar->close();

            if (!$garActual) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No se encontró el registro de garantía.']);
                exit;
            }

            if (!in_array($tipoResolucion, $resolucionesValidas, true)) {
                if ($nuevoEstado === 'Producto reemplazado') {
                    $tipoResolucion = 'Reemplazo';
                } elseif ($nuevoEstado === 'Rechazada') {
                    $tipoResolucion = 'Rechazo justificado';
                } elseif ($nuevoEstado === 'Finalizada') {
                    $tipoResolucion = ($garActual['tipo_resolucion'] && $garActual['tipo_resolucion'] !== 'Pendiente')
                        ? (string)$garActual['tipo_resolucion']
                        : 'Reparación';
                } else {
                    $tipoResolucion = (string)($garActual['tipo_resolucion'] ?: 'Pendiente');
                }
            }

            if (!in_array($condicionProducto, $condicionesValidas, true)) {
                $condicionProducto = (string)($garActual['condicion_producto'] ?: 'Defectuoso');
            }

            $invYaDescontado = (int)$garActual['inventario_descontado'];
            $invDefectuosoReg = (int)($garActual['inventario_defectuoso_registrado'] ?? 0);
            $reembolsoAplicado = (int)($garActual['reembolso_aplicado'] ?? 0);
            $idProd = (int)$garActual['id_producto'];
            $cant = max(1, (int)$garActual['cantidad']);
            $idProdReemplazo = $garActual['id_producto_reemplazo'] ? (int)$garActual['id_producto_reemplazo'] : null;
            $nomProdReemplazo = $garActual['nombre_producto_reemplazo'];
            $diferenciaPrecio = round((float)($garActual['diferencia_precio'] ?? 0.00), 2);
            $importeReembolso = round((float)($garActual['importe_reembolso'] ?? 0.00), 2);
            $folioComp = $garActual['folio_comprobante'];
            $mensajeInventario = "";

            // Evitar reembolsos/reemplazos incompatibles sobre la misma unidad
            if ($tipoResolucion === 'Reembolso' && $invYaDescontado === 1) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Esta garantía ya recibió un reemplazo de producto. No se puede emitir un reembolso adicional sobre la misma unidad.']);
                exit;
            }
            if ($tipoResolucion === 'Reemplazo' && $reembolsoAplicado === 1) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Esta garantía ya cuenta con un reembolso aplicado. No se puede entregar un reemplazo adicional.']);
                exit;
            }

            // 1. Registrar artículo defectuoso en clasificación independiente (nunca suma al stock disponible para venta)
            if ($idProd > 0 && $invDefectuosoReg === 0 && in_array($condicionProducto, ['Defectuoso', 'Dañado', 'No apto para venta'], true) && $nuevoEstado !== 'Pendiente') {
                $stkOrig = (int)$garActual['stock_actual'];
                $stmtDef = $conn->prepare("UPDATE productos SET stock_defectuoso = stock_defectuoso + ? WHERE id_producto = ?");
                $stmtDef->bind_param("ii", $cant, $idProd);
                $stmtDef->execute();
                $stmtDef->close();
                $invDefectuosoReg = 1;
                $mensajeInventario .= " Artículo recibido registrado en inventario defectuoso (no disponible para venta).";
                registrarMovimientoInventario(
                    $conn,
                    $idProd,
                    (string)$garActual['nombre_producto'],
                    'ingreso_defectuoso',
                    $cant,
                    $stkOrig,
                    $stkOrig,
                    $condicionProducto,
                    $garActual['folio_garantia'],
                    $idSesion,
                    $nombreSesion,
                    "Producto recibido defectuoso en garantía {$garActual['folio_garantia']}."
                );
            }

            // 2. Si se resuelve por REEMPLAZO, verificar stock disponible del producto seleccionado
            $aplicaReemplazo = ($nuevoEstado === 'Producto reemplazado' || ($tipoResolucion === 'Reemplazo' && $nuevoEstado === 'Finalizada'));
            if ($aplicaReemplazo && $invYaDescontado === 0) {
                $idObjReemp = ($idProdReempReq > 0) ? $idProdReempReq : ($idProdReemplazo ?: $idProd);
                $stmtRep = $conn->prepare("SELECT id_producto, nombre, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmtRep->bind_param("i", $idObjReemp);
                $stmtRep->execute();
                $prodReemp = $stmtRep->get_result()->fetch_assoc();
                $stmtRep->close();

                if (!$prodReemp || (int)$prodReemp['cantidad'] < $cant) {
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                    ]);
                    exit;
                }

                $stkAntesRep = (int)$prodReemp['cantidad'];
                $idProdReemplazo = (int)$prodReemp['id_producto'];
                $nomProdReemplazo = (string)$prodReemp['nombre'];
                $diferenciaPrecio = round(((float)$prodReemp['costo_venta'] - (float)$garActual['precio_unitario_original']) * $cant, 2);

                $stmtRes = $conn->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?");
                $stmtRes->bind_param("iii", $cant, $idProdReemplazo, $cant);
                $stmtRes->execute();
                if ($stmtRes->affected_rows !== 1) {
                    $stmtRes->close();
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => 'No es posible realizar el reemplazo debido a que no existen unidades disponibles de este producto en el inventario.'
                    ]);
                    exit;
                }
                $stmtRes->close();
                $invYaDescontado = 1;
                $mensajeInventario .= " Se descontó {$cant} unidad(es) del inventario disponible por reemplazo ({$nomProdReemplazo}).";

                registrarMovimientoInventario(
                    $conn,
                    $idProdReemplazo,
                    $nomProdReemplazo,
                    'reemplazo_salida',
                    $cant,
                    $stkAntesRep,
                    $stkAntesRep - $cant,
                    'Reemplazo por garantía',
                    $garActual['folio_garantia'],
                    $idSesion,
                    $nombreSesion,
                    "Entrega de producto de reemplazo en garantía {$garActual['folio_garantia']}."
                );
            }

            // 3. Si se resuelve por REEMBOLSO al finalizar
            if ($tipoResolucion === 'Reembolso' && $nuevoEstado === 'Finalizada' && $reembolsoAplicado === 0) {
                $importeReembolso = round((float)$garActual['precio_unitario_original'] * $cant, 2);
                $reembolsoAplicado = 1;
                $mensajeInventario .= " Reembolso autorizado por \$" . number_format($importeReembolso, 2) . " MXN ({$metodoReembolso}).";
            }

            // 4. Generar comprobante único cuando la garantía se resuelve
            $esResuelta = in_array($nuevoEstado, ['Producto reemplazado', 'Finalizada', 'Rechazada'], true);
            if ($esResuelta && empty($folioComp)) {
                $folioComp = 'CMP-' . $garActual['folio_garantia'];
            }

            $obsFinal = ($observaciones !== '') ? $observaciones : (string)($garActual['observaciones'] ?? '');
            $solFinal = ($solucionAplicada !== '') ? $solucionAplicada : (string)($garActual['solucion_aplicada'] ?? '');

            $stmtUp = $conn->prepare("
                UPDATE garantias
                SET estado = ?,
                    tipo_resolucion = ?,
                    condicion_producto = ?,
                    solucion_aplicada = ?,
                    id_producto_reemplazo = ?,
                    nombre_producto_reemplazo = ?,
                    diferencia_precio = ?,
                    importe_reembolso = ?,
                    metodo_reembolso = ?,
                    observaciones = ?,
                    folio_comprobante = ?,
                    inventario_descontado = ?,
                    inventario_defectuoso_registrado = ?,
                    reembolso_aplicado = ?,
                    id_empleado = ?,
                    nombre_empleado = ?
                WHERE id_garantia = ?
            ");
            $stmtUp->bind_param(
                "ssssisddsssiiiisi",
                $nuevoEstado,
                $tipoResolucion,
                $condicionProducto,
                $solFinal,
                $idProdReemplazo,
                $nomProdReemplazo,
                $diferenciaPrecio,
                $importeReembolso,
                $metodoReembolso,
                $obsFinal,
                $folioComp,
                $invYaDescontado,
                $invDefectuosoReg,
                $reembolsoAplicado,
                $idSesion,
                $nombreSesion,
                $idGarantia
            );
            $stmtUp->execute();
            $stmtUp->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Garantías',
                "Resolución {$tipoResolucion} ({$nuevoEstado})",
                "Garantía {$garActual['folio_garantia']} actualizada a '{$nuevoEstado}'. Solución: {$solFinal}.{$mensajeInventario}",
                $garActual['folio_garantia']
            );

            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => "Garantía {$garActual['folio_garantia']} actualizada a \"{$nuevoEstado}\".{$mensajeInventario}",
                'folio_comprobante' => $folioComp,
                'comprobante_url' => ($esResuelta && !empty($folioComp)) ? ("comprobante.php?tipo=garantia&id={$idGarantia}") : null
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar la garantía: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    case "datos_bancarios_tienda":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        $cfg = obtenerConfiguracionSistema($conn);
        echo json_encode([
            'success' => true,
            'datos' => [
                'tienda_nombre' => $cfg['tienda_nombre'],
                'beneficiario' => $cfg['banco_beneficiario'],
                'banco_receptor' => $cfg['banco_receptor'],
                'clabe' => $cfg['banco_clabe'],
                'cuenta' => $cfg['banco_cuenta']
            ]
        ], JSON_UNESCAPED_UNICODE);
        $conn->close();
        break;

    case "listar_transferencias":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $rolActual = $_SESSION['rol'] ?? 'usuario';
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $estadoFiltro = trim((string)($_GET['estado'] ?? ''));
        $busqueda = trim((string)($_GET['busqueda'] ?? ''));

        $conds = ["1=1"];
        $tipos = "";
        $vals = [];

        if ($rolActual === 'usuario') {
            $conds[] = "v.id_usuario = ?";
            $tipos .= "i";
            $vals[] = $idSesion;
        }

        $estadosTrf = ['Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada'];
        if ($estadoFiltro !== '' && in_array($estadoFiltro, $estadosTrf, true)) {
            $conds[] = "t.estado = ?";
            $tipos .= "s";
            $vals[] = $estadoFiltro;
        }

        if ($busqueda !== '') {
            $conds[] = "(t.folio_venta LIKE ? OR t.referencia_pago LIKE ? OR t.referencia_cliente LIKE ? OR t.banco_origen LIKE ? OR COALESCE(cu.usuario, v.nombre_operador) LIKE ?)";
            $tipos .= "sssss";
            $like = '%' . $busqueda . '%';
            array_push($vals, $like, $like, $like, $like, $like);
        }

        $whereSQL = implode(" AND ", $conds);
        $sql = "
            SELECT
                t.*,
                v.fecha_operacion,
                v.tipo_operacion,
                v.inventario_reservado,
                COALESCE(cu.usuario, v.nombre_operador) AS nombre_cliente,
                GROUP_CONCAT(CONCAT(d.nombre_producto, ' (x', d.cantidad, ')') SEPARATOR ', ') AS resumen_productos
            FROM transferencias_bancarias t
            INNER JOIN ventas v ON v.id_venta = t.id_venta
            LEFT JOIN cuentas cu ON cu.id = v.id_usuario
            LEFT JOIN detalle_ventas d ON d.id_venta = v.id_venta
            WHERE {$whereSQL}
            GROUP BY t.id_transferencia
            ORDER BY t.fecha_registro DESC, t.id_transferencia DESC
        ";

        $stmt = $conn->prepare($sql);
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$vals);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $lista = [];
        while ($f = $res->fetch_assoc()) {
            $lista[] = $f;
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'transferencias' => $lista
        ], JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "adjuntar_comprobante_transferencia":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $idTransferencia = (int)($_POST['id_transferencia'] ?? 0);
        $referenciaCliente = trim((string)($_POST['referencia_cliente'] ?? ''));
        $rolActual = $_SESSION['rol'] ?? 'usuario';
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario'));

        if ($idTransferencia <= 0) {
            echo json_encode(['success' => false, 'message' => 'Identificador de transferencia inválido.']);
            exit;
        }

        if ($referenciaCliente !== '' && !preg_match('/^[A-Za-z0-9\-\_\/\s]{4,60}$/', $referenciaCliente)) {
            echo json_encode(['success' => false, 'message' => 'La referencia bancaria debe tener entre 4 y 60 caracteres alfanuméricos válidos.']);
            exit;
        }

        $resSubida = guardarArchivoComprobanteTransferencia($_FILES['comprobante'] ?? null);
        if (!$resSubida['valido']) {
            echo json_encode(['success' => false, 'message' => $resSubida['mensaje']]);
            exit;
        }
        $rutaNueva = $resSubida['ruta'];

        if ($referenciaCliente === '' && $rutaNueva === null) {
            echo json_encode(['success' => false, 'message' => 'Ingresa la referencia bancaria o adjunta un comprobante para enviar a verificación.']);
            exit;
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("
                SELECT t.*, v.id_usuario
                FROM transferencias_bancarias t
                INNER JOIN ventas v ON v.id_venta = t.id_venta
                WHERE t.id_transferencia = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $idTransferencia);
            $stmt->execute();
            $trf = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$trf) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No se encontró la transferencia especificada.']);
                exit;
            }

            if ($rolActual === 'usuario' && (int)$trf['id_usuario'] !== $idSesion) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Acceso denegado: No puedes modificar transferencias de otros clientes.']);
                exit;
            }

            if (in_array($trf['estado'], ['Confirmada', 'Rechazada'], true)) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => "Esta transferencia ya se encuentra en estado {$trf['estado']} y no puede modificarse."]);
                exit;
            }

            $refFinal = ($referenciaCliente !== '') ? $referenciaCliente : $trf['referencia_cliente'];
            $compFinal = ($rutaNueva !== null) ? $rutaNueva : $trf['comprobante_archivo'];
            $nuevoEstado = 'Pendiente de verificación';

            $stmtUpT = $conn->prepare("
                UPDATE transferencias_bancarias
                SET referencia_cliente = ?,
                    comprobante_archivo = ?,
                    estado = ?
                WHERE id_transferencia = ?
            ");
            $stmtUpT->bind_param("sssi", $refFinal, $compFinal, $nuevoEstado, $idTransferencia);
            $stmtUpT->execute();
            $stmtUpT->close();

            $stmtUpV = $conn->prepare("
                UPDATE ventas
                SET estado_pago = ?,
                    estado_transferencia = ?,
                    comprobante_transferencia = ?
                WHERE id_venta = ?
            ");
            $idV = (int)$trf['id_venta'];
            $stmtUpV->bind_param("sssi", $nuevoEstado, $nuevoEstado, $compFinal, $idV);
            $stmtUpV->execute();
            $stmtUpV->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Transferencias',
                'Envío de comprobante / referencia',
                "Comprobante adjuntado para {$trf['folio_venta']}. Estado actualizado a 'Pendiente de verificación'.",
                $trf['folio_venta']
            );

            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Comprobante y referencia enviados correctamente. Tu pago está en estado "Pendiente de verificación" hasta que un empleado o administrador lo confirme.'
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'No se pudo adjuntar el comprobante: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    case "verificar_transferencia":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idTransferencia = (int)($datos['id_transferencia'] ?? 0);
        $accionVerif = strtolower(trim((string)($datos['accion_verificacion'] ?? '')));
        $observaciones = trim((string)($datos['observaciones'] ?? ''));

        if ($idTransferencia <= 0 || !in_array($accionVerif, ['confirmar', 'rechazar'], true)) {
            echo json_encode(['success' => false, 'message' => 'Indica una acción de verificación válida (confirmar o rechazar).']);
            exit;
        }

        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Personal'));
        $rolActual = $_SESSION['rol'] ?? 'empleado';

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
                SELECT t.*, v.inventario_reservado, v.total
                FROM transferencias_bancarias t
                INNER JOIN ventas v ON v.id_venta = t.id_venta
                WHERE t.id_transferencia = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $idTransferencia);
            $stmt->execute();
            $trf = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$trf) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No se encontró la transferencia bancaria.']);
                exit;
            }

            if (in_array($trf['estado'], ['Confirmada', 'Rechazada'], true)) {
                $conn->rollback();
                echo json_encode([
                    'success' => false,
                    'message' => "La transferencia de {$trf['folio_venta']} ya fue {$trf['estado']} anteriormente. Se evitó duplicar movimientos de inventario."
                ]);
                exit;
            }

            $idVenta = (int)$trf['id_venta'];
            $nuevoEstado = ($accionVerif === 'confirmar') ? 'Confirmada' : 'Rechazada';
            $montoRecibidoFinal = ($accionVerif === 'confirmar') ? round((float)$trf['total'], 2) : 0.00;
            $invReservadoActual = (int)$trf['inventario_reservado'];

            // Obtener detalles de la venta para finalizar o liberar la reserva de stock
            $stmtDet = $conn->prepare("SELECT id_producto, nombre_producto, cantidad FROM detalle_ventas WHERE id_venta = ?");
            $stmtDet->bind_param("i", $idVenta);
            $stmtDet->execute();
            $resDet = $stmtDet->get_result();
            $detallesVenta = [];
            while ($d = $resDet->fetch_assoc()) {
                $detallesVenta[] = $d;
            }
            $stmtDet->close();

            if ($invReservadoActual === 1) {
                foreach ($detallesVenta as $det) {
                    $idP = (int)$det['id_producto'];
                    $cantP = (int)$det['cantidad'];
                    if ($idP <= 0) {
                        continue;
                    }
                    $stmtLk = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ? FOR UPDATE");
                    $stmtLk->bind_param("i", $idP);
                    $stmtLk->execute();
                    $stkAntes = (int)($stmtLk->get_result()->fetch_assoc()['cantidad'] ?? 0);
                    $stmtLk->close();

                    if ($accionVerif === 'confirmar') {
                        $stmtFin = $conn->prepare("UPDATE productos SET stock_reservado = GREATEST(0, stock_reservado - ?) WHERE id_producto = ?");
                        $stmtFin->bind_param("ii", $cantP, $idP);
                        $stmtFin->execute();
                        $stmtFin->close();

                        registrarMovimientoInventario(
                            $conn,
                            $idP,
                            (string)$det['nombre_producto'],
                            'confirmacion_transferencia',
                            $cantP,
                            $stkAntes,
                            $stkAntes,
                            'Vendido (Transferencia confirmada)',
                            $trf['folio_venta'],
                            $idSesion,
                            $nombreSesion,
                            "Transferencia confirmada; reserva convertida en venta definitiva ({$trf['folio_venta']})."
                        );
                    } else {
                        // Rechazo/cancelación: liberar existencias reservadas al stock disponible para venta
                        $stmtLib = $conn->prepare("UPDATE productos SET cantidad = cantidad + ?, stock_reservado = GREATEST(0, stock_reservado - ?) WHERE id_producto = ?");
                        $stmtLib->bind_param("iii", $cantP, $cantP, $idP);
                        $stmtLib->execute();
                        $stmtLib->close();

                        registrarMovimientoInventario(
                            $conn,
                            $idP,
                            (string)$det['nombre_producto'],
                            'liberacion_reserva',
                            $cantP,
                            $stkAntes,
                            $stkAntes + $cantP,
                            'Disponible para venta',
                            $trf['folio_venta'],
                            $idSesion,
                            $nombreSesion,
                            "Transferencia rechazada; se liberaron {$cantP} unidad(es) reservadas al stock disponible."
                        );
                    }
                }
            }

            $stmtUpT = $conn->prepare("
                UPDATE transferencias_bancarias
                SET estado = ?,
                    id_verificador = ?,
                    nombre_verificador = ?,
                    fecha_verificacion = NOW(),
                    observaciones = ?
                WHERE id_transferencia = ?
            ");
            $stmtUpT->bind_param("sissi", $nuevoEstado, $idSesion, $nombreSesion, $observaciones, $idTransferencia);
            $stmtUpT->execute();
            $stmtUpT->close();

            $stmtUpV = $conn->prepare("
                UPDATE ventas
                SET estado_pago = ?,
                    estado_transferencia = ?,
                    inventario_reservado = 0,
                    monto_recibido = ?
                WHERE id_venta = ?
            ");
            $stmtUpV->bind_param("ssdi", $nuevoEstado, $nuevoEstado, $montoRecibidoFinal, $idVenta);
            $stmtUpV->execute();
            $stmtUpV->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Transferencias',
                "Transferencia {$nuevoEstado}",
                "Transferencia de {$trf['folio_venta']} marcada como '{$nuevoEstado}'. " . ($accionVerif === 'rechazar' ? 'Unidades reservadas liberadas al inventario.' : 'Ingreso confirmado.'),
                $trf['folio_venta']
            );

            $conn->commit();

            $msg = ($accionVerif === 'confirmar')
                ? "Transferencia de {$trf['folio_venta']} confirmada correctamente. El pago ahora cuenta como ingreso confirmado."
                : "Transferencia de {$trf['folio_venta']} rechazada. Las unidades reservadas fueron liberadas al inventario disponible.";

            echo json_encode([
                'success' => true,
                'message' => $msg
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error al verificar la transferencia: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    case "cancelar_transferencia_pendiente":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $idTransferencia = (int)($datos['id_transferencia'] ?? 0);
        $rolActual = $_SESSION['rol'] ?? 'usuario';
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $nombreSesion = trim((string)($_SESSION['usuario'] ?? $_SESSION['alias'] ?? 'Usuario'));

        if ($idTransferencia <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID de transferencia no válido.']);
            exit;
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("
                SELECT t.*, v.id_usuario, v.inventario_reservado
                FROM transferencias_bancarias t
                INNER JOIN ventas v ON v.id_venta = t.id_venta
                WHERE t.id_transferencia = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $idTransferencia);
            $stmt->execute();
            $trf = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$trf) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Transferencia no encontrada.']);
                exit;
            }

            if ($rolActual === 'usuario' && (int)$trf['id_usuario'] !== $idSesion) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para cancelar esta transferencia.']);
                exit;
            }

            if (!in_array($trf['estado'], ['Pendiente de pago', 'Pendiente de verificación'], true)) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Solo se pueden cancelar transferencias pendientes.']);
                exit;
            }

            $idVenta = (int)$trf['id_venta'];
            if ((int)$trf['inventario_reservado'] === 1) {
                $stmtDet = $conn->prepare("SELECT id_producto, nombre_producto, cantidad FROM detalle_ventas WHERE id_venta = ?");
                $stmtDet->bind_param("i", $idVenta);
                $stmtDet->execute();
                $resDet = $stmtDet->get_result();
                while ($det = $resDet->fetch_assoc()) {
                    $idP = (int)$det['id_producto'];
                    $cantP = (int)$det['cantidad'];
                    if ($idP <= 0) {
                        continue;
                    }
                    $stmtLk = $conn->prepare("SELECT cantidad FROM productos WHERE id_producto = ? FOR UPDATE");
                    $stmtLk->bind_param("i", $idP);
                    $stmtLk->execute();
                    $stkAntes = (int)($stmtLk->get_result()->fetch_assoc()['cantidad'] ?? 0);
                    $stmtLk->close();

                    $stmtLib = $conn->prepare("UPDATE productos SET cantidad = cantidad + ?, stock_reservado = GREATEST(0, stock_reservado - ?) WHERE id_producto = ?");
                    $stmtLib->bind_param("iii", $cantP, $cantP, $idP);
                    $stmtLib->execute();
                    $stmtLib->close();

                    registrarMovimientoInventario(
                        $conn,
                        $idP,
                        (string)$det['nombre_producto'],
                        'liberacion_reserva',
                        $cantP,
                        $stkAntes,
                        $stkAntes + $cantP,
                        'Disponible para venta',
                        $trf['folio_venta'],
                        $idSesion,
                        $nombreSesion,
                        "Cancelación de transferencia pendiente ({$trf['folio_venta']}); stock reservado liberado."
                    );
                }
                $stmtDet->close();
            }

            $estadoRech = 'Rechazada';
            $obsCancel = 'Cancelada por el usuario antes de confirmarse; inventario reservado liberado.';
            $stmtUpT = $conn->prepare("UPDATE transferencias_bancarias SET estado = ?, observaciones = ?, fecha_verificacion = NOW() WHERE id_transferencia = ?");
            $stmtUpT->bind_param("ssi", $estadoRech, $obsCancel, $idTransferencia);
            $stmtUpT->execute();
            $stmtUpT->close();

            $stmtUpV = $conn->prepare("UPDATE ventas SET estado_pago = ?, estado_transferencia = ?, inventario_reservado = 0 WHERE id_venta = ?");
            $stmtUpV->bind_param("ssi", $estadoRech, $estadoRech, $idVenta);
            $stmtUpV->execute();
            $stmtUpV->close();

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $nombreSesion,
                $rolActual,
                'Transferencias',
                'Cancelación de transferencia pendiente',
                "Transferencia de {$trf['folio_venta']} cancelada y unidades reservadas liberadas al inventario.",
                $trf['folio_venta']
            );

            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => "Transferencia de {$trf['folio_venta']} cancelada. Las existencias reservadas han sido liberadas."
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'No se pudo cancelar la transferencia: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    case "perfil_obtener":
        require_once "seguridad.php";
        require_once "conexion.php";

        header('Content-Type: application/json; charset=utf-8');
        $idSesion = (int)($_SESSION['id'] ?? 0);
        $stmt = $conn->prepare("SELECT id, usuario, alias, telefono, correo, sexo, rol FROM cuentas WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $idSesion);
        $stmt->execute();
        $cuenta = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        echo json_encode(['success' => (bool)$cuenta, 'perfil' => $cuenta], JSON_UNESCAPED_UNICODE);
        $conn->close();
        break;

    case "perfil_actualizar":
        require_once "seguridad.php";
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');

        $idSesion = (int)($_SESSION['id'] ?? 0);
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $usuario = trim((string)($datos['usuario'] ?? ''));
        $telefono = trim((string)($datos['telefono'] ?? ''));
        $correo = trim((string)($datos['correo'] ?? ''));
        $sexo = trim((string)($datos['sexo'] ?? 'Masculino'));
        $claveNueva = (string)($datos['clave'] ?? '');

        if ($usuario === '' || $telefono === '' || $correo === '') {
            echo json_encode(['success' => false, 'message' => 'Nombre, teléfono y correo son obligatorios.']);
            exit;
        }

        if ($claveNueva !== '' && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*]).{8,}$/', $claveNueva)) {
            echo json_encode(['success' => false, 'message' => 'La nueva contraseña requiere mínimo 8 caracteres, mayúscula, minúscula, número y carácter especial.']);
            exit;
        }

        try {
            if ($claveNueva !== '') {
                $hash = password_hash($claveNueva, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE cuentas SET usuario = ?, telefono = ?, correo = ?, sexo = ?, clave = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $usuario, $telefono, $correo, $sexo, $hash, $idSesion);
            } else {
                $stmt = $conn->prepare("UPDATE cuentas SET usuario = ?, telefono = ?, correo = ?, sexo = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $usuario, $telefono, $correo, $sexo, $idSesion);
            }
            $stmt->execute();
            $stmt->close();

            $_SESSION['usuario'] = $usuario;

            registrarBitacoraSistema(
                $conn,
                $idSesion,
                $usuario,
                (string)($_SESSION['rol'] ?? 'usuario'),
                'Perfil',
                'Actualización de perfil personal',
                "El usuario actualizó sus datos personales."
            );

            echo json_encode(['success' => true, 'message' => 'Perfil actualizado correctamente.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el perfil. Verifica que el correo no esté registrado por otra cuenta.']);
        }

        $conn->close();
        break;

    case "configuracion_obtener":
        require_once "seguridad.php";
        soloAdmin();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        $cfg = obtenerConfiguracionSistema($conn);
        echo json_encode(['success' => true, 'configuracion' => $cfg], JSON_UNESCAPED_UNICODE);
        $conn->close();
        break;

    case "configuracion_guardar":
        require_once "seguridad.php";
        soloAdmin();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $clavesPermitidas = [
            'tienda_nombre',
            'banco_beneficiario',
            'banco_receptor',
            'banco_clabe',
            'banco_cuenta',
            'garantia_meses_default'
        ];

        $clabe = preg_replace('/\D/', '', (string)($datos['banco_clabe'] ?? ''));
        if ($clabe !== '' && strlen($clabe) !== 18) {
            echo json_encode(['success' => false, 'message' => 'La CLABE interbancaria de NEXUS PC debe contener exactamente 18 dígitos numéricos.']);
            exit;
        }
        if ($clabe !== '') {
            $datos['banco_clabe'] = $clabe;
        }

        $stmt = $conn->prepare("INSERT INTO configuracion_sistema (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
        foreach ($clavesPermitidas as $k) {
            if (isset($datos[$k])) {
                $val = trim((string)$datos[$k]);
                $stmt->bind_param("ss", $k, $val);
                $stmt->execute();
            }
        }
        $stmt->close();

        registrarBitacoraSistema(
            $conn,
            (int)($_SESSION['id'] ?? 0),
            (string)($_SESSION['usuario'] ?? 'Administrador'),
            'administrador',
            'Configuración',
            'Actualización de configuración del sistema',
            'El administrador actualizó los parámetros bancarios y generales de NEXUS PC.'
        );

        echo json_encode(['success' => true, 'message' => 'Configuración del sistema guardada correctamente.'], JSON_UNESCAPED_UNICODE);
        $conn->close();
        break;

    case "movimientos_inventario_listar":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/esquema_v4.php";

        header('Content-Type: application/json; charset=utf-8');
        asegurarEsquemaV4($conn);

        $res = $conn->query("SELECT * FROM movimientos_inventario ORDER BY id_movimiento DESC LIMIT 100");
        $movs = [];
        if ($res) {
            while ($m = $res->fetch_assoc()) {
                $movs[] = $m;
            }
        }
        echo json_encode(['success' => true, 'movimientos' => $movs], JSON_UNESCAPED_UNICODE);
        $conn->close();
        break;

    case "obtener_reporte":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/funciones_reportes.php";

        header('Content-Type: application/json; charset=utf-8');

        $rolActual = $_SESSION['rol'] ?? 'empleado';
        $idSesion = (int)($_SESSION['id'] ?? 0);

        $reporte = construirDatosReporte($conn, $_GET, $rolActual, $idSesion);
        echo json_encode($reporte, JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    case "ejecutar_simulacion":
        require_once "seguridad.php";
        adminEmpleado();
        require_once "conexion.php";
        require_once __DIR__ . "/seeder_simulacion.php";

        header('Content-Type: application/json; charset=utf-8');

        $resultado = ejecutarSeederSimulacionNoviembre2026($conn);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);

        $conn->close();
        break;

    default:
        http_response_code(404);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["success" => false, "message" => "Operación no válida"]);
        break;
}
