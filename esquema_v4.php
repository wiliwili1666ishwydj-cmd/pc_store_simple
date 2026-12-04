<?php
/**
 * Inicializador idempotente del esquema v4 y funciones auxiliares de inventario,
 * configuración bancaria y bitácora para NEXUS PC.
 */

require_once __DIR__ . "/seeder_simulacion.php";

/**
 * Asegura de forma idempotente todas las tablas y columnas requeridas en la v4.
 */
function asegurarEsquemaV4(mysqli $conn): void {
    static $yaVerificado = false;
    if ($yaVerificado) {
        return;
    }

    // Verificación rápida: si las tablas y columnas finales ya existen (ej. importación en producción), evitar DDL/UPDATEs repetidos
    $rCheck = $conn->query("SHOW TABLES LIKE 'transferencias_bancarias'");
    $rCheck2 = $conn->query("SHOW TABLES LIKE 'movimientos_inventario'");
    $rCheck3 = $conn->query("SHOW TABLES LIKE 'configuracion_sistema'");
    if (
        $rCheck && $rCheck->num_rows > 0 &&
        $rCheck2 && $rCheck2->num_rows > 0 &&
        $rCheck3 && $rCheck3->num_rows > 0 &&
        existeColumnaTabla($conn, 'productos', 'stock_reservado') &&
        existeColumnaTabla($conn, 'devoluciones', 'folio_comprobante') &&
        existeColumnaTabla($conn, 'garantias', 'folio_comprobante')
    ) {
        $dirUploads = __DIR__ . '/uploads/comprobantes';
        if (!is_dir($dirUploads)) {
            @mkdir($dirUploads, 0775, true);
        }
        $yaVerificado = true;
        return;
    }

    asegurarEsquemaAmpliacion($conn);

    // 1. Columnas adicionales en `productos`
    if (!existeColumnaTabla($conn, 'productos', 'stock_reservado')) {
        $conn->query("ALTER TABLE productos ADD COLUMN stock_reservado INT(11) NOT NULL DEFAULT 0 AFTER cantidad");
    }
    if (!existeColumnaTabla($conn, 'productos', 'stock_defectuoso')) {
        $conn->query("ALTER TABLE productos ADD COLUMN stock_defectuoso INT(11) NOT NULL DEFAULT 0 AFTER stock_reservado");
    }
    if (!existeColumnaTabla($conn, 'productos', 'stock_revision')) {
        $conn->query("ALTER TABLE productos ADD COLUMN stock_revision INT(11) NOT NULL DEFAULT 0 AFTER stock_defectuoso");
    }

    // 2. Ampliar `ventas` para transferencias bancarias
    $resCol = $conn->query("SHOW COLUMNS FROM ventas LIKE 'metodo_pago'");
    if ($resCol && ($filaCol = $resCol->fetch_assoc())) {
        if (strpos((string)$filaCol['Type'], 'transferencia') === false) {
            $conn->query("ALTER TABLE ventas MODIFY COLUMN metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL");
        }
    }

    if (!existeColumnaTabla($conn, 'ventas', 'estado_transferencia')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN estado_transferencia ENUM('Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada') DEFAULT NULL AFTER estado_pago");
    }
    if (!existeColumnaTabla($conn, 'ventas', 'inventario_reservado')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN inventario_reservado TINYINT(1) NOT NULL DEFAULT 0 AFTER estado_transferencia");
    }
    if (!existeColumnaTabla($conn, 'ventas', 'banco_transferencia')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN banco_transferencia VARCHAR(50) DEFAULT NULL AFTER marca_tarjeta");
    }
    if (!existeColumnaTabla($conn, 'ventas', 'cuenta_origen_ultimos4')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN cuenta_origen_ultimos4 CHAR(4) DEFAULT NULL AFTER banco_transferencia");
    }
    if (!existeColumnaTabla($conn, 'ventas', 'referencia_transferencia')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN referencia_transferencia VARCHAR(80) DEFAULT NULL AFTER referencia_simulada");
    }
    if (!existeColumnaTabla($conn, 'ventas', 'comprobante_transferencia')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN comprobante_transferencia VARCHAR(255) DEFAULT NULL AFTER referencia_transferencia");
    }

    // 3. Tabla `transferencias_bancarias`
    $conn->query("
        CREATE TABLE IF NOT EXISTS transferencias_bancarias (
            id_transferencia INT(11) NOT NULL AUTO_INCREMENT,
            id_venta INT(11) NOT NULL,
            folio_venta VARCHAR(30) NOT NULL,
            banco_origen VARCHAR(50) NOT NULL,
            tipo_identificador ENUM('tarjeta', 'clabe') NOT NULL DEFAULT 'clabe',
            ultimos_cuatro CHAR(4) NOT NULL,
            beneficiario_destino VARCHAR(120) NOT NULL DEFAULT 'NEXUS PC S.A. de C.V.',
            banco_destino VARCHAR(60) NOT NULL DEFAULT 'BBVA México',
            clabe_destino VARCHAR(25) NOT NULL DEFAULT '012180015482910432',
            importe DECIMAL(10,2) NOT NULL,
            referencia_pago VARCHAR(80) NOT NULL,
            referencia_cliente VARCHAR(80) DEFAULT NULL,
            comprobante_archivo VARCHAR(255) DEFAULT NULL,
            estado ENUM('Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada') NOT NULL DEFAULT 'Pendiente de pago',
            id_verificador INT(11) DEFAULT NULL,
            nombre_verificador VARCHAR(120) DEFAULT NULL,
            fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            fecha_verificacion DATETIME DEFAULT NULL,
            observaciones TEXT DEFAULT NULL,
            PRIMARY KEY (id_transferencia),
            UNIQUE KEY uk_transferencias_venta (id_venta),
            KEY idx_transferencias_estado (estado),
            KEY idx_transferencias_fecha (fecha_registro),
            CONSTRAINT fk_transferencias_venta FOREIGN KEY (id_venta) REFERENCES ventas (id_venta) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // 4. Columnas adicionales en `devoluciones`
    $colsDev = [
        'tipo_resolucion' => "ALTER TABLE devoluciones ADD COLUMN tipo_resolucion ENUM('Reembolso', 'Reemplazo') NOT NULL DEFAULT 'Reembolso' AFTER motivo",
        'condicion_producto' => "ALTER TABLE devoluciones ADD COLUMN condicion_producto ENUM('Buenas condiciones', 'Defectuoso', 'Dañado', 'En revisión', 'No apto para venta') NOT NULL DEFAULT 'Buenas condiciones' AFTER tipo_resolucion",
        'metodo_pago_original' => "ALTER TABLE devoluciones ADD COLUMN metodo_pago_original VARCHAR(40) DEFAULT NULL AFTER condicion_producto",
        'metodo_reembolso' => "ALTER TABLE devoluciones ADD COLUMN metodo_reembolso VARCHAR(50) DEFAULT NULL AFTER metodo_pago_original",
        'id_producto_reemplazo' => "ALTER TABLE devoluciones ADD COLUMN id_producto_reemplazo INT(11) DEFAULT NULL AFTER metodo_reembolso",
        'nombre_producto_reemplazo' => "ALTER TABLE devoluciones ADD COLUMN nombre_producto_reemplazo VARCHAR(150) DEFAULT NULL AFTER id_producto_reemplazo",
        'diferencia_precio' => "ALTER TABLE devoluciones ADD COLUMN diferencia_precio DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER nombre_producto_reemplazo",
        'folio_comprobante' => "ALTER TABLE devoluciones ADD COLUMN folio_comprobante VARCHAR(40) DEFAULT NULL AFTER observaciones",
        'inventario_defectuoso_registrado' => "ALTER TABLE devoluciones ADD COLUMN inventario_defectuoso_registrado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_actualizado",
        'reemplazo_descontado' => "ALTER TABLE devoluciones ADD COLUMN reemplazo_descontado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_defectuoso_registrado",
        'reembolso_aplicado' => "ALTER TABLE devoluciones ADD COLUMN reembolso_aplicado TINYINT(1) NOT NULL DEFAULT 0 AFTER reemplazo_descontado"
    ];
    foreach ($colsDev as $col => $sqlAlter) {
        if (!existeColumnaTabla($conn, 'devoluciones', $col)) {
            $conn->query($sqlAlter);
        }
    }

    // Completar datos coherentes en devoluciones ya existentes (simuladas) sin borrar nada
    $conn->query("
        UPDATE devoluciones d
        INNER JOIN ventas v ON v.id_venta = d.id_venta
        SET
            d.metodo_pago_original = COALESCE(d.metodo_pago_original, CASE WHEN v.metodo_pago = 'efectivo' THEN 'Efectivo' WHEN v.metodo_pago = 'transferencia' THEN 'Transferencia bancaria' ELSE CONCAT('Tarjeta ', COALESCE(v.marca_tarjeta, '')) END),
            d.metodo_reembolso = COALESCE(d.metodo_reembolso, CASE WHEN d.tipo_resolucion = 'Reemplazo' THEN 'No aplica (Reemplazo)' WHEN v.metodo_pago = 'efectivo' THEN 'Efectivo' ELSE 'Transferencia bancaria' END),
            d.condicion_producto = CASE WHEN d.reintegrar_inventario = 0 THEN 'Defectuoso' ELSE d.condicion_producto END,
            d.reembolso_aplicado = CASE WHEN d.estado = 'Completada' AND d.tipo_resolucion = 'Reembolso' THEN 1 ELSE d.reembolso_aplicado END,
            d.folio_comprobante = CASE WHEN d.estado = 'Completada' AND d.folio_comprobante IS NULL THEN CONCAT('CMP-', d.folio_devolucion) ELSE d.folio_comprobante END
        WHERE d.metodo_pago_original IS NULL OR (d.estado = 'Completada' AND d.folio_comprobante IS NULL)
    ");

    // 5. Columnas adicionales en `garantias`
    $colsGar = [
        'tipo_resolucion' => "ALTER TABLE garantias ADD COLUMN tipo_resolucion ENUM('Pendiente', 'Reparación', 'Reemplazo', 'Reembolso', 'Rechazo justificado') NOT NULL DEFAULT 'Pendiente' AFTER estado",
        'condicion_producto' => "ALTER TABLE garantias ADD COLUMN condicion_producto ENUM('Defectuoso', 'Dañado', 'En revisión', 'No apto para venta', 'Buenas condiciones') NOT NULL DEFAULT 'En revisión' AFTER tipo_resolucion",
        'id_producto_reemplazo' => "ALTER TABLE garantias ADD COLUMN id_producto_reemplazo INT(11) DEFAULT NULL AFTER solucion_aplicada",
        'nombre_producto_reemplazo' => "ALTER TABLE garantias ADD COLUMN nombre_producto_reemplazo VARCHAR(150) DEFAULT NULL AFTER id_producto_reemplazo",
        'diferencia_precio' => "ALTER TABLE garantias ADD COLUMN diferencia_precio DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER nombre_producto_reemplazo",
        'importe_reembolso' => "ALTER TABLE garantias ADD COLUMN importe_reembolso DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER diferencia_precio",
        'metodo_reembolso' => "ALTER TABLE garantias ADD COLUMN metodo_reembolso VARCHAR(50) DEFAULT NULL AFTER importe_reembolso",
        'folio_comprobante' => "ALTER TABLE garantias ADD COLUMN folio_comprobante VARCHAR(40) DEFAULT NULL AFTER observaciones",
        'inventario_defectuoso_registrado' => "ALTER TABLE garantias ADD COLUMN inventario_defectuoso_registrado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_descontado",
        'reembolso_aplicado' => "ALTER TABLE garantias ADD COLUMN reembolso_aplicado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_defectuoso_registrado"
    ];
    foreach ($colsGar as $col => $sqlAlter) {
        if (!existeColumnaTabla($conn, 'garantias', $col)) {
            $conn->query($sqlAlter);
        }
    }

    $conn->query("
        UPDATE garantias
        SET
            tipo_resolucion = CASE
                WHEN tipo_resolucion = 'Pendiente' AND estado = 'Producto reemplazado' THEN 'Reemplazo'
                WHEN tipo_resolucion = 'Pendiente' AND estado = 'Finalizada' THEN 'Reparación'
                WHEN tipo_resolucion = 'Pendiente' AND estado = 'Rechazada' THEN 'Rechazo justificado'
                ELSE tipo_resolucion
            END,
            condicion_producto = CASE
                WHEN estado IN ('Producto reemplazado', 'En reparación', 'Finalizada') THEN 'Defectuoso'
                ELSE condicion_producto
            END,
            folio_comprobante = CASE
                WHEN estado IN ('Producto reemplazado', 'Finalizada', 'Rechazada') AND folio_comprobante IS NULL THEN CONCAT('CMP-', folio_garantia)
                ELSE folio_comprobante
            END
        WHERE folio_comprobante IS NULL OR tipo_resolucion = 'Pendiente'
    ");

    // 6. Tabla `movimientos_inventario`
    $conn->query("
        CREATE TABLE IF NOT EXISTS movimientos_inventario (
            id_movimiento INT(11) NOT NULL AUTO_INCREMENT,
            fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            id_producto INT(11) DEFAULT NULL,
            nombre_producto VARCHAR(150) NOT NULL,
            tipo_movimiento VARCHAR(50) NOT NULL,
            cantidad INT(11) NOT NULL,
            stock_disponible_anterior INT(11) NOT NULL DEFAULT 0,
            stock_disponible_nuevo INT(11) NOT NULL DEFAULT 0,
            condicion_producto VARCHAR(50) DEFAULT NULL,
            referencia_folio VARCHAR(40) DEFAULT NULL,
            id_usuario INT(11) DEFAULT NULL,
            nombre_usuario VARCHAR(120) NOT NULL,
            observaciones TEXT DEFAULT NULL,
            PRIMARY KEY (id_movimiento),
            KEY idx_mov_inv_fecha (fecha_movimiento),
            KEY idx_mov_inv_producto (id_producto),
            KEY idx_mov_inv_tipo (tipo_movimiento),
            CONSTRAINT fk_mov_inv_producto FOREIGN KEY (id_producto) REFERENCES productos (id_producto) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    // 7. Tabla `configuracion_sistema`
    $conn->query("
        CREATE TABLE IF NOT EXISTS configuracion_sistema (
            clave VARCHAR(60) NOT NULL,
            valor TEXT NOT NULL,
            descripcion VARCHAR(255) DEFAULT NULL,
            fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (clave)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $conn->query("
        INSERT IGNORE INTO configuracion_sistema (clave, valor, descripcion) VALUES
        ('tienda_nombre', 'NEXUS PC', 'Nombre comercial de la tienda'),
        ('banco_beneficiario', 'NEXUS PC S.A. de C.V.', 'Beneficiario oficial para transferencias bancarias'),
        ('banco_receptor', 'BBVA México', 'Banco receptor de transferencias de Nexus PC'),
        ('banco_clabe', '012180015482910432', 'CLABE interbancaria de 18 dígitos de Nexus PC'),
        ('banco_cuenta', '0154829104', 'Número de cuenta receptora de Nexus PC'),
        ('garantia_meses_default', '12', 'Duración predeterminada de garantía en meses')
    ");

    // Asegurar directorio de comprobantes de transferencias
    $dirUploads = __DIR__ . '/uploads/comprobantes';
    if (!is_dir($dirUploads)) {
        @mkdir($dirUploads, 0775, true);
    }
}

/**
 * Obtiene la configuración bancaria y general del sistema desde la base de datos.
 */
function obtenerConfiguracionSistema(mysqli $conn): array {
    asegurarEsquemaV4($conn);
    $config = [
        'tienda_nombre' => 'NEXUS PC',
        'banco_beneficiario' => 'NEXUS PC S.A. de C.V.',
        'banco_receptor' => 'BBVA México',
        'banco_clabe' => '012180015482910432',
        'banco_cuenta' => '0154829104',
        'garantia_meses_default' => '12'
    ];
    $res = $conn->query("SELECT clave, valor FROM configuracion_sistema");
    if ($res) {
        while ($f = $res->fetch_assoc()) {
            $config[$f['clave']] = $f['valor'];
        }
    }
    return $config;
}

/**
 * Registra un movimiento de inventario para trazabilidad total.
 */
function registrarMovimientoInventario(
    mysqli $conn,
    ?int $idProducto,
    string $nombreProducto,
    string $tipoMovimiento,
    int $cantidad,
    int $stockAnterior,
    int $stockNuevo,
    ?string $condicionProducto,
    ?string $referenciaFolio,
    ?int $idUsuario,
    string $nombreUsuario,
    string $observaciones = ''
): void {
    $stmt = $conn->prepare("
        INSERT INTO movimientos_inventario (
            id_producto,
            nombre_producto,
            tipo_movimiento,
            cantidad,
            stock_disponible_anterior,
            stock_disponible_nuevo,
            condicion_producto,
            referencia_folio,
            id_usuario,
            nombre_usuario,
            observaciones
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if ($stmt) {
        $stmt->bind_param(
            "issiiississ",
            $idProducto,
            $nombreProducto,
            $tipoMovimiento,
            $cantidad,
            $stockAnterior,
            $stockNuevo,
            $condicionProducto,
            $referenciaFolio,
            $idUsuario,
            $nombreUsuario,
            $observaciones
        );
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Identifica el banco de una transferencia a partir de:
 * - Número de tarjeta/cuenta (16 dígitos) usando los prefijos de 4 dígitos de Nexus PC:
 *   1000 Banorte, 1100 BBVA, 1110 Banamex, 1111 Banco Azteca, 1112 Santander, 1122 American Express, 1123 Otro
 * - CLABE interbancaria (18 dígitos) usando los prefijos de 4 dígitos de Nexus PC o códigos bancarios mexicanos (3 dígitos):
 *   072 Banorte, 012 BBVA, 002 Banamex, 127 Banco Azteca, 014 Santander, 103 American Express, 999 Otro
 */
function detectarBancoTransferencia(string $valorLimpio): ?array {
    $longitud = strlen($valorLimpio);
    if ($longitud < 3) {
        return null;
    }

    // 1. Verificar prefijos de 4 dígitos propios de Nexus PC (compatibles con tarjeta y CLABE)
    if ($longitud >= 4) {
        $pref4 = substr($valorLimpio, 0, 4);
        $mapa4 = [
            '1000' => ['banco' => 'Banorte',          'clave' => 'banorte'],
            '1100' => ['banco' => 'BBVA',             'clave' => 'bbva'],
            '1110' => ['banco' => 'Banamex',          'clave' => 'banamex'],
            '1111' => ['banco' => 'Banco Azteca',     'clave' => 'azteca'],
            '1112' => ['banco' => 'Santander',        'clave' => 'santander'],
            '1122' => ['banco' => 'American Express', 'clave' => 'amex'],
            '1123' => ['banco' => 'Otro',             'clave' => 'otro'],
        ];
        if (isset($mapa4[$pref4])) {
            return $mapa4[$pref4];
        }
    }

    // 2. Verificar códigos bancarios estándar CLABE de 3 dígitos (México)
    $pref3 = substr($valorLimpio, 0, 3);
    $mapaClabe = [
        '072' => ['banco' => 'Banorte',          'clave' => 'banorte'],
        '012' => ['banco' => 'BBVA',             'clave' => 'bbva'],
        '002' => ['banco' => 'Banamex',          'clave' => 'banamex'],
        '127' => ['banco' => 'Banco Azteca',     'clave' => 'azteca'],
        '014' => ['banco' => 'Santander',        'clave' => 'santander'],
        '103' => ['banco' => 'American Express', 'clave' => 'amex'],
        '999' => ['banco' => 'Otro',             'clave' => 'otro'],
    ];
    if (isset($mapaClabe[$pref3])) {
        return $mapaClabe[$pref3];
    }

    return null;
}

/**
 * Valida los datos de pago por transferencia bancaria (sin solicitar NIP, CVV ni contraseñas).
 */
function validarDatosTransferenciaBancaria(array $transferencia): array {
    $identificador = trim((string)($transferencia['cuenta_o_clabe'] ?? ''));
    $referenciaCliente = trim((string)($transferencia['referencia_cliente'] ?? ''));
    $titular = trim((string)($transferencia['titular'] ?? ''));

    if ($identificador === '') {
        return [
            'valido' => false,
            'mensaje' => 'Ingresa tu número de tarjeta (16 dígitos) o CLABE interbancaria (18 dígitos) para identificar el banco emisor.'
        ];
    }

    if (!preg_match('/^[\d\-\s]+$/', $identificador)) {
        return [
            'valido' => false,
            'mensaje' => 'El número de tarjeta o CLABE interbancaria únicamente debe contener números y separadores válidos.'
        ];
    }

    $limpio = preg_replace('/\D/', '', $identificador);
    $len = strlen($limpio);

    if ($len !== 16 && $len !== 18) {
        return [
            'valido' => false,
            'mensaje' => 'Longitud bancaria inválida: ingresa 16 dígitos (tarjeta/cuenta) o 18 dígitos (CLABE interbancaria).'
        ];
    }

    $bancoInfo = detectarBancoTransferencia($limpio);
    if ($bancoInfo === null) {
        return [
            'valido' => false,
            'mensaje' => 'Banco no identificado. Verifica los primeros dígitos de tu tarjeta o CLABE interbancaria.'
        ];
    }

    if ($referenciaCliente !== '' && !preg_match('/^[A-Za-z0-9\-\_\/\s]{4,60}$/', $referenciaCliente)) {
        return [
            'valido' => false,
            'mensaje' => 'La referencia de transferencia debe contener entre 4 y 60 caracteres alfanuméricos válidos.'
        ];
    }

    if ($titular !== '' && mb_strlen($titular) < 3) {
        return [
            'valido' => false,
            'mensaje' => 'El nombre del ordenante debe tener al menos 3 caracteres.'
        ];
    }

    return [
        'valido' => true,
        'banco' => $bancoInfo['banco'],
        'clave_banco' => $bancoInfo['clave'],
        'tipo_identificador' => ($len === 18) ? 'clabe' : 'tarjeta',
        'ultimos_cuatro' => substr($limpio, -4),
        'referencia_cliente' => $referenciaCliente
    ];
}
