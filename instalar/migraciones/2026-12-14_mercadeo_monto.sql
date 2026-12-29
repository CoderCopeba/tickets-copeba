-- =====================================================================
-- Migración 2026-12-14: monto de la donación en las solicitudes a Mercadeo.
--
--  Solo agrega una columna que puede quedar vacía; no cambia ni borra datos.
--  Compatible con TiDB y MySQL 8.
--  Aplicar UNA sola vez en la nube, con la cuenta .root, DESPUÉS de 2026-12-11_mercadeo.sql.
--  Si dice "Duplicate column name", ya estaba aplicada: no hay que hacer nada más.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE `tm_solicitud_mercadeo`
  ADD COLUMN `smer_monto` decimal(12,2) DEFAULT NULL COMMENT 'Donación: monto pedido en quetzales (NULL = en especie o sin monto)' AFTER `smer_apoyos`;
