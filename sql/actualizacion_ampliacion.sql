-- ============================================================================
-- NEXUS PC - TERCERA ETAPA (AMPLIACIÓN DE FUNCIONALIDADES)
-- Script de actualización: Reportes, Devoluciones, Garantías y Bitácora
-- Compatible con la estructura existente de `pc_store` (no elimina datos)
-- ============================================================================

USE pc_store;

-- 1. Ampliar tabla `productos` con categoría y duración de garantía en meses
ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS categoria VARCHAR(80) NOT NULL DEFAULT 'Componentes' AFTER proveedor,
    ADD COLUMN IF NOT EXISTS meses_garantia INT(11) NOT NULL DEFAULT 12 AFTER costo_venta;

-- 2. Ampliar tabla `ventas` con indicador de datos de simulación
ALTER TABLE ventas
    ADD COLUMN IF NOT EXISTS es_simulacion TINYINT(1) NOT NULL DEFAULT 0 AFTER token_operacion;

-- 3. Tabla de Devoluciones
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
    reintegrar_inventario TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = producto en condiciones de volver a venderse',
    inventario_actualizado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = stock ya fue sumado al inventario al completarse',
    observaciones TEXT DEFAULT NULL,
    es_simulacion TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_devolucion),
    UNIQUE KEY uk_devoluciones_folio (folio_devolucion),
    KEY idx_devoluciones_venta (id_venta),
    KEY idx_devoluciones_detalle (id_detalle),
    KEY idx_devoluciones_producto (id_producto),
    KEY idx_devoluciones_fecha (fecha_devolucion),
    KEY idx_devoluciones_estado (estado),
    CONSTRAINT fk_devoluciones_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_devoluciones_detalle
        FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_devoluciones_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Tabla de Garantías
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
    inventario_descontado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = ya se descontó del inventario por reemplazo',
    es_simulacion TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_garantia),
    UNIQUE KEY uk_garantias_folio (folio_garantia),
    KEY idx_garantias_venta (id_venta),
    KEY idx_garantias_detalle (id_detalle),
    KEY idx_garantias_producto (id_producto),
    KEY idx_garantias_fecha (fecha_solicitud),
    KEY idx_garantias_estado (estado),
    CONSTRAINT fk_garantias_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_garantias_detalle
        FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_garantias_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Tabla de Bitácora del sistema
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
