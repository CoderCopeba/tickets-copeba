-- 2026-12-14 · Requerimientos: un área pide lo que hay en bodega
-- solicitado -> autorizado -> entregado -> recibido   (o rechazado / cancelado)
-- Solo agrega tablas. Lo que falte al entregar pasa a una solicitud de compra (sol_id).

CREATE TABLE `tm_requerimiento` (
  `req_id` int NOT NULL AUTO_INCREMENT,
  `req_folio` varchar(20) DEFAULT NULL COMMENT 'RQ-AAMMDD-NN',
  `usu_id` int NOT NULL COMMENT 'Quién lo pide',
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `bod_id` int NOT NULL COMMENT 'Bodega a la que se pide',
  `usu_resp` int NOT NULL COMMENT 'Quien recibe y queda como responsable',
  `req_motivo` varchar(500) DEFAULT NULL,
  `req_estado` varchar(12) NOT NULL DEFAULT 'solicitado' COMMENT 'solicitado | autorizado | entregado | recibido | rechazado | cancelado',
  `req_nota` varchar(500) DEFAULT NULL COMMENT 'Motivo del rechazo u observación de la entrega',
  `usu_autoriza` int DEFAULT NULL,
  `fech_autoriza` datetime DEFAULT NULL,
  `usu_entrega` int DEFAULT NULL,
  `fech_entrega` datetime DEFAULT NULL,
  `usu_recibe` int DEFAULT NULL,
  `fech_recibe` datetime DEFAULT NULL,
  `sol_id` int DEFAULT NULL COMMENT 'Solicitud de compra de lo que faltó',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`req_id`),
  UNIQUE KEY `uq_req_folio` (`req_folio`),
  KEY `ix_req_usuario` (`usu_id`),
  KEY `ix_req_bodega` (`bod_id`, `req_estado`),
  KEY `ix_req_sede` (`sede_id`, `req_estado`),
  CONSTRAINT `fk_req_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_req_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_req_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_req_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_requerimiento_renglon` (
  `rr_id` int NOT NULL AUTO_INCREMENT,
  `req_id` int NOT NULL,
  `art_id` int DEFAULT NULL COMMENT 'NULL = no está en el catálogo',
  `catart_id` int NOT NULL,
  `rr_descrip` varchar(150) NOT NULL,
  `rr_pedida` int NOT NULL,
  `rr_autorizada` int DEFAULT NULL,
  `rr_entregada` int DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`rr_id`),
  KEY `ix_rr_requerimiento` (`req_id`),
  CONSTRAINT `fk_rr_requerimiento` FOREIGN KEY (`req_id`) REFERENCES `tm_requerimiento` (`req_id`),
  CONSTRAINT `fk_rr_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_rr_categoria` FOREIGN KEY (`catart_id`) REFERENCES `tm_categoria_articulo` (`catart_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
