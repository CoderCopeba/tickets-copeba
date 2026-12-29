-- Esquema de COPEBA TICKETS (estructura + catálogos; sin usuarios ni tickets)
-- Actualizado: 2026-11-25 (SLA, bitácora, sedes y áreas, contraseñas temporales, tareas por área, planificación, área/sede/cierre del ticket)
-- Compatible con MySQL 8 y con TiDB Cloud: utf8mb4_0900_ai_ci y SIN procedimientos almacenados.
-- Importar en una base vacía creada con CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci.
-- Tras importar: crear la primera cuenta Administrador con  php instalar/crear_admin.php

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `td_area_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `td_area_usuario` (
  `au_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL,
  `area_id` int NOT NULL,
  `sede_id` int NOT NULL,
  `fun_id` int NOT NULL DEFAULT '3',
  `au_puesto` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`au_id`),
  UNIQUE KEY `uq_area_usuario` (`usu_id`,`area_id`,`sede_id`),
  KEY `ix_area_usuario_area` (`area_id`,`sede_id`),
  KEY `fk_au_sede` (`sede_id`),
  KEY `fk_au_funcion` (`fun_id`),
  CONSTRAINT `fk_au_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_au_funcion` FOREIGN KEY (`fun_id`) REFERENCES `tm_funcion` (`fun_id`),
  CONSTRAINT `fk_au_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_au_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `td_documento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `td_documento` (
  `doc_id` int NOT NULL AUTO_INCREMENT,
  `tick_id` int NOT NULL,
  `tickd_id` int DEFAULT NULL,
  `doc_nom` varchar(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `fech_crea` datetime NOT NULL,
  `est` int NOT NULL,
  PRIMARY KEY (`doc_id`),
  KEY `ix_td_documento_ticket` (`tick_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `td_ticketdetalle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `td_ticketdetalle` (
  `tickd_id` int NOT NULL AUTO_INCREMENT,
  `tick_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `tickd_tipo` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'respuesta',
  `tickd_descrip` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `fech_crea` datetime NOT NULL,
  `est` int NOT NULL,
  PRIMARY KEY (`tickd_id`),
  KEY `ix_td_ticketdetalle_ticket` (`tick_id`,`fech_crea`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `td_usuario_evento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `td_usuario_evento` (
  `ue_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL,
  `actor_id` int DEFAULT NULL,
  `ue_evento` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `ue_detalle` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ue_id`),
  KEY `ix_usuario_evento` (`usu_id`,`fech_crea`),
  KEY `fk_ue_actor` (`actor_id`),
  CONSTRAINT `fk_ue_actor` FOREIGN KEY (`actor_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_ue_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Historial de cuentas: temporal generada, contraseña cambiada, etc.';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_area`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_area` (
  `area_id` int NOT NULL AUTO_INCREMENT,
  `area_nom` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `area_descrip` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `area_padre_id` int DEFAULT NULL,
  `area_cargo_id` int DEFAULT NULL,
  `area_estado` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'activa',
  `area_por_sede` tinyint NOT NULL DEFAULT '0',
  `area_atiende` tinyint NOT NULL DEFAULT '0',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`area_id`),
  UNIQUE KEY `uq_tm_area_nom` (`area_nom`),
  KEY `fk_tm_area_padre` (`area_padre_id`),
  KEY `fk_tm_area_cargo` (`area_cargo_id`),
  CONSTRAINT `fk_tm_area_cargo` FOREIGN KEY (`area_cargo_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_tm_area_padre` FOREIGN KEY (`area_padre_id`) REFERENCES `tm_area` (`area_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='area_por_sede=1: existe en cada agencia; area_atiende=1: recibe tickets';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_categoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_categoria` (
  `cat_id` int NOT NULL AUTO_INCREMENT,
  `cat_nom` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `est` int NOT NULL,
  PRIMARY KEY (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_funcion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_funcion` (
  `fun_id` int NOT NULL,
  `fun_nom` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `fun_descrip` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  PRIMARY KEY (`fun_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_prioridad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_prioridad` (
  `prio_id` int NOT NULL,
  `prio_nom` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `prio_descrip` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `prio_sla_horas` int NOT NULL DEFAULT '24',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`prio_id`),
  UNIQUE KEY `uq_tm_prioridad_nom` (`prio_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_rol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_rol` (
  `rol_id` int NOT NULL,
  `rol_nom` varchar(50) NOT NULL,
  PRIMARY KEY (`rol_id`),
  UNIQUE KEY `uq_tm_rol_nom` (`rol_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_sede`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_sede` (
  `sede_id` int NOT NULL AUTO_INCREMENT,
  `sede_nom` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `sede_codigo` varchar(4) DEFAULT NULL,
  `sede_tipo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'agencia',
  `sede_municipio` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `sede_departamento` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`sede_id`),
  UNIQUE KEY `uq_tm_sede_nom` (`sede_nom`),
  UNIQUE KEY `uq_tm_sede_codigo` (`sede_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_ticket`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_ticket` (
  `tick_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL,
  `usu_crea` int DEFAULT NULL,
  `cat_id` int NOT NULL,
  `prio_id` int NOT NULL DEFAULT '2',
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `tick_titulo` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tick_descrip` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tick_estado` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `fech_crea` datetime DEFAULT NULL,
  `usu_asig` int DEFAULT NULL,
  `fech_asig` datetime DEFAULT NULL,
  `fech_cierre` datetime DEFAULT NULL,
  `est` int NOT NULL,
  PRIMARY KEY (`tick_id`),
  KEY `fk_tm_ticket_prioridad` (`prio_id`),
  KEY `ix_tm_ticket_estado` (`tick_estado`,`usu_asig`),
  KEY `ix_tm_ticket_usuario` (`usu_id`),
  KEY `ix_tm_ticket_area` (`area_id`),
  KEY `ix_tm_ticket_sede` (`sede_id`),
  KEY `ix_tm_ticket_fechas` (`fech_crea`,`fech_cierre`),
  KEY `ix_tm_ticket_usu_crea` (`usu_crea`),
  CONSTRAINT `fk_tm_ticket_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_tm_ticket_prioridad` FOREIGN KEY (`prio_id`) REFERENCES `tm_prioridad` (`prio_id`),
  CONSTRAINT `fk_tm_ticket_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_tm_ticket_usu_crea` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tm_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_usuario` (
  `usu_id` int NOT NULL AUTO_INCREMENT,
  `usu_nom` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `usu_ape` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `usu_nom_pref` varchar(60) DEFAULT NULL,
  `usu_foto` varchar(80) DEFAULT NULL,
  `usu_foto_img` mediumblob DEFAULT NULL,
  `usu_usuario` varchar(30) NOT NULL,
  `usu_correo` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `usu_correo_personal` varchar(150) DEFAULT NULL,
  `usu_telefono` varchar(30) DEFAULT NULL,
  `usu_tema` varchar(10) NOT NULL DEFAULT 'claro',
  `usu_inicio` varchar(30) DEFAULT NULL,
  `usu_pass` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `usu_pass_temporal` tinyint NOT NULL DEFAULT '0',
  `usu_pass_expira` datetime DEFAULT NULL,
  `fech_pass` datetime DEFAULT NULL,
  `rol_id` int NOT NULL,
  `sede_id` int DEFAULT NULL,
  `fech_crea` datetime DEFAULT NULL,
  `fech_modi` datetime DEFAULT NULL,
  `fech_elim` datetime DEFAULT NULL,
  `est` int NOT NULL,
  PRIMARY KEY (`usu_id`),
  UNIQUE KEY `uq_tm_usuario_usu_usuario` (`usu_usuario`),
  KEY `fk_tm_usuario_rol` (`rol_id`),
  KEY `fk_tm_usuario_sede` (`sede_id`),
  CONSTRAINT `fk_tm_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `tm_rol` (`rol_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_tm_usuario_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tabla Mantenedor de Usuarios';
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Catálogos
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Tareas por área (migración 2026-11-25_tareas.sql)
CREATE TABLE `tm_tarea` (
  `tarea_id` int NOT NULL AUTO_INCREMENT,
  `area_id` int NOT NULL,
  `sede_id` int DEFAULT NULL COMMENT 'Sede de quien asigna si el área existe por sede; NULL = toda el área',
  `usu_crea` int NOT NULL,
  `prio_id` int NOT NULL DEFAULT '2',
  `tarea_titulo` varchar(200) COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tarea_descrip` longtext COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `fech_limite` date DEFAULT NULL,
  `tarea_hora` time DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1' COMMENT '1 = vigente, 0 = anulada',
  PRIMARY KEY (`tarea_id`),
  KEY `ix_tm_tarea_area` (`area_id`, `est`),
  KEY `ix_tm_tarea_crea` (`usu_crea`),
  CONSTRAINT `fk_tm_tarea_area` FOREIGN KEY (`area_id`) REFERENCES `tm_area` (`area_id`),
  CONSTRAINT `fk_tm_tarea_sede` FOREIGN KEY (`sede_id`) REFERENCES `tm_sede` (`sede_id`),
  CONSTRAINT `fk_tm_tarea_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_tm_tarea_prioridad` FOREIGN KEY (`prio_id`) REFERENCES `tm_prioridad` (`prio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_tarea_usuario` (
  `tu_id` int NOT NULL AUTO_INCREMENT,
  `tarea_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `tu_estado` varchar(12) COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'pendiente',
  `tu_entrega` text COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Comentario de quien entrega',
  `tu_observacion` text COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Observación de quien revisa',
  `fech_entrega` datetime DEFAULT NULL,
  `fech_revision` datetime DEFAULT NULL,
  PRIMARY KEY (`tu_id`),
  UNIQUE KEY `uq_tarea_usuario` (`tarea_id`, `usu_id`),
  KEY `ix_td_tarea_usuario_usu` (`usu_id`, `tu_estado`),
  CONSTRAINT `fk_tu_tarea` FOREIGN KEY (`tarea_id`) REFERENCES `tm_tarea` (`tarea_id`),
  CONSTRAINT `fk_tu_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Planificación semanal y mensual (migración 2026-11-26_planificacion.sql)
CREATE TABLE `tm_plan` (
  `plan_id` int NOT NULL AUTO_INCREMENT,
  `usu_id` int NOT NULL,
  `plan_tipo` varchar(6) COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'semana | mes',
  `fech_inicio` date NOT NULL COMMENT 'Lunes de la semana o día 1 del mes',
  `fech_fin` date NOT NULL,
  `plan_estado` varchar(10) COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'borrador' COMMENT 'borrador | entregado | revisado',
  `fech_entrega` datetime DEFAULT NULL,
  `plan_comentario` text COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Comentario de la jefatura',
  `usu_revisa` int DEFAULT NULL,
  `fech_revision` datetime DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uq_plan_periodo` (`usu_id`, `plan_tipo`, `fech_inicio`),
  KEY `ix_tm_plan_periodo` (`plan_tipo`, `fech_inicio`),
  CONSTRAINT `fk_tm_plan_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_tm_plan_revisa` FOREIGN KEY (`usu_revisa`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_plan_actividad` (
  `act_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `act_texto` varchar(300) COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `act_dia` date DEFAULT NULL COMMENT 'Día previsto (opcional), dentro del periodo',
  `act_hora` time DEFAULT NULL COMMENT 'Hora prevista (opcional)',
  `act_estado` varchar(12) COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente | hecho | no_cumplido | pospuesto',
  `act_justificacion` text COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `act_extra` tinyint NOT NULL DEFAULT '0' COMMENT '1 = agregada después de entregar el plan',
  `act_origen_id` int DEFAULT NULL COMMENT 'Actividad pospuesta de la que viene',
  `act_tick_id` int DEFAULT NULL COMMENT 'Ticket del que viene la actividad',
  `fech_cierre` datetime DEFAULT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`act_id`),
  KEY `ix_td_plan_actividad_plan` (`plan_id`, `est`),
  KEY `ix_td_plan_actividad_ticket` (`act_tick_id`),
  CONSTRAINT `fk_act_plan` FOREIGN KEY (`plan_id`) REFERENCES `tm_plan` (`plan_id`),
  CONSTRAINT `fk_act_origen` FOREIGN KEY (`act_origen_id`) REFERENCES `td_plan_actividad` (`act_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `tm_rol` (`rol_id`, `rol_nom`) VALUES (3,'Administrador del sistema');
INSERT INTO `tm_rol` (`rol_id`, `rol_nom`) VALUES (1,'Colaborador');

INSERT INTO `tm_categoria` (`cat_id`, `cat_nom`, `est`) VALUES (1,'Hardware',1);
INSERT INTO `tm_categoria` (`cat_id`, `cat_nom`, `est`) VALUES (2,'Software',1);
INSERT INTO `tm_categoria` (`cat_id`, `cat_nom`, `est`) VALUES (3,'Incidencia',1);
INSERT INTO `tm_categoria` (`cat_id`, `cat_nom`, `est`) VALUES (4,'Petición de Servicio',1);

INSERT INTO `tm_prioridad` (`prio_id`, `prio_nom`, `prio_descrip`, `prio_sla_horas`, `est`) VALUES (1,'Baja','Consulta o mejora; puede esperar',72,1);
INSERT INTO `tm_prioridad` (`prio_id`, `prio_nom`, `prio_descrip`, `prio_sla_horas`, `est`) VALUES (2,'Normal','No bloquea el trabajo',24,1);
INSERT INTO `tm_prioridad` (`prio_id`, `prio_nom`, `prio_descrip`, `prio_sla_horas`, `est`) VALUES (3,'Alta','Dificulta el trabajo de una persona o área',8,1);
INSERT INTO `tm_prioridad` (`prio_id`, `prio_nom`, `prio_descrip`, `prio_sla_horas`, `est`) VALUES (4,'Crítica','Detiene la atención a asociados o a toda una agencia',4,1);

INSERT INTO `tm_funcion` (`fun_id`, `fun_nom`, `fun_descrip`) VALUES (1,'Responsable','Encargado(a) del área o jefe(a) de agencia');
INSERT INTO `tm_funcion` (`fun_id`, `fun_nom`, `fun_descrip`) VALUES (2,'Suplente','Cubre al responsable en su ausencia');
INSERT INTO `tm_funcion` (`fun_id`, `fun_nom`, `fun_descrip`) VALUES (3,'Colaborador','Integrante del área (auxiliar, asesor, cajero, etc.)');
INSERT INTO `tm_funcion` (`fun_id`, `fun_nom`, `fun_descrip`) VALUES (4,'Pasante','Practicante temporal');

INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (1,'Sede Central Barraneché','central','Aldea Barraneché, Totonicapán','Totonicapán',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (2,'Agencia Totonicapán Central','agencia','Totonicapán','Totonicapán',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (3,'Agencia La Esperanza','agencia',NULL,NULL,1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (4,'Agencia La Concordia','agencia',NULL,NULL,1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (5,'Agencia Chimente','agencia',NULL,'Totonicapán',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (6,'Agencia San Rafael Pie de la Cuesta','agencia','San Rafael Pie de la Cuesta','San Marcos',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (7,'Agencia Soloma','agencia','San Pedro Soloma','Huehuetenango',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (8,'Agencia San Juan Ixcoy','agencia','San Juan Ixcoy','Huehuetenango',1);
INSERT INTO `tm_sede` (`sede_id`, `sede_nom`, `sede_tipo`, `sede_municipio`, `sede_departamento`, `est`) VALUES (9,'Supermercado Comunitario','supermercado',NULL,NULL,1);

INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (1,'Gerencia y Administración','Gerente general (dirige la parte administrativa), directivos y secretaría de administración',NULL,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (2,'Consejo de Administración','Órgano de gobierno de la cooperativa',NULL,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (3,'Cumplimiento','Oficial de cumplimiento, suplente y auxiliar',NULL,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (4,'Contabilidad','Contador(a) general, auxiliares y pasantes',NULL,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (5,'Jefatura de Agencia','Jefe(a) de cada agencia, incluida la de la sede central: Caja, Atención y Créditos',NULL,NULL,'activa',1,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (6,'Caja','Receptores pagadores',NULL,NULL,'activa',1,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (7,'Atención al Asociado','Secretaría y servicio al asociado',NULL,NULL,'activa',1,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (8,'Créditos','Asesores, oficial y administración de créditos',NULL,NULL,'activa',1,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (9,'Mercadeo','Promoción, imagen y eventos',NULL,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (10,'Informática','Soporte técnico, sistemas y equipos de cómputo',NULL,NULL,'activa',0,1,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (11,'Seguridad','Seguridad de instalaciones y valores',NULL,NULL,'activa',1,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (12,'Diseño','Diseño gráfico y material publicitario',9,NULL,'activa',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (13,'Bodega','Insumos, repuestos y almacén',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (14,'Compras','Adquisiciones y proveedores',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (15,'Recursos Humanos','Personal, contratación y capacitación',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (16,'Archivo','Resguardo de expedientes y documentos',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (17,'Auditoría Interna','Revisión y control interno',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (18,'Unidad de Riesgos','Gestión integral de riesgos',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (19,'Cobros','Recuperación de cartera',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (20,'Tesorería','Liquidez y manejo de fondos',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (21,'Asesoría Jurídica','Contratos, garantías y temas legales',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (22,'Servicios Generales','Mantenimiento, limpieza y vehículos',NULL,1,'planificada',0,0,1);
INSERT INTO `tm_area` (`area_id`, `area_nom`, `area_descrip`, `area_padre_id`, `area_cargo_id`, `area_estado`, `area_por_sede`, `area_atiende`, `est`) VALUES (23,'Comisión de Vigilancia','Órgano de control de la cooperativa',NULL,1,'planificada',0,0,1);

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ===== Agregado por la migración 2026-12-08 (bodega, compras, documentos) =====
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

-- ===== 2026-12-08_permisos_personales.sql =====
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

SET FOREIGN_KEY_CHECKS = 1;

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

-- Compras: comentarios en cada solicitud, enlace en las opciones/cotizaciones
-- y archivo del acta en las bajas de activos. Aplicar UNA vez en la nube (cuenta .root).

ALTER TABLE `td_cotizacion`
  ADD COLUMN `cot_enlace` varchar(500) DEFAULT NULL COMMENT 'Enlace de la tienda o del producto' AFTER `cot_nota`;

CREATE TABLE `td_solicitud_comentario` (
  `com_id` int NOT NULL AUTO_INCREMENT,
  `sol_id` int NOT NULL,
  `usu_id` int NOT NULL,
  `com_texto` varchar(1000) NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`com_id`),
  KEY `ix_com_solicitud` (`sol_id`),
  CONSTRAINT `fk_com_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`),
  CONSTRAINT `fk_com_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `tm_activo`
  ADD COLUMN `arch_acta` int DEFAULT NULL COMMENT 'Acta firmada (PDF o foto)' AFTER `act_baja_acta`;

-- Documentos: compartir toda el área, una carpeta o un solo documento.
-- Ambas NULL = toda el área (como hasta ahora). Aplicar UNA vez en la nube (cuenta .root).
ALTER TABLE `td_documento_acceso` ADD COLUMN `acc_carpeta` varchar(80) DEFAULT NULL COMMENT 'Solo esta carpeta' AFTER `usu_id`;
ALTER TABLE `td_documento_acceso` ADD COLUMN `doca_id` int DEFAULT NULL COMMENT 'Solo este documento' AFTER `acc_carpeta`;

-- 1) Folio propio de compras: SC-AAMMDD-NN (número del día). TiDB reparte los AUTO_INCREMENT
--    en bloques (por eso salían SC-0004 y luego SC-30001).
-- 2) Activos: datos de compra, depreciación y mantenimientos.
-- Solo agrega. Aplicar UNA vez en la nube (cuenta .root).

ALTER TABLE `tm_solicitud_compra` ADD COLUMN `sol_folio` varchar(16) DEFAULT NULL COMMENT 'SC-AAMMDD-NN' AFTER `sol_id`;
UPDATE `tm_solicitud_compra` s
  INNER JOIN (SELECT sol_id, CONCAT('SC-', DATE_FORMAT(fech_crea, '%y%m%d'), '-',
                     LPAD(ROW_NUMBER() OVER (PARTITION BY DATE(fech_crea) ORDER BY fech_crea, sol_id), 2, '0')) AS f
              FROM `tm_solicitud_compra`) x ON x.sol_id = s.sol_id
  SET s.sol_folio = x.f
  WHERE s.sol_folio IS NULL;
ALTER TABLE `tm_solicitud_compra` ADD UNIQUE KEY `uq_sol_folio` (`sol_folio`);

-- Porcentaje anual de depreciación por categoría (lo edita el administrador)
ALTER TABLE `tm_categoria_articulo` ADD COLUMN `catart_depreciacion` decimal(5,2) DEFAULT NULL COMMENT '% anual; NULL = no se deprecia';
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 33.33 WHERE `catart_nom` IN ('Equipo de cómputo', 'Accesorios de cómputo');
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 20.00 WHERE `catart_nom` IN ('Mobiliario', 'Vehículos', 'Utilería');
UPDATE `tm_categoria_articulo` SET `catart_depreciacion` = 25.00 WHERE `catart_nom` = 'Mantenimiento y ferretería';

ALTER TABLE `tm_activo` ADD COLUMN `catart_id` int DEFAULT NULL COMMENT 'Categoría (equipo de cómputo, mobiliario...)' AFTER `art_id`;
ALTER TABLE `tm_activo` ADD COLUMN `act_tipo` varchar(80) DEFAULT NULL COMMENT 'Impresora, laptop, escritorio...' AFTER `act_descrip`;
ALTER TABLE `tm_activo` ADD COLUMN `act_marca` varchar(80) DEFAULT NULL AFTER `act_tipo`;
ALTER TABLE `tm_activo` ADD COLUMN `act_modelo` varchar(80) DEFAULT NULL AFTER `act_marca`;
ALTER TABLE `tm_activo` ADD COLUMN `act_depreciacion` decimal(5,2) DEFAULT NULL COMMENT '% anual; NULL = el de su categoría' AFTER `act_valor`;
ALTER TABLE `tm_activo` ADD COLUMN `act_amortizable` tinyint NOT NULL DEFAULT '1' COMMENT '0 = no se deprecia (terrenos, obras de arte)' AFTER `act_depreciacion`;

CREATE TABLE `td_activo_mantenimiento` (
  `mant_id` int NOT NULL AUTO_INCREMENT,
  `act_id` int NOT NULL,
  `mant_fecha` date NOT NULL,
  `mant_tipo` varchar(20) NOT NULL DEFAULT 'preventivo' COMMENT 'preventivo | correctivo | mejora',
  `mant_descrip` varchar(500) NOT NULL,
  `mant_costo` decimal(12,2) DEFAULT NULL,
  `mant_proveedor` varchar(150) DEFAULT NULL,
  `usu_crea` int NOT NULL,
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`mant_id`),
  KEY `ix_mant_activo` (`act_id`),
  CONSTRAINT `fk_mant_activo` FOREIGN KEY (`act_id`) REFERENCES `tm_activo` (`act_id`),
  CONSTRAINT `fk_mant_usuario` FOREIGN KEY (`usu_crea`) REFERENCES `tm_usuario` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

-- ===== 2026-12-11_mercadeo.sql =====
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
  `smpe_estado` varchar(12) DEFAULT NULL COMMENT 'Lo marca el promotor: realizada | no_realizada | reprogramada',
  `smpe_obs` varchar(500) DEFAULT NULL COMMENT 'Observación del promotor sobre el estado',
  `smpe_fech` datetime DEFAULT NULL COMMENT 'Cuándo lo marcó',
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

-- 2026-12-14 · Inventario enlazado con Contabilidad
-- Artículos (se gastan): entran como GASTO ANTICIPADO y pasan a gasto al entregarse.
-- Activos (duran): activo fijo, se deprecian. Solo agrega; no borra ni cambia datos existentes.
-- Los códigos (cta_codigo) quedan vacíos hasta que Contabilidad dé los de su nomenclatura.

CREATE TABLE `tm_cuenta_contable` (
  `cta_id` int NOT NULL AUTO_INCREMENT,
  `cta_codigo` varchar(30) DEFAULT NULL COMMENT 'Código en la nomenclatura de Contabilidad',
  `cta_nom` varchar(120) NOT NULL,
  `cta_tipo` varchar(15) NOT NULL COMMENT 'anticipado | activo_fijo | gasto',
  `cta_gasto` varchar(120) DEFAULT NULL COMMENT 'Cuenta de gasto a la que pasa al consumirse o depreciarse',
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`cta_id`),
  UNIQUE KEY `uq_cuenta_nom` (`cta_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `tm_cuenta_contable` (`cta_nom`, `cta_tipo`, `cta_gasto`) VALUES
('Gastos anticipados: papelería y útiles', 'anticipado', 'Papelería y útiles consumidos'),
('Gastos anticipados: suministros de cómputo e impresión', 'anticipado', 'Suministros de cómputo consumidos'),
('Gastos anticipados: limpieza', 'anticipado', 'Limpieza e higiene'),
('Gastos anticipados: materiales y repuestos', 'anticipado', 'Reparaciones y mantenimiento'),
('Gastos anticipados: uniformes', 'anticipado', 'Uniformes del personal'),
('Gastos anticipados: publicidad y promocionales', 'anticipado', 'Publicidad y propaganda'),
('Gastos anticipados: otros', 'anticipado', 'Otros gastos'),
('Gasto directo (uso inmediato)', 'gasto', NULL),
('Equipo de cómputo', 'activo_fijo', 'Depreciación equipo de cómputo'),
('Mobiliario y equipo', 'activo_fijo', 'Depreciación mobiliario y equipo'),
('Vehículos', 'activo_fijo', 'Depreciación vehículos'),
('Herramientas', 'activo_fijo', 'Depreciación herramientas'),
('Otros activos fijos', 'activo_fijo', 'Depreciación otros activos');

ALTER TABLE `tm_categoria_articulo` ADD COLUMN `cta_articulo` int DEFAULT NULL COMMENT 'Cuenta sugerida para artículos';
ALTER TABLE `tm_categoria_articulo` ADD COLUMN `cta_activo` int DEFAULT NULL COMMENT 'Cuenta sugerida para activos';
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: papelería y útiles') WHERE `catart_nom` IN ('Papelería y útiles');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: suministros de cómputo e impresión') WHERE `catart_nom` IN ('Suministros de impresión', 'Accesorios de cómputo');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: limpieza') WHERE `catart_nom` IN ('Limpieza e higiene');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: materiales y repuestos') WHERE `catart_nom` IN ('Mantenimiento y ferretería');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: uniformes') WHERE `catart_nom` IN ('Uniformes');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: publicidad y promocionales') WHERE `catart_nom` IN ('Promocionales', 'Material publicitario');
UPDATE `tm_categoria_articulo` SET `cta_articulo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Gastos anticipados: otros') WHERE `catart_nom` IN ('Utilería', 'Otros');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Equipo de cómputo') WHERE `catart_nom` IN ('Equipo de cómputo');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Mobiliario y equipo') WHERE `catart_nom` IN ('Mobiliario');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Vehículos') WHERE `catart_nom` IN ('Vehículos');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Herramientas') WHERE `catart_nom` IN ('Mantenimiento y ferretería');
UPDATE `tm_categoria_articulo` SET `cta_activo` = (SELECT `cta_id` FROM `tm_cuenta_contable` WHERE `cta_nom` = 'Otros activos fijos') WHERE `catart_nom` IN ('Utilería', 'Material publicitario', 'Otros');

ALTER TABLE `td_movimiento` ADD COLUMN `cta_id` int DEFAULT NULL COMMENT 'Cuenta contable';
ALTER TABLE `td_movimiento` ADD COLUMN `mov_costo` decimal(12,2) DEFAULT NULL COMMENT 'Costo por unidad';
ALTER TABLE `td_movimiento` ADD COLUMN `mov_proveedor` varchar(120) DEFAULT NULL;
ALTER TABLE `td_movimiento` ADD COLUMN `mov_factura` varchar(40) DEFAULT NULL;
ALTER TABLE `td_movimiento` ADD COLUMN `mov_fech_compra` date DEFAULT NULL;

ALTER TABLE `tm_activo` ADD COLUMN `bod_id` int DEFAULT NULL COMMENT 'Bodega donde está guardado; NULL = no está en bodega';
ALTER TABLE `tm_activo` ADD COLUMN `cta_id` int DEFAULT NULL COMMENT 'Cuenta contable';
ALTER TABLE `tm_activo` ADD COLUMN `act_condicion` varchar(12) NOT NULL DEFAULT 'bueno' COMMENT 'nuevo | bueno | regular | malo | danado';
ALTER TABLE `tm_activo` ADD COLUMN `act_datos` json DEFAULT NULL COMMENT 'Datos propios de la categoría: placa, color, papeles, RAM...';
ALTER TABLE `tm_activo` ADD COLUMN `act_proveedor` varchar(120) DEFAULT NULL;
ALTER TABLE `tm_activo` ADD COLUMN `act_factura` varchar(40) DEFAULT NULL;
ALTER TABLE `tm_activo` ADD COLUMN `act_baja_causa` varchar(20) DEFAULT NULL COMMENT 'danado | perdido | robado | obsoleto | vendido | otro';
ALTER TABLE `tm_activo` ADD COLUMN `act_baja_valor` decimal(12,2) DEFAULT NULL COMMENT 'Valor contable que tenía al darse de baja';

-- 2026-12-14 · Requerimientos: un área pide lo que hay en bodega
-- solicitado -> autorizado -> entregado -> recibido   (o rechazado / cancelado)
-- Solo agrega tablas. Lo que falte al entregar pasa a una solicitud de compra (sol_id).

CREATE TABLE `tm_requerimiento` (
  `req_id` int NOT NULL AUTO_INCREMENT,
  `req_folio` varchar(20) DEFAULT NULL COMMENT 'RQ-AAMMDD-NN',
  `usu_id` int NOT NULL COMMENT 'Quién lo pide',
  `area_id` int DEFAULT NULL,
  `sede_id` int DEFAULT NULL,
  `bod_id` int NOT NULL COMMENT 'Bodega a la que se pide',
  `usu_resp` int NOT NULL COMMENT 'Quien recibe y queda como responsable',
  `req_motivo` varchar(500) DEFAULT NULL,
  `req_estado` varchar(12) NOT NULL DEFAULT 'solicitado' COMMENT 'solicitado | autorizado | entregado | recibido | rechazado | cancelado',
  `req_nota` varchar(500) DEFAULT NULL COMMENT 'Motivo del rechazo u observación de la entrega',
  `usu_autoriza` int DEFAULT NULL,
  `fech_autoriza` datetime DEFAULT NULL,
  `usu_entrega` int DEFAULT NULL,
  `fech_entrega` datetime DEFAULT NULL,
  `usu_recibe` int DEFAULT NULL,
  `fech_recibe` datetime DEFAULT NULL,
  `sol_id` int DEFAULT NULL COMMENT 'Solicitud de compra de lo que faltó',
  `fech_crea` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`req_id`),
  UNIQUE KEY `uq_req_folio` (`req_folio`),
  KEY `ix_req_usuario` (`usu_id`),
  KEY `ix_req_bodega` (`bod_id`, `req_estado`),
  KEY `ix_req_sede` (`sede_id`, `req_estado`),
  CONSTRAINT `fk_req_usuario` FOREIGN KEY (`usu_id`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_req_resp` FOREIGN KEY (`usu_resp`) REFERENCES `tm_usuario` (`usu_id`),
  CONSTRAINT `fk_req_bodega` FOREIGN KEY (`bod_id`) REFERENCES `tm_bodega` (`bod_id`),
  CONSTRAINT `fk_req_solicitud` FOREIGN KEY (`sol_id`) REFERENCES `tm_solicitud_compra` (`sol_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `td_requerimiento_renglon` (
  `rr_id` int NOT NULL AUTO_INCREMENT,
  `req_id` int NOT NULL,
  `art_id` int DEFAULT NULL COMMENT 'NULL = no está en el catálogo',
  `catart_id` int NOT NULL,
  `rr_descrip` varchar(150) NOT NULL,
  `rr_pedida` int NOT NULL,
  `rr_autorizada` int DEFAULT NULL,
  `rr_entregada` int DEFAULT NULL,
  `est` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`rr_id`),
  KEY `ix_rr_requerimiento` (`req_id`),
  CONSTRAINT `fk_rr_requerimiento` FOREIGN KEY (`req_id`) REFERENCES `tm_requerimiento` (`req_id`),
  CONSTRAINT `fk_rr_articulo` FOREIGN KEY (`art_id`) REFERENCES `tm_articulo` (`art_id`),
  CONSTRAINT `fk_rr_categoria` FOREIGN KEY (`catart_id`) REFERENCES `tm_categoria_articulo` (`catart_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
