-- 2026-12-14 · Inventario enlazado con Contabilidad
-- Artículos (se gastan): entran como GASTO ANTICIPADO y pasan a gasto al entregarse.
-- Activos (duran): activo fijo, se deprecian. Solo agrega; no borra ni cambia datos existentes.
-- Los códigos (cta_codigo) quedan vacíos hasta que Contabilidad dé los de su nomenclatura.

CREATE TABLE `tm_cuenta_contable` (
  `cta_id` int NOT NULL AUTO_INCREMENT,
  `cta_codigo` varchar(30) DEFAULT NULL COMMENT 'Código en la nomenclatura de Contabilidad',
  `cta_nom` varchar(120) NOT NULL,
  `cta_tipo` varchar(15) NOT NULL COMMENT 'anticipado | activo_fijo | gasto',
  `cta_gasto` varchar(120) DEFAULT NULL COMMENT 'Cuenta de gasto a la que pasa al consumirse o depreciarse',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`cta_id`),
  UNIQUE KEY `uq_cuenta_nom` (`cta_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `tm_cuenta_contable` (`cta_nom`, `cta_tipo`, `cta_gasto`) VALUES
('Gastos anticipados: papelería y útiles', 'anticipado', 'Papelería y útiles consumidos'),
('Gastos anticipados: suministros de cómputo e impresión', 'anticipado', 'Suministros de cómputo consumidos'),
('Gastos anticipados: limpieza', 'anticipado', 'Limpieza e higiene'),
('Gastos anticipados: materiales y repuestos', 'anticipado', 'Reparaciones y mantenimiento'),
('Gastos anticipados: uniformes', 'anticipado', 'Uniformes del personal'),
('Gastos anticipados: publicidad y promocionales', 'anticipado', 'Publicidad y propaganda'),
('Gastos anticipados: otros', 'anticipado', 'Otros gastos'),
('Gasto directo (uso inmediato)', 'gasto', NULL),
('Equipo de cómputo', 'activo_fijo', 'Depreciación equipo de cómputo'),
('Mobiliario y equipo', 'activo_fijo', 'Depreciación mobiliario y equipo'),
('Vehículos', 'activo_fijo', 'Depreciación vehículos'),
('Herramientas', 'activo_fijo', 'Depreciación herramientas'),
('Otros activos fijos', 'activo_fijo', 'Depreciación otros activos');

ALTER TABLE `tm_categoria_articulo` ADD COLUMN `cta_articulo` int DEFAULT NULL COMMENT 'Cuenta sugerida para artículos';
ALTER TABLE `tm_categoria_articulo` ADD COLUMN `cta_activo` int DEFAULT NULL COMMENT 'Cuenta sugerida para activos';
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: papelería y útiles') WHERE `catart_nom` IN ('Papelería y útiles');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: suministros de cómputo e impresión') WHERE `catart_nom` IN ('Suministros de impresión', 'Accesorios de cómputo');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: limpieza') WHERE `catart_nom` IN ('Limpieza e higiene');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: materiales y repuestos') WHERE `catart_nom` IN ('Mantenimiento y ferretería');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: uniformes') WHERE `catart_nom` IN ('Uniformes');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: publicidad y promocionales') WHERE `catart_nom` IN ('Promocionales', 'Material publicitario');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: otros') WHERE `catart_nom` IN ('Utilería', 'Otros');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Equipo de cómputo') WHERE `catart_nom` IN ('Equipo de cómputo');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Mobiliario y equipo') WHERE `catart_nom` IN ('Mobiliario');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Vehículos') WHERE `catart_nom` IN ('Vehículos');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Herramientas') WHERE `catart_nom` IN ('Mantenimiento y ferretería');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Otros activos fijos') WHERE `catart_nom` IN ('Utilería', 'Material publicitario', 'Otros');

ALTER TABLE `td_movimiento` ADD COLUMN `cta_id` int DEFAULT NULL COMMENT 'Cuenta contable';
ALTER TABLE `td_movimiento` ADD COLUMN `mov_costo` decimal(12,2) DEFAULT NULL COMMENT 'Costo por unidad';
ALTER TABLE `td_movimiento` ADD COLUMN `mov_proveedor` varchar(120) DEFAULT NULL;
ALTER TABLE `td_movimiento` ADD COLUMN `mov_factura` varchar(40) DEFAULT NULL;
ALTER TABLE `td_movimiento` ADD COLUMN `mov_fech_compra` date DEFAULT NULL;

ALTER TABLE `tm_activo` ADD COLUMN `bod_id` int DEFAULT NULL COMMENT 'Bodega donde está guardado; NULL = no está en bodega';
ALTER TABLE `tm_activo` ADD COLUMN `cta_id` int DEFAULT NULL COMMENT 'Cuenta contable';
ALTER TABLE `tm_activo` ADD COLUMN `act_condicion` varchar(12) NOT NULL DEFAULT 'bueno' COMMENT 'nuevo | bueno | regular | malo | danado';
ALTER TABLE `tm_activo` ADD COLUMN `act_datos` json DEFAULT NULL COMMENT 'Datos propios de la categoría: placa, color, papeles, RAM...';
ALTER TABLE `tm_activo` ADD COLUMN `act_proveedor` varchar(120) DEFAULT NULL;
ALTER TABLE `tm_activo` ADD COLUMN `act_factura` varchar(40) DEFAULT NULL;
ALTER TABLE `tm_activo` ADD COLUMN `act_baja_causa` varchar(20) DEFAULT NULL COMMENT 'danado | perdido | robado | obsoleto | vendido | otro';
ALTER TABLE `tm_activo` ADD COLUMN `act_baja_valor` decimal(12,2) DEFAULT NULL COMMENT 'Valor contable que tenía al darse de baja';
