-- =====================================================================
-- Migración 2026-12-07: hora exacta opcional en tareas y planificación
--  Solo AGREGA columnas (no borra ni cambia datos existentes).
--  - tm_tarea.tarea_hora: hora límite de la tarea (p. ej. una reunión a las 10:30).
--  - td_plan_actividad.act_hora: hora prevista de la actividad del plan.
--  NULL = sin hora (lo de siempre: solo el día).
-- Aplicar una sola vez, como root, con bd_copeba_tickets seleccionada.
-- TiDB: una columna por sentencia.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE `tm_tarea` ADD COLUMN `tarea_hora` time DEFAULT NULL AFTER `fech_limite`;
ALTER TABLE `td_plan_actividad` ADD COLUMN `act_hora` time DEFAULT NULL COMMENT 'Hora prevista (opcional)' AFTER `act_dia`;
