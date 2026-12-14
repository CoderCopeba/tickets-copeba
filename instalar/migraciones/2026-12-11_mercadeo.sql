-- =====================================================================
-- Migración 2026-12-11: solicitudes a Mercadeo (se apoya en 2026-12-11_mercadeo_eventos.sql).
--
--  Solo agrega (y marca Utilería como prestable). Compatible con TiDB y MySQL 8.
--  Aplicar UNA sola vez en la nube, con la cuenta .root, DESPUÉS de mercadeo_eventos.
--
--  - El equipo (bocinas, carrileras, toldos, mesas...) son artículos de la categoría
--    "Utilería" en la bodega de Mercadeo. Se prestan y vuelven, por eso Utilería pasa a prestable.
--    Las pantallas Bocinas / Carrileras / Toldos muestran los artículos cuyo nombre empieza así.
--  - Solicitudes a Mercadeo, de dos tipos:
--     ACTIVIDAD: lo que pide una institución, persona o grupo de fuera (carta en PDF).
--       La registra la agencia. Apoyos: prestación de equipo, patrocinio, donación,
--       promotor y presencia (personal que va). Crea su evento (tm_evento) y el equipo
--       pedido queda reservado en td_evento_recurso (así se ven los choques de fechas).
--       Necesita el visto bueno de Jefe de Agencia, Gerencia y Mercadeo.
--       pendiente -> revision -> confirmada (o reprogramada) -> entregada -> completada
--       (o rechazada / cancelada, con observación)
--     TRABAJO: pedido interno (diseño, publicidad).
--       pendiente -> proceso -> completada   (o rechazada / cancelada)
--  - Cada cambio de estado y cada nota de seguimiento queda en un historial.
-- =====================================================================
SET NAMES utf8mb4;

-- 1. Utilería se presta y se devuelve
UPDATE `tm_categoria_articulo` SET `catart_presta` = 1 WHERE `catart_nom` = 'Utilería';

-- 2. Bodega de Mercadeo en la sede central (la manejan sus integrantes)
INSERT INTO `tm_bodega` (`bod_nom`, `area_id`, `sede_id`, `bod_descrip`)
SELECT 'Mercadeo (equipo para eventos)', a.area_id, s.sede_id, 'Bocinas, carrileras, toldos y demás utilería que se presta'
FROM `tm_area` a CROSS JOIN `tm_sede` s
WHERE a.area_nom = 'Mercadeo' AND s.sede_tipo = 'central' AND s.est = 1
  AND NOT EXISTS (SELECT 1 FROM `tm_bodega` b WHERE b.area_id = a.area_id AND b.sede_id = s.sede_id)
ORDER BY s.sede_id
LIMIT 1;

-- 3. Solicitudes a Mercadeo (eve_id: el evento que crea una actividad)
CREATE TABLE IF NOT EXISTS `tm_solicitud_mercadeo` (
  `smer_id` int NOT NULL AUTO_INCREMENT,
  `smer_tipo` varchar(10) NOT NULL COMMENT 'actividad | trabajo',
  `eve_id` int DEFAULT NULL COMMENT 'Actividad: su evento (fechas, equipo reservado)',
  `usu_id` int NOT NULL COMMENT 'Quién hizo la solicitud (quien la subió queda en el seguimiento)',
  `sede_id` int DEFAULT NULL COMMENT 'Agencia solicitante',
  `smer_solicitante` varchar(200) DEFAULT NULL COMMENT 'Actividad: institución, persona o grupo que pide',
  `smer_contacto` varchar(150) DEFAULT NULL COMMENT 'Actividad: persona de contacto',
  `smer_telefono` varchar(20) DEFAULT NULL COMMENT 'Actividad: teléfono del contacto',
  `smer_titulo` varchar(200) NOT NULL COMMENT 'Nombre o tipo de actividad, o el trabajo',
  `smer_apoyos` varchar(80) DEFAULT NULL COMMENT 'Actividad: prestacion,patrocinio,donacion,promotor,presencia',
  `smer_monto` decimal(12,2) DEFAULT NULL COMMENT 'Donación: monto pedido en quetzales (NULL = en especie o sin monto)',
  `smer_descrip` varchar(2000) DEFAULT NULL COMMENT 'Descripción de la solicitud',
  `smer_lugar` varchar(200) DEFAULT NULL,
  `fech_requerida` date DEFAULT NULL COMMENT 'Cuándo se requiere (entrega); trabajo: para cuándo',
  `hora_entrega` time DEFAULT NULL,
  `fech_evento` date DEFAULT NULL COMMENT 'Fecha de la actividad',
  `hora_evento` time DEFAULT NULL COMMENT 'Hora de la actividad',
  `fech_devolver` date DEFAULT NULL COMMENT 'Prestación: cuándo vuelve el equipo',
  `smer_observacion` varchar(1000) DEFAULT NULL COMMENT 'Observación al registrar',
  `arch_id` int DEFAULT NULL COMMENT 'PDF (o foto) de la solicitud',
  `smer_estado` varchar(12) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente, revision, confirmada, reprogramada, entregada, proceso, completada, rechazada, cancelada',
  `smer_estado_obs` varchar(1000) DEFAULT NULL COMMENT 'Observación del último cambio de estado',
  `vb_agencia_usu` int DEFAULT NULL COMMENT 'Visto bueno del Jefe de Agencia',
  `vb_agencia_fech` datetime DEFAULT NULL,
  `vb_gerencia_usu` int DEFAULT NULL COMMENT 'Visto bueno de Gerencia',
  `vb_gerencia_fech` datetime DEFAULT NULL,
  `vb_mercadeo_usu` int DEFAULT NULL COMMENT 'Visto bueno de Mercadeo',
  `vb_mercadeo_fech` datetime DEFAULT NULL,
  `usu_atiende` int DEFAULT NULL COMMENT 'Quién de Mercadeo la atiende',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_modi` datetime DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`smer_id`),
  KEY `ix_smer_estado` (`smer_estado`, `est`),
  KEY `ix_smer_usuario` (`usu_id`),
  KEY `ix_smer_sede` (`sede_id`),
  KEY `ix_smer_evento_fecha` (`smer_solicitante`, `fech_evento`),
  KEY `ix_smer_evento` (`eve_id`),
  CONSTRAINT `fk_smer_evento` FOREIGN KEY (`eve_id`) REFERENCES `tm_evento` (`eve_id`),
  CONSTRAINT `fk_smer_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_smer_atiende` FOREIGN KEY (`usu_atiende`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_smer_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_smer_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`),
  CONSTRAINT `fk_smer_vb_agencia` FOREIGN KEY (`vb_agencia_usu`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_smer_vb_gerencia` FOREIGN KEY (`vb_gerencia_usu`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_smer_vb_mercadeo` FOREIGN KEY (`vb_mercadeo_usu`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Solicitudes de actividades o de trabajo a Mercadeo';

-- 4. Personal que va a la actividad (apoyos "presencia" y "promotor"); se ve su código de usuario
CREATE TABLE IF NOT EXISTS `td_solicitud_mercadeo_persona` (
  `smer_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `smpe_apoyo` varchar(12) NOT NULL DEFAULT 'presencia' COMMENT 'Por qué va: presencia o promotor',
  `est` int NOT NULL DEFAULT 1 COMMENT '0 = ya no va (la aplicación no borra filas)',
  PRIMARY KEY (`smer_id`, `usu_id`),
  KEY `ix_smpe_usuario` (`usu_id`),
  CONSTRAINT `fk_smpe_solicitud` FOREIGN KEY (`smer_id`) REFERENCES `tm_solicitud_mercadeo` (`smer_id`),
  CONSTRAINT `fk_smpe_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 4b. Área Promotores: sus integrantes salen en la lista de "Promotor". Es área propia, no subárea de
--     Mercadeo (una subárea heredaría sus permisos). No atiende tickets.
INSERT INTO `tm_area` (area_nom, area_descrip, area_estado, area_por_sede, area_atiende)
SELECT 'Promotores', 'Promotores que apoyan en las actividades', 'activa', 1, 0
FROM (SELECT COUNT(*) AS hay FROM `tm_area` WHERE area_nom = 'Promotores') x WHERE x.hay = 0;

-- 5. Historial: cambios de estado, vistos buenos y notas de seguimiento (no se borran ni se editan)
CREATE TABLE IF NOT EXISTS `td_solicitud_mercadeo_seguimiento` (
  `smseg_id` int NOT NULL AUTO_INCREMENT,
  `smer_id` int NOT NULL,
  `usu_id` int NOT NULL COMMENT 'Quién lo escribió',
  `smseg_tipo` varchar(10) NOT NULL COMMENT 'estado | nota | visto | llamada | edicion',
  `smseg_estado` varchar(12) DEFAULT NULL COMMENT 'Estado al que pasó',
  `smseg_texto` varchar(1000) DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`smseg_id`),
  KEY `ix_smseg_solicitud` (`smer_id`),
  CONSTRAINT `fk_smseg_solicitud` FOREIGN KEY (`smer_id`) REFERENCES `tm_solicitud_mercadeo` (`smer_id`),
  CONSTRAINT `fk_smseg_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 6. Otros solicitantes o teléfonos de respaldo de la misma institución
CREATE TABLE IF NOT EXISTS `td_solicitud_mercadeo_contacto` (
  `smco_id` int NOT NULL AUTO_INCREMENT,
  `smer_id` int NOT NULL,
  `smco_nombre` varchar(150) DEFAULT NULL,
  `smco_telefono` varchar(30) DEFAULT NULL,
  `est` int NOT NULL DEFAULT 1 COMMENT '0 = quitado al editar',
  PRIMARY KEY (`smco_id`),
  KEY `ix_smco_solicitud` (`smer_id`),
  CONSTRAINT `fk_smco_solicitud` FOREIGN KEY (`smer_id`) REFERENCES `tm_solicitud_mercadeo` (`smer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
