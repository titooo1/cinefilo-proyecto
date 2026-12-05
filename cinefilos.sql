-- =====================================================================
-- CINEFILO - Esquema normalizado y datos mínimos (MySQL 8 / MariaDB)
-- Importar con: mysql -u root < cinefilos.sql
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '-05:00';
DROP DATABASE IF EXISTS cinefilos;
CREATE DATABASE cinefilos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinefilos;

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reserva;
DROP TABLE IF EXISTS boleto;
DROP TABLE IF EXISTS exhibicion;
DROP TABLE IF EXISTS asiento;
DROP TABLE IF EXISTS sala;
DROP TABLE IF EXISTS banner_carrusel;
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
-- Salas: 9 por sucursal (2D/3D/IMAX x Doblada/Subtitulada/Especial).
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
  banner           VARCHAR(255) NULL,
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
-- Banners del carrusel principal.
-- ---------------------------------------------------------------------
CREATE TABLE banner_carrusel (
  id_banner    INT NOT NULL AUTO_INCREMENT,
  titulo       VARCHAR(120) NOT NULL,
  imagen       VARCHAR(255) NOT NULL,
  id_pelicula  INT NULL,
  orden        INT NOT NULL DEFAULT 1,
  activo       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_banner),
  KEY idx_banner_orden (orden),
  CONSTRAINT fk_banner_pelicula FOREIGN KEY (id_pelicula) REFERENCES pelicula (id_pelicula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Asientos por sala (filas A-K, columnas 1-12 = 132 asientos).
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
-- Exhibiciones (funciones): proyección 2D/3D/IMAX y pista de audio.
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
  CONSTRAINT chk_exhibicion_formato CHECK (formato IN ('2D', '3D', 'IMAX')),
  CONSTRAINT chk_exhibicion_audio   CHECK (audio IN ('DOBLADA', 'SUBTITULADA', 'ORIGINAL'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Clientes (tabla de usuarios; queda vacía en la semilla).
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

-- 9 salas por sucursal: 2D/3D/IMAX x Doblada/Subtitulada/Especial.
INSERT INTO sala (id_sala, id_sucursal, id_tipo_sala, nombre_sala) VALUES
(1, 1, 1, 'Sala 2D Doblada'),
(2, 1, 1, 'Sala 2D Subtitulada'),
(3, 1, 1, 'Sala 2D Especial'),
(4, 1, 2, 'Sala 3D Doblada'),
(5, 1, 2, 'Sala 3D Subtitulada'),
(6, 1, 2, 'Sala 3D Especial'),
(7, 1, 3, 'Sala IMAX Doblada'),
(8, 1, 3, 'Sala IMAX Subtitulada'),
(9, 1, 3, 'Sala IMAX Especial'),
(10, 2, 1, 'Sala 2D Doblada'),
(11, 2, 1, 'Sala 2D Subtitulada'),
(12, 2, 1, 'Sala 2D Especial'),
(13, 2, 2, 'Sala 3D Doblada'),
(14, 2, 2, 'Sala 3D Subtitulada'),
(15, 2, 2, 'Sala 3D Especial'),
(16, 2, 3, 'Sala IMAX Doblada'),
(17, 2, 3, 'Sala IMAX Subtitulada'),
(18, 2, 3, 'Sala IMAX Especial'),
(19, 3, 1, 'Sala 2D Doblada'),
(20, 3, 1, 'Sala 2D Subtitulada'),
(21, 3, 1, 'Sala 2D Especial'),
(22, 3, 2, 'Sala 3D Doblada'),
(23, 3, 2, 'Sala 3D Subtitulada'),
(24, 3, 2, 'Sala 3D Especial'),
(25, 3, 3, 'Sala IMAX Doblada'),
(26, 3, 3, 'Sala IMAX Subtitulada'),
(27, 3, 3, 'Sala IMAX Especial');

INSERT INTO pelicula (id_pelicula, nombre_pelicula, titulo_original, genero, duracion_min, clasificacion, sinopsis, poster, poster_respaldo, banner, categoria, fecha_estreno, reparto, director, produccion) VALUES
(1, 'Los Juegos del Hambre: Amanecer en la Cosecha', 'Los Juegos del Hambre', 'Accion, Distopia', 115, 'PG-13',
 'La resistencia se prepara para una nueva rebelion mientras las sombras de la cosecha se acercan.',
 'assets/img/hungergame.jpg', 'assets/img/hungergame.jpg', 'assets/img/bannerhungergame.jpg', 'cartelera',
 '2026-09-25', 'Suzanne Collins, Billy Ray', 'Gary Ross', '-'),
(2, 'Avengers: Doomsday', 'Avengers: Doomsday', 'Accion, Ciencia Ficcion', 150, 'PG-13',
 'Los heroes se enfrentan a una amenaza que amenaza con desmoronar el equilibrio del universo.',
 'assets/img/doomsday.png', 'assets/img/bannerdoomsday.jpg', 'assets/img/bannerdoomsday.jpg', 'cartelera',
 '2026-10-10', 'Kevin Feige, Anthony Russo, Joe Russo', 'Anthony Russo', '-'),
(3, 'Spider-Man: Brand New Day', 'Spider-Man: Brand New Day', 'Accion, Superheroe', 140, 'PG',
 'Un nuevo Spider-Man redefine su camino mientras el peligro se acerca a Nueva York.',
 'assets/img/spidernewday.png', 'assets/img/spidernewday.png', 'assets/img/spidernewday.png', 'cartelera',
 '2026-10-17', 'Marvel Studios', 'Jon Watts', '-'),
(4, 'BTS World Tour: Arirang', 'BTS World Tour', 'Concierto, Musical', 120, 'G',
 'La agencia de K-Pop presenta una nueva etapa mundial con su show Arirang.',
 'assets/img/bts.png', 'assets/img/bts.png', 'assets/img/bts.png', 'cartelera',
 '2026-10-24', 'Big Hit Music', 'Bang PD', '-'),
(5, 'Dune: Parte Tres', 'Dune: Part Three', 'Ciencia Ficcion, Aventura', 155, 'PG-13',
 'La familia Atreides enfrenta las fuerzas que rodean el planeta Arrakis en la tercera entrega.',
 'assets/img/dune3.png', 'assets/img/dune3.png', 'assets/img/dune3.png', 'preventa',
 '2026-12-17', 'Frank Herbert, Denis Villeneuve', 'Denis Villeneuve', '-');

-- 5 banners activos del carrusel principal.
INSERT INTO banner_carrusel (id_banner, titulo, imagen, id_pelicula, orden, activo) VALUES
(1, 'Banner Los Juegos del Hambre', 'assets/img/bannerhungergame.jpg', 1, 1, 1),
(2, 'Banner Avengers: Doomsday', 'assets/img/bannerdoomsday.jpg', 2, 2, 1),
(3, 'Banner Coco: El Regreso', 'assets/img/cocardoelregreso.jpg', NULL, 3, 1),
(4, 'Banner Don Chepo: El Regreso', 'assets/img/donchepoelregreso.jpg', NULL, 4, 1),
(5, 'Banner Avengers: Endgame', 'assets/img/avengerendgame.jpg', NULL, 5, 1);

INSERT INTO cupon (id_cupon, codigo, descuento, activo) VALUES
(1, 'CINE2026', 0.65, 1);

-- Asientos generados de forma compacta: 11 filas x 12 columnas por sala (132).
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

-- =====================================================================
-- EXHIBICIONES
-- Cartelera: desde 2026-12-07 hasta 2026-12-14.
-- Preventa Dune: 2026-12-17 a 2026-12-23.
-- Para cada sucursal/fecha/formato las 4 películas de cartelera rotan entre
-- las 3 salas (Doblada, Subtitulada, Especial) y los 3 horarios; así cada
-- película tiene 2D, 3D, IMAX y ambas pistas de audio a lo largo de la semana.
-- =====================================================================
INSERT INTO exhibicion (id_pelicula, id_sala, fecha, horario, formato, audio)
SELECT
  CASE
    WHEN d.fecha >= '2026-12-17' THEN 5
    WHEN sl.a = 2 AND tm.k IN (0, 1)
      THEN 1 + MOD(d.n + (sl.id_sucursal - 1) + sl.f + 3, 4)
    ELSE 1 + MOD(d.n + (sl.id_sucursal - 1) + sl.f + tm.k, 4)
  END AS id_pelicula,
  sl.id_sala,
  d.fecha,
  tm.hora,
  CASE sl.f WHEN 0 THEN '2D' WHEN 1 THEN '3D' ELSE 'IMAX' END AS formato,
  CASE
    WHEN sl.a = 0 THEN 'DOBLADA'
    WHEN sl.a = 1 THEN 'SUBTITULADA'
    WHEN tm.k = 1 THEN 'SUBTITULADA'
    ELSE 'DOBLADA'
  END AS audio
FROM (
  SELECT DATE_ADD('2026-12-07', INTERVAL n DAY) AS fecha, n
  FROM (
    SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL
    SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL
    SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL
    SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL
    SELECT 16
  ) numeros
  WHERE DATE_ADD('2026-12-07', INTERVAL n DAY) BETWEEN '2026-12-07' AND '2026-12-14'
     OR DATE_ADD('2026-12-07', INTERVAL n DAY) BETWEEN '2026-12-17' AND '2026-12-23'
) d
CROSS JOIN (
  SELECT id_sala,
         id_sucursal,
         FLOOR(((id_sala - 1) % 9) / 3) AS f,
         ((id_sala - 1) % 9) % 3 AS a
  FROM sala
) sl
CROSS JOIN (
  SELECT '14:30:00' AS hora, 0 AS k
  UNION ALL SELECT '18:00:00', 1
  UNION ALL SELECT '21:15:00', 2
) tm
ORDER BY d.fecha, sl.id_sala, tm.hora;

COMMIT;
