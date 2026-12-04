-- ============================================================================
-- NEXUS PC - CUARTA ETAPA (CORRECCIONES E IMPLEMENTACIONES)
-- Transferencias bancarias, comprobantes de devolución/reemplazo/garantía,
-- clasificación de inventario, movimientos de inventario y configuración.
-- Conserva todos los registros históricos y ventas simuladas existentes.
-- ============================================================================

USE pc_store;

-- 1. Ampliar tabla `productos` para diferenciar estados de inventario
ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS stock_reservado INT(11) NOT NULL DEFAULT 0 AFTER cantidad,
    ADD COLUMN IF NOT EXISTS stock_defectuoso INT(11) NOT NULL DEFAULT 0 AFTER stock_reservado,
    ADD COLUMN IF NOT EXISTS stock_revision INT(11) NOT NULL DEFAULT 0 AFTER stock_defectuoso;

-- 2. Ampliar tabla `ventas` para soportar transferencias bancarias y reservas de inventario
ALTER TABLE ventas
    MODIFY COLUMN metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL;

ALTER TABLE ventas
    ADD COLUMN IF NOT EXISTS estado_transferencia ENUM('Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada') DEFAULT NULL AFTER estado_pago,
    ADD COLUMN IF NOT EXISTS inventario_reservado TINYINT(1) NOT NULL DEFAULT 0 AFTER estado_transferencia,
    ADD COLUMN IF NOT EXISTS banco_transferencia VARCHAR(50) DEFAULT NULL AFTER marca_tarjeta,
    ADD COLUMN IF NOT EXISTS cuenta_origen_ultimos4 CHAR(4) DEFAULT NULL AFTER banco_transferencia,
    ADD COLUMN IF NOT EXISTS referencia_transferencia VARCHAR(80) DEFAULT NULL AFTER referencia_simulada,
    ADD COLUMN IF NOT EXISTS comprobante_transferencia VARCHAR(255) DEFAULT NULL AFTER referencia_transferencia;

-- 3. Tabla dedicada de transferencias bancarias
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
    CONSTRAINT fk_transferencias_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Ampliar tabla `devoluciones` para reembolsos, reemplazos, condición física y comprobante único
ALTER TABLE devoluciones
    ADD COLUMN IF NOT EXISTS tipo_resolucion ENUM('Reembolso', 'Reemplazo') NOT NULL DEFAULT 'Reembolso' AFTER motivo,
    ADD COLUMN IF NOT EXISTS condicion_producto ENUM('Buenas condiciones', 'Defectuoso', 'Dañado', 'En revisión', 'No apto para venta') NOT NULL DEFAULT 'Buenas condiciones' AFTER tipo_resolucion,
    ADD COLUMN IF NOT EXISTS metodo_pago_original VARCHAR(40) DEFAULT NULL AFTER condicion_producto,
    ADD COLUMN IF NOT EXISTS metodo_reembolso VARCHAR(50) DEFAULT NULL AFTER metodo_pago_original,
    ADD COLUMN IF NOT EXISTS id_producto_reemplazo INT(11) DEFAULT NULL AFTER metodo_reembolso,
    ADD COLUMN IF NOT EXISTS nombre_producto_reemplazo VARCHAR(150) DEFAULT NULL AFTER id_producto_reemplazo,
    ADD COLUMN IF NOT EXISTS diferencia_precio DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER nombre_producto_reemplazo,
    ADD COLUMN IF NOT EXISTS folio_comprobante VARCHAR(40) DEFAULT NULL AFTER observaciones,
    ADD COLUMN IF NOT EXISTS inventario_defectuoso_registrado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_actualizado,
    ADD COLUMN IF NOT EXISTS reemplazo_descontado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_defectuoso_registrado,
    ADD COLUMN IF NOT EXISTS reembolso_aplicado TINYINT(1) NOT NULL DEFAULT 0 AFTER reemplazo_descontado;

-- 5. Ampliar tabla `garantias` para tipo de resolución, condición física, reembolso y comprobante único
ALTER TABLE garantias
    ADD COLUMN IF NOT EXISTS tipo_resolucion ENUM('Pendiente', 'Reparación', 'Reemplazo', 'Reembolso', 'Rechazo justificado') NOT NULL DEFAULT 'Pendiente' AFTER estado,
    ADD COLUMN IF NOT EXISTS condicion_producto ENUM('Defectuoso', 'Dañado', 'En revisión', 'No apto para venta', 'Buenas condiciones') NOT NULL DEFAULT 'En revisión' AFTER tipo_resolucion,
    ADD COLUMN IF NOT EXISTS id_producto_reemplazo INT(11) DEFAULT NULL AFTER solucion_aplicada,
    ADD COLUMN IF NOT EXISTS nombre_producto_reemplazo VARCHAR(150) DEFAULT NULL AFTER id_producto_reemplazo,
    ADD COLUMN IF NOT EXISTS diferencia_precio DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER nombre_producto_reemplazo,
    ADD COLUMN IF NOT EXISTS importe_reembolso DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER diferencia_precio,
    ADD COLUMN IF NOT EXISTS metodo_reembolso VARCHAR(50) DEFAULT NULL AFTER importe_reembolso,
    ADD COLUMN IF NOT EXISTS folio_comprobante VARCHAR(40) DEFAULT NULL AFTER observaciones,
    ADD COLUMN IF NOT EXISTS inventario_defectuoso_registrado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_descontado,
    ADD COLUMN IF NOT EXISTS reembolso_aplicado TINYINT(1) NOT NULL DEFAULT 0 AFTER inventario_defectuoso_registrado;

-- 6. Tabla de movimientos detallados de inventario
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
    CONSTRAINT fk_mov_inv_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Tabla de configuración general del sistema (exclusiva para administradores)
CREATE TABLE IF NOT EXISTS configuracion_sistema (
    clave VARCHAR(60) NOT NULL,
    valor TEXT NOT NULL,
    descripcion VARCHAR(255) DEFAULT NULL,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO configuracion_sistema (clave, valor, descripcion) VALUES
('tienda_nombre', 'NEXUS PC', 'Nombre comercial de la tienda'),
('banco_beneficiario', 'NEXUS PC S.A. de C.V.', 'Beneficiario oficial para transferencias bancarias'),
('banco_receptor', 'BBVA México', 'Banco receptor de transferencias de Nexus PC'),
('banco_clabe', '012180015482910432', 'CLABE interbancaria de 18 dígitos de Nexus PC'),
('banco_cuenta', '0154829104', 'Número de cuenta receptora de Nexus PC'),
('garantia_meses_default', '12', 'Duración predeterminada de garantía en meses');
