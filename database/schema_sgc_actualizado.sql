-- ============================================================================
-- BASE DE DATOS: SISTEMA INTEGRADO DE GESTIÓN DE CALIDAD (SGC) - ERP SENA
-- ============================================================================
-- Motor: MySQL 8.0+ / MariaDB 10.4+
-- Charset: utf8mb4 / Collation: utf8mb4_unicode_ci
-- Descripción: Esquema relacional completo, normalizado y optimizado con llaves
--              foráneas, restricciones de integridad, índices de alto rendimiento
--              y soporte para trazabilidad / auditoría inmutable.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';

-- ============================================================================
-- SECCIÓN 1: NÚCLEO UNIFICADO (SEGURIDAD, AUTENTICACIÓN Y AUDITORÍA)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tabla: roles
-- Catálogo de roles del sistema (ej: admin, resp_calidad, lider_area)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id`          TINYINT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(60)         NOT NULL,
  `slug`        VARCHAR(60)         NOT NULL,
  `descripcion` TEXT                NULL,
  `creado_en`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_nombre_unique` (`nombre`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: permisos
-- Acciones granulares asignables por módulo del ERP
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `permisos`;
CREATE TABLE `permisos` (
  `id`          SMALLINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `modulo`      VARCHAR(60)         NOT NULL,
  `accion`      VARCHAR(60)         NOT NULL,
  `descripcion` VARCHAR(255)        NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permisos_modulo_accion_unique` (`modulo`, `accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: rol_permisos
-- Tabla asociativa N:M entre roles y permisos
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `rol_permisos`;
CREATE TABLE `rol_permisos` (
  `rol_id`     TINYINT UNSIGNED     NOT NULL,
  `permiso_id` SMALLINT UNSIGNED    NOT NULL,
  PRIMARY KEY (`rol_id`, `permiso_id`),
  KEY `idx_rol_permisos_permiso` (`permiso_id`),
  CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: usuarios
-- Cuentas de usuario de la plataforma y núcleo unificado
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id`                  INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `nombre_completo`     VARCHAR(120)        NOT NULL,
  `documento_identidad` VARCHAR(20)         NULL,
  `nombre_usuario`      VARCHAR(60)         NOT NULL,
  `correo`              VARCHAR(120)        NOT NULL,
  `telefono`            VARCHAR(20)         NULL,
  `password_hash`       VARCHAR(255)        NOT NULL,
  `rol_id`              TINYINT UNSIGNED    NOT NULL,
  `activo`              TINYINT(1)          NOT NULL DEFAULT 1,
  `intentos_fallidos`   TINYINT UNSIGNED    NOT NULL DEFAULT 0,
  `bloqueado_hasta`     TIMESTAMP           NULL DEFAULT NULL,
  `ultimo_acceso`       TIMESTAMP           NULL DEFAULT NULL,
  `creado_por`          INT UNSIGNED        NULL DEFAULT NULL,
  `remember_token`      VARCHAR(100)        NULL DEFAULT NULL,
  `creado_en`           TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuarios_nombre_usuario_unique` (`nombre_usuario`),
  UNIQUE KEY `usuarios_correo_unique` (`correo`),
  UNIQUE KEY `usuarios_documento_unique` (`documento_identidad`),
  KEY `idx_usuarios_rol` (`rol_id`),
  KEY `idx_usuarios_creador` (`creado_por`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_usuarios_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: sesiones
-- Control y rastreo de sesiones activas en la aplicación
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `sesiones`;
CREATE TABLE `sesiones` (
  `id`          CHAR(64)            NOT NULL,
  `usuario_id`  INT UNSIGNED        NOT NULL,
  `ip_address`  VARCHAR(45)         NULL,
  `user_agent`  VARCHAR(255)        NULL,
  `creado_en`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expira_en`   TIMESTAMP           NOT NULL,
  `cerrado_en`  TIMESTAMP           NULL DEFAULT NULL,
  `activa`      TINYINT(1)          NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_sesiones_usuario` (`usuario_id`),
  CONSTRAINT `fk_sesiones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: notificaciones
-- Sistema de alertas y notificaciones del usuario (campanita multi-módulo)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE `notificaciones` (
  `id`          INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `usuario_id`  INT UNSIGNED        NOT NULL,
  `modulo`      VARCHAR(50)         NOT NULL DEFAULT 'SGC',
  `tipo`        VARCHAR(40)         NOT NULL,
  `titulo`      VARCHAR(150)        NOT NULL,
  `mensaje`     TEXT                NOT NULL,
  `entidad`     VARCHAR(60)         NULL,
  `entidad_id`  INT UNSIGNED        NULL,
  `leida`       TINYINT(1)          NOT NULL DEFAULT 0,
  `leida_en`    TIMESTAMP           NULL DEFAULT NULL,
  `creado_en`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_mod_leida` (`usuario_id`, `modulo`, `leida`, `creado_en`),
  KEY `idx_notificaciones_entidad` (`entidad`, `entidad_id`),
  CONSTRAINT `fk_notificaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: bitacora
-- Registro centralizado de auditoría y eventos del sistema
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bitacora`;
CREATE TABLE `bitacora` (
  `id`               BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `usuario_id`       INT UNSIGNED        NULL,
  `modulo`           VARCHAR(60)         NOT NULL,
  `accion`           VARCHAR(40)         NOT NULL,
  `entidad`          VARCHAR(60)         NULL,
  `entidad_id`       INT UNSIGNED        NULL,
  `descripcion`      TEXT                NOT NULL,
  `datos_anteriores` JSON                NULL,
  `datos_nuevos`     JSON                NULL,
  `ip_address`       VARCHAR(45)         NULL,
  `user_agent`       VARCHAR(255)        NULL,
  `resultado`        VARCHAR(15)         NOT NULL DEFAULT 'exitoso',
  `registrado_en`    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bitacora_usuario` (`usuario_id`),
  KEY `idx_bitacora_modulo` (`modulo`),
  KEY `idx_bitacora_modulo_fecha` (`modulo`, `registrado_en`),
  CONSTRAINT `fk_bitacora_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECCIÓN 2: ESTRUCTURA ORGANIZACIONAL Y PARÁMETROS SGC
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tabla: procesos
-- Macroprocesos y procesos del mapa de procesos del SGC
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `procesos`;
CREATE TABLE `procesos` (
  `id`          SMALLINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `codigo`      VARCHAR(20)         NOT NULL,
  `nombre`      VARCHAR(120)        NOT NULL,
  `descripcion` TEXT                NULL,
  `activo`      TINYINT(1)          NOT NULL DEFAULT 1,
  `creado_en`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `procesos_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: areas
-- Áreas funcionales subordinadas a los procesos del SGC
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `areas`;
CREATE TABLE `areas` (
  `id`          SMALLINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `codigo`      VARCHAR(20)         NOT NULL,
  `nombre`      VARCHAR(120)        NOT NULL,
  `proceso_id`  SMALLINT UNSIGNED   NULL,
  `activo`      TINYINT(1)          NOT NULL DEFAULT 1,
  `creado_en`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `areas_codigo_unique` (`codigo`),
  KEY `idx_areas_proceso` (`proceso_id`),
  CONSTRAINT `fk_areas_proceso` FOREIGN KEY (`proceso_id`) REFERENCES `procesos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: tipos_documento
-- Tipología documental (Manual, Procedimiento, Guía, Formato, etc.)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `tipos_documento`;
CREATE TABLE `tipos_documento` (
  `id`          TINYINT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `codigo`      VARCHAR(20)         NOT NULL,
  `nombre`      VARCHAR(80)         NOT NULL,
  `descripcion` VARCHAR(255)        NULL,
  `activo`      TINYINT(1)          NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipos_documento_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECCIÓN 3: GESTIÓN DOCUMENTAL (DOCUMENTOS, VERSIONES Y ESTADOS)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tabla: documentos
-- Maestro de documentos del SGC (estado: borrador, en_revision, vigente, obsoleto)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `documentos`;
CREATE TABLE `documentos` (
  `id`                     INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `codigo`                 VARCHAR(30)         NOT NULL,
  `nombre`                 VARCHAR(200)        NOT NULL,
  `descripcion`            TEXT                NULL,
  `proceso_id`             SMALLINT UNSIGNED   NOT NULL,
  `area_id`                SMALLINT UNSIGNED   NOT NULL,
  `tipo_doc_id`            TINYINT UNSIGNED    NOT NULL,
  `responsable_id`         INT UNSIGNED        NOT NULL,
  `estado`                 VARCHAR(20)         NOT NULL DEFAULT 'borrador',
  `fecha_elaboracion`      DATE                NOT NULL,
  `fecha_proxima_revision` DATE                NULL,
  `fecha_publicacion`      TIMESTAMP           NULL DEFAULT NULL,
  `fecha_obsolescencia`    TIMESTAMP           NULL DEFAULT NULL,
  `creado_por`             INT UNSIGNED        NOT NULL,
  `creado_en`              TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`         TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `documentos_codigo_unique` (`codigo`),
  KEY `idx_documentos_proceso` (`proceso_id`),
  KEY `idx_documentos_area` (`area_id`),
  KEY `idx_documentos_tipo` (`tipo_doc_id`),
  KEY `idx_documentos_responsable` (`responsable_id`),
  KEY `idx_documentos_creador` (`creado_por`),
  KEY `idx_documentos_estado` (`estado`),
  KEY `idx_documentos_estado_proceso` (`estado`, `proceso_id`),
  KEY `idx_documentos_prox_revision` (`estado`, `fecha_proxima_revision`),
  KEY `idx_documentos_fecha_pub` (`fecha_publicacion`),
  CONSTRAINT `fk_documentos_proceso` FOREIGN KEY (`proceso_id`) REFERENCES `procesos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_area` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_tipo` FOREIGN KEY (`tipo_doc_id`) REFERENCES `tipos_documento` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_responsable` FOREIGN KEY (`responsable_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: versiones_doc
-- Control de versiones, historial de cambios y almacenamiento físico de archivos
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `versiones_doc`;
CREATE TABLE `versiones_doc` (
  `id`                  INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `documento_id`        INT UNSIGNED        NOT NULL,
  `numero_version`      VARCHAR(20)         NOT NULL,
  `descripcion_cambio`  TEXT                NOT NULL,
  `archivo_ruta`        VARCHAR(500)        NOT NULL,
  `archivo_nombre`      VARCHAR(255)        NOT NULL,
  `archivo_tamano_kb`   INT UNSIGNED        NULL,
  `archivo_formato`     VARCHAR(10)         NOT NULL DEFAULT 'pdf',
  `estado`              VARCHAR(20)         NOT NULL DEFAULT 'borrador',
  `publicado_por`       INT UNSIGNED        NULL,
  `fecha_publicacion`   TIMESTAMP           NULL DEFAULT NULL,
  `fecha_obsolescencia` TIMESTAMP           NULL DEFAULT NULL,
  `creado_por`          INT UNSIGNED        NOT NULL,
  `creado_en`           TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `versiones_doc_documento_version_unique` (`documento_id`, `numero_version`),
  KEY `idx_versiones_publicador` (`publicado_por`),
  KEY `idx_versiones_creador` (`creado_por`),
  KEY `idx_versiones_estado_pub` (`estado`, `fecha_publicacion`),
  KEY `idx_versiones_doc_estado` (`documento_id`, `estado`),
  CONSTRAINT `fk_versiones_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_versiones_publicador` FOREIGN KEY (`publicado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_versiones_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: historial_estados
-- Línea de tiempo cronológica de transiciones de estado de un documento
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `historial_estados`;
CREATE TABLE `historial_estados` (
  `id`              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `documento_id`    INT UNSIGNED        NOT NULL,
  `version_id`      INT UNSIGNED        NULL,
  `estado_anterior` VARCHAR(20)         NULL,
  `estado_nuevo`    VARCHAR(20)         NOT NULL,
  `observaciones`   TEXT                NULL,
  `cambiado_por`    INT UNSIGNED        NOT NULL,
  `cambiado_en`     TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_historial_documento` (`documento_id`),
  KEY `idx_historial_version` (`version_id`),
  KEY `idx_historial_usuario` (`cambiado_por`),
  CONSTRAINT `fk_historial_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_version` FOREIGN KEY (`version_id`) REFERENCES `versiones_doc` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`cambiado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: listado_maestro
-- Registro del Listado Maestro de Documentos Vigentes (Norma ISO 9001)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `listado_maestro`;
CREATE TABLE `listado_maestro` (
  `id`            INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `documento_id`  INT UNSIGNED        NOT NULL,
  `version_id`    INT UNSIGNED        NOT NULL,
  `proceso_id`    SMALLINT UNSIGNED   NOT NULL,
  `publicado_por` INT UNSIGNED        NOT NULL,
  `fecha_pub`     TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo`        TINYINT(1)          NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `listado_maestro_documento_unique` (`documento_id`),
  KEY `idx_listado_version` (`version_id`),
  KEY `idx_listado_proceso` (`proceso_id`),
  KEY `idx_listado_publicador` (`publicado_por`),
  CONSTRAINT `fk_listado_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_listado_version` FOREIGN KEY (`version_id`) REFERENCES `versiones_doc` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_listado_proceso` FOREIGN KEY (`proceso_id`) REFERENCES `procesos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_listado_publicador` FOREIGN KEY (`publicado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: documentos_frecuentes
-- Métricas de uso y accesos rápidos personalizados por usuario
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `documentos_frecuentes`;
CREATE TABLE `documentos_frecuentes` (
  `id`            INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `usuario_id`    INT UNSIGNED        NOT NULL,
  `documento_id`  INT UNSIGNED        NOT NULL,
  `total_accesos` INT UNSIGNED        NOT NULL DEFAULT 1,
  `ultimo_acceso` TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_doc_frecuentes_usuario_doc` (`usuario_id`, `documento_id`),
  KEY `idx_doc_frecuentes_documento` (`documento_id`),
  CONSTRAINT `fk_doc_frecuentes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_doc_frecuentes_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: alertas_revision
-- Notificaciones preventivas para documentos próximos a vencer
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `alertas_revision`;
CREATE TABLE `alertas_revision` (
  `id`             INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `documento_id`   INT UNSIGNED        NOT NULL,
  `version_id`     INT UNSIGNED        NOT NULL,
  `dias_restantes` TINYINT             NOT NULL,
  `notificado_a`   INT UNSIGNED        NOT NULL,
  `activa`         TINYINT(1)          NOT NULL DEFAULT 1,
  `creado_en`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resuelta_en`    TIMESTAMP           NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_alertas_documento` (`documento_id`),
  KEY `idx_alertas_version` (`version_id`),
  KEY `idx_alertas_usuario` (`notificado_a`),
  CONSTRAINT `fk_alertas_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_alertas_version` FOREIGN KEY (`version_id`) REFERENCES `versiones_doc` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_alertas_usuario` FOREIGN KEY (`notificado_a`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECCIÓN 4: GESTIÓN DE SOLICITUDES DE CAMBIO DOCUMENTAL
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tabla: solicitudes
-- Solicitudes de creación, modificación o eliminación documental (HU-08)
-- Nota: 'asignado_a' fue removido; el dictamen lo asume el Responsable de Calidad
--       y se registra en 'resuelta_por'.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `solicitudes`;
CREATE TABLE `solicitudes` (
  `id`                 INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `numero`             VARCHAR(20)         NOT NULL,
  `tipo`               VARCHAR(20)         NOT NULL, -- creacion, modificacion, eliminacion
  `estado`             VARCHAR(20)         NOT NULL DEFAULT 'radicada', -- radicada, en_revision, aprobada, rechazada
  `documento_id`       INT UNSIGNED        NULL,
  `nombre_propuesto`   VARCHAR(200)        NULL,
  `proceso_id`         SMALLINT UNSIGNED   NOT NULL,
  `area_id`            SMALLINT UNSIGNED   NOT NULL,
  `tipo_doc_id`        TINYINT UNSIGNED    NULL,
  `justificacion`      TEXT                NOT NULL,
  `descripcion_cambio` TEXT                NULL,
  `adjunto_ruta`       VARCHAR(500)        NULL,
  `adjunto_hash`       VARCHAR(64)         NULL,
  `solicitado_por`     INT UNSIGNED        NOT NULL,
  `resuelta_por`       INT UNSIGNED        NULL,
  `observaciones_resp` TEXT                NULL,
  `fecha_radicacion`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_resolucion`   TIMESTAMP           NULL DEFAULT NULL,
  `creado_en`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`     TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `solicitudes_numero_unique` (`numero`),
  KEY `idx_solicitudes_documento` (`documento_id`),
  KEY `idx_solicitudes_proceso` (`proceso_id`),
  KEY `idx_solicitudes_area` (`area_id`),
  KEY `idx_solicitudes_tipo_doc` (`tipo_doc_id`),
  KEY `idx_solicitudes_solicitante` (`solicitado_por`),
  KEY `idx_solicitudes_resolutor` (`resuelta_por`),
  KEY `idx_solicitudes_estado` (`estado`),
  KEY `idx_solicitudes_proceso_estado` (`proceso_id`, `estado`),
  KEY `idx_solicitudes_creado_en` (`creado_en`),
  KEY `idx_solicitudes_fecha_resolucion` (`fecha_resolucion`),
  CONSTRAINT `fk_solicitudes_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_proceso` FOREIGN KEY (`proceso_id`) REFERENCES `procesos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_area` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_tipo_doc` FOREIGN KEY (`tipo_doc_id`) REFERENCES `tipos_documento` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_solicitante` FOREIGN KEY (`solicitado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_resolutor` FOREIGN KEY (`resuelta_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: solicitud_historial
-- Historial cronológico de cambios de estado de cada solicitud (HU-08 Escenario 3)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `solicitud_historial`;
CREATE TABLE `solicitud_historial` (
  `id`              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `solicitud_id`    INT UNSIGNED        NOT NULL,
  `estado_anterior` VARCHAR(20)         NULL,
  `estado_nuevo`    VARCHAR(20)         NOT NULL,
  `cambiado_por`    INT UNSIGNED        NOT NULL,
  `observaciones`   TEXT                NULL,
  `creado_en`       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_solicitud_historial_solicitud_fecha` (`solicitud_id`, `creado_en`),
  KEY `idx_solicitud_historial_usuario` (`cambiado_por`),
  CONSTRAINT `fk_solicitud_historial_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitud_historial_usuario` FOREIGN KEY (`cambiado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECCIÓN 5: REPORTES, ESTADÍSTICAS Y TRAZABILIDAD INMUTABLE
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tabla: reportes
-- Historial general de reportes generados y archivos exportados
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `reportes`;
CREATE TABLE `reportes` (
  `id`                INT UNSIGNED        NOT NULL AUTO_INCREMENT,
  `tipo`              VARCHAR(40)         NOT NULL, -- listado_maestro, indicadores, solicitudes_periodo
  `titulo`            VARCHAR(200)        NOT NULL,
  `filtros_aplicados` JSON                NULL,
  `formato`           VARCHAR(10)         NOT NULL DEFAULT 'pdf',
  `archivo_ruta`      VARCHAR(500)        NULL,
  `archivo_nombre`    VARCHAR(255)        NULL,
  `generado_por`      INT UNSIGNED        NOT NULL,
  `generado_en`       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reportes_generador` (`generado_por`),
  CONSTRAINT `fk_reportes_generador` FOREIGN KEY (`generado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla: reportes_generados
-- Registro inmutable de auditoría con firma SHA-256 y HMAC de verificación (HU-12 / RNF-07)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `reportes_generados`;
CREATE TABLE `reportes_generados` (
  `id`                  BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `tipo`                VARCHAR(60)         NOT NULL COMMENT 'Modules\\SGC\\Enums\\TipoReporte',
  `formato`             VARCHAR(10)         NOT NULL COMMENT 'pdf | csv',
  `filtros`             JSON                NULL     COMMENT 'Serialización de FiltrosReporte',
  `hash_sha256`         CHAR(64)            NOT NULL COMMENT 'SHA-256 del contenido del reporte',
  `codigo_verificacion` VARCHAR(20)         NOT NULL COMMENT 'HMAC corto para comprobación de autenticidad',
  `generado_por`        INT UNSIGNED        NOT NULL COMMENT 'FK a usuarios',
  `resultado`           VARCHAR(15)         NOT NULL DEFAULT 'exitoso' COMMENT 'exitoso | fallido',
  `created_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reportes_generados_codigo_unique` (`codigo_verificacion`),
  KEY `idx_rep_gen_usuario_fecha` (`generado_por`, `created_at`),
  KEY `idx_rep_gen_tipo` (`tipo`),
  KEY `idx_rep_gen_fecha` (`created_at`),
  CONSTRAINT `fk_rep_gen_usuario` FOREIGN KEY (`generado_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro inmutable de exportaciones SGC';


-- ============================================================================
-- SECCIÓN 6: DATOS SEMILLA / INICIALES ESENCIALES (SEED DATA)
-- ============================================================================

-- Roles del Sistema
INSERT INTO `roles` (`id`, `nombre`, `slug`, `descripcion`) VALUES
(1, 'Administrador', 'admin', 'Acceso y administración total del sistema'),
(2, 'Responsable de Calidad', 'resp_calidad', 'Aprueba/rechaza solicitudes documentales, publica versiones y gestiona el SGC'),
(3, 'Líder de Área', 'lider_area', 'Radica solicitudes documentales y consulta documentos de su área');

-- Tipos Documentales Base del SGC
INSERT INTO `tipos_documento` (`id`, `codigo`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'MN', 'Manual', 'Manuales del Sistema Integrado de Gestión', 1),
(2, 'PR', 'Procedimiento', 'Procedimientos documentados de operación', 1),
(3, 'IN', 'Instructivo', 'Instrucciones específicas de trabajo', 1),
(4, 'FO', 'Formato', 'Plantillas y formatos de registro de información', 1),
(5, 'GU', 'Guía', 'Guías y orientaciones técnicas', 1);

-- Procesos Base del Sistema
INSERT INTO `procesos` (`id`, `codigo`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'EST', 'Estratégico', 'Planeación y direccionamiento institucional', 1),
(2, 'MIS', 'Misional', 'Formación profesional integral y producción agropecuaria', 1),
(3, 'APO', 'Apoyo', 'Gestión de recursos y soporte administrativo', 1),
(4, 'EVAL', 'Evaluación', 'Auditoría interna y mejora continua', 1);

-- Áreas Base de Ejemplo
INSERT INTO `areas` (`id`, `codigo`, `nombre`, `proceso_id`, `activo`) VALUES
(1, 'CAL', 'Calidad y Mejora Continua', 1, 1),
(2, 'AGR', 'Producción Agrícola', 2, 1),
(3, 'PEC', 'Producción Pecuaria', 2, 1),
(4, 'TIC', 'Tecnologías de la Información', 3, 1),
(5, 'TAL', 'Talento Humano', 3, 1);

-- Permisos Esenciales del Módulo SGC
INSERT INTO `permisos` (`id`, `modulo`, `accion`, `descripcion`) VALUES
(1, 'SGC', 'documentos.ver', 'Consultar y descargar documentos vigentes'),
(2, 'SGC', 'documentos.crear', 'Crear y radicar solicitudes de nuevos documentos'),
(3, 'SGC', 'documentos.editar', 'Editar documentos y gestionar versiones'),
(4, 'SGC', 'documentos.aprobar', 'Aprobar o rechazar solicitudes documentales'),
(5, 'SGC', 'documentos.obsoletos', 'Declarar obsolescencia documental'),
(6, 'SGC', 'reportes.exportar', 'Generar reportes y métricas de calidad'),
(7, 'SGC', 'bitacora.ver', 'Ver bitácora y auditoría de eventos SGC');

-- Asignación de Permisos al Rol Administrador (Rol 1)
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7);

-- Asignación de Permisos al Rol Responsable de Calidad (Rol 2)
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7);

-- Asignación de Permisos al Rol Líder de Área (Rol 3)
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES
(3, 1), (3, 2);

-- Usuario Administrador Inicial por Defecto (password: Admin123*)
-- Hash generado con bcrypt
INSERT INTO `usuarios` (`id`, `nombre_completo`, `documento_identidad`, `nombre_usuario`, `correo`, `telefono`, `password_hash`, `rol_id`, `activo`) VALUES
(1, 'Administrador del Sistema', '1000000001', 'admin', 'admin@sena.edu.co', '3001234567', '$2y$12$eA6Q5vY/8uJ/jC.6e48Fze.eZ5J7m1wP023W8Q9f4f7U2.Xl6q5uK', 1, 1);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- FIN DEL ESQUEMA SQL SGC
-- ============================================================================
