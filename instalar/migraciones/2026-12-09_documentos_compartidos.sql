-- Documentos por área: con quién más comparte un área sus documentos.
-- Por defecto solo los ve su área (y solo quien tenga el permiso "Usar Documentos").
-- El Responsable/Suplente del área o el Administrador del sistema agregan aquí a otras personas.
-- La app no borra filas: quitar = est 0. Aplicar UNA vez en la nube con la cuenta .root.

CREATE TABLE IF NOT EXISTS `td_documento_acceso` (
  `acc_id` int NOT NULL AUTO_INCREMENT,
  `area_id` int NOT NULL,
  `sede_id` int DEFAULT NULL COMMENT 'Sede si el área existe por sede; NULL = toda el área',
  `usu_id` int NOT NULL COMMENT 'Persona de fuera del área que puede ver',
  `acc_editar` tinyint NOT NULL DEFAULT '0' COMMENT '1 = también sube versiones',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`acc_id`),
  KEY `ix_acceso_usuario` (`usu_id`, `est`),
  KEY `ix_acceso_espacio` (`area_id`, `sede_id`, `est`),
  CONSTRAINT `fk_acceso_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_acceso_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_acceso_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
