-- Documentos: compartir toda el área, una carpeta o un solo documento.
-- Ambas NULL = toda el área (como hasta ahora). Aplicar UNA vez en la nube (cuenta .root).
ALTER TABLE `td_documento_acceso` ADD COLUMN `acc_carpeta` varchar(80) DEFAULT NULL COMMENT 'Solo esta carpeta' AFTER `usu_id`;
ALTER TABLE `td_documento_acceso` ADD COLUMN `doca_id` int DEFAULT NULL COMMENT 'Solo este documento' AFTER `acc_carpeta`;
