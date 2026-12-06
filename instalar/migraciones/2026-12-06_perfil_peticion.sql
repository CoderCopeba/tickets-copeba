-- =====================================================================
-- Migración 2026-12-06: perfil completo, código de agencia y tickets "a petición de"
--  Solo AGREGA columnas (no borra ni cambia datos existentes).
--  - tm_sede.sede_codigo: número oficial de la agencia ("01", "02"…) para
--    formar el usuario: cp + código + iniciales (ej. cp01rdta).
--  - tm_usuario: nombre preferido, foto, correo personal, teléfono,
--    tema (claro/oscuro) y pantalla inicial.
--  - tm_ticket.usu_crea: quién lo registró cuando Informática lo crea a
--    petición de otra persona (usu_id = quien lo pidió, dueño del ticket).
--    NULL = lo creó el propio solicitante.
-- Aplicar una sola vez, como root, con bd_copeba_tickets seleccionada.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE `tm_sede`
  ADD COLUMN `sede_codigo` varchar(4) DEFAULT NULL AFTER `sede_nom`;
-- TiDB: el índice va en una sentencia aparte de la columna
ALTER TABLE `tm_sede` ADD UNIQUE KEY `uq_tm_sede_codigo` (`sede_codigo`);

-- TiDB: una columna por sentencia (AFTER solo puede apuntar a columnas que ya existen)
ALTER TABLE `tm_usuario` ADD COLUMN `usu_nom_pref` varchar(60) DEFAULT NULL AFTER `usu_ape`;
ALTER TABLE `tm_usuario` ADD COLUMN `usu_foto` varchar(80) DEFAULT NULL AFTER `usu_nom_pref`;
-- La foto se guarda en la base (JPEG de 256 px, ~20 KB) para que se vea en todas las computadoras;
-- usu_foto guarda su versión (fecha) para que el navegador la pueda guardar en caché.
ALTER TABLE `tm_usuario` ADD COLUMN `usu_foto_img` mediumblob DEFAULT NULL AFTER `usu_foto`;
ALTER TABLE `tm_usuario` ADD COLUMN `usu_correo_personal` varchar(150) DEFAULT NULL AFTER `usu_correo`;
ALTER TABLE `tm_usuario` ADD COLUMN `usu_telefono` varchar(30) DEFAULT NULL AFTER `usu_correo_personal`;
ALTER TABLE `tm_usuario` ADD COLUMN `usu_tema` varchar(10) NOT NULL DEFAULT 'claro' AFTER `usu_telefono`;
ALTER TABLE `tm_usuario` ADD COLUMN `usu_inicio` varchar(30) DEFAULT NULL AFTER `usu_tema`;

ALTER TABLE `tm_ticket`
  ADD COLUMN `usu_crea` int DEFAULT NULL AFTER `usu_id`;
ALTER TABLE `tm_ticket` ADD KEY `ix_tm_ticket_usu_crea` (`usu_crea`);
ALTER TABLE `tm_ticket` ADD CONSTRAINT `fk_tm_ticket_usu_crea` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`);
