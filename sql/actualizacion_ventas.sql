-- ============================================================================
-- NEXUS PC - SEGUNDA ETAPA
-- Script de actualización de base de datos: Módulos de Ventas y Compras
-- Compatible con la estructura existente de `pc_store` (no elimina datos)
-- ============================================================================

USE pc_store;

-- 1. Tabla principal de operaciones (ventas de mostrador y compras de clientes)
CREATE TABLE IF NOT EXISTS ventas (
    id_venta INT(11) NOT NULL AUTO_INCREMENT,
    folio VARCHAR(30) NOT NULL,
    id_usuario INT(11) DEFAULT NULL COMMENT 'Cliente que realiza la compra (rol usuario)',
    id_empleado INT(11) DEFAULT NULL COMMENT 'Empleado que registra la venta en mostrador (rol empleado)',
    nombre_operador VARCHAR(100) NOT NULL COMMENT 'Nombre del empleado o cliente al momento de la operación',
    tipo_operacion ENUM('venta', 'compra') NOT NULL COMMENT 'venta = mostrador empleado, compra = tienda cliente',
    fecha_operacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'tarjeta') NOT NULL,
    estado_pago VARCHAR(40) NOT NULL DEFAULT 'Pagado',
    monto_recibido DECIMAL(10,2) DEFAULT NULL COMMENT 'Importe recibido (en efectivo o cargo exacto en tarjeta)',
    cambio DECIMAL(10,2) DEFAULT NULL COMMENT 'Cambio entregado al cliente en pagos en efectivo',
    marca_tarjeta VARCHAR(30) DEFAULT NULL COMMENT 'Marca detectada (Visa, Mastercard, American Express) en pago simulado',
    ultimos_cuatro CHAR(4) DEFAULT NULL COMMENT 'Últimos 4 dígitos de la tarjeta (dato no sensible)',
    referencia_simulada VARCHAR(40) DEFAULT NULL COMMENT 'Código de autorización simulada para pagos con tarjeta',
    token_operacion VARCHAR(64) DEFAULT NULL COMMENT 'Token de idempotencia para evitar registros duplicados por doble clic',
    PRIMARY KEY (id_venta),
    UNIQUE KEY uk_ventas_folio (folio),
    UNIQUE KEY uk_ventas_token (token_operacion),
    KEY idx_ventas_usuario (id_usuario),
    KEY idx_ventas_empleado (id_empleado),
    KEY idx_ventas_tipo_fecha (tipo_operacion, fecha_operacion),
    CONSTRAINT fk_ventas_usuario
        FOREIGN KEY (id_usuario) REFERENCES cuentas (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_ventas_empleado
        FOREIGN KEY (id_empleado) REFERENCES cuentas (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Tabla de detalle de productos por operación (conserva historial inmutable)
CREATE TABLE IF NOT EXISTS detalle_ventas (
    id_detalle INT(11) NOT NULL AUTO_INCREMENT,
    id_venta INT(11) NOT NULL,
    id_producto INT(11) DEFAULT NULL,
    cod_barras VARCHAR(60) DEFAULT NULL COMMENT 'Código de barras registrado al momento de la operación',
    nombre_producto VARCHAR(150) NOT NULL COMMENT 'Nombre del producto registrado al momento de la operación',
    cantidad INT(11) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL COMMENT 'Precio de venta unitario al momento de la operación',
    subtotal DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id_detalle),
    KEY idx_detalle_venta (id_venta),
    KEY idx_detalle_producto (id_producto),
    CONSTRAINT fk_detalle_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
