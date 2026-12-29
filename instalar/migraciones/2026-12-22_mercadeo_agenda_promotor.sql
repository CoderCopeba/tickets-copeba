-- =====================================================================
-- Migración 2026-12-22: agenda de promotores (Mercadeo).
--
--  El promotor anota cómo le fue en cada actividad donde lo asignaron:
--  estado (realizada, no realizada, reprogramada) y una observación.
--  Solo agrega columnas que pueden quedar vacías; no cambia ni borra datos.
--  Compatible con TiDB y MySQL 8.
--  Aplicar UNA sola vez en la nube, con la cuenta .root, DESPUÉS de 2026-12-14_mercadeo_monto.sql.
--  Si dice "Duplicate column name", ya estaba aplicada: no hay que hacer nada más.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE `td_solicitud_mercadeo_persona`
  ADD COLUMN `smpe_estado` varchar(12) DEFAULT NULL COMMENT 'Lo marca el promotor: realizada | no_realizada | reprogramada' AFTER `smpe_apoyo`;
ALTER TABLE `td_solicitud_mercadeo_persona`
  ADD COLUMN `smpe_obs` varchar(500) DEFAULT NULL COMMENT 'Observación del promotor sobre el estado' AFTER `smpe_estado`;
ALTER TABLE `td_solicitud_mercadeo_persona`
  ADD COLUMN `smpe_fech` datetime DEFAULT NULL COMMENT 'Cuándo lo marcó' AFTER `smpe_obs`;
