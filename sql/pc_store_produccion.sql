-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: pc_store
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `bitacora`
--

DROP TABLE IF EXISTS `bitacora`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bitacora` (
  `id_bitacora` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `id_usuario` int(11) DEFAULT NULL,
  `nombre_usuario` varchar(120) NOT NULL,
  `rol` varchar(40) NOT NULL,
  `modulo` varchar(50) NOT NULL,
  `accion` varchar(120) NOT NULL,
  `descripcion` text NOT NULL,
  `referencia_folio` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`id_bitacora`),
  KEY `idx_bitacora_fecha` (`fecha_registro`),
  KEY `idx_bitacora_modulo` (`modulo`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bitacora`
--

LOCK TABLES `bitacora` WRITE;
/*!40000 ALTER TABLE `bitacora` DISABLE KEYS */;
INSERT INTO `bitacora` VALUES (1,'2026-11-15 21:50:33',3,'Maria Lopez','empleado','Devoluciones','Registro de devolución (Completada)','Devolución DEV-000001 sobre venta V-000009 (Pasta térmica 4 g x1) por $120 MXN.','DEV-000001'),(2,'2026-11-17 15:18:24',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Completada)','Devolución DEV-000002 sobre venta C-000013 (SSD Kingston 480GB x1) por $700 MXN.','DEV-000002'),(3,'2026-11-19 01:05:51',1,'Administrador principal','empleado','Devoluciones','Registro de devolución (Completada)','Devolución DEV-000003 sobre venta V-000017 (Cable HDMI 2 metros x1) por $120 MXN.','DEV-000003'),(4,'2026-11-20 21:50:33',1,'Administrador principal','empleado','Devoluciones','Registro de devolución (Aprobada)','Devolución DEV-000004 sobre venta C-000022 (Mouse gamer RGB x1) por $299 MXN.','DEV-000004'),(5,'2026-11-21 15:18:24',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Completada)','Devolución DEV-000005 sobre venta C-000028 (SSD Kingston 480GB x1) por $700 MXN.','DEV-000005'),(6,'2026-11-24 21:50:33',3,'Maria Lopez','empleado','Devoluciones','Registro de devolución (Aprobada)','Devolución DEV-000006 sobre venta C-000034 (Memoria RAM DDR4 16GB 3200MHz x1) por $1050 MXN.','DEV-000006'),(7,'2026-11-26 23:14:09',8,'Miguel Torres','empleado','Devoluciones','Registro de devolución (Rechazada)','Devolución DEV-000007 sobre venta V-000041 (Teclado USB HP x1) por $300 MXN.','DEV-000007'),(8,'2026-11-28 17:42:10',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Pendiente)','Devolución DEV-000008 sobre venta V-000048 (Monitor Gamer 27\" IPS 165Hz x1) por $4490 MXN.','DEV-000008'),(9,'2026-11-16 07:05:51',7,'Laura Gomez','empleado','Garantías','Solicitud de garantía (Finalizada)','Garantía GAR-000001 de venta C-000010 (Mouse inalámbrico Logitech). Vigencia hasta 2027-11-15.','GAR-000001'),(10,'2026-11-18 05:14:09',7,'Laura Gomez','empleado','Garantías','Solicitud de garantía (Producto reemplazado)','Garantía GAR-000002 de venta V-000015 (Memoria RAM DDR4 16GB 3200MHz). Vigencia hasta 2029-11-17.','GAR-000002'),(11,'2026-11-19 23:42:10',7,'Laura Gomez','empleado','Garantías','Solicitud de garantía (En reparación)','Garantía GAR-000003 de venta V-000020 (Mouse gamer RGB). Vigencia hasta 2027-11-19.','GAR-000003'),(12,'2026-11-22 01:25:47',8,'Miguel Torres','empleado','Garantías','Solicitud de garantía (Aprobada)','Garantía GAR-000004 de venta V-000026 (SSD Kingston 480GB). Vigencia hasta 2028-11-21.','GAR-000004'),(13,'2026-11-23 21:18:24',8,'Miguel Torres','empleado','Garantías','Solicitud de garantía (En revisión)','Garantía GAR-000005 de venta C-000031 (Audífonos gamer RGB). Vigencia hasta 2027-11-23.','GAR-000005'),(14,'2026-11-25 21:18:24',1,'Administrador principal','empleado','Garantías','Solicitud de garantía (Rechazada)','Garantía GAR-000006 de venta C-000037 (Mouse gamer RGB). Vigencia hasta 2027-11-25.','GAR-000006'),(15,'2026-11-28 01:25:47',3,'Maria Lopez','empleado','Garantías','Solicitud de garantía (Producto reemplazado)','Garantía GAR-000007 de venta V-000044 (Audífonos gamer RGB). Vigencia hasta 2027-11-27.','GAR-000007'),(16,'2026-11-30 03:50:33',8,'Miguel Torres','empleado','Garantías','Solicitud de garantía (Pendiente)','Garantía GAR-000008 de venta V-000051 (Mouse inalámbrico Logitech). Vigencia hasta 2027-11-29.','GAR-000008'),(17,'2026-11-30 16:26:37',NULL,'Sistema Seeder','administrador','Simulación','Generación de datos de prueba (15-30 Nov 2026)','Se registraron 47 ventas simuladas del 15 al 30 de noviembre de 2026, 8 devoluciones y 8 garantías.','SEED-202611'),(18,'2026-11-30 16:31:54',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Completada)','Folio DEV-000009 sobre venta C-000052: Mouse gamer RGB (x1) por $299 MXN. Inventario actualizado (+1).','DEV-000009'),(19,'2026-11-30 16:33:00',2,'Carlos Hernandez','empleado','Garantías','Actualización a estado Aprobada','Garantía GAR-000008 actualizada a \'Aprobada\'. Solución: apta para garantia.','GAR-000008'),(20,'2026-11-30 16:33:05',2,'Carlos Hernandez','empleado','Garantías','Actualización a estado Aprobada','Garantía GAR-000008 actualizada a \'Aprobada\'. Solución: apta para garantia.','GAR-000008'),(21,'2026-11-30 20:30:11',1,'Administrador principal','administrador','Devoluciones','Registro de devolución (Aprobada)','Folio DEV-000010 sobre venta C-000052: Mouse gamer RGB (x1) por $299 MXN.','DEV-000010'),(22,'2026-11-30 20:30:19',1,'Administrador principal','administrador','Devoluciones','Actualización a estado Aprobada','Devolución DEV-000010 actualizada a \'Aprobada\'.','DEV-000010'),(23,'2026-11-30 20:30:21',1,'Administrador principal','administrador','Devoluciones','Actualización a estado Aprobada','Devolución DEV-000010 actualizada a \'Aprobada\'.','DEV-000010'),(24,'2026-11-30 20:31:03',1,'Administrador principal','administrador','Devoluciones','Registro de devolución (Completada)','Folio DEV-000011 sobre venta V-000050: Mouse gamer RGB (x1) por $299 MXN. Inventario actualizado (+1).','DEV-000011'),(25,'2026-11-30 20:31:10',1,'Administrador principal','administrador','Devoluciones','Actualización a estado Completada','Devolución DEV-000011 actualizada a \'Completada\'.','DEV-000011'),(26,'2026-11-30 20:40:36',1,'Administrador principal','administrador','Devoluciones','Actualización a estado Pendiente','Devolución DEV-000008 actualizada a \'Pendiente\'.','DEV-000008'),(27,'2026-11-30 20:41:31',1,'Administrador principal','administrador','Devoluciones','Actualización a estado Completada','Devolución DEV-000008 actualizada a \'Completada\'. Se sumaron 1 unidad(es) al inventario de \"Monitor Gamer 27\" IPS 165Hz\".','DEV-000008'),(28,'2026-11-30 20:59:09',2,'Carlos Hernandez','empleado','Ventas','Registro de venta en mostrador','Operación V-000055 registrada por $3550 MXN mediante efectivo.','V-000055'),(29,'2026-11-30 21:02:18',2,'Carlos Hernandez','empleado','Ventas','Registro de venta en mostrador','Operación V-000056 registrada por $3550 MXN mediante efectivo.','V-000056'),(30,'2026-11-30 21:06:09',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Completada)','Folio DEV-000012 sobre venta V-000056: Monitor Samsung 24 pulgadas (x1) por $2500 MXN.','DEV-000012'),(31,'2026-11-30 21:09:35',2,'Carlos Hernandez','empleado','Ventas','Registro de venta en mostrador','Operación V-000057 registrada por $120096 MXN mediante tarjeta.','V-000057'),(32,'2026-11-30 21:09:58',2,'Carlos Hernandez','empleado','Devoluciones','Registro de devolución (Completada)','Folio DEV-000013 sobre venta V-000057: Monitor Samsung 24 pulgadas (x1) por $2500 MXN. Inventario actualizado (+1).','DEV-000013'),(33,'2026-11-30 21:10:51',2,'Carlos Hernandez','empleado','Garantías','Registro de garantía (Aprobada)','Folio GAR-000009 sobre venta V-000057 (Monitor Samsung 24 pulgadas). Vigencia: 2028-11-30.','GAR-000009'),(34,'2026-12-01 16:53:24',5,'Ana Martinez','usuario','Devoluciones','Registro de devolución (Pendiente)','Folio DEV-000014 sobre venta V-000054: Pasta térmica 4 g (x1) por $120 MXN.','DEV-000014'),(35,'2026-12-01 16:54:04',5,'Ana Martinez','usuario','Garantías','Registro de garantía (Pendiente)','Folio GAR-000010 sobre venta V-000054 (Teclado USB HP). Vigencia: 2027-11-30.','GAR-000010');
/*!40000 ALTER TABLE `bitacora` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuentas`
--

DROP TABLE IF EXISTS `cuentas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cuentas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(100) NOT NULL,
  `alias` varchar(50) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `correo` varchar(120) NOT NULL,
  `sexo` enum('Masculino','Femenino','Otro') NOT NULL,
  `rol` enum('administrador','empleado','usuario') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `alias` (`alias`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuentas`
--

LOCK TABLES `cuentas` WRITE;
/*!40000 ALTER TABLE `cuentas` DISABLE KEYS */;
INSERT INTO `cuentas` VALUES (1,'Administrador principal','andross','$2y$12$0D9h5X8D2rh3OkhnnzO5T.wdsit9uXwconJr8SdR3AX2UUWmuVaB2','0000000000','admin@pcstore.local','Masculino','administrador',1,'2026-10-06 19:51:19'),(2,'Carlos Hernandez','carlos','$2y$12$ubze3rmWhowykPf0VYDAFu4x4NqlguT.IjvKIni0JYTvAaXieWkMu','4811234567','carlos@example.com','Masculino','empleado',1,'2026-11-05 15:47:01'),(3,'Maria Lopez','maria','$2y$12$ubze3rmWhowykPf0VYDAFu4x4NqlguT.IjvKIni0JYTvAaXieWkMu','4812345678','maria@example.com','Femenino','empleado',1,'2026-11-05 15:47:01'),(4,'Luis Ramirez','luis','$2y$12$ubze3rmWhowykPf0VYDAFu4x4NqlguT.IjvKIni0JYTvAaXieWkMu','4813456789','luis@example.com','Masculino','usuario',1,'2026-11-05 15:47:01'),(5,'Ana Martinez','ana','$2y$12$ubze3rmWhowykPf0VYDAFu4x4NqlguT.IjvKIni0JYTvAaXieWkMu','4814567890','ana@example.com','Femenino','usuario',1,'2026-11-05 15:47:01'),(6,'Pedro Garcia','pedro','$2y$12$ubze3rmWhowykPf0VYDAFu4x4NqlguT.IjvKIni0JYTvAaXieWkMu','4815678901','pedro@example.com','Masculino','usuario',1,'2026-11-05 15:47:01'),(7,'Laura Gomez','laura.emp','$2y$12$1fO3tu6BiQw9gaRBl9cE2uIPvTkR8yG6yWUcb09JKAn2AM2dHM6yO','5551002001','laura.empleado@nexuspc.com','Femenino','empleado',1,'2026-11-30 16:26:37'),(8,'Miguel Torres','miguel.emp','$2y$12$1fO3tu6BiQw9gaRBl9cE2uIPvTkR8yG6yWUcb09JKAn2AM2dHM6yO','5551002002','miguel.empleado@nexuspc.com','Masculino','empleado',1,'2026-11-30 16:26:37'),(9,'Roberto Sanchez','roberto.cli','$2y$12$1fO3tu6BiQw9gaRBl9cE2uIPvTkR8yG6yWUcb09JKAn2AM2dHM6yO','5552003001','roberto.cliente@nexuspc.com','Masculino','usuario',1,'2026-11-30 16:26:37'),(10,'Sofia Ramirez','sofia.cli','$2y$12$1fO3tu6BiQw9gaRBl9cE2uIPvTkR8yG6yWUcb09JKAn2AM2dHM6yO','5552003002','sofia.cliente@nexuspc.com','Femenino','usuario',1,'2026-11-30 16:26:37'),(11,'Daniel Morales','daniel.cli','$2y$12$1fO3tu6BiQw9gaRBl9cE2uIPvTkR8yG6yWUcb09JKAn2AM2dHM6yO','5552003003','daniel.cliente@nexuspc.com','Masculino','usuario',1,'2026-11-30 16:26:37');
/*!40000 ALTER TABLE `cuentas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detalle_ventas`
--

DROP TABLE IF EXISTS `detalle_ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_ventas` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `cod_barras` varchar(60) DEFAULT NULL COMMENT 'C├│digo de barras registrado al momento de la operaci├│n',
  `nombre_producto` varchar(150) NOT NULL COMMENT 'Nombre del producto registrado al momento de la operaci├│n',
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL COMMENT 'Precio de venta unitario al momento de la operaci├│n',
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_detalle_venta` (`id_venta`),
  KEY `idx_detalle_producto` (`id_producto`),
  CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_ventas`
--

LOCK TABLES `detalle_ventas` WRITE;
/*!40000 ALTER TABLE `detalle_ventas` DISABLE KEYS */;
INSERT INTO `detalle_ventas` VALUES (1,1,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(2,1,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(3,1,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(4,2,11,'750100000011','Cable HDMI 2 metros',2,120.00,240.00),(5,2,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(6,2,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(7,3,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(8,3,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(9,3,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(10,4,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(11,4,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(12,5,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(13,5,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(14,5,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(15,6,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(16,6,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(17,6,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(18,7,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(19,8,2,'750100000002','Teclado mecánico',2,799.00,1598.00),(20,8,4,'750100000004','Mouse inalámbrico Logitech',1,250.00,250.00),(21,9,3,'750100000003','Pasta térmica 4 g',1,120.00,120.00),(22,9,5,'750100000005','Teclado USB HP',2,300.00,600.00),(23,9,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(24,10,4,'750100000004','Mouse inalámbrico Logitech',2,250.00,500.00),(25,11,5,'750100000005','Teclado USB HP',1,300.00,300.00),(26,11,7,'750100000007','SSD Kingston 480GB',2,700.00,1400.00),(27,12,6,'750100000006','Memoria RAM 8GB DDR4',2,550.00,1100.00),(28,12,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(29,12,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(30,13,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(31,14,8,'750100000008','Monitor Samsung 24 pulgadas',2,2500.00,5000.00),(32,14,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(33,15,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(34,15,11,'750100000011','Cable HDMI 2 metros',2,120.00,240.00),(35,15,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(36,16,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(37,17,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(38,17,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',2,1050.00,2100.00),(39,18,12,'750100000101','Monitor Gamer 27\" IPS 165Hz',2,4490.00,8980.00),(40,18,14,'750100000103','Fuente de Poder 650W 80+ Bronze',1,1450.00,1450.00),(41,18,1,'750100000001','Mouse gamer RGB',2,299.00,598.00),(42,19,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(43,20,14,'750100000103','Fuente de Poder 650W 80+ Bronze',2,1450.00,2900.00),(44,20,1,'750100000001','Mouse gamer RGB',1,299.00,299.00),(45,21,15,'750100000104','Audífonos Gamer Surround 7.1',1,1190.00,1190.00),(46,21,2,'750100000002','Teclado mecánico',2,799.00,1598.00),(47,21,4,'750100000004','Mouse inalámbrico Logitech',1,250.00,250.00),(48,22,1,'750100000001','Mouse gamer RGB',2,299.00,598.00),(49,23,2,'750100000002','Teclado mecánico',1,799.00,799.00),(50,23,4,'750100000004','Mouse inalámbrico Logitech',2,250.00,500.00),(51,24,3,'750100000003','Pasta térmica 4 g',2,120.00,240.00),(52,24,5,'750100000005','Teclado USB HP',1,300.00,300.00),(53,24,7,'750100000007','SSD Kingston 480GB',2,700.00,1400.00),(54,25,4,'750100000004','Mouse inalámbrico Logitech',1,250.00,250.00),(55,26,5,'750100000005','Teclado USB HP',2,300.00,600.00),(56,26,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(57,27,6,'750100000006','Memoria RAM 8GB DDR4',1,550.00,550.00),(58,27,8,'750100000008','Monitor Samsung 24 pulgadas',2,2500.00,5000.00),(59,27,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(60,28,7,'750100000007','SSD Kingston 480GB',2,700.00,1400.00),(61,29,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(62,29,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(63,30,9,'750100000009','Memoria USB 64GB',2,160.00,320.00),(64,30,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(65,30,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',2,1050.00,2100.00),(66,31,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(67,32,11,'750100000011','Cable HDMI 2 metros',2,120.00,240.00),(68,32,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(69,33,12,'750100000101','Monitor Gamer 27\" IPS 165Hz',1,4490.00,4490.00),(70,33,14,'750100000103','Fuente de Poder 650W 80+ Bronze',2,1450.00,2900.00),(71,33,1,'750100000001','Mouse gamer RGB',1,299.00,299.00),(72,34,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',2,1050.00,2100.00),(73,35,14,'750100000103','Fuente de Poder 650W 80+ Bronze',1,1450.00,1450.00),(74,35,1,'750100000001','Mouse gamer RGB',2,299.00,598.00),(75,36,15,'750100000104','Audífonos Gamer Surround 7.1',2,1190.00,2380.00),(76,36,2,'750100000002','Teclado mecánico',1,799.00,799.00),(77,36,4,'750100000004','Mouse inalámbrico Logitech',2,250.00,500.00),(78,37,1,'750100000001','Mouse gamer RGB',1,299.00,299.00),(79,38,2,'750100000002','Teclado mecánico',2,799.00,1598.00),(80,38,4,'750100000004','Mouse inalámbrico Logitech',1,250.00,250.00),(81,39,3,'750100000003','Pasta térmica 4 g',1,120.00,120.00),(82,39,5,'750100000005','Teclado USB HP',2,300.00,600.00),(83,39,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(84,40,4,'750100000004','Mouse inalámbrico Logitech',2,250.00,500.00),(85,41,5,'750100000005','Teclado USB HP',1,300.00,300.00),(86,41,7,'750100000007','SSD Kingston 480GB',2,700.00,1400.00),(87,42,6,'750100000006','Memoria RAM 8GB DDR4',2,550.00,1100.00),(88,42,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(89,42,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(90,43,7,'750100000007','SSD Kingston 480GB',1,700.00,700.00),(91,44,8,'750100000008','Monitor Samsung 24 pulgadas',2,2500.00,5000.00),(92,44,10,'750100000010','Audífonos gamer RGB',1,550.00,550.00),(93,45,9,'750100000009','Memoria USB 64GB',1,160.00,160.00),(94,45,11,'750100000011','Cable HDMI 2 metros',2,120.00,240.00),(95,45,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(96,46,10,'750100000010','Audífonos gamer RGB',2,550.00,1100.00),(97,47,11,'750100000011','Cable HDMI 2 metros',1,120.00,120.00),(98,47,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',2,1050.00,2100.00),(99,48,12,'750100000101','Monitor Gamer 27\" IPS 165Hz',2,4490.00,8980.00),(100,48,14,'750100000103','Fuente de Poder 650W 80+ Bronze',1,1450.00,1450.00),(101,48,1,'750100000001','Mouse gamer RGB',2,299.00,598.00),(102,49,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(103,50,14,'750100000103','Fuente de Poder 650W 80+ Bronze',2,1450.00,2900.00),(104,50,1,'750100000001','Mouse gamer RGB',1,299.00,299.00),(105,51,15,'750100000104','Audífonos Gamer Surround 7.1',1,1190.00,1190.00),(106,51,2,'750100000002','Teclado mecánico',2,799.00,1598.00),(107,51,4,'750100000004','Mouse inalámbrico Logitech',1,250.00,250.00),(108,52,1,'750100000001','Mouse gamer RGB',2,299.00,598.00),(109,53,2,'750100000002','Teclado mecánico',1,799.00,799.00),(110,53,4,'750100000004','Mouse inalámbrico Logitech',2,250.00,500.00),(111,54,3,'750100000003','Pasta térmica 4 g',2,120.00,240.00),(112,54,5,'750100000005','Teclado USB HP',1,300.00,300.00),(113,54,7,'750100000007','SSD Kingston 480GB',2,700.00,1400.00),(114,55,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(115,55,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(116,56,8,'750100000008','Monitor Samsung 24 pulgadas',1,2500.00,2500.00),(117,56,13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',1,1050.00,1050.00),(118,57,8,'750100000008','Monitor Samsung 24 pulgadas',48,2500.00,120000.00);
/*!40000 ALTER TABLE `detalle_ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `devoluciones`
--

DROP TABLE IF EXISTS `devoluciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `devoluciones` (
  `id_devolucion` int(11) NOT NULL AUTO_INCREMENT,
  `folio_devolucion` varchar(30) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_detalle` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `nombre_producto` varchar(150) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `nombre_cliente` varchar(120) NOT NULL,
  `id_empleado` int(11) DEFAULT NULL,
  `nombre_empleado` varchar(120) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `fecha_devolucion` datetime NOT NULL DEFAULT current_timestamp(),
  `motivo` varchar(255) NOT NULL,
  `importe` decimal(10,2) NOT NULL,
  `estado` enum('Pendiente','Aprobada','Rechazada','Completada') NOT NULL DEFAULT 'Pendiente',
  `reintegrar_inventario` tinyint(1) NOT NULL DEFAULT 1,
  `inventario_actualizado` tinyint(1) NOT NULL DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `es_simulacion` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_devolucion`),
  UNIQUE KEY `uk_devoluciones_folio` (`folio_devolucion`),
  KEY `idx_devoluciones_venta` (`id_venta`),
  KEY `idx_devoluciones_detalle` (`id_detalle`),
  KEY `idx_devoluciones_producto` (`id_producto`),
  KEY `idx_devoluciones_fecha` (`fecha_devolucion`),
  KEY `idx_devoluciones_estado` (`estado`),
  CONSTRAINT `fk_devoluciones_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `detalle_ventas` (`id_detalle`) ON UPDATE CASCADE,
  CONSTRAINT `fk_devoluciones_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_devoluciones_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `devoluciones`
--

LOCK TABLES `devoluciones` WRITE;
/*!40000 ALTER TABLE `devoluciones` DISABLE KEYS */;
INSERT INTO `devoluciones` VALUES (1,'DEV-000001',9,21,3,'Pasta térmica 4 g',9,'Roberto Sanchez',3,'Maria Lopez',1,'2026-11-15 21:50:33','Cliente solicitó cambio por modelo de mayor capacidad',120.00,'Completada',1,1,'Empaque cerrado en perfecto estado; reintegrado a inventario.',1),(2,'DEV-000002',13,30,7,'SSD Kingston 480GB',4,'Luis Ramirez',2,'Carlos Hernandez',1,'2026-11-17 15:18:24','Incompatibilidad de conector con tarjeta madre del cliente',700.00,'Completada',1,1,'Se verificó producto funcional y se reincorporó al stock.',1),(3,'DEV-000003',17,37,11,'Cable HDMI 2 metros',11,'Daniel Morales',1,'Administrador principal',1,'2026-11-19 01:05:51','Defecto cosmético en carcasa reportado al abrir caja',120.00,'Completada',0,0,'Devolución reembolsada; artículo separado para proveedor (no reintegrado a venta).',1),(4,'DEV-000004',22,48,1,'Mouse gamer RGB',9,'Roberto Sanchez',1,'Administrador principal',1,'2026-11-20 21:50:33','Error al elegir distribución de teclado',299.00,'Aprobada',1,0,'Aprobada por supervisión, pendiente de recepción física en mostrador.',1),(5,'DEV-000005',28,60,7,'SSD Kingston 480GB',4,'Luis Ramirez',2,'Carlos Hernandez',1,'2026-11-21 15:18:24','Producto no cumplía con la frecuencia requerida',700.00,'Completada',1,1,'Devolución completada y existencias actualizadas.',1),(6,'DEV-000006',34,72,13,'Memoria RAM DDR4 16GB 3200MHz',9,'Roberto Sanchez',3,'Maria Lopez',1,'2026-11-24 21:50:33','Solicitud de devolución por compra duplicada',1050.00,'Aprobada',1,0,'Autorizada para reembolso.',1),(7,'DEV-000007',41,85,5,'Teclado USB HP',10,'Sofia Ramirez',8,'Miguel Torres',1,'2026-11-26 23:14:09','Cliente desea devolver accesorio abierto sin empaque original',300.00,'Rechazada',0,0,'No procede por daño físico causado por mal uso externo.',1),(8,'DEV-000008',48,99,12,'Monitor Gamer 27\" IPS 165Hz',5,'Ana Martinez',1,'Administrador principal',1,'2026-11-28 17:42:10','Revisión de devolución parcial de pedido reciente',4490.00,'Completada',1,1,'Actualizado desde panel de devoluciones.',1),(9,'DEV-000009',52,108,1,'Mouse gamer RGB',9,'Roberto Sanchez',2,'Carlos Hernandez',1,'2026-11-30 10:31:54','defectuso',299.00,'Completada',1,1,'defectuso',0),(10,'DEV-000010',52,108,1,'Mouse gamer RGB',9,'Roberto Sanchez',1,'Administrador principal',1,'2026-11-30 14:30:11','defectuso',299.00,'Aprobada',1,0,'Actualizado desde panel de devoluciones.',0),(11,'DEV-000011',50,104,1,'Mouse gamer RGB',5,'Ana Martinez',1,'Administrador principal',1,'2026-11-30 14:31:03','defectuso',299.00,'Completada',1,1,'Actualizado desde panel de devoluciones.',0),(12,'DEV-000012',56,116,8,'Monitor Samsung 24 pulgadas',NULL,'Carlos Hernandez',2,'Carlos Hernandez',1,'2026-11-30 15:06:09','Roto',2500.00,'Completada',0,0,'El monitor esta roto',0),(13,'DEV-000013',57,118,8,'Monitor Samsung 24 pulgadas',NULL,'Carlos Hernandez',2,'Carlos Hernandez',1,'2026-11-30 15:09:58','defectuso',2500.00,'Completada',1,1,'',0),(14,'DEV-000014',54,111,3,'Pasta térmica 4 g',5,'Ana Martinez',3,'Maria Lopez',1,'2026-12-01 10:53:24','defectuso',120.00,'Pendiente',1,0,'',0);
/*!40000 ALTER TABLE `devoluciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `garantias`
--

DROP TABLE IF EXISTS `garantias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `garantias` (
  `id_garantia` int(11) NOT NULL AUTO_INCREMENT,
  `folio_garantia` varchar(30) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_detalle` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `nombre_producto` varchar(150) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `nombre_cliente` varchar(120) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `fecha_compra` datetime NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `fecha_solicitud` datetime NOT NULL DEFAULT current_timestamp(),
  `descripcion_falla` text NOT NULL,
  `id_empleado` int(11) DEFAULT NULL,
  `nombre_empleado` varchar(120) NOT NULL,
  `estado` enum('Pendiente','En revisión','En reparación','Aprobada','Rechazada','Producto reemplazado','Finalizada') NOT NULL DEFAULT 'Pendiente',
  `solucion_aplicada` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `inventario_descontado` tinyint(1) NOT NULL DEFAULT 0,
  `es_simulacion` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_garantia`),
  UNIQUE KEY `uk_garantias_folio` (`folio_garantia`),
  KEY `idx_garantias_venta` (`id_venta`),
  KEY `idx_garantias_detalle` (`id_detalle`),
  KEY `idx_garantias_producto` (`id_producto`),
  KEY `idx_garantias_fecha` (`fecha_solicitud`),
  KEY `idx_garantias_estado` (`estado`),
  CONSTRAINT `fk_garantias_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `detalle_ventas` (`id_detalle`) ON UPDATE CASCADE,
  CONSTRAINT `fk_garantias_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_garantias_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `garantias`
--

LOCK TABLES `garantias` WRITE;
/*!40000 ALTER TABLE `garantias` DISABLE KEYS */;
INSERT INTO `garantias` VALUES (1,'GAR-000001',10,24,4,'Mouse inalámbrico Logitech',11,'Daniel Morales',1,'2026-11-15 19:05:51','2027-11-15','2026-11-16 07:05:51','Parpadeo intermitente en retroiluminación LED después de 2 horas de uso',7,'Laura Gomez','Finalizada','Sustitución de controlador interno y pruebas de estrés superadas.','Entregado al cliente funcionando al 100%.',0,1),(2,'GAR-000002',15,35,13,'Memoria RAM DDR4 16GB 3200MHz',10,'Sofia Ramirez',1,'2026-11-17 17:14:09','2029-11-17','2026-11-18 05:14:09','El dispositivo deja de ser reconocido en puertos USB 3.0 de forma aleatoria',7,'Laura Gomez','Producto reemplazado','Reemplazo directo por unidad nueva de inventario por falla de fábrica.','Se descontó 1 unidad del inventario por reemplazo de garantía.',1,1),(3,'GAR-000003',20,44,1,'Mouse gamer RGB',5,'Ana Martinez',1,'2026-11-19 11:42:10','2027-11-19','2026-11-19 23:42:10','Ruido eléctrico en bobina bajo carga gráfica intensa',7,'Laura Gomez','En reparación','En laboratorio técnico para cambio de módulo regulador.','Tiempo estimado de entrega: 3 días hábiles.',0,1),(4,'GAR-000004',26,56,7,'SSD Kingston 480GB',6,'Pedro Garcia',1,'2026-11-21 13:25:47','2028-11-21','2026-11-22 01:25:47','Botón clic izquierdo presenta doble pulsación involuntaria',8,'Miguel Torres','Aprobada','Garantía aprobada para cambio de microinterruptor óptico.','Pieza disponible en taller.',0,1),(5,'GAR-000005',31,66,10,'Audífonos gamer RGB',4,'Luis Ramirez',1,'2026-11-23 09:18:24','2027-11-23','2026-11-23 21:18:24','Velocidad de lectura inferior a la especificada por el fabricante',8,'Miguel Torres','En revisión','Ejecutando diagnóstico CrystalDisk y actualización de firmware.','Producto recibido con caja y factura original.',0,1),(6,'GAR-000006',37,78,1,'Mouse gamer RGB',4,'Luis Ramirez',1,'2026-11-25 09:18:24','2027-11-25','2026-11-25 21:18:24','Conector doblado y fisura externa por caída accidental',1,'Administrador principal','Rechazada','No aplica garantía por daño físico atribuible a golpe externo.','Se adjuntó reporte fotográfico de inspección técnica.',0,1),(7,'GAR-000007',44,92,10,'Audífonos gamer RGB',6,'Pedro Garcia',1,'2026-11-27 13:25:47','2027-11-27','2026-11-28 01:25:47','Apagado repentino al activar perfil XMP de alta frecuencia',3,'Maria Lopez','Producto reemplazado','Cambio por módulo nuevo verificado en banco de pruebas.','Inventario actualizado automáticamente por reemplazo.',1,1),(8,'GAR-000008',51,107,4,'Mouse inalámbrico Logitech',9,'Roberto Sanchez',1,'2026-11-29 15:50:33','2027-11-29','2026-11-30 03:50:33','Falla en sensor óptico sobre superficies oscuras',2,'Carlos Hernandez','Aprobada','apta para garantia','Seguimiento técnico actualizado.',0,1),(9,'GAR-000009',57,118,8,'Monitor Samsung 24 pulgadas',NULL,'Carlos Hernandez',1,'2026-11-30 15:09:35','2028-11-30','2026-11-30 15:10:51','falla',2,'Carlos Hernandez','Aprobada','remplazo','',0,0),(10,'GAR-000010',54,112,5,'Teclado USB HP',5,'Ana Martinez',1,'2026-11-30 11:42:10','2027-11-30','2026-12-01 10:54:04','falla en varias teclas',3,'Maria Lopez','Pendiente','En espera de diagnóstico técnico.','',0,0);
/*!40000 ALTER TABLE `garantias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL AUTO_INCREMENT,
  `cod_barras` varchar(60) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 0,
  `proveedor` varchar(150) DEFAULT NULL,
  `categoria` varchar(80) NOT NULL DEFAULT 'Componentes',
  `especificaciones` text DEFAULT NULL,
  `fecha_caducidad` date DEFAULT NULL,
  `costo_compra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `costo_venta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `meses_garantia` int(11) NOT NULL DEFAULT 12,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `cod_barras` (`cod_barras`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'750100000001','Mouse gamer RGB',61,'Tech Supply','Periféricos','6 botones, 7200 DPI, USB',NULL,180.00,299.00,12,'2026-10-06 19:51:19'),(2,'750100000002','Teclado mecánico',54,'Tech Supply','Periféricos','Switch azul, iluminación RGB, español',NULL,520.00,799.00,12,'2026-10-06 19:51:19'),(3,'750100000003','Pasta térmica 4 g',75,'Cooling MX','Componentes','Conductividad térmica para CPU/GPU','2029-12-31',65.00,120.00,12,'2026-10-06 19:51:19'),(4,'750100000004','Mouse inalámbrico Logitech',55,'Logitech','Periféricos','Conexión USB inalámbrica',NULL,150.00,250.00,12,'2026-11-05 15:47:01'),(5,'750100000005','Teclado USB HP',57,'HP','Periféricos','Teclado español USB',NULL,180.00,300.00,12,'2026-11-05 15:47:01'),(6,'750100000006','Memoria RAM 8GB DDR4',60,'Kingston','Almacenamiento y Memoria','DDR4 3200 MHz',NULL,350.00,550.00,36,'2026-11-05 15:47:01'),(7,'750100000007','SSD Kingston 480GB',49,'Kingston','Almacenamiento y Memoria','Disco de estado sólido SATA',NULL,450.00,700.00,24,'2026-11-05 15:47:01'),(8,'750100000008','Monitor Samsung 24 pulgadas',1,'Samsung','Monitores','Pantalla LED Full HD',NULL,1800.00,2500.00,24,'2026-11-05 15:47:01'),(9,'750100000009','Memoria USB 64GB',66,'SanDisk','Almacenamiento y Memoria','USB 3.0 de 64GB',NULL,90.00,160.00,36,'2026-11-05 15:47:01'),(10,'750100000010','Audífonos gamer RGB',43,'Redragon','Periféricos','Micrófono integrado y conexión USB',NULL,350.00,550.00,12,'2026-11-05 15:47:01'),(11,'750100000011','Cable HDMI 2 metros',65,'Generico','Componentes','Cable HDMI para audio y video',NULL,60.00,120.00,12,'2026-11-05 15:47:01'),(12,'750100000101','Monitor Gamer 27\" IPS 165Hz',96,'ASUS','Monitores','Panel IPS Full HD 165Hz 1ms Adaptive-Sync',NULL,3200.00,4490.00,24,'2026-11-30 16:26:37'),(13,'750100000102','Memoria RAM DDR4 16GB 3200MHz',99,'Kingston Fury','Almacenamiento y Memoria','16GB DDR4 CL16 con disipador térmico',NULL,680.00,1050.00,36,'2026-11-30 16:26:37'),(14,'750100000103','Fuente de Poder 650W 80+ Bronze',86,'Corsair','Energía y Gabinetes','Certificación 80 Plus Bronze cables mallados',NULL,950.00,1450.00,36,'2026-11-30 16:26:37'),(15,'750100000104','Audífonos Gamer Surround 7.1',101,'HyperX','Periféricos','Sonido virtual 7.1 micrófono con cancelación de ruido',NULL,720.00,1190.00,12,'2026-11-30 16:26:37');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(30) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL COMMENT 'Cliente que realiza la compra (rol usuario)',
  `id_empleado` int(11) DEFAULT NULL COMMENT 'Empleado que registra la venta en mostrador (rol empleado)',
  `nombre_operador` varchar(100) NOT NULL COMMENT 'Nombre del empleado o cliente al momento de la operaci├│n',
  `tipo_operacion` enum('venta','compra') NOT NULL COMMENT 'venta = mostrador empleado, compra = tienda cliente',
  `fecha_operacion` datetime NOT NULL DEFAULT current_timestamp(),
  `total` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta') NOT NULL,
  `estado_pago` varchar(40) NOT NULL DEFAULT 'Pagado',
  `monto_recibido` decimal(10,2) DEFAULT NULL COMMENT 'Importe recibido (en efectivo o cargo exacto en tarjeta)',
  `cambio` decimal(10,2) DEFAULT NULL COMMENT 'Cambio entregado al cliente en pagos en efectivo',
  `marca_tarjeta` varchar(30) DEFAULT NULL COMMENT 'Marca detectada (Visa, Mastercard, American Express) en pago simulado',
  `ultimos_cuatro` char(4) DEFAULT NULL COMMENT '├Ültimos 4 d├¡gitos de la tarjeta (dato no sensible)',
  `referencia_simulada` varchar(40) DEFAULT NULL COMMENT 'C├│digo de autorizaci├│n simulada para pagos con tarjeta',
  `token_operacion` varchar(64) DEFAULT NULL COMMENT 'Token de idempotencia para evitar registros duplicados por doble clic',
  `es_simulacion` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_venta`),
  UNIQUE KEY `uk_ventas_folio` (`folio`),
  UNIQUE KEY `uk_ventas_token` (`token_operacion`),
  KEY `idx_ventas_usuario` (`id_usuario`),
  KEY `idx_ventas_empleado` (`id_empleado`),
  KEY `idx_ventas_tipo_fecha` (`tipo_operacion`,`fecha_operacion`),
  CONSTRAINT `fk_ventas_empleado` FOREIGN KEY (`id_empleado`) REFERENCES `cuentas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ventas_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `cuentas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES (1,'C-000001',5,NULL,'Ana Martinez','compra','2026-11-05 10:52:16',830.00,'tarjeta','Aprobado (Simulado)',830.00,0.00,'Visa','0366','SIM-E3BE4EB9','OP-1793897465580-uoa0zl3le',0),(2,'V-000002',NULL,2,'Carlos Hernandez','venta','2026-11-05 10:54:08',1100.00,'tarjeta','Aprobado (Simulado)',1100.00,0.00,'Visa','0366','SIM-B7DD4BDF','OP-1793897567395-6ps5n6y3j',0),(3,'V-000003',NULL,2,'Carlos Hernandez','venta','2026-11-05 12:58:02',1380.00,'tarjeta','Aprobado (Simulado)',1380.00,0.00,'Banco Azteca','7424','SIM-3E1EBB46','OP-1793905037764-67zebm9u7',0),(4,'V-000004',NULL,2,'Carlos Hernandez','venta','2026-11-05 13:34:35',670.00,'efectivo','Pagado',1000.00,330.00,NULL,NULL,NULL,'OP-1793907222761-6nwwn99gv',0),(5,'V-000005',NULL,2,'Carlos Hernandez','venta','2026-11-06 08:48:52',830.66,'tarjeta','Aprobado (Simulado)',830.66,0.00,'Banorte','5896','SIM-AFF478E2','OP-1793976475977-erb9isxyk',0),(6,'C-000006',5,NULL,'Ana Martinez','compra','2026-11-06 12:31:57',3212.57,'tarjeta','Aprobado (Simulado)',3212.57,0.00,'Banorte','7378','SIM-32A6D5F1','OP-1793989821924-umr3z0p1c',0),(7,'V-000007',NULL,2,'Carlos Hernandez','venta','2026-11-06 12:49:49',550.55,'tarjeta','Aprobado (Simulado)',550.55,0.00,'Santander','3456','SIM-9EC1D969','OP-1793990952112-qc3lfbz8y',0),(8,'V-000008',5,2,'Carlos Hernandez','venta','2026-11-15 11:42:10',1848.00,'efectivo','Pagado',2000.00,152.00,NULL,NULL,'SIM-EFE-0001','SEED-202611-20261115-1',1),(9,'V-000009',9,3,'Maria Lopez','venta','2026-11-15 15:50:33',1421.14,'tarjeta','Aprobado (Simulado)',1421.14,0.00,'Banamex','4412','SIM-TAR-0002','SEED-202611-20261115-2',1),(10,'C-000010',11,7,'Daniel Morales','compra','2026-11-15 19:05:51',500.50,'tarjeta','Aprobado (Simulado)',500.50,0.00,'Banco Azteca','7424','SIM-TAR-0003','SEED-202611-20261115-3',1),(11,'V-000011',10,8,'Miguel Torres','venta','2026-11-16 17:14:09',1701.70,'tarjeta','Aprobado (Simulado)',1701.70,0.00,'Santander','9108','SIM-TAR-0004','SEED-202611-20261116-1',1),(12,'V-000012',4,1,'Administrador principal','venta','2026-11-16 09:18:24',4700.00,'efectivo','Pagado',5000.00,300.00,NULL,NULL,'SIM-EFE-0005','SEED-202611-20261116-2',1),(13,'C-000013',4,2,'Luis Ramirez','compra','2026-11-17 09:18:24',701.05,'tarjeta','Aprobado (Simulado)',701.05,0.00,'Otro','3309','SIM-TAR-0006','SEED-202611-20261117-1',1),(14,'V-000014',6,3,'Maria Lopez','venta','2026-11-17 13:25:47',5550.00,'efectivo','Pagado',6000.00,450.00,NULL,NULL,'SIM-EFE-0007','SEED-202611-20261117-2',1),(15,'V-000015',10,7,'Laura Gomez','venta','2026-11-17 17:14:09',1451.16,'tarjeta','Aprobado (Simulado)',1451.16,0.00,'BBVA','5675','SIM-TAR-0008','SEED-202611-20261117-3',1),(16,'C-000016',9,8,'Roberto Sanchez','compra','2026-11-18 15:50:33',1100.88,'tarjeta','Aprobado (Simulado)',1100.88,0.00,'Banamex','4412','SIM-TAR-0009','SEED-202611-20261118-1',1),(17,'V-000017',11,1,'Administrador principal','venta','2026-11-18 19:05:51',2222.22,'tarjeta','Aprobado (Simulado)',2222.22,0.00,'Banco Azteca','7424','SIM-TAR-0010','SEED-202611-20261118-2',1),(18,'V-000018',5,2,'Carlos Hernandez','venta','2026-11-18 11:42:10',11028.00,'efectivo','Pagado',11500.00,472.00,NULL,NULL,'SIM-EFE-0011','SEED-202611-20261118-3',1),(19,'C-000019',9,3,'Roberto Sanchez','compra','2026-11-18 15:50:33',1051.05,'tarjeta','Aprobado (Simulado)',1051.05,0.00,'American Express','0005','SIM-TAR-0012','SEED-202611-20261118-4',1),(20,'V-000020',5,7,'Laura Gomez','venta','2026-11-19 11:42:10',3199.00,'efectivo','Pagado',3500.00,301.00,NULL,NULL,'SIM-EFE-0013','SEED-202611-20261119-1',1),(21,'V-000021',9,8,'Miguel Torres','venta','2026-11-19 15:50:33',3040.43,'tarjeta','Aprobado (Simulado)',3040.43,0.00,'Banorte','8811','SIM-TAR-0014','SEED-202611-20261119-2',1),(22,'C-000022',9,1,'Roberto Sanchez','compra','2026-11-20 15:50:33',598.48,'tarjeta','Aprobado (Simulado)',598.48,0.00,'BBVA','5675','SIM-TAR-0015','SEED-202611-20261120-1',1),(23,'V-000023',11,2,'Carlos Hernandez','venta','2026-11-20 19:05:51',1300.04,'tarjeta','Aprobado (Simulado)',1300.04,0.00,'Banamex','4412','SIM-TAR-0016','SEED-202611-20261120-2',1),(24,'V-000024',5,3,'Maria Lopez','venta','2026-11-20 11:42:10',1940.00,'efectivo','Pagado',2000.00,60.00,NULL,NULL,'SIM-EFE-0017','SEED-202611-20261120-3',1),(25,'C-000025',4,7,'Luis Ramirez','compra','2026-11-21 09:18:24',250.25,'tarjeta','Aprobado (Simulado)',250.25,0.00,'Santander','9108','SIM-TAR-0018','SEED-202611-20261121-1',1),(26,'V-000026',6,8,'Miguel Torres','venta','2026-11-21 13:25:47',1300.00,'efectivo','Pagado',1500.00,200.00,NULL,NULL,'SIM-EFE-0019','SEED-202611-20261121-2',1),(27,'V-000027',10,1,'Administrador principal','venta','2026-11-21 17:14:09',6109.15,'tarjeta','Aprobado (Simulado)',6109.15,0.00,'Otro','3309','SIM-TAR-0020','SEED-202611-20261121-3',1),(28,'C-000028',4,2,'Luis Ramirez','compra','2026-11-21 09:18:24',1401.12,'tarjeta','Aprobado (Simulado)',1401.12,0.00,'Banorte','8811','SIM-TAR-0021','SEED-202611-20261121-4',1),(29,'V-000029',10,3,'Maria Lopez','venta','2026-11-22 17:14:09',3602.88,'tarjeta','Aprobado (Simulado)',3602.88,0.00,'BBVA','5675','SIM-TAR-0022','SEED-202611-20261122-1',1),(30,'V-000030',4,7,'Laura Gomez','venta','2026-11-22 09:18:24',2540.00,'efectivo','Pagado',3000.00,460.00,NULL,NULL,'SIM-EFE-0023','SEED-202611-20261122-2',1),(31,'C-000031',4,8,'Luis Ramirez','compra','2026-11-23 09:18:24',550.55,'tarjeta','Aprobado (Simulado)',550.55,0.00,'Banco Azteca','7424','SIM-TAR-0024','SEED-202611-20261123-1',1),(32,'V-000032',6,1,'Administrador principal','venta','2026-11-23 13:25:47',1290.00,'efectivo','Pagado',1500.00,210.00,NULL,NULL,'SIM-EFE-0025','SEED-202611-20261123-2',1),(33,'V-000033',10,2,'Carlos Hernandez','venta','2026-11-23 17:14:09',7696.69,'tarjeta','Aprobado (Simulado)',7696.69,0.00,'American Express','0005','SIM-TAR-0026','SEED-202611-20261123-3',1),(34,'C-000034',9,3,'Roberto Sanchez','compra','2026-11-24 15:50:33',2103.15,'tarjeta','Aprobado (Simulado)',2103.15,0.00,'Otro','3309','SIM-TAR-0027','SEED-202611-20261124-1',1),(35,'V-000035',11,7,'Laura Gomez','venta','2026-11-24 19:05:51',2049.64,'tarjeta','Aprobado (Simulado)',2049.64,0.00,'Banorte','8811','SIM-TAR-0028','SEED-202611-20261124-2',1),(36,'V-000036',5,8,'Miguel Torres','venta','2026-11-24 11:42:10',3679.00,'efectivo','Pagado',4000.00,321.00,NULL,NULL,'SIM-EFE-0029','SEED-202611-20261124-3',1),(37,'C-000037',4,1,'Luis Ramirez','compra','2026-11-25 09:18:24',299.24,'tarjeta','Aprobado (Simulado)',299.24,0.00,'Banamex','4412','SIM-TAR-0030','SEED-202611-20261125-1',1),(38,'V-000038',6,2,'Carlos Hernandez','venta','2026-11-25 13:25:47',1848.00,'efectivo','Pagado',2000.00,152.00,NULL,NULL,'SIM-EFE-0031','SEED-202611-20261125-2',1),(39,'V-000039',10,3,'Maria Lopez','venta','2026-11-25 17:14:09',1421.42,'tarjeta','Aprobado (Simulado)',1421.42,0.00,'Santander','9108','SIM-TAR-0032','SEED-202611-20261125-3',1),(40,'C-000040',4,7,'Luis Ramirez','compra','2026-11-25 09:18:24',500.50,'tarjeta','Aprobado (Simulado)',500.50,0.00,'American Express','0005','SIM-TAR-0033','SEED-202611-20261125-4',1),(41,'V-000041',10,8,'Miguel Torres','venta','2026-11-26 17:14:09',1702.55,'tarjeta','Aprobado (Simulado)',1702.55,0.00,'Otro','3309','SIM-TAR-0034','SEED-202611-20261126-1',1),(42,'V-000042',4,1,'Administrador principal','venta','2026-11-26 09:18:24',4700.00,'efectivo','Pagado',5000.00,300.00,NULL,NULL,'SIM-EFE-0035','SEED-202611-20261126-2',1),(43,'C-000043',4,2,'Luis Ramirez','compra','2026-11-27 09:18:24',700.56,'tarjeta','Aprobado (Simulado)',700.56,0.00,'BBVA','5675','SIM-TAR-0036','SEED-202611-20261127-1',1),(44,'V-000044',6,3,'Maria Lopez','venta','2026-11-27 13:25:47',5550.00,'efectivo','Pagado',6000.00,450.00,NULL,NULL,'SIM-EFE-0037','SEED-202611-20261127-2',1),(45,'V-000045',10,7,'Laura Gomez','venta','2026-11-27 17:14:09',1451.45,'tarjeta','Aprobado (Simulado)',1451.45,0.00,'Banco Azteca','7424','SIM-TAR-0038','SEED-202611-20261127-3',1),(46,'C-000046',9,8,'Roberto Sanchez','compra','2026-11-28 15:50:33',1101.10,'tarjeta','Aprobado (Simulado)',1101.10,0.00,'Santander','9108','SIM-TAR-0039','SEED-202611-20261128-1',1),(47,'V-000047',11,1,'Administrador principal','venta','2026-11-28 19:05:51',2222.22,'tarjeta','Aprobado (Simulado)',2222.22,0.00,'American Express','0005','SIM-TAR-0040','SEED-202611-20261128-2',1),(48,'V-000048',5,2,'Carlos Hernandez','venta','2026-11-28 11:42:10',11028.00,'efectivo','Pagado',11500.00,472.00,NULL,NULL,'SIM-EFE-0041','SEED-202611-20261128-3',1),(49,'C-000049',9,3,'Roberto Sanchez','compra','2026-11-28 15:50:33',1050.84,'tarjeta','Aprobado (Simulado)',1050.84,0.00,'Banorte','8811','SIM-TAR-0042','SEED-202611-20261128-4',1),(50,'V-000050',5,7,'Laura Gomez','venta','2026-11-29 11:42:10',3199.00,'efectivo','Pagado',3500.00,301.00,NULL,NULL,'SIM-EFE-0043','SEED-202611-20261129-1',1),(51,'V-000051',9,8,'Miguel Torres','venta','2026-11-29 15:50:33',3040.43,'tarjeta','Aprobado (Simulado)',3040.43,0.00,'Banamex','4412','SIM-TAR-0044','SEED-202611-20261129-2',1),(52,'C-000052',9,1,'Roberto Sanchez','compra','2026-11-30 15:50:33',598.60,'tarjeta','Aprobado (Simulado)',598.60,0.00,'Banco Azteca','7424','SIM-TAR-0045','SEED-202611-20261130-1',1),(53,'V-000053',11,2,'Carlos Hernandez','venta','2026-11-30 19:05:51',1300.30,'tarjeta','Aprobado (Simulado)',1300.30,0.00,'Santander','9108','SIM-TAR-0046','SEED-202611-20261130-2',1),(54,'V-000054',5,3,'Maria Lopez','venta','2026-11-30 11:42:10',1940.00,'efectivo','Pagado',2000.00,60.00,NULL,NULL,'SIM-EFE-0047','SEED-202611-20261130-3',1),(55,'V-000055',NULL,2,'Carlos Hernandez','venta','2026-11-30 14:59:09',3550.00,'efectivo','Pagado',4000.00,450.00,NULL,NULL,NULL,'OP-1796072323954-590pizdt4',0),(56,'V-000056',NULL,2,'Carlos Hernandez','venta','2026-11-30 15:02:18',3550.00,'efectivo','Pagado',4000.00,450.00,NULL,NULL,NULL,'OP-1796072514758-1inn2x797',0),(57,'V-000057',NULL,2,'Carlos Hernandez','venta','2026-11-30 15:09:35',120096.00,'tarjeta','Aprobado (Simulado)',120096.00,0.00,'Banorte','8898','SIM-0DAEA695','OP-1796072923785-60lx3yh47',0);
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 11:02:24


-- ============================================================================
-- ACTUALIZACIÓN ESTRUCTURAL V4 (COMPATIBLE MYSQL 8.0 / 9.0 / MARIADB)
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `transferencias_bancarias`;
DROP TABLE IF EXISTS `movimientos_inventario`;
DROP TABLE IF EXISTS `configuracion_sistema`;

ALTER TABLE `productos`
    ADD COLUMN `stock_reservado` INT(11) NOT NULL DEFAULT 0 AFTER `cantidad`,
    ADD COLUMN `stock_defectuoso` INT(11) NOT NULL DEFAULT 0 AFTER `stock_reservado`,
    ADD COLUMN `stock_revision` INT(11) NOT NULL DEFAULT 0 AFTER `stock_defectuoso`;

ALTER TABLE `ventas`
    MODIFY COLUMN `metodo_pago` ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL,
    ADD COLUMN `estado_transferencia` ENUM('Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada') DEFAULT NULL AFTER `estado_pago`,
    ADD COLUMN `inventario_reservado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `estado_transferencia`,
    ADD COLUMN `banco_transferencia` VARCHAR(50) DEFAULT NULL AFTER `marca_tarjeta`,
    ADD COLUMN `cuenta_origen_ultimos4` CHAR(4) DEFAULT NULL AFTER `banco_transferencia`,
    ADD COLUMN `referencia_transferencia` VARCHAR(80) DEFAULT NULL AFTER `referencia_simulada`,
    ADD COLUMN `comprobante_transferencia` VARCHAR(255) DEFAULT NULL AFTER `referencia_transferencia`;

CREATE TABLE `transferencias_bancarias` (
    `id_transferencia` INT(11) NOT NULL AUTO_INCREMENT,
    `id_venta` INT(11) NOT NULL,
    `folio_venta` VARCHAR(30) NOT NULL,
    `banco_origen` VARCHAR(50) NOT NULL,
    `tipo_identificador` ENUM('tarjeta', 'clabe') NOT NULL DEFAULT 'clabe',
    `ultimos_cuatro` CHAR(4) NOT NULL,
    `beneficiario_destino` VARCHAR(120) NOT NULL DEFAULT 'NEXUS PC S.A. de C.V.',
    `banco_destino` VARCHAR(60) NOT NULL DEFAULT 'BBVA México',
    `clabe_destino` VARCHAR(25) NOT NULL DEFAULT '012180015482910432',
    `importe` DECIMAL(10,2) NOT NULL,
    `referencia_pago` VARCHAR(80) NOT NULL,
    `referencia_cliente` VARCHAR(80) DEFAULT NULL,
    `comprobante_archivo` VARCHAR(255) DEFAULT NULL,
    `estado` ENUM('Pendiente de pago', 'Pendiente de verificación', 'Confirmada', 'Rechazada') NOT NULL DEFAULT 'Pendiente de pago',
    `id_verificador` INT(11) DEFAULT NULL,
    `nombre_verificador` VARCHAR(120) DEFAULT NULL,
    `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_verificacion` DATETIME DEFAULT NULL,
    `observaciones` TEXT DEFAULT NULL,
    PRIMARY KEY (`id_transferencia`),
    UNIQUE KEY `uk_transferencias_venta` (`id_venta`),
    KEY `idx_transferencias_estado` (`estado`),
    KEY `idx_transferencias_fecha` (`fecha_registro`),
    CONSTRAINT `fk_transferencias_venta`
        FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `devoluciones`
    ADD COLUMN `tipo_resolucion` ENUM('Reembolso', 'Reemplazo') NOT NULL DEFAULT 'Reembolso' AFTER `motivo`,
    ADD COLUMN `condicion_producto` ENUM('Buenas condiciones', 'Defectuoso', 'Dañado', 'En revisión', 'No apto para venta') NOT NULL DEFAULT 'Buenas condiciones' AFTER `tipo_resolucion`,
    ADD COLUMN `metodo_pago_original` VARCHAR(40) DEFAULT NULL AFTER `condicion_producto`,
    ADD COLUMN `metodo_reembolso` VARCHAR(50) DEFAULT NULL AFTER `metodo_pago_original`,
    ADD COLUMN `id_producto_reemplazo` INT(11) DEFAULT NULL AFTER `metodo_reembolso`,
    ADD COLUMN `nombre_producto_reemplazo` VARCHAR(150) DEFAULT NULL AFTER `id_producto_reemplazo`,
    ADD COLUMN `diferencia_precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `nombre_producto_reemplazo`,
    ADD COLUMN `folio_comprobante` VARCHAR(40) DEFAULT NULL AFTER `observaciones`,
    ADD COLUMN `inventario_defectuoso_registrado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `inventario_actualizado`,
    ADD COLUMN `reemplazo_descontado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `inventario_defectuoso_registrado`,
    ADD COLUMN `reembolso_aplicado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reemplazo_descontado`;

UPDATE `devoluciones` d
INNER JOIN `ventas` v ON v.id_venta = d.id_venta
SET
    d.metodo_pago_original = COALESCE(d.metodo_pago_original, CASE WHEN v.metodo_pago = 'efectivo' THEN 'Efectivo' WHEN v.metodo_pago = 'transferencia' THEN 'Transferencia bancaria' ELSE CONCAT('Tarjeta ', COALESCE(v.marca_tarjeta, '')) END),
    d.metodo_reembolso = COALESCE(d.metodo_reembolso, CASE WHEN d.tipo_resolucion = 'Reemplazo' THEN 'No aplica (Reemplazo)' WHEN v.metodo_pago = 'efectivo' THEN 'Efectivo' ELSE 'Transferencia bancaria' END),
    d.condicion_producto = CASE WHEN d.reintegrar_inventario = 0 THEN 'Defectuoso' ELSE d.condicion_producto END,
    d.reembolso_aplicado = CASE WHEN d.estado = 'Completada' AND d.tipo_resolucion = 'Reembolso' THEN 1 ELSE d.reembolso_aplicado END,
    d.folio_comprobante = CASE WHEN d.estado = 'Completada' AND d.folio_comprobante IS NULL THEN CONCAT('CMP-', d.folio_devolucion) ELSE d.folio_comprobante END;

ALTER TABLE `garantias`
    ADD COLUMN `tipo_resolucion` ENUM('Pendiente', 'Reparación', 'Reemplazo', 'Reembolso', 'Rechazo justificado') NOT NULL DEFAULT 'Pendiente' AFTER `estado`,
    ADD COLUMN `condicion_producto` ENUM('Defectuoso', 'Dañado', 'En revisión', 'No apto para venta', 'Buenas condiciones') NOT NULL DEFAULT 'En revisión' AFTER `tipo_resolucion`,
    ADD COLUMN `id_producto_reemplazo` INT(11) DEFAULT NULL AFTER `solucion_aplicada`,
    ADD COLUMN `nombre_producto_reemplazo` VARCHAR(150) DEFAULT NULL AFTER `id_producto_reemplazo`,
    ADD COLUMN `diferencia_precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `nombre_producto_reemplazo`,
    ADD COLUMN `importe_reembolso` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `diferencia_precio`,
    ADD COLUMN `metodo_reembolso` VARCHAR(50) DEFAULT NULL AFTER `importe_reembolso`,
    ADD COLUMN `folio_comprobante` VARCHAR(40) DEFAULT NULL AFTER `observaciones`,
    ADD COLUMN `inventario_defectuoso_registrado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `inventario_descontado`,
    ADD COLUMN `reembolso_aplicado` TINYINT(1) NOT NULL DEFAULT 0 AFTER `inventario_defectuoso_registrado`;

UPDATE `garantias`
SET
    tipo_resolucion = CASE
        WHEN estado = 'Producto reemplazado' THEN 'Reemplazo'
        WHEN estado = 'Finalizada' THEN 'Reparación'
        WHEN estado = 'Rechazada' THEN 'Rechazo justificado'
        ELSE tipo_resolucion
    END,
    condicion_producto = CASE
        WHEN estado IN ('Producto reemplazado', 'En reparación', 'Finalizada') THEN 'Defectuoso'
        ELSE condicion_producto
    END,
    folio_comprobante = CASE
        WHEN estado IN ('Producto reemplazado', 'Finalizada', 'Rechazada') AND folio_comprobante IS NULL THEN CONCAT('CMP-', folio_garantia)
        ELSE folio_comprobante
    END;

CREATE TABLE `movimientos_inventario` (
    `id_movimiento` INT(11) NOT NULL AUTO_INCREMENT,
    `fecha_movimiento` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `id_producto` INT(11) DEFAULT NULL,
    `nombre_producto` VARCHAR(150) NOT NULL,
    `tipo_movimiento` VARCHAR(50) NOT NULL,
    `cantidad` INT(11) NOT NULL,
    `stock_disponible_anterior` INT(11) NOT NULL DEFAULT 0,
    `stock_disponible_nuevo` INT(11) NOT NULL DEFAULT 0,
    `condicion_producto` VARCHAR(50) DEFAULT NULL,
    `referencia_folio` VARCHAR(40) DEFAULT NULL,
    `id_usuario` INT(11) DEFAULT NULL,
    `nombre_usuario` VARCHAR(120) NOT NULL,
    `observaciones` TEXT DEFAULT NULL,
    PRIMARY KEY (`id_movimiento`),
    KEY `idx_mov_inv_fecha` (`fecha_movimiento`),
    KEY `idx_mov_inv_producto` (`id_producto`),
    KEY `idx_mov_inv_tipo` (`tipo_movimiento`),
    CONSTRAINT `fk_mov_inv_producto`
        FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `configuracion_sistema` (
    `clave` VARCHAR(60) NOT NULL,
    `valor` TEXT NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `configuracion_sistema` (`clave`, `valor`, `descripcion`) VALUES
('tienda_nombre', 'NEXUS PC', 'Nombre comercial de la tienda'),
('banco_beneficiario', 'NEXUS PC S.A. de C.V.', 'Beneficiario oficial para transferencias bancarias'),
('banco_receptor', 'BBVA México', 'Banco receptor de transferencias de Nexus PC'),
('banco_clabe', '012180015482910432', 'CLABE interbancaria de 18 dígitos de Nexus PC'),
('banco_cuenta', '0154829104', 'Número de cuenta receptora de Nexus PC'),
('garantia_meses_default', '12', 'Duración predeterminada de garantía en meses');

SET FOREIGN_KEY_CHECKS = 1;
