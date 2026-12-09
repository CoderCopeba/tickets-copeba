-- Permisos personalizados por persona (pantalla "Permisos", solo Administrador del sistema).
-- Cada persona tiene una BASE que viene de su área (p. ej. Informática atiende tickets,
-- Responsable/Suplente de Jefatura de Agencia aprueba compras pequeñas de su sede).
-- Aquí solo se guardan las DIFERENCIAS con esa base:
--   perm_valor = 1  -> se le da aunque su área no lo traiga
--   perm_valor = 0  -> se le quita aunque su área lo traiga
--   perm_valor NULL -> sin ajuste (vuelve a la base; la app no borra filas)
-- Reemplaza a tm_paso_encargado (que queda sin uso; no se borra).
-- Aplicar UNA vez en la nube con la cuenta .root.

CREATE TABLE IF NOT EXISTS `td_permiso_usuario` (
  `usu_id` int NOT NULL,
  `perm_clave` varchar(30) NOT NULL COMMENT 'Clave de config/permisos.php',
  `perm_valor` tinyint DEFAULT NULL COMMENT '1 = dar, 0 = quitar, NULL = como su área',
  `usu_crea` int DEFAULT NULL COMMENT 'Administrador que lo asignó',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`usu_id`, `perm_clave`),
  KEY `ix_permiso_clave` (`perm_clave`, `perm_valor`),
  CONSTRAINT `fk_permiso_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Los encargados de pasos de compra que ya existieran pasan a ser permisos personales
INSERT IGNORE INTO `td_permiso_usuario` (`usu_id`, `perm_clave`, `perm_valor`)
SELECT pe.usu_id,
       CASE pe.pe_paso WHEN 'compra_aprobar' THEN 'compras_aprobar' WHEN 'compra_gerencia' THEN 'compras_gerencia'
                       WHEN 'compra_comprar' THEN 'compras_comprar' WHEN 'compra_liquidar' THEN 'compras_liquidar'
                       ELSE 'viaticos_liquidar' END, 1
FROM `tm_paso_encargado` pe WHERE pe.est = 1;
