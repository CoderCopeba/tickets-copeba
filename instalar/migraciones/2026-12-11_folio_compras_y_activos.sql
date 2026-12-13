-- 1) Folio propio de compras: SC-AAMMDD-NN (número del día). TiDB reparte los AUTO_INCREMENT
--    en bloques (por eso salían SC-0004 y luego SC-30001).
-- 2) Activos: datos de compra, depreciación y mantenimientos.
-- Solo agrega. Aplicar UNA vez en la nube (cuenta .root).

ALTER TABLE `tm_solicitud_compra` ADD COLUMN `sol_folio` varchar(16) DEFAULT NULL COMMENT 'SC-AAMMDD-NN' AFTER `sol_id`;
UPDATE `tm_solicitud_compra` s
  INNER JOIN (SELECT sol_id, CONCAT('SC-', DATE_FORMAT(fech_crea, '%y%m%d'), '-',
                     LPAD(ROW_NUMBER() OVER (PARTITION BY DATE(fech_crea) ORDER BY fech_crea, sol_id), 2, '0')) AS f
              FROM `tm_solicitud_compra`) x ON x.sol_id = s.sol_id
  SET s.sol_folio = x.f
  WHERE s.sol_folio IS NULL;
ALTER TABLE `tm_solicitud_compra` ADD UNIQUE KEY `uq_sol_folio` (`sol_folio`);

-- Porcentaje anual de depreciación por categoría (lo edita el administrador)
ALTER TABLE `tm_categoria_articulo` ADD COLUMN `catart_depreciacion` decimal(5,2) DEFAULT NULL COMMENT '% anual; NULL = no se deprecia';
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 33.33 WHERE `catart_nom` IN ('Equipo de cómputo', 'Accesorios de cómputo');
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 20.00 WHERE `catart_nom` IN ('Mobiliario', 'Vehículos', 'Utilería');
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 25.00 WHERE `catart_nom` = 'Mantenimiento y ferretería';

ALTER TABLE `tm_activo` ADD COLUMN `catart_id` int DEFAULT NULL COMMENT 'Categoría (equipo de cómputo, mobiliario...)' AFTER `art_id`;
ALTER TABLE `tm_activo` ADD COLUMN `act_tipo` varchar(80) DEFAULT NULL COMMENT 'Impresora, laptop, escritorio...' AFTER `act_descrip`;
ALTER TABLE `tm_activo` ADD COLUMN `act_marca` varchar(80) DEFAULT NULL AFTER `act_tipo`;
ALTER TABLE `tm_activo` ADD COLUMN `act_modelo` varchar(80) DEFAULT NULL AFTER `act_marca`;
ALTER TABLE `tm_activo` ADD COLUMN `act_depreciacion` decimal(5,2) DEFAULT NULL COMMENT '% anual; NULL = el de su categoría' AFTER `act_valor`;
ALTER TABLE `tm_activo` ADD COLUMN `act_amortizable` tinyint NOT NULL DEFAULT '1' COMMENT '0 = no se deprecia (terrenos, obras de arte)' AFTER `act_depreciacion`;

CREATE TABLE `td_activo_mantenimiento` (
  `mant_id` int NOT NULL AUTO_INCREMENT,
  `act_id` int NOT NULL,
  `mant_fecha` date NOT NULL,
  `mant_tipo` varchar(20) NOT NULL DEFAULT 'preventivo' COMMENT 'preventivo | correctivo | mejora',
  `mant_descrip` varchar(500) NOT NULL,
  `mant_costo` decimal(12,2) DEFAULT NULL,
  `mant_proveedor` varchar(150) DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`mant_id`),
  KEY `ix_mant_activo` (`act_id`),
  CONSTRAINT `fk_mant_activo` FOREIGN KEY (`act_id`) REFERENCES `tm_activo` (`act_id`),
  CONSTRAINT `fk_mant_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
