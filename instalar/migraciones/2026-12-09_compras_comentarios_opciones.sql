-- Compras: comentarios en cada solicitud, enlace en las opciones/cotizaciones
-- y archivo del acta en las bajas de activos. Aplicar UNA vez en la nube (cuenta .root).

ALTER TABLE `td_cotizacion`
  ADD COLUMN `cot_enlace` varchar(500) DEFAULT NULL COMMENT 'Enlace de la tienda o del producto' AFTER `cot_nota`;

CREATE TABLE `td_solicitud_comentario` (
  `com_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `com_texto` varchar(1000) NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`com_id`),
  KEY `ix_com_solicitud` (`sol_id`),
  CONSTRAINT `fk_com_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_com_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `tm_activo`
  ADD COLUMN `arch_acta` int DEFAULT NULL COMMENT 'Acta firmada (PDF o foto)' AFTER `act_baja_acta`;
