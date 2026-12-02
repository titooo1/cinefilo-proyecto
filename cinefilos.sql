-- =====================================================================
-- CINEFILO - Esquema normalizado y datos mínimos (MySQL 8 / MariaDB)
-- Importar con: mysql -u root < cinefilos.sql
-- =====================================================================

SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS cinefilos
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE cinefilos;

-- Sincronización de zona horaria: America/Panamá (UTC-5) en la base de datos.
SET time_zone = '-05:00';

DROP TABLE IF EXISTS reserva;
DROP TABLE IF EXISTS boleto;
DROP TABLE IF EXISTS exhibicion;
DROP TABLE IF EXISTS asiento;
DROP TABLE IF EXISTS sala;
DROP TABLE IF EXISTS pelicula;
DROP TABLE IF EXISTS tipo_sala;
DROP TABLE IF EXISTS sucursal;
DROP TABLE IF EXISTS cliente;
DROP TABLE IF EXISTS cupon;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Sucursales (cines).
-- ---------------------------------------------------------------------
CREATE TABLE sucursal (
  id_sucursal     INT NOT NULL AUTO_INCREMENT,
  nombre_sucursal VARCHAR(100) NOT NULL,
  direccion       VARCHAR(200) NOT NULL,
  telefono        VARCHAR(20)  NOT NULL,
  PRIMARY KEY (id_sucursal),
  UNIQUE KEY uq_sucursal_nombre (nombre_sucursal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tipos de sala y precios por tipo de entrada.
-- ---------------------------------------------------------------------
CREATE TABLE tipo_sala (
  id_tipo_sala         INT NOT NULL AUTO_INCREMENT,
  descripcion          VARCHAR(50) NOT NULL,
  importe_adultos      DECIMAL(10,2) NOT NULL,
  importe_ninos        DECIMAL(10,2) NOT NULL,
  importe_terceraedad  DECIMAL(10,2) NOT NULL,
  importe_discapacidad DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_tipo_sala),
  UNIQUE KEY uq_tipo_sala_descripcion (descripcion),
  CONSTRAINT chk_tipo_adultos      CHECK (importe_adultos >= 0),
  CONSTRAINT chk_tipo_ninos        CHECK (importe_ninos >= 0),
  CONSTRAINT chk_tipo_tercera      CHECK (importe_terceraedad >= 0),
  CONSTRAINT chk_tipo_discapacidad CHECK (importe_discapacidad >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Salas: una sala activa por sucursal (Estandar, Premium e IMAX).
-- ---------------------------------------------------------------------
CREATE TABLE sala (
  id_sala      INT NOT NULL AUTO_INCREMENT,
  id_sucursal  INT NOT NULL,
  id_tipo_sala INT NOT NULL,
  nombre_sala  VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_sala),
  UNIQUE KEY uq_sala_sucursal_nombre (id_sucursal, nombre_sala),
  CONSTRAINT fk_sala_sucursal FOREIGN KEY (id_sucursal) REFERENCES sucursal (id_sucursal),
  CONSTRAINT fk_sala_tipo     FOREIGN KEY (id_tipo_sala) REFERENCES tipo_sala (id_tipo_sala)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Películas.
-- ---------------------------------------------------------------------
CREATE TABLE pelicula (
  id_pelicula      INT NOT NULL AUTO_INCREMENT,
  nombre_pelicula  VARCHAR(200) NOT NULL,
  titulo_original  VARCHAR(200) NOT NULL,
  genero           VARCHAR(100) NOT NULL,
  duracion_min     INT NOT NULL,
  clasificacion    VARCHAR(10)  NOT NULL,
  sinopsis         TEXT NOT NULL,
  poster           VARCHAR(200) NOT NULL,
  poster_respaldo  VARCHAR(200) NOT NULL DEFAULT '',
  categoria        VARCHAR(20)  NOT NULL DEFAULT 'cartelera',
  fecha_estreno    DATE NOT NULL,
  reparto          VARCHAR(300) NOT NULL DEFAULT '-',
  director         VARCHAR(150) NOT NULL DEFAULT '-',
  produccion       VARCHAR(150) NOT NULL DEFAULT '-',
  PRIMARY KEY (id_pelicula),
  UNIQUE KEY uq_pelicula_nombre (nombre_pelicula),
  KEY idx_pelicula_categoria (categoria),
  CONSTRAINT chk_pelicula_duracion CHECK (duracion_min > 0),
  CONSTRAINT chk_pelicula_categoria CHECK (categoria IN ('cartelera', 'preventa', 'destacada'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Asientos por sala (filas A-K, columnas 1-12).
-- ---------------------------------------------------------------------
CREATE TABLE asiento (
  id_asiento      INT NOT NULL AUTO_INCREMENT,
  id_sala         INT NOT NULL,
  fila            CHAR(1) NOT NULL,
  columna         INT NOT NULL,
  es_acompanante  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_asiento),
  UNIQUE KEY uq_asiento_sala_posicion (id_sala, fila, columna),
  CONSTRAINT fk_asiento_sala FOREIGN KEY (id_sala) REFERENCES sala (id_sala),
  CONSTRAINT chk_asiento_columna CHECK (columna > 0),
  CONSTRAINT chk_asiento_fila CHECK (fila BETWEEN 'A' AND 'K')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Exhibiciones (funciones): proyección 2D/3D y pista de audio.
-- ---------------------------------------------------------------------
CREATE TABLE exhibicion (
  id_exhibicion INT NOT NULL AUTO_INCREMENT,
  id_pelicula   INT NOT NULL,
  id_sala       INT NOT NULL,
  fecha         DATE NOT NULL,
  horario       TIME NOT NULL,
  formato       VARCHAR(10) NOT NULL DEFAULT '2D',
  audio         VARCHAR(16) NOT NULL DEFAULT 'SUBTITULADA',
  PRIMARY KEY (id_exhibicion),
  UNIQUE KEY uq_exhibicion_sala_fecha_horario (id_sala, fecha, horario),
  KEY idx_exhibicion_pelicula_fecha (id_pelicula, fecha),
  CONSTRAINT fk_exhibicion_pelicula FOREIGN KEY (id_pelicula) REFERENCES pelicula (id_pelicula),
  CONSTRAINT fk_exhibicion_sala     FOREIGN KEY (id_sala) REFERENCES sala (id_sala),
  CONSTRAINT chk_exhibicion_formato CHECK (formato IN ('2D', '3D')),
  CONSTRAINT chk_exhibicion_audio   CHECK (audio IN ('DOBLADA', 'SUBTITULADA', 'ORIGINAL'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Clientes.
-- ---------------------------------------------------------------------
CREATE TABLE cliente (
  id_cliente     INT NOT NULL AUTO_INCREMENT,
  nombre         VARCHAR(100) NOT NULL,
  correo         VARCHAR(100) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  avatar         VARCHAR(20) DEFAULT NULL,
  puntos_saldo   INT NOT NULL DEFAULT 0,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cliente),
  UNIQUE KEY uq_cliente_correo (correo),
  CONSTRAINT chk_cliente_puntos CHECK (puntos_saldo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Boletos pagados.
-- ---------------------------------------------------------------------
CREATE TABLE boleto (
  id_boleto             INT NOT NULL AUTO_INCREMENT,
  id_exhibicion         INT NOT NULL,
  id_cliente            INT DEFAULT NULL,
  codigo_reserva        VARCHAR(20) NOT NULL,
  cantidad_adultos      INT NOT NULL DEFAULT 0,
  cantidad_ninos        INT NOT NULL DEFAULT 0,
  cantidad_terceraedad  INT NOT NULL DEFAULT 0,
  cantidad_discapacidad INT NOT NULL DEFAULT 0,
  subtotal              DECIMAL(10,2) NOT NULL,
  descuento             DECIMAL(10,2) NOT NULL DEFAULT 0,
  cargo_servicio        DECIMAL(10,2) NOT NULL,
  itbms                 DECIMAL(10,2) NOT NULL,
  total                 DECIMAL(10,2) NOT NULL,
  metodo_pago           VARCHAR(10) NOT NULL,
  puntos_ganados        INT NOT NULL DEFAULT 0,
  fecha_compra          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_boleto),
  UNIQUE KEY uq_boleto_codigo (codigo_reserva),
  KEY idx_boleto_cliente (id_cliente),
  CONSTRAINT fk_boleto_exhibicion FOREIGN KEY (id_exhibicion) REFERENCES exhibicion (id_exhibicion),
  CONSTRAINT fk_boleto_cliente    FOREIGN KEY (id_cliente) REFERENCES cliente (id_cliente),
  CONSTRAINT chk_boleto_cantidades CHECK (
    cantidad_adultos >= 0 AND cantidad_ninos >= 0
    AND cantidad_terceraedad >= 0 AND cantidad_discapacidad >= 0
  ),
  CONSTRAINT chk_boleto_montos CHECK (
    subtotal >= 0 AND descuento >= 0 AND cargo_servicio >= 0
    AND itbms >= 0 AND total >= 0
  ),
  CONSTRAINT chk_boleto_metodo CHECK (metodo_pago IN ('tarjeta', 'yappy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Reservas de asiento.
--   PENDIENTE  -> bloqueo temporal de 7 minutos (id_boleto NULL).
--   CONFIRMADA -> asiento pagado (id_boleto con valor, expira_en NULL).
-- ---------------------------------------------------------------------
CREATE TABLE reserva (
  id_reserva     INT NOT NULL AUTO_INCREMENT,
  id_boleto      INT DEFAULT NULL,
  id_asiento     INT NOT NULL,
  id_exhibicion  INT NOT NULL,
  estado         VARCHAR(12) NOT NULL DEFAULT 'PENDIENTE',
  sesion_bloqueo CHAR(32) DEFAULT NULL,
  expira_en      DATETIME DEFAULT NULL,
  PRIMARY KEY (id_reserva),
  UNIQUE KEY uq_reserva_asiento_exhibicion (id_asiento, id_exhibicion),
  KEY idx_reserva_boleto (id_boleto),
  KEY idx_reserva_estado_expira (estado, expira_en),
  KEY idx_reserva_sesion (sesion_bloqueo),
  CONSTRAINT fk_reserva_boleto     FOREIGN KEY (id_boleto) REFERENCES boleto (id_boleto),
  CONSTRAINT fk_reserva_asiento    FOREIGN KEY (id_asiento) REFERENCES asiento (id_asiento),
  CONSTRAINT fk_reserva_exhibicion FOREIGN KEY (id_exhibicion) REFERENCES exhibicion (id_exhibicion),
  CONSTRAINT chk_reserva_estado CHECK (estado IN ('PENDIENTE', 'CONFIRMADA'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Cupones.
-- ---------------------------------------------------------------------
CREATE TABLE cupon (
  id_cupon   INT NOT NULL AUTO_INCREMENT,
  codigo     VARCHAR(30) NOT NULL,
  descuento  DECIMAL(10,2) NOT NULL,
  activo     TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_cupon),
  UNIQUE KEY uq_cupon_codigo (codigo),
  CONSTRAINT chk_cupon_descuento CHECK (descuento > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATOS SEMILLA
-- =====================================================================

START TRANSACTION;

INSERT INTO sucursal (id_sucursal, nombre_sucursal, direccion, telefono) VALUES
(1, 'CINEFILO DON BOSCO', 'Plaza Don Bosco, Local 4, Panamá', '507-300-1101'),
(2, 'CINEFILO COLON', 'Calle 13, C.C. Colón 2000, Colón', '507-300-1102'),
(3, 'CINEFILO METROMALL', 'Vía Tocumen, C.C. Metromall, San Miguelito', '507-300-1103');

INSERT INTO tipo_sala (id_tipo_sala, descripcion, importe_adultos, importe_ninos, importe_terceraedad, importe_discapacidad) VALUES
(1, 'Estandar', 4.00, 2.50, 3.00, 3.00),
(2, 'Premium', 6.50, 5.25, 3.25, 3.25),
(3, 'IMAX', 10.00, 6.00, 8.00, 8.00);

INSERT INTO sala (id_sala, id_sucursal, id_tipo_sala, nombre_sala) VALUES
(1, 1, 1, 'Sala 1'),
(2, 2, 2, 'Sala 2'),
(3, 3, 3, 'Sala 3');

INSERT INTO pelicula (id_pelicula, nombre_pelicula, titulo_original, genero, duracion_min, clasificacion, sinopsis, poster, poster_respaldo, categoria, fecha_estreno, reparto, director, produccion) VALUES
(1, 'Resident Evil: Noche Cero', 'Resident Evil: Noche Cero', 'ACCION, TERROR', 95, 'B15',
 'Un mensajero médico queda atrapado en una noche de caos cuando una amenaza desconocida se desata en la ciudad. Para sobrevivir deberá atravesar las calles antes del amanecer.',
 'assets/img/residentEv_cartelera.png', 'assets/img/avengerendgame_cartelera.png', 'destacada',
 '2026-09-17', 'Austin Abrams, Zach Cherry, Kali Reis', 'Zach Cregger', '-'),
(2, 'Oasis: Don''t Look Back In Anger', 'Oasis: Don''t Look Back In Anger', 'Drama', 122, 'B',
 'Un grupo de amigos revive sus mejores momentos a través de la música que los unió en una historia sobre el afecto, la nostalgia y las segundas oportunidades.',
 'assets/img/cocardoelregreso.jpg', 'assets/img/donchepoelregreso.jpg', 'cartelera',
 '2026-06-12', '-', '-', '-'),
(3, 'Robot Salvaje', 'Robot Salvaje', 'Animacion', 102, 'AA',
 'Un niño y un robot salvaje forjan una amistad inesperada en un mundo donde la tecnología cambió para siempre la forma de vivir.',
 'assets/img/avengerendgame.jpg', 'assets/img/AVENGERS_DOOMSDAY.jpg', 'cartelera',
 '2026-05-28', '-', '-', '-'),
(4, 'Venom: El Último Baile', 'Venom: El Último Baile', 'Accion', 109, 'B15',
 'Eddie Brock y Venom deberán enfrentar a una amenaza que los acecha desde las sombras en su último baile juntos.',
 'assets/img/AVENGERS_DOOMSDAY.jpg', 'assets/img/avengerendgame.jpg', 'cartelera',
 '2026-07-03', '-', '-', '-'),
(5, 'Tempestad', 'Tempestad', 'Suspenso', 105, 'B',
 'Una ciudad costera vive un invierno de tormentas, secretos y decisiones que cambian sus vidas para siempre.',
 'assets/img/bannerRE_peli.jpg', 'assets/img/cocardoelregreso.jpg', 'preventa',
 '2026-12-11', '-', '-', '-');

INSERT INTO cupon (id_cupon, codigo, descuento, activo) VALUES
(1, 'CINE2026', 0.65, 1);

-- Asientos generados de forma compacta: 11 filas x 12 columnas por sala.
INSERT INTO asiento (id_sala, fila, columna, es_acompanante)
SELECT s.id_sala,
       f.fila,
       n.columna,
       CASE WHEN f.fila = 'A' AND n.columna IN (9, 10) THEN 1 ELSE 0 END
FROM sala s
CROSS JOIN (
  SELECT 'A' AS fila UNION ALL SELECT 'B' UNION ALL SELECT 'C' UNION ALL
  SELECT 'D' UNION ALL SELECT 'E' UNION ALL SELECT 'F' UNION ALL
  SELECT 'G' UNION ALL SELECT 'H' UNION ALL SELECT 'I' UNION ALL
  SELECT 'J' UNION ALL SELECT 'K'
) f
CROSS JOIN (
  SELECT 1 AS columna UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL
  SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL
  SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL
  SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
) n;

-- Funciones de hoy y mañana en 2D/3D y en sala IMAX.
-- Semilla completa de exhibiciones activas para hoy (+0) hasta +4 días en las 3 sucursales
INSERT INTO exhibicion (id_pelicula, id_sala, fecha, horario, formato, audio) VALUES
-- DÍA 0 (HOY - incluye función nocturna 23:55 para probar a cualquier hora)
(1, 1, DATE_ADD(CURDATE(), INTERVAL 0 DAY), '23:55:00', '2D', 'SUBTITULADA'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 0 DAY), '23:55:00', '3D', 'ORIGINAL'),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 0 DAY), '23:55:00', '3D', 'DOBLADA'),

-- DÍA +1
(1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:00:00', '2D', 'DOBLADA'),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '2D', 'ORIGINAL'),
(3, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '21:00:00', '2D', 'SUBTITULADA'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', '3D', 'ORIGINAL'),
(4, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:30:00', '3D', 'SUBTITULADA'),
(1, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:00:00', '2D', 'SUBTITULADA'),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '20:30:00', '3D', 'DOBLADA'),

-- DÍA +2
(1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '15:30:00', '2D', 'SUBTITULADA'),
(3, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:30:00', '2D', 'DOBLADA'),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '21:15:00', '2D', 'ORIGINAL'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '16:30:00', '3D', 'ORIGINAL'),
(1, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '20:00:00', '3D', 'SUBTITULADA'),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '17:30:00', '2D', 'DOBLADA'),
(2, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '20:45:00', '3D', 'ORIGINAL'),

-- DÍA +3
(2, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '15:00:00', '2D', 'ORIGINAL'),
(1, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18:00:00', '2D', 'DOBLADA'),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '21:00:00', '2D', 'SUBTITULADA'),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '16:15:00', '2D', 'DOBLADA'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '19:45:00', '3D', 'ORIGINAL'),
(1, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:15:00', '2D', 'SUBTITULADA'),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '20:15:00', '3D', 'DOBLADA'),

-- DÍA +4
(1, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '15:45:00', '2D', 'SUBTITULADA'),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '19:00:00', '2D', 'ORIGINAL'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '17:00:00', '3D', 'ORIGINAL'),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '20:30:00', '2D', 'DOBLADA'),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '16:45:00', '3D', 'DOBLADA'),
(1, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '19:30:00', '2D', 'SUBTITULADA');

COMMIT;