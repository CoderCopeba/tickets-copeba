-- AVANCE (borrador) para Mercadeo: planificación de eventos y préstamo/reserva de equipo
-- (bocinas, toldos, mesas...). Solo tablas: todavía no hay pantallas.
-- El equipo físico ya vive en Bodega (tm_articulo / td_existencia / td_prestamo, categoría "Utilería"):
-- un evento RESERVA artículos de una bodega y, al entregarlos, se registra el préstamo normal (pres_id).
-- Quien continúe este módulo puede ajustar estas tablas con una migración nueva.
-- Solo agrega. Aplicar UNA vez en la nube (cuenta .root).

CREATE TABLE `tm_evento` (
  `eve_id` int NOT NULL AUTO_INCREMENT,
  `eve_nombre` varchar(150) NOT NULL,
  `eve_tipo` varchar(30) NOT NULL DEFAULT 'evento' COMMENT 'feria, campaña, asamblea, aniversario, capacitación...',
  `eve_descrip` text DEFAULT NULL,
  `area_id` int DEFAULT NULL COMMENT 'Área organizadora (Mercadeo)',
  `sede_id` int DEFAULT NULL COMMENT 'Agencia donde se hace',
  `eve_lugar` varchar(200) DEFAULT NULL COMMENT 'Dirección o lugar si es fuera de una agencia',
  `fech_inicio` datetime NOT NULL,
  `fech_fin` datetime NOT NULL,
  `eve_estado` varchar(12) NOT NULL DEFAULT 'planificado' COMMENT 'planificado | confirmado | en_curso | realizado | cancelado',
  `eve_presupuesto` decimal(12,2) DEFAULT NULL,
  `eve_asistentes` int DEFAULT NULL COMMENT 'Personas esperadas',
  `usu_resp` int DEFAULT NULL COMMENT 'Encargado del evento',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_modi` datetime DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`eve_id`),
  KEY `ix_evento_fecha` (`fech_inicio`, `eve_estado`),
  CONSTRAINT `fk_evento_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_evento_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_evento_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_evento_crea` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Equipo reservado para el evento (sale de una bodega). Sirve para avisar choques:
-- dos eventos que piden las mismas bocinas en fechas que se cruzan.
CREATE TABLE `td_evento_recurso` (
  `evr_id` int NOT NULL AUTO_INCREMENT,
  `eve_id` int NOT NULL,
  `bod_id` int NOT NULL,
  `art_id` int NOT NULL,
  `evr_cantidad` int NOT NULL DEFAULT '1',
  `fech_salida` datetime NOT NULL,
  `fech_devolver` datetime NOT NULL,
  `evr_estado` varchar(12) NOT NULL DEFAULT 'reservado' COMMENT 'reservado | entregado | devuelto | cancelado',
  `pres_id` int DEFAULT NULL COMMENT 'Préstamo de bodega al entregarlo',
  `evr_nota` varchar(300) DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`evr_id`),
  KEY `ix_evr_evento` (`eve_id`),
  KEY `ix_evr_articulo_fecha` (`art_id`, `fech_salida`, `fech_devolver`),
  CONSTRAINT `fk_evr_evento` FOREIGN KEY (`eve_id`) REFERENCES `tm_evento` (`eve_id`),
  CONSTRAINT `fk_evr_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_evr_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_evr_prestamo` FOREIGN KEY (`pres_id`) REFERENCES `td_prestamo` (`pres_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Lista de pendientes del evento (quién hace qué y para cuándo)
CREATE TABLE `td_evento_pendiente` (
  `evp_id` int NOT NULL AUTO_INCREMENT,
  `eve_id` int NOT NULL,
  `evp_texto` varchar(300) NOT NULL,
  `usu_resp` int DEFAULT NULL,
  `fech_limite` date DEFAULT NULL,
  `evp_hecho` tinyint NOT NULL DEFAULT '0',
  `fech_hecho` datetime DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`evp_id`),
  KEY `ix_evp_evento` (`eve_id`),
  CONSTRAINT `fk_evp_evento` FOREIGN KEY (`eve_id`) REFERENCES `tm_evento` (`eve_id`),
  CONSTRAINT `fk_evp_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Gastos del evento; si se compró por el sistema, enlaza la solicitud de compra
CREATE TABLE `td_evento_gasto` (
  `evg_id` int NOT NULL AUTO_INCREMENT,
  `eve_id` int NOT NULL,
  `evg_concepto` varchar(200) NOT NULL,
  `evg_monto` decimal(12,2) NOT NULL,
  `sol_id` int DEFAULT NULL COMMENT 'Solicitud de compra relacionada',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`evg_id`),
  KEY `ix_evg_evento` (`eve_id`),
  CONSTRAINT `fk_evg_evento` FOREIGN KEY (`eve_id`) REFERENCES `tm_evento` (`eve_id`),
  CONSTRAINT `fk_evg_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
