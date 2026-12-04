<?php
/**
 * NEXUS PC - Seeder e inicializador de esquema para la ampliación del sistema:
 * - Crea/actualiza las tablas `devoluciones`, `garantias`, `bitacora` y columnas de `productos` y `ventas`.
 * - Genera ventas simuladas del 15 al 30 de noviembre de 2026 (mínimo 2 por día, variando entre 2 y 4 diarias).
 * - Genera devoluciones y garantías simuladas asociadas a las ventas reales.
 * - Es 100% idempotente: no duplica registros ni elimina ventas existentes.
 */

require_once __DIR__ . "/conexion.php";

/**
 * Registra un evento en la bitácora del sistema.
 */
function registrarBitacoraSistema(
    mysqli $conn,
    ?int $idUsuario,
    string $nombreUsuario,
    string $rol,
    string $modulo,
    string $accion,
    string $descripcion,
    ?string $referenciaFolio = null,
    ?string $fechaEspecifica = null
): void {
    $fecha = $fechaEspecifica ?: date('Y-m-d H:i:s');
    $sql = "
        INSERT INTO bitacora (
            fecha_registro,
            id_usuario,
            nombre_usuario,
            rol,
            modulo,
            accion,
            descripcion,
            referencia_folio
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param(
            "sissssss",
            $fecha,
            $idUsuario,
            $nombreUsuario,
            $rol,
            $modulo,
            $accion,
            $descripcion,
            $referenciaFolio
        );
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Verifica si una columna existe en una tabla de la base de datos activa.
 */
function existeColumnaTabla(mysqli $conn, string $tabla, string $columna): bool {
    $tablaSegura = $conn->real_escape_string($tabla);
    $colSegura = $conn->real_escape_string($columna);
    $res = $conn->query("SHOW COLUMNS FROM `{$tablaSegura}` LIKE '{$colSegura}'");
    return ($res && $res->num_rows > 0);
}

/**
 * Asegura que las tablas y columnas de la tercera etapa existan en MySQL.
 */
function asegurarEsquemaAmpliacion(mysqli $conn): void {
    if (!existeColumnaTabla($conn, 'productos', 'categoria')) {
        $conn->query("ALTER TABLE productos ADD COLUMN categoria VARCHAR(80) NOT NULL DEFAULT 'Componentes' AFTER proveedor");
    }

    if (!existeColumnaTabla($conn, 'productos', 'meses_garantia')) {
        $conn->query("ALTER TABLE productos ADD COLUMN meses_garantia INT(11) NOT NULL DEFAULT 12 AFTER costo_venta");
    }

    if (!existeColumnaTabla($conn, 'ventas', 'es_simulacion')) {
        $conn->query("ALTER TABLE ventas ADD COLUMN es_simulacion TINYINT(1) NOT NULL DEFAULT 0 AFTER token_operacion");
    }

    // Asignar categorías realistas a productos según su nombre si aún tienen el valor genérico
    $conn->query("
        UPDATE productos
        SET categoria = CASE
            WHEN LOWER(nombre) LIKE '%teclado%' OR LOWER(nombre) LIKE '%mouse%' OR LOWER(nombre) LIKE '%audifono%' OR LOWER(nombre) LIKE '%headset%' THEN 'Periféricos'
            WHEN LOWER(nombre) LIKE '%ssd%' OR LOWER(nombre) LIKE '%disco%' OR LOWER(nombre) LIKE '%nvme%' OR LOWER(nombre) LIKE '%memoria%' OR LOWER(nombre) LIKE '%ram%' THEN 'Almacenamiento y Memoria'
            WHEN LOWER(nombre) LIKE '%monitor%' OR LOWER(nombre) LIKE '%pantalla%' THEN 'Monitores'
            WHEN LOWER(nombre) LIKE '%procesador%' OR LOWER(nombre) LIKE '%ryzen%' OR LOWER(nombre) LIKE '%intel%' OR LOWER(nombre) LIKE '%tarjeta%' OR LOWER(nombre) LIKE '%rtx%' OR LOWER(nombre) LIKE '%motherboard%' THEN 'Componentes internos'
            WHEN LOWER(nombre) LIKE '%fuente%' OR LOWER(nombre) LIKE '%gabinete%' OR LOWER(nombre) LIKE '%enfriamiento%' THEN 'Energía y Gabinetes'
            ELSE categoria
        END,
        meses_garantia = CASE
            WHEN LOWER(nombre) LIKE '%ssd%' OR LOWER(nombre) LIKE '%procesador%' OR LOWER(nombre) LIKE '%monitor%' THEN 24
            WHEN LOWER(nombre) LIKE '%memoria%' OR LOWER(nombre) LIKE '%ram%' OR LOWER(nombre) LIKE '%fuente%' THEN 36
            ELSE 12
        END
        WHERE categoria = 'Componentes'
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS devoluciones (
            id_devolucion INT(11) NOT NULL AUTO_INCREMENT,
            folio_devolucion VARCHAR(30) NOT NULL,
            id_venta INT(11) NOT NULL,
            id_detalle INT(11) NOT NULL,
            id_producto INT(11) DEFAULT NULL,
            nombre_producto VARCHAR(150) NOT NULL,
            id_cliente INT(11) DEFAULT NULL,
            nombre_cliente VARCHAR(120) NOT NULL,
            id_empleado INT(11) DEFAULT NULL,
            nombre_empleado VARCHAR(120) NOT NULL,
            cantidad INT(11) NOT NULL,
            fecha_devolucion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            motivo VARCHAR(255) NOT NULL,
            importe DECIMAL(10,2) NOT NULL,
            estado ENUM('Pendiente', 'Aprobada', 'Rechazada', 'Completada') NOT NULL DEFAULT 'Pendiente',
            reintegrar_inventario TINYINT(1) NOT NULL DEFAULT 1,
            inventario_actualizado TINYINT(1) NOT NULL DEFAULT 0,
            observaciones TEXT DEFAULT NULL,
            es_simulacion TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id_devolucion),
            UNIQUE KEY uk_devoluciones_folio (folio_devolucion),
            KEY idx_devoluciones_venta (id_venta),
            KEY idx_devoluciones_detalle (id_detalle),
            KEY idx_devoluciones_producto (id_producto),
            KEY idx_devoluciones_fecha (fecha_devolucion),
            KEY idx_devoluciones_estado (estado),
            CONSTRAINT fk_devoluciones_venta FOREIGN KEY (id_venta) REFERENCES ventas (id_venta) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_devoluciones_detalle FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_devoluciones_producto FOREIGN KEY (id_producto) REFERENCES productos (id_producto) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS garantias (
            id_garantia INT(11) NOT NULL AUTO_INCREMENT,
            folio_garantia VARCHAR(30) NOT NULL,
            id_venta INT(11) NOT NULL,
            id_detalle INT(11) NOT NULL,
            id_producto INT(11) DEFAULT NULL,
            nombre_producto VARCHAR(150) NOT NULL,
            id_cliente INT(11) DEFAULT NULL,
            nombre_cliente VARCHAR(120) NOT NULL,
            cantidad INT(11) NOT NULL DEFAULT 1,
            fecha_compra DATETIME NOT NULL,
            fecha_vencimiento DATE NOT NULL,
            fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            descripcion_falla TEXT NOT NULL,
            id_empleado INT(11) DEFAULT NULL,
            nombre_empleado VARCHAR(120) NOT NULL,
            estado ENUM('Pendiente', 'En revisión', 'En reparación', 'Aprobada', 'Rechazada', 'Producto reemplazado', 'Finalizada') NOT NULL DEFAULT 'Pendiente',
            solucion_aplicada TEXT DEFAULT NULL,
            observaciones TEXT DEFAULT NULL,
            inventario_descontado TINYINT(1) NOT NULL DEFAULT 0,
            es_simulacion TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id_garantia),
            UNIQUE KEY uk_garantias_folio (folio_garantia),
            KEY idx_garantias_venta (id_venta),
            KEY idx_garantias_detalle (id_detalle),
            KEY idx_garantias_producto (id_producto),
            KEY idx_garantias_fecha (fecha_solicitud),
            KEY idx_garantias_estado (estado),
            CONSTRAINT fk_garantias_venta FOREIGN KEY (id_venta) REFERENCES ventas (id_venta) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_garantias_detalle FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_garantias_producto FOREIGN KEY (id_producto) REFERENCES productos (id_producto) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS bitacora (
            id_bitacora INT(11) NOT NULL AUTO_INCREMENT,
            fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            id_usuario INT(11) DEFAULT NULL,
            nombre_usuario VARCHAR(120) NOT NULL,
            rol VARCHAR(40) NOT NULL,
            modulo VARCHAR(50) NOT NULL,
            accion VARCHAR(120) NOT NULL,
            descripcion TEXT NOT NULL,
            referencia_folio VARCHAR(40) DEFAULT NULL,
            PRIMARY KEY (id_bitacora),
            KEY idx_bitacora_fecha (fecha_registro),
            KEY idx_bitacora_modulo (modulo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
}

/**
 * Ejecuta la generación de ventas, devoluciones y garantías simuladas (15 al 30 de noviembre de 2026).
 */
function ejecutarSeederSimulacionNoviembre2026(mysqli $conn): array {
    asegurarEsquemaAmpliacion($conn);

    // Comprobar si ya se generaron las ventas simuladas del periodo 15-30 Nov 2026
    $resCheck = $conn->query("
        SELECT COUNT(*) AS total
        FROM ventas
        WHERE es_simulacion = 1
          AND fecha_operacion BETWEEN '2026-11-15 00:00:00' AND '2026-11-30 23:59:59'
    ");
    $filaCheck = $resCheck ? $resCheck->fetch_assoc() : ['total' => 0];
    $existentes = (int)($filaCheck['total'] ?? 0);

    if ($existentes > 0) {
        $resDev = $conn->query("SELECT COUNT(*) AS total FROM devoluciones WHERE es_simulacion = 1");
        $totalDev = $resDev ? (int)($resDev->fetch_assoc()['total'] ?? 0) : 0;

        $resGar = $conn->query("SELECT COUNT(*) AS total FROM garantias WHERE es_simulacion = 1");
        $totalGar = $resGar ? (int)($resGar->fetch_assoc()['total'] ?? 0) : 0;

        return [
            'success' => true,
            'ya_ejecutado' => true,
            'message' => "Los datos de simulación del 15 al 30 de noviembre de 2026 ya se encuentran registrados ({$existentes} ventas, {$totalDev} devoluciones y {$totalGar} garantías).",
            'ventas_generadas' => $existentes,
            'devoluciones_generadas' => $totalDev,
            'garantias_generadas' => $totalGar
        ];
    }

    $conn->begin_transaction();

    try {
        // 1. Asegurar variedad de empleados y clientes sin alterar los existentes
        $hashDefault = password_hash('123456', PASSWORD_DEFAULT);

        $cuentasExtra = [
            ['Laura Gomez', 'laura.emp', $hashDefault, '5551002001', 'laura.empleado@nexuspc.com', 'Femenino', 'empleado'],
            ['Miguel Torres', 'miguel.emp', $hashDefault, '5551002002', 'miguel.empleado@nexuspc.com', 'Masculino', 'empleado'],
            ['Roberto Sanchez', 'roberto.cli', $hashDefault, '5552003001', 'roberto.cliente@nexuspc.com', 'Masculino', 'usuario'],
            ['Sofia Ramirez', 'sofia.cli', $hashDefault, '5552003002', 'sofia.cliente@nexuspc.com', 'Femenino', 'usuario'],
            ['Daniel Morales', 'daniel.cli', $hashDefault, '5552003003', 'daniel.cliente@nexuspc.com', 'Masculino', 'usuario']
        ];

        $stmtCheckCuenta = $conn->prepare("SELECT id FROM cuentas WHERE correo = ? OR alias = ? LIMIT 1");
        $stmtInsertCuenta = $conn->prepare("
            INSERT INTO cuentas (usuario, alias, clave, telefono, correo, sexo, rol, activo)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ");

        foreach ($cuentasExtra as $ce) {
            $stmtCheckCuenta->bind_param("ss", $ce[4], $ce[1]);
            $stmtCheckCuenta->execute();
            if (!$stmtCheckCuenta->get_result()->fetch_assoc()) {
                $stmtInsertCuenta->bind_param("sssssss", $ce[0], $ce[1], $ce[2], $ce[3], $ce[4], $ce[5], $ce[6]);
                $stmtInsertCuenta->execute();
            }
        }
        $stmtCheckCuenta->close();
        $stmtInsertCuenta->close();

        // 2. Asegurar productos suficientes y reabastecer stock para que el descuento de las 47 ventas simuladas nunca deje stock negativo
        $productosComplementarios = [
            ['750100000101', 'Monitor Gamer 27" IPS 165Hz', 45, 'ASUS', 'Monitores', 'Panel IPS Full HD 165Hz 1ms Adaptive-Sync', 3200.00, 4490.00, 24],
            ['750100000102', 'Memoria RAM DDR4 16GB 3200MHz', 60, 'Kingston Fury', 'Almacenamiento y Memoria', '16GB DDR4 CL16 con disipador térmico', 680.00, 1050.00, 36],
            ['750100000103', 'Fuente de Poder 650W 80+ Bronze', 40, 'Corsair', 'Energía y Gabinetes', 'Certificación 80 Plus Bronze cables mallados', 950.00, 1450.00, 36],
            ['750100000104', 'Audífonos Gamer Surround 7.1', 50, 'HyperX', 'Periféricos', 'Sonido virtual 7.1 micrófono con cancelación de ruido', 720.00, 1190.00, 12]
        ];

        $stmtCheckProd = $conn->prepare("SELECT id_producto FROM productos WHERE cod_barras = ? LIMIT 1");
        $stmtInsertProd = $conn->prepare("
            INSERT INTO productos (cod_barras, nombre, cantidad, proveedor, categoria, especificaciones, costo_compra, costo_venta, meses_garantia)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($productosComplementarios as $pc) {
            $stmtCheckProd->bind_param("s", $pc[0]);
            $stmtCheckProd->execute();
            if (!$stmtCheckProd->get_result()->fetch_assoc()) {
                $stmtInsertProd->bind_param("ssisssddi", $pc[0], $pc[1], $pc[2], $pc[3], $pc[4], $pc[5], $pc[6], $pc[7], $pc[8]);
                $stmtInsertProd->execute();
            }
        }
        $stmtCheckProd->close();
        $stmtInsertProd->close();

        // Incrementar stock base antes de descontar las ventas simuladas para conservar stock positivo
        $conn->query("UPDATE productos SET cantidad = cantidad + 55");

        // 3. Obtener listas de empleados, clientes y productos disponibles
        $empleados = [];
        $resEmp = $conn->query("SELECT id, usuario FROM cuentas WHERE rol IN ('empleado', 'administrador') AND activo = 1 ORDER BY id ASC");
        while ($f = $resEmp->fetch_assoc()) {
            $empleados[] = $f;
        }

        $clientes = [];
        $resCli = $conn->query("SELECT id, usuario FROM cuentas WHERE rol = 'usuario' AND activo = 1 ORDER BY id ASC");
        while ($f = $resCli->fetch_assoc()) {
            $clientes[] = $f;
        }

        $productos = [];
        $resProd = $conn->query("SELECT id_producto, cod_barras, nombre, cantidad, costo_venta, meses_garantia FROM productos WHERE cantidad > 0 ORDER BY id_producto ASC");
        while ($f = $resProd->fetch_assoc()) {
            $productos[] = $f;
        }

        if (count($empleados) === 0 || count($clientes) === 0 || count($productos) === 0) {
            throw new Exception("No hay suficientes cuentas o productos en la base de datos para generar la simulación.");
        }

        // 4. Configuración de días (15 al 30 de noviembre de 2026) con mínimo 2 y hasta 4 ventas por día (47 ventas en total)
        $ventasPorDia = [
            '2026-11-15' => 3,
            '2026-11-16' => 2,
            '2026-11-17' => 3,
            '2026-11-18' => 4,
            '2026-11-19' => 2,
            '2026-11-20' => 3,
            '2026-11-21' => 4,
            '2026-11-22' => 2,
            '2026-11-23' => 3,
            '2026-11-24' => 3,
            '2026-11-25' => 4,
            '2026-11-26' => 2,
            '2026-11-27' => 3,
            '2026-11-28' => 4,
            '2026-11-29' => 2,
            '2026-11-30' => 3
        ];

        $horariosDisponibles = [
            '09:18:24',
            '11:42:10',
            '13:25:47',
            '15:50:33',
            '17:14:09',
            '19:05:51'
        ];

        $bancosSimulados = [
            ['marca' => 'Banorte',          'tasa' => 0.0008, 'ultimos4' => '8811'],
            ['marca' => 'BBVA',             'tasa' => 0.0008, 'ultimos4' => '5675'],
            ['marca' => 'Banamex',          'tasa' => 0.0008, 'ultimos4' => '4412'],
            ['marca' => 'Banco Azteca',     'tasa' => 0.0010, 'ultimos4' => '7424'],
            ['marca' => 'Santander',        'tasa' => 0.0010, 'ultimos4' => '9108'],
            ['marca' => 'American Express', 'tasa' => 0.0010, 'ultimos4' => '0005'],
            ['marca' => 'Otro',             'tasa' => 0.0015, 'ultimos4' => '3309']
        ];

        $stmtInsertVenta = $conn->prepare("
            INSERT INTO ventas (
                folio,
                id_usuario,
                id_empleado,
                nombre_operador,
                tipo_operacion,
                fecha_operacion,
                total,
                metodo_pago,
                estado_pago,
                monto_recibido,
                cambio,
                marca_tarjeta,
                ultimos_cuatro,
                referencia_simulada,
                token_operacion,
                es_simulacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");

        $stmtUpdateFolio = $conn->prepare("UPDATE ventas SET folio = ? WHERE id_venta = ?");

        $stmtInsertDetalle = $conn->prepare("
            INSERT INTO detalle_ventas (
                id_venta,
                id_producto,
                cod_barras,
                nombre_producto,
                cantidad,
                precio_unitario,
                subtotal
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmtDescontarStock = $conn->prepare("
            UPDATE productos
            SET cantidad = cantidad - ?
            WHERE id_producto = ?
              AND cantidad >= ?
        ");

        $ventasCreadas = [];
        $contadorGlobal = 0;
        $numProductosCatalogo = count($productos);

        foreach ($ventasPorDia as $fechaDia => $cantidadVentasDia) {
            for ($indiceDia = 0; $indiceDia < $cantidadVentasDia; $indiceDia++) {
                $contadorGlobal++;
                $hora = $horariosDisponibles[($contadorGlobal + $indiceDia) % count($horariosDisponibles)];
                $fechaHora = $fechaDia . ' ' . $hora;

                // Alternar entre ventas de mostrador (empleado) y compras de cliente (usuario)
                $esVentaMostrador = ($contadorGlobal % 3 !== 0);
                $tipoOperacion = $esVentaMostrador ? 'venta' : 'compra';

                $empleadoActual = $empleados[$contadorGlobal % count($empleados)];
                $clienteActual = $clientes[($contadorGlobal + $indiceDia) % count($clientes)];

                $idUsuario = (int)$clienteActual['id'];
                $idEmpleado = $esVentaMostrador ? (int)$empleadoActual['id'] : (int)$empleadoActual['id'];
                $nombreOperador = $esVentaMostrador ? $empleadoActual['usuario'] : $clienteActual['usuario'];

                // Seleccionar entre 1 y 3 productos distintos para esta venta
                $numItems = ($contadorGlobal % 3) + 1;
                $itemsSeleccionados = [];
                $subtotalOperacion = 0.00;

                for ($k = 0; $k < $numItems; $k++) {
                    $idxProd = ($contadorGlobal + ($k * 2)) % $numProductosCatalogo;
                    $prod = &$productos[$idxProd];

                    $unidades = (($contadorGlobal + $k) % 2) + 1; // 1 o 2 unidades
                    if ((int)$prod['cantidad'] < $unidades) {
                        $unidades = max(1, (int)$prod['cantidad']);
                    }
                    if ((int)$prod['cantidad'] < 1) {
                        continue;
                    }

                    $precioUnit = round((float)$prod['costo_venta'], 2);
                    $subItem = round($precioUnit * $unidades, 2);
                    $subtotalOperacion = round($subtotalOperacion + $subItem, 2);
                    $prod['cantidad'] -= $unidades;

                    $itemsSeleccionados[] = [
                        'id_producto' => (int)$prod['id_producto'],
                        'cod_barras' => $prod['cod_barras'],
                        'nombre_producto' => $prod['nombre'],
                        'cantidad' => $unidades,
                        'precio_unitario' => $precioUnit,
                        'subtotal' => $subItem,
                        'meses_garantia' => (int)($prod['meses_garantia'] ?? 12)
                    ];
                }
                unset($prod);

                if (count($itemsSeleccionados) === 0) {
                    continue;
                }

                // Determinar método de pago (efectivo en mostrador o tarjeta con banco y porcentaje extra)
                if ($esVentaMostrador && ($contadorGlobal % 2 === 1)) {
                    $metodoPago = 'efectivo';
                    $estadoPago = 'Pagado';
                    $totalFinal = $subtotalOperacion;
                    $billeteRedondo = ceil($totalFinal / 500) * 500;
                    if ($billeteRedondo < $totalFinal) {
                        $billeteRedondo = $totalFinal;
                    }
                    $montoRecibido = round((float)$billeteRedondo, 2);
                    $cambio = round($montoRecibido - $totalFinal, 2);
                    $marcaTarjeta = null;
                    $ultimosCuatro = null;
                    $referenciaSimulada = 'SIM-EFE-' . str_pad((string)$contadorGlobal, 4, '0', STR_PAD_LEFT);
                } else {
                    $metodoPago = 'tarjeta';
                    $estadoPago = 'Aprobado (Simulado)';
                    $infoBanco = $bancosSimulados[$contadorGlobal % count($bancosSimulados)];
                    $cargoExtra = round($subtotalOperacion * $infoBanco['tasa'], 2);
                    $totalFinal = round($subtotalOperacion + $cargoExtra, 2);
                    $montoRecibido = $totalFinal;
                    $cambio = 0.00;
                    $marcaTarjeta = $infoBanco['marca'];
                    $ultimosCuatro = $infoBanco['ultimos4'];
                    $referenciaSimulada = 'SIM-TAR-' . str_pad((string)$contadorGlobal, 4, '0', STR_PAD_LEFT);
                }

                $tokenOperacion = 'SEED-202611-' . str_replace('-', '', $fechaDia) . '-' . ($indiceDia + 1);
                $folioTemp = 'TMP-SEED-' . $contadorGlobal . '-' . uniqid();

                $stmtInsertVenta->bind_param(
                    "siisssdssddssss",
                    $folioTemp,
                    $idUsuario,
                    $idEmpleado,
                    $nombreOperador,
                    $tipoOperacion,
                    $fechaHora,
                    $totalFinal,
                    $metodoPago,
                    $estadoPago,
                    $montoRecibido,
                    $cambio,
                    $marcaTarjeta,
                    $ultimosCuatro,
                    $referenciaSimulada,
                    $tokenOperacion
                );

                if (!$stmtInsertVenta->execute()) {
                    throw new Exception("Error al insertar venta simulada: " . $stmtInsertVenta->error);
                }

                $idVentaNueva = (int)$conn->insert_id;
                $prefijoFolio = ($tipoOperacion === 'venta') ? 'V-' : 'C-';
                $folioDefinitivo = $prefijoFolio . str_pad((string)$idVentaNueva, 6, '0', STR_PAD_LEFT);

                $stmtUpdateFolio->bind_param("si", $folioDefinitivo, $idVentaNueva);
                $stmtUpdateFolio->execute();

                $detallesGuardados = [];
                foreach ($itemsSeleccionados as $it) {
                    $stmtInsertDetalle->bind_param(
                        "iissidd",
                        $idVentaNueva,
                        $it['id_producto'],
                        $it['cod_barras'],
                        $it['nombre_producto'],
                        $it['cantidad'],
                        $it['precio_unitario'],
                        $it['subtotal']
                    );
                    $stmtInsertDetalle->execute();
                    $idDetalleNuevo = (int)$conn->insert_id;

                    $stmtDescontarStock->bind_param(
                        "iii",
                        $it['cantidad'],
                        $it['id_producto'],
                        $it['cantidad']
                    );
                    $stmtDescontarStock->execute();

                    $it['id_detalle'] = $idDetalleNuevo;
                    $detallesGuardados[] = $it;
                }

                $ventasCreadas[] = [
                    'id_venta' => $idVentaNueva,
                    'folio' => $folioDefinitivo,
                    'id_usuario' => $idUsuario,
                    'nombre_cliente' => $clienteActual['usuario'],
                    'id_empleado' => (int)$empleadoActual['id'],
                    'nombre_empleado' => $empleadoActual['usuario'],
                    'fecha_operacion' => $fechaHora,
                    'total' => $totalFinal,
                    'detalles' => $detallesGuardados
                ];
            }
        }

        $stmtInsertVenta->close();
        $stmtUpdateFolio->close();
        $stmtInsertDetalle->close();
        $stmtDescontarStock->close();

        // 5. Generar 8 devoluciones simuladas vinculadas a las ventas creadas
        $plantillasDevoluciones = [
            ['idx_venta' => 1,  'motivo' => 'Cliente solicitó cambio por modelo de mayor capacidad', 'estado' => 'Completada', 'reintegrar' => 1, 'obs' => 'Empaque cerrado en perfecto estado; reintegrado a inventario.'],
            ['idx_venta' => 5,  'motivo' => 'Incompatibilidad de conector con tarjeta madre del cliente', 'estado' => 'Completada', 'reintegrar' => 1, 'obs' => 'Se verificó producto funcional y se reincorporó al stock.'],
            ['idx_venta' => 9,  'motivo' => 'Defecto cosmético en carcasa reportado al abrir caja', 'estado' => 'Completada', 'reintegrar' => 0, 'obs' => 'Devolución reembolsada; artículo separado para proveedor (no reintegrado a venta).'],
            ['idx_venta' => 14, 'motivo' => 'Error al elegir distribución de teclado', 'estado' => 'Aprobada',   'reintegrar' => 1, 'obs' => 'Aprobada por supervisión, pendiente de recepción física en mostrador.'],
            ['idx_venta' => 20, 'motivo' => 'Producto no cumplía con la frecuencia requerida', 'estado' => 'Completada', 'reintegrar' => 1, 'obs' => 'Devolución completada y existencias actualizadas.'],
            ['idx_venta' => 26, 'motivo' => 'Solicitud de devolución por compra duplicada', 'estado' => 'Aprobada',   'reintegrar' => 1, 'obs' => 'Autorizada para reembolso.'],
            ['idx_venta' => 33, 'motivo' => 'Cliente desea devolver accesorio abierto sin empaque original', 'estado' => 'Rechazada',  'reintegrar' => 0, 'obs' => 'No procede por daño físico causado por mal uso externo.'],
            ['idx_venta' => 40, 'motivo' => 'Revisión de devolución parcial de pedido reciente', 'estado' => 'Pendiente',  'reintegrar' => 1, 'obs' => 'En espera de validación por encargado de turno.']
        ];

        $stmtInsertDev = $conn->prepare("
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
                fecha_devolucion,
                motivo,
                importe,
                estado,
                reintegrar_inventario,
                inventario_actualizado,
                observaciones,
                es_simulacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");

        $stmtUpdateFolioDev = $conn->prepare("UPDATE devoluciones SET folio_devolucion = ? WHERE id_devolucion = ?");
        $stmtSumarStockDev = $conn->prepare("UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?");

        $devolucionesGeneradas = 0;
        foreach ($plantillasDevoluciones as $pDev) {
            if (!isset($ventasCreadas[$pDev['idx_venta']])) {
                continue;
            }
            $vRef = $ventasCreadas[$pDev['idx_venta']];
            $detRef = $vRef['detalles'][0];

            $cantDev = 1;
            $importeDev = round((float)$detRef['precio_unitario'] * $cantDev, 2);
            $fechaDev = date('Y-m-d H:i:s', strtotime($vRef['fecha_operacion'] . ' +6 hours'));
            $invActualizado = ($pDev['estado'] === 'Completada' && $pDev['reintegrar'] === 1) ? 1 : 0;
            $folioTempDev = 'TMP-DEV-' . uniqid();

            $stmtInsertDev->bind_param(
                "siiisisisissdsiis",
                $folioTempDev,
                $vRef['id_venta'],
                $detRef['id_detalle'],
                $detRef['id_producto'],
                $detRef['nombre_producto'],
                $vRef['id_usuario'],
                $vRef['nombre_cliente'],
                $vRef['id_empleado'],
                $vRef['nombre_empleado'],
                $cantDev,
                $fechaDev,
                $pDev['motivo'],
                $importeDev,
                $pDev['estado'],
                $pDev['reintegrar'],
                $invActualizado,
                $pDev['obs']
            );

            if ($stmtInsertDev->execute()) {
                $idDev = (int)$conn->insert_id;
                $folioDev = 'DEV-' . str_pad((string)$idDev, 6, '0', STR_PAD_LEFT);
                $stmtUpdateFolioDev->bind_param("si", $folioDev, $idDev);
                $stmtUpdateFolioDev->execute();

                if ($invActualizado === 1) {
                    $stmtSumarStockDev->bind_param("ii", $cantDev, $detRef['id_producto']);
                    $stmtSumarStockDev->execute();
                }

                registrarBitacoraSistema(
                    $conn,
                    $vRef['id_empleado'],
                    $vRef['nombre_empleado'],
                    'empleado',
                    'Devoluciones',
                    'Registro de devolución (' . $pDev['estado'] . ')',
                    "Devolución {$folioDev} sobre venta {$vRef['folio']} ({$detRef['nombre_producto']} x{$cantDev}) por \${$importeDev} MXN.",
                    $folioDev,
                    $fechaDev
                );

                $devolucionesGeneradas++;
            }
        }

        $stmtInsertDev->close();
        $stmtUpdateFolioDev->close();
        $stmtSumarStockDev->close();

        // 6. Generar 8 garantías simuladas vinculadas a las ventas creadas
        $plantillasGarantias = [
            ['idx_venta' => 2,  'falla' => 'Parpadeo intermitente en retroiluminación LED después de 2 horas de uso', 'estado' => 'Finalizada',           'solucion' => 'Sustitución de controlador interno y pruebas de estrés superadas.', 'obs' => 'Entregado al cliente funcionando al 100%.'],
            ['idx_venta' => 7,  'falla' => 'El dispositivo deja de ser reconocido en puertos USB 3.0 de forma aleatoria', 'estado' => 'Producto reemplazado', 'solucion' => 'Reemplazo directo por unidad nueva de inventario por falla de fábrica.', 'obs' => 'Se descontó 1 unidad del inventario por reemplazo de garantía.'],
            ['idx_venta' => 12, 'falla' => 'Ruido eléctrico en bobina bajo carga gráfica intensa', 'estado' => 'En reparación',        'solucion' => 'En laboratorio técnico para cambio de módulo regulador.', 'obs' => 'Tiempo estimado de entrega: 3 días hábiles.'],
            ['idx_venta' => 18, 'falla' => 'Botón clic izquierdo presenta doble pulsación involuntaria', 'estado' => 'Aprobada',             'solucion' => 'Garantía aprobada para cambio de microinterruptor óptico.', 'obs' => 'Pieza disponible en taller.'],
            ['idx_venta' => 23, 'falla' => 'Velocidad de lectura inferior a la especificada por el fabricante', 'estado' => 'En revisión',          'solucion' => 'Ejecutando diagnóstico CrystalDisk y actualización de firmware.', 'obs' => 'Producto recibido con caja y factura original.'],
            ['idx_venta' => 29, 'falla' => 'Conector doblado y fisura externa por caída accidental', 'estado' => 'Rechazada',            'solucion' => 'No aplica garantía por daño físico atribuible a golpe externo.', 'obs' => 'Se adjuntó reporte fotográfico de inspección técnica.'],
            ['idx_venta' => 36, 'falla' => 'Apagado repentino al activar perfil XMP de alta frecuencia', 'estado' => 'Producto reemplazado', 'solucion' => 'Cambio por módulo nuevo verificado en banco de pruebas.', 'obs' => 'Inventario actualizado automáticamente por reemplazo.'],
            ['idx_venta' => 43, 'falla' => 'Falla en sensor óptico sobre superficies oscuras', 'estado' => 'Pendiente',            'solucion' => 'Solicitud registrada, pendiente de recepción en mesa de garantías.', 'obs' => 'Garantía vigente verificada en sistema.']
        ];

        $stmtInsertGar = $conn->prepare("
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
                fecha_solicitud,
                descripcion_falla,
                id_empleado,
                nombre_empleado,
                estado,
                solucion_aplicada,
                observaciones,
                inventario_descontado,
                es_simulacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");

        $stmtUpdateFolioGar = $conn->prepare("UPDATE garantias SET folio_garantia = ? WHERE id_garantia = ?");
        $stmtRestarStockGar = $conn->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ? AND cantidad >= ?");

        $garantiasGeneradas = 0;
        foreach ($plantillasGarantias as $pGar) {
            if (!isset($ventasCreadas[$pGar['idx_venta']])) {
                continue;
            }
            $vRef = $ventasCreadas[$pGar['idx_venta']];
            $detRef = $vRef['detalles'][count($vRef['detalles']) - 1];

            $cantGar = 1;
            $fechaCompra = $vRef['fecha_operacion'];
            $mesesGar = max(6, (int)($detRef['meses_garantia'] ?? 12));
            $fechaVenc = date('Y-m-d', strtotime($fechaCompra . " +{$mesesGar} months"));
            $fechaSol = date('Y-m-d H:i:s', strtotime($fechaCompra . ' +12 hours'));

            $invDescontado = ($pGar['estado'] === 'Producto reemplazado') ? 1 : 0;
            $folioTempGar = 'TMP-GAR-' . uniqid();

            $stmtInsertGar->bind_param(
                "siiisisissssissssi",
                $folioTempGar,
                $vRef['id_venta'],
                $detRef['id_detalle'],
                $detRef['id_producto'],
                $detRef['nombre_producto'],
                $vRef['id_usuario'],
                $vRef['nombre_cliente'],
                $cantGar,
                $fechaCompra,
                $fechaVenc,
                $fechaSol,
                $pGar['falla'],
                $vRef['id_empleado'],
                $vRef['nombre_empleado'],
                $pGar['estado'],
                $pGar['solucion'],
                $pGar['obs'],
                $invDescontado
            );

            if ($stmtInsertGar->execute()) {
                $idGar = (int)$conn->insert_id;
                $folioGar = 'GAR-' . str_pad((string)$idGar, 6, '0', STR_PAD_LEFT);
                $stmtUpdateFolioGar->bind_param("si", $folioGar, $idGar);
                $stmtUpdateFolioGar->execute();

                if ($invDescontado === 1) {
                    $stmtRestarStockGar->bind_param("iii", $cantGar, $detRef['id_producto'], $cantGar);
                    $stmtRestarStockGar->execute();
                }

                registrarBitacoraSistema(
                    $conn,
                    $vRef['id_empleado'],
                    $vRef['nombre_empleado'],
                    'empleado',
                    'Garantías',
                    'Solicitud de garantía (' . $pGar['estado'] . ')',
                    "Garantía {$folioGar} de venta {$vRef['folio']} ({$detRef['nombre_producto']}). Vigencia hasta {$fechaVenc}.",
                    $folioGar,
                    $fechaSol
                );

                $garantiasGeneradas++;
            }
        }

        $stmtInsertGar->close();
        $stmtUpdateFolioGar->close();
        $stmtRestarStockGar->close();

        registrarBitacoraSistema(
            $conn,
            null,
            'Sistema Seeder',
            'administrador',
            'Simulación',
            'Generación de datos de prueba (15-30 Nov 2026)',
            "Se registraron " . count($ventasCreadas) . " ventas simuladas del 15 al 30 de noviembre de 2026, {$devolucionesGeneradas} devoluciones y {$garantiasGeneradas} garantías.",
            'SEED-202611'
        );

        $conn->commit();

        return [
            'success' => true,
            'ya_ejecutado' => false,
            'message' => "Simulación completada con éxito: " . count($ventasCreadas) . " ventas (15 al 30 de noviembre de 2026), {$devolucionesGeneradas} devoluciones y {$garantiasGeneradas} garantías registradas.",
            'ventas_generadas' => count($ventasCreadas),
            'devoluciones_generadas' => $devolucionesGeneradas,
            'garantias_generadas' => $garantiasGeneradas
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return [
            'success' => false,
            'message' => 'Error al ejecutar seeder de simulación: ' . $e->getMessage()
        ];
    }
}

// Si este archivo se ejecuta directamente por CLI o navegador, corre el seeder y muestra el resultado JSON
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $resultadoSeeder = ejecutarSeederSimulacionNoviembre2026($conn);
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($resultadoSeeder, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
}
