-- =====================================================================
--  XX Larga Noche de Museos - La Paz 2026
--  Sistema de georreferenciación de museos
--  Base de datos: MySQL / MariaDB (hosting compartido cPanel)
--  Cotejamiento: utf8mb4 para soportar tildes, ñ y emojis
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
--  Zonas / macrodistritos (Centro, Sopocachi, Miraflores, Sur, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS zonas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  color       VARCHAR(7)   NOT NULL DEFAULT '#2563eb',  -- color del marcador en el mapa
  orden       INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_zona_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Circuitos culturales (los ~14 circuitos del evento)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS circuitos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  color       VARCHAR(7)   NOT NULL DEFAULT '#d97706',
  PRIMARY KEY (id),
  UNIQUE KEY uq_circuito_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Museos / espacios culturales (el corazón del sistema)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS museos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre        VARCHAR(200) NOT NULL,
  descripcion   TEXT NULL,
  direccion     VARCHAR(255) NULL,
  zona_id       INT UNSIGNED NULL,
  circuito_id   INT UNSIGNED NULL,
  -- Coordenadas geográficas (La Paz ~ -16.5, -68.15)
  lat           DECIMAL(10, 7) NOT NULL,
  lng           DECIMAL(10, 7) NOT NULL,
  -- Horarios del evento (texto libre: "18:00 - 00:00")
  horario       VARCHAR(120) NULL,
  telefono      VARCHAR(50)  NULL,
  sitio_web     VARCHAR(255) NULL,
  -- Imagen 360° principal (equirectangular) para Pannellum
  panorama      VARCHAR(255) NULL,
  -- Foto de portada (plana) para la ficha y el listado
  portada       VARCHAR(255) NULL,
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_zona (zona_id),
  KEY idx_circuito (circuito_id),
  KEY idx_activo (activo),
  CONSTRAINT fk_museo_zona     FOREIGN KEY (zona_id)     REFERENCES zonas(id)     ON DELETE SET NULL,
  CONSTRAINT fk_museo_circuito FOREIGN KEY (circuito_id) REFERENCES circuitos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Galería de fotos adicionales por museo (planas, opcional)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fotos (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  museo_id  INT UNSIGNED NOT NULL,
  archivo   VARCHAR(255) NOT NULL,
  caption   VARCHAR(200) NULL,
  PRIMARY KEY (id),
  KEY idx_foto_museo (museo_id),
  CONSTRAINT fk_foto_museo FOREIGN KEY (museo_id) REFERENCES museos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Usuarios administradores (login para editar/subir)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario       VARCHAR(60)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nombre        VARCHAR(120) NULL,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  DATOS INICIALES (seed)
-- ---------------------------------------------------------------------

INSERT INTO zonas (nombre, color, orden) VALUES
  ('Centro',      '#dc2626', 1),
  ('Sopocachi',   '#2563eb', 2),
  ('Miraflores',  '#16a34a', 3),
  ('Zona Sur',    '#9333ea', 4),
  ('San Pedro',   '#ea580c', 5),
  ('Otros',       '#64748b', 9)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO circuitos (nombre, descripcion, color) VALUES
  ('Circuito Histórico',     'Museos y casonas del casco viejo de La Paz.', '#b45309'),
  ('Circuito Diplomático',   'Embajadas y espacios culturales internacionales.', '#0e7490'),
  ('Circuito Universitario', 'Repositorios y museos de universidades.', '#4d7c0f'),
  ('Circuito de Arte',       'Galerías, arte contemporáneo y colecciones privadas.', '#be123c')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- Usuario admin precargado.
--   usuario:  admin
--   password: admin   (⚠️ CÁMBIALA tras entrar, desde phpMyAdmin o el panel)
-- Hash bcrypt real verificado de la palabra 'admin'.
INSERT INTO usuarios (usuario, password_hash, nombre) VALUES
  ('admin', '$2b$10$mMDDQ0mftXtIqmJa8Si0JO74/wWrkZwz7yi3GN1KQD96MgisspvVS', 'Administrador')
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

-- Museos de ejemplo (coordenadas reales de La Paz) para arrancar
INSERT INTO museos (nombre, descripcion, direccion, zona_id, circuito_id, lat, lng, horario) VALUES
  ('Museo Nacional de Arte', 'Pinacoteca nacional en una casona colonial frente a la Plaza Murillo.', 'Comercio esq. Socabaya', 1, 1, -16.4957000, -68.1335000, '18:00 - 00:00'),
  ('Museo de Etnografía y Folklore (MUSEF)', 'Colecciones de textiles, máscaras y plata de Bolivia.', 'Calle Ingavi 916', 1, 1, -16.4971000, -68.1356000, '18:00 - 23:00'),
  ('Casa Museo Marina Núñez del Prado', 'Esculturas de la artista en su casa de Sopocachi.', 'Av. Ecuador 2034', 2, 4, -16.5089000, -68.1289000, '18:00 - 23:00')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);
