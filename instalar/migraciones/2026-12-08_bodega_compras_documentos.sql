-- =====================================================================
-- Migración 2026-12-08: archivos compartidos, documentos por área, bitácora,
-- notificaciones, bodegas, activos, compras, viáticos, vehículos y conexión remota.
--
--  Solo CREA tablas, AGREGA dos columnas y CARGA datos iniciales
--  (no borra ni cambia datos existentes). Compatible con TiDB y MySQL 8.
--  Aplicar una sola vez, como root, con bd_copeba_tickets seleccionada.
--
--  Idea general: ningún permiso queda fijo en el código por nombre de área.
--   - Bodegas: cada una pertenece a un ÁREA en una SEDE. La manejan el Responsable
--     y Suplente de esa área en esa sede, más las personas designadas.
--   - Revisión técnica de una compra: el área de la categoría (Informática revisa
--     cómputo; Mercadeo, promocionales).
--   - Los demás pasos (aprobar, Gerencia, comprar, liquidar) los hacen las personas
--     que el administrador asigne en tm_paso_encargado. Cuando exista Compras,
--     solo se le asigna su paso.
--   - Montos y límites en tm_config: se cambian sin tocar código.
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Configuración general (clave = valor)
-- ---------------------------------------------------------------------
CREATE TABLE `tm_config` (
  `cfg_clave` varchar(60) NOT NULL,
  `cfg_valor` varchar(200) NOT NULL,
  `cfg_descrip` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`cfg_clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `tm_config` (`cfg_clave`, `cfg_valor`, `cfg_descrip`) VALUES
('compra_jefe_agencia_max_unidad', '500', 'Q por unidad que puede aprobar el Jefe de Agencia sin Administración'),
('compra_jefe_agencia_max_total', '1500', 'Q del total que puede aprobar el Jefe de Agencia (además del tope por unidad)'),
('compra_gerencia_desde_total', '5000', 'Q del total de una compra desde el que también aprueba Gerencia'),
('activo_desde_valor', '500', 'Q por unidad desde el que un artículo se registra como activo'),
('remota_vence_segundos', '120', 'Segundos para aceptar una conexión remota antes de que venza');

-- Quién hace cada paso (personas asignadas por el administrador)
--   compra_aprobar   -> Gerente Administrativa y Financiera
--   compra_gerencia  -> Gerente General (compras grandes)
--   compra_comprar   -> quien compra físicamente (mañana: el área de Compras)
--   compra_liquidar  -> Contabilidad
--   viatico_liquidar -> Contabilidad
CREATE TABLE `tm_paso_encargado` (
  `pe_id` int NOT NULL AUTO_INCREMENT,
  `pe_paso` varchar(30) NOT NULL,
  `usu_id` int NOT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`pe_id`),
  UNIQUE KEY `uq_paso_usuario` (`pe_paso`, `usu_id`),
  CONSTRAINT `fk_pe_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 2. Archivos compartidos (dónde se guardan: ARCHIVOS_DESTINO del .env)
--    'bd' = en la base, en pedazos de 1 MB | 'local' = disco del servidor | 's3'
-- ---------------------------------------------------------------------
CREATE TABLE `tm_archivo` (
  `arch_id` int NOT NULL AUTO_INCREMENT,
  `arch_nombre` varchar(200) NOT NULL COMMENT 'Nombre original saneado, con extensión',
  `arch_mime` varchar(100) NOT NULL,
  `arch_tamano` bigint NOT NULL COMMENT 'Bytes',
  `arch_sha256` char(64) NOT NULL,
  `arch_destino` varchar(10) NOT NULL COMMENT 'bd | local | s3',
  `arch_ruta` varchar(300) DEFAULT NULL COMMENT 'Ruta o clave en local/s3; NULL en bd',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`arch_id`),
  KEY `ix_tm_archivo_crea` (`usu_crea`),
  CONSTRAINT `fk_tm_archivo_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_archivo_parte` (
  `arch_id` int NOT NULL,
  `parte_n` int NOT NULL COMMENT '0, 1, 2... en orden',
  `parte_datos` mediumblob NOT NULL,
  PRIMARY KEY (`arch_id`, `parte_n`),
  CONSTRAINT `fk_parte_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Adjuntos de tickets en el nuevo almacenamiento (NULL = adjunto antiguo en la carpeta local)
ALTER TABLE `td_documento` ADD COLUMN `arch_id` int DEFAULT NULL AFTER `doc_nom`;
ALTER TABLE `td_documento` ADD KEY `ix_td_documento_archivo` (`arch_id`);

-- ---------------------------------------------------------------------
-- 3. Documentos por área con versiones
--    Los ven el área (y sede), su jefatura y Gerencia General.
-- ---------------------------------------------------------------------
CREATE TABLE `tm_documento_area` (
  `doca_id` int NOT NULL AUTO_INCREMENT,
  `area_id` int NOT NULL,
  `sede_id` int DEFAULT NULL COMMENT 'Sede si el área existe por sede; NULL = toda el área',
  `doca_titulo` varchar(200) NOT NULL,
  `doca_descrip` varchar(500) DEFAULT NULL,
  `doca_carpeta` varchar(80) DEFAULT NULL COMMENT 'Agrupación libre: Facturas, Informes...',
  `ver_actual` int DEFAULT NULL COMMENT 'td_documento_version vigente',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_modi` datetime DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1' COMMENT '1 = vigente, 0 = eliminado (se conserva)',
  PRIMARY KEY (`doca_id`),
  KEY `ix_doca_area` (`area_id`, `sede_id`, `est`),
  CONSTRAINT `fk_doca_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_doca_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_doca_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_documento_version` (
  `ver_id` int NOT NULL AUTO_INCREMENT,
  `doca_id` int NOT NULL,
  `ver_numero` int NOT NULL,
  `arch_id` int NOT NULL,
  `ver_nota` varchar(300) DEFAULT NULL COMMENT 'Qué cambió',
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`ver_id`),
  UNIQUE KEY `uq_doca_version` (`doca_id`, `ver_numero`),
  CONSTRAINT `fk_ver_documento` FOREIGN KEY (`doca_id`) REFERENCES `tm_documento_area` (`doca_id`),
  CONSTRAINT `fk_ver_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`),
  CONSTRAINT `fk_ver_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 4. Bitácora de acciones importantes (solo la ve Informática) y notificaciones
--    NO se registran inicios de sesión correctos, búsquedas ni consultas.
-- ---------------------------------------------------------------------
CREATE TABLE `td_bitacora` (
  `bit_id` bigint NOT NULL AUTO_INCREMENT,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usu_id` int DEFAULT NULL COMMENT 'Quién (NULL = sin sesión, p. ej. login fallido)',
  `actor_real` int DEFAULT NULL COMMENT 'Administrador en "Ver como"',
  `bit_accion` varchar(40) NOT NULL COMMENT 'login_fallido, pass_cambiada, documento_subido...',
  `bit_entidad` varchar(30) DEFAULT NULL COMMENT 'usuario, documento, ticket, bodega, compra...',
  `bit_entidad_id` int DEFAULT NULL,
  `bit_detalle` varchar(300) DEFAULT NULL,
  `bit_ip` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`bit_id`),
  KEY `ix_bitacora_fecha` (`fech_crea`),
  KEY `ix_bitacora_usuario` (`usu_id`, `fech_crea`),
  KEY `ix_bitacora_accion` (`bit_accion`, `fech_crea`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_notificacion` (
  `noti_id` bigint NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL COMMENT 'Para quién',
  `noti_tipo` varchar(30) NOT NULL COMMENT 'compra_aprobar, stock_bajo, remota...',
  `noti_titulo` varchar(200) NOT NULL,
  `noti_texto` varchar(300) DEFAULT NULL,
  `noti_url` varchar(200) DEFAULT NULL COMMENT 'Pantalla a la que lleva',
  `noti_ref_id` int DEFAULT NULL,
  `noti_leida` tinyint NOT NULL DEFAULT '0',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_leida` datetime DEFAULT NULL,
  PRIMARY KEY (`noti_id`),
  KEY `ix_noti_usuario` (`usu_id`, `noti_leida`, `noti_id`),
  CONSTRAINT `fk_noti_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 5. Bodegas, artículos, existencias, movimientos, préstamos y activos
-- ---------------------------------------------------------------------
-- Categorías de artículos (distintas de tm_categoria, que es de tickets).
-- area_revisa_id: área que da la revisión técnica en una compra (NULL = ninguna).
CREATE TABLE `tm_categoria_articulo` (
  `catart_id` int NOT NULL AUTO_INCREMENT,
  `catart_nom` varchar(80) NOT NULL,
  `area_revisa_id` int DEFAULT NULL,
  `catart_presta` tinyint NOT NULL DEFAULT '0' COMMENT '1 = se presta y se devuelve (carpas, vallas)',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`catart_id`),
  UNIQUE KEY `uq_catart_nom` (`catart_nom`),
  CONSTRAINT `fk_catart_area` FOREIGN KEY (`area_revisa_id`) REFERENCES `tm_area` (`area_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `tm_categoria_articulo` (`catart_nom`, `area_revisa_id`, `catart_presta`) VALUES
('Papelería y útiles', NULL, 0),
('Suministros de impresión', (SELECT area_id FROM tm_area WHERE area_nom = 'Informática'), 0),
('Accesorios de cómputo', (SELECT area_id FROM tm_area WHERE area_nom = 'Informática'), 0),
('Equipo de cómputo', (SELECT area_id FROM tm_area WHERE area_nom = 'Informática'), 0),
('Mobiliario', NULL, 0),
('Limpieza e higiene', NULL, 0),
('Mantenimiento y ferretería', NULL, 0),
('Utilería', NULL, 0),
('Uniformes', NULL, 0),
('Promocionales', (SELECT area_id FROM tm_area WHERE area_nom = 'Mercadeo'), 0),
('Material publicitario', (SELECT area_id FROM tm_area WHERE area_nom = 'Mercadeo'), 1),
('Vehículos', NULL, 0),
('Otros', NULL, 0);

CREATE TABLE `tm_articulo` (
  `art_id` int NOT NULL AUTO_INCREMENT,
  `catart_id` int NOT NULL,
  `art_nom` varchar(150) NOT NULL,
  `art_unidad` varchar(20) NOT NULL DEFAULT 'unidad' COMMENT 'unidad, caja, resma, paquete...',
  `art_es_activo` tinyint NOT NULL DEFAULT '0' COMMENT '1 = cada unidad se registra como activo',
  `art_precio_ref` decimal(12,2) DEFAULT NULL COMMENT 'Último precio conocido',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`art_id`),
  UNIQUE KEY `uq_articulo_nom` (`art_nom`),
  KEY `ix_articulo_cat` (`catart_id`),
  CONSTRAINT `fk_articulo_cat` FOREIGN KEY (`catart_id`) REFERENCES `tm_categoria_articulo` (`catart_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bodega = área + sede (Informática en la central, Jefatura de Agencia en cada agencia...)
CREATE TABLE `tm_bodega` (
  `bod_id` int NOT NULL AUTO_INCREMENT,
  `bod_nom` varchar(120) NOT NULL,
  `area_id` int NOT NULL COMMENT 'Área dueña: su Responsable y Suplente la manejan',
  `sede_id` int NOT NULL,
  `bod_descrip` varchar(200) DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`bod_id`),
  UNIQUE KEY `uq_bodega_area_sede` (`area_id`, `sede_id`),
  CONSTRAINT `fk_bodega_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_bodega_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Personas designadas además del Responsable y Suplente
CREATE TABLE `td_bodega_encargado` (
  `bod_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`bod_id`, `usu_id`),
  CONSTRAINT `fk_be_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_be_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bodegas iniciales: una por agencia (Jefatura de Agencia, incluida la del primer piso
-- de la central), la de Informática y la de Gerencia y Administración en la central.
-- El administrador puede agregar o desactivar bodegas después.
INSERT INTO `tm_bodega` (`bod_nom`, `area_id`, `sede_id`)
SELECT CONCAT('Suministros · ', s.sede_nom), a.area_id, s.sede_id
FROM tm_sede s CROSS JOIN tm_area a
WHERE s.est = 1 AND s.sede_tipo IN ('central', 'agencia') AND a.area_nom = 'Jefatura de Agencia';

INSERT INTO `tm_bodega` (`bod_nom`, `area_id`, `sede_id`)
SELECT 'Tecnología (Informática)', a.area_id, s.sede_id
FROM tm_area a CROSS JOIN tm_sede s
WHERE a.area_nom = 'Informática' AND s.sede_tipo = 'central' AND s.est = 1;

INSERT INTO `tm_bodega` (`bod_nom`, `area_id`, `sede_id`)
SELECT 'Administración (uniformes y otros)', a.area_id, s.sede_id
FROM tm_area a CROSS JOIN tm_sede s
WHERE a.area_nom = 'Gerencia y Administración' AND s.sede_tipo = 'central' AND s.est = 1;

CREATE TABLE `td_existencia` (
  `bod_id` int NOT NULL,
  `art_id` int NOT NULL,
  `exi_cantidad` int NOT NULL DEFAULT '0',
  `exi_minimo` int NOT NULL DEFAULT '0' COMMENT 'Debajo de esto avisa que falta',
  PRIMARY KEY (`bod_id`, `art_id`),
  KEY `ix_existencia_articulo` (`art_id`),
  CONSTRAINT `fk_exi_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_exi_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Cada entrada o salida. mov_cantidad lleva signo (+ entra, - sale).
-- Tipos: entrada, salida, traslado_sale, traslado_entra, ajuste, prestamo, devolucion
CREATE TABLE `td_movimiento` (
  `mov_id` int NOT NULL AUTO_INCREMENT,
  `bod_id` int NOT NULL,
  `art_id` int NOT NULL,
  `mov_tipo` varchar(15) NOT NULL,
  `mov_cantidad` int NOT NULL,
  `mov_para_usu` int DEFAULT NULL COMMENT 'Salida: a quién se entregó',
  `mov_para_area` int DEFAULT NULL,
  `mov_bod_otra` int DEFAULT NULL COMMENT 'Traslado: la otra bodega',
  `tick_id` int DEFAULT NULL COMMENT 'Descontado desde un ticket',
  `sol_id` int DEFAULT NULL COMMENT 'Entrada por una compra',
  `mov_campania` varchar(120) DEFAULT NULL COMMENT 'Promocionales: campaña o evento',
  `mov_motivo` varchar(300) DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`mov_id`),
  KEY `ix_mov_bodega` (`bod_id`, `fech_crea`),
  KEY `ix_mov_articulo` (`art_id`),
  KEY `ix_mov_ticket` (`tick_id`),
  KEY `ix_mov_solicitud` (`sol_id`),
  CONSTRAINT `fk_mov_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_mov_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Préstamos (carpas, vallas): a quién, para qué y cuándo vuelve
CREATE TABLE `td_prestamo` (
  `pres_id` int NOT NULL AUTO_INCREMENT,
  `bod_id` int NOT NULL,
  `art_id` int NOT NULL,
  `pres_cantidad` int NOT NULL DEFAULT '1',
  `usu_resp` int NOT NULL COMMENT 'Quien se lo lleva',
  `pres_evento` varchar(200) NOT NULL,
  `fech_salida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_devolver` date DEFAULT NULL,
  `fech_devuelto` datetime DEFAULT NULL,
  `pres_estado_vuelta` varchar(300) DEFAULT NULL COMMENT 'Cómo volvió',
  `usu_crea` int NOT NULL,
  PRIMARY KEY (`pres_id`),
  KEY `ix_prestamo_abierto` (`bod_id`, `fech_devuelto`),
  CONSTRAINT `fk_pres_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_pres_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_pres_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Activos: de Q500 por unidad en adelante o con número de serie (lo que documenta Contabilidad)
CREATE TABLE `tm_activo` (
  `act_id` int NOT NULL AUTO_INCREMENT,
  `act_codigo` varchar(30) NOT NULL COMMENT 'Número de inventario',
  `art_id` int DEFAULT NULL,
  `act_descrip` varchar(200) NOT NULL,
  `act_serie` varchar(80) DEFAULT NULL,
  `act_valor` decimal(12,2) DEFAULT NULL,
  `usu_resp` int DEFAULT NULL COMMENT 'Quién lo tiene',
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `act_estado` varchar(12) NOT NULL DEFAULT 'en_uso' COMMENT 'en_uso | bodega | reparacion | baja | donado',
  `act_equipo` varchar(40) DEFAULT NULL COMMENT 'Nombre del equipo en la red, p. ej. PC-CONTA-04',
  `act_rustdesk_id` varchar(20) DEFAULT NULL COMMENT 'Equipos de cómputo: ID de RustDesk',
  `act_baja_destino` varchar(200) DEFAULT NULL COMMENT 'Donación: institución o escuela beneficiaria',
  `act_baja_motivo` varchar(500) DEFAULT NULL,
  `act_baja_acta` varchar(40) DEFAULT NULL COMMENT 'Número de acta de baja o donación',
  `usu_baja` int DEFAULT NULL,
  `fech_baja` datetime DEFAULT NULL,
  `sol_id` int DEFAULT NULL COMMENT 'Compra de la que viene',
  `arch_factura` int DEFAULT NULL,
  `fech_compra` date DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`act_id`),
  UNIQUE KEY `uq_activo_codigo` (`act_codigo`),
  KEY `ix_activo_resp` (`usu_resp`),
  KEY `ix_activo_sede` (`sede_id`, `area_id`),
  CONSTRAINT `fk_activo_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_activo_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_activo_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_activo_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 6. Solicitudes de compra
--  Estados: borrador, revision, por_aprobar, gerencia, aprobada, comprada,
--           recibida, liquidada, rechazada, devuelta
-- ---------------------------------------------------------------------
CREATE TABLE `tm_solicitud_compra` (
  `sol_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL COMMENT 'Quién la pide',
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `bod_id` int DEFAULT NULL COMMENT 'Bodega a la que entra lo comprado',
  `sol_motivo` text NOT NULL,
  `prio_id` int NOT NULL DEFAULT '2',
  `sol_estado` varchar(12) NOT NULL DEFAULT 'borrador',
  `sol_regularizar` tinyint NOT NULL DEFAULT '0' COMMENT '1 = ya se compró sin aprobación previa',
  `sol_total_est` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sol_total_real` decimal(12,2) DEFAULT NULL,
  `sol_factura_num` varchar(40) DEFAULT NULL COMMENT 'Serie y número de la factura',
  `sol_proveedor` varchar(150) DEFAULT NULL,
  `tick_id` int DEFAULT NULL COMMENT 'Ticket que la originó',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_modi` datetime DEFAULT NULL,
  PRIMARY KEY (`sol_id`),
  KEY `ix_sol_estado` (`sol_estado`, `sede_id`),
  KEY `ix_sol_usuario` (`usu_id`),
  CONSTRAINT `fk_sol_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_sol_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_sol_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_sol_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_sol_prioridad` FOREIGN KEY (`prio_id`) REFERENCES `tm_prioridad` (`prio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Renglones: un artículo de bodega o texto libre
CREATE TABLE `td_solicitud_renglon` (
  `ren_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `catart_id` int NOT NULL,
  `art_id` int DEFAULT NULL,
  `ren_descrip` varchar(200) NOT NULL,
  `ren_cantidad` int NOT NULL,
  `ren_precio_est` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Por unidad',
  `ren_precio_real` decimal(12,2) DEFAULT NULL,
  `ren_recibido` int NOT NULL DEFAULT '0',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`ren_id`),
  KEY `ix_ren_solicitud` (`sol_id`),
  CONSTRAINT `fk_ren_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_ren_categoria` FOREIGN KEY (`catart_id`) REFERENCES `tm_categoria_articulo` (`catart_id`),
  CONSTRAINT `fk_ren_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Proveedores frecuentes (para no escribirlos cada vez)
CREATE TABLE `tm_proveedor` (
  `prov_id` int NOT NULL AUTO_INCREMENT,
  `prov_nom` varchar(150) NOT NULL,
  `prov_nit` varchar(20) DEFAULT NULL,
  `prov_telefono` varchar(30) DEFAULT NULL,
  `prov_correo` varchar(150) DEFAULT NULL,
  `prov_nota` varchar(300) DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`prov_id`),
  UNIQUE KEY `uq_proveedor_nom` (`prov_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_cotizacion` (
  `cot_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `prov_id` int DEFAULT NULL,
  `cot_proveedor` varchar(150) NOT NULL,
  `cot_entrega` varchar(60) DEFAULT NULL COMMENT 'Tiempo de entrega: 24 horas, 5 días hábiles...',
  `cot_garantia` varchar(60) DEFAULT NULL,
  `cot_monto` decimal(12,2) NOT NULL,
  `cot_nota` varchar(300) DEFAULT NULL,
  `cot_recomendada` tinyint NOT NULL DEFAULT '0',
  `arch_id` int DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`cot_id`),
  KEY `ix_cot_solicitud` (`sol_id`),
  CONSTRAINT `fk_cot_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_cot_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Historial de la solicitud: cada paso, quién, qué decidió y por qué
CREATE TABLE `td_solicitud_paso` (
  `paso_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `paso` varchar(15) NOT NULL COMMENT 'enviada, revision, aprobacion, gerencia, compra, recepcion, liquidacion',
  `decision` varchar(12) NOT NULL COMMENT 'hecho, aprobado, rechazado, devuelto',
  `comentario` varchar(500) DEFAULT NULL,
  `usu_id` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`paso_id`),
  KEY `ix_paso_solicitud` (`sol_id`),
  CONSTRAINT `fk_paso_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_paso_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Facturas y otros archivos de la solicitud
CREATE TABLE `td_solicitud_archivo` (
  `sa_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `arch_id` int NOT NULL,
  `sa_tipo` varchar(12) NOT NULL DEFAULT 'factura' COMMENT 'factura | otro',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`sa_id`),
  KEY `ix_sa_solicitud` (`sol_id`),
  CONSTRAINT `fk_sa_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_sa_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 7. Viáticos: anticipo -> aprobación de la jefatura -> liquidación (Contabilidad)
--  Estados: solicitado, aprobado, rechazado, por_liquidar, liquidado
-- ---------------------------------------------------------------------
CREATE TABLE `tm_viatico` (
  `via_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL,
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `via_destino` varchar(150) NOT NULL,
  `via_motivo` varchar(500) NOT NULL,
  `via_personas` varchar(300) DEFAULT NULL COMMENT 'Quiénes viajan',
  `fech_salida` date NOT NULL,
  `fech_regreso` date NOT NULL,
  `via_anticipo` decimal(12,2) NOT NULL DEFAULT '0.00',
  `via_estado` varchar(12) NOT NULL DEFAULT 'solicitado',
  `act_id` int DEFAULT NULL COMMENT 'Actividad de planificación de la que viene',
  `usu_aprueba` int DEFAULT NULL,
  `fech_aprueba` datetime DEFAULT NULL,
  `via_comentario` varchar(500) DEFAULT NULL,
  `usu_liquida` int DEFAULT NULL,
  `fech_liquida` datetime DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`via_id`),
  KEY `ix_via_usuario` (`usu_id`),
  KEY `ix_via_estado` (`via_estado`),
  CONSTRAINT `fk_via_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_via_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_via_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_viatico_gasto` (
  `gas_id` int NOT NULL AUTO_INCREMENT,
  `via_id` int NOT NULL,
  `gas_tipo` varchar(15) NOT NULL COMMENT 'hospedaje, alimentacion, transporte, otro',
  `gas_descrip` varchar(200) DEFAULT NULL,
  `gas_monto` decimal(12,2) NOT NULL,
  `fech_gasto` date DEFAULT NULL,
  `arch_id` int DEFAULT NULL COMMENT 'Factura',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`gas_id`),
  KEY `ix_gasto_viatico` (`via_id`),
  CONSTRAINT `fk_gasto_viatico` FOREIGN KEY (`via_id`) REFERENCES `tm_viatico` (`via_id`),
  CONSTRAINT `fk_gasto_archivo` FOREIGN KEY (`arch_id`) REFERENCES `tm_archivo` (`arch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 8. Vehículos (opcional): gastos por placa
-- ---------------------------------------------------------------------
CREATE TABLE `tm_vehiculo` (
  `veh_id` int NOT NULL AUTO_INCREMENT,
  `veh_placa` varchar(15) NOT NULL,
  `veh_descrip` varchar(150) DEFAULT NULL COMMENT 'Marca, modelo, tipo',
  `sede_id` int DEFAULT NULL,
  `usu_resp` int DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`veh_id`),
  UNIQUE KEY `uq_vehiculo_placa` (`veh_placa`),
  CONSTRAINT `fk_veh_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_veh_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_vehiculo_gasto` (
  `vg_id` int NOT NULL AUTO_INCREMENT,
  `veh_id` int NOT NULL,
  `vg_tipo` varchar(15) NOT NULL COMMENT 'combustible, servicio, repuesto, otro',
  `vg_monto` decimal(12,2) NOT NULL,
  `vg_km` int DEFAULT NULL,
  `vg_fecha` date NOT NULL,
  `vg_descrip` varchar(200) DEFAULT NULL,
  `sol_id` int DEFAULT NULL,
  `arch_id` int DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`vg_id`),
  KEY `ix_vg_vehiculo` (`veh_id`, `vg_fecha`),
  CONSTRAINT `fk_vg_vehiculo` FOREIGN KEY (`veh_id`) REFERENCES `tm_vehiculo` (`veh_id`),
  CONSTRAINT `fk_vg_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
-- 9. Conexión remota (RustDesk) desde un ticket
--  Estados: pendiente, aceptada, rechazada, vencida, cancelada
--  Para aceptar, la persona escribe su contraseña del sistema.
-- ---------------------------------------------------------------------
ALTER TABLE `tm_usuario` ADD COLUMN `usu_rustdesk_id` varchar(20) DEFAULT NULL AFTER `usu_telefono`;

CREATE TABLE `td_conexion_remota` (
  `con_id` int NOT NULL AUTO_INCREMENT,
  `tick_id` int NOT NULL,
  `usu_tecnico` int NOT NULL,
  `usu_destino` int NOT NULL,
  `con_estado` varchar(10) NOT NULL DEFAULT 'pendiente',
  `con_rustdesk_id` varchar(20) DEFAULT NULL COMMENT 'Equipo al que se conecta',
  `con_ip_acepta` varchar(45) DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fech_respuesta` datetime DEFAULT NULL,
  PRIMARY KEY (`con_id`),
  KEY `ix_con_destino` (`usu_destino`, `con_estado`),
  KEY `ix_con_ticket` (`tick_id`),
  CONSTRAINT `fk_con_ticket` FOREIGN KEY (`tick_id`) REFERENCES `tm_ticket` (`tick_id`),
  CONSTRAINT `fk_con_tecnico` FOREIGN KEY (`usu_tecnico`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_con_destino` FOREIGN KEY (`usu_destino`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
