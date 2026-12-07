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


SET FOREIGN_KEY_CHECKS = 1;
