# CINEFILO

Aplicación web de cine hecha con **PHP 8 nativo + MySQL (XAMPP)**, **sin frameworks ni Composer**. Permite consultar la cartelera, ver la ficha de cada película, elegir función y asientos, comprar como **invitado o cliente registrado**, pagar en un simulador y obtener un **boleto digital con QR** e impresión.

La parte visual se conserva sobre el diseño original en CSS3; la dinámica de sesiones, precios, bloqueos, asientos, CinePoints y confirmación vive en el servidor con **PDO** y **consultas preparadas**.

## Tecnologías (100 % Vanilla)

- **Frontend:** HTML5, CSS3 y **JavaScript Vanilla** (`fetch` a los endpoints JSON; sin React, sin librerías externas).
- **Backend:** PHP 8 nativo, sesiones PHP y endpoints JSON en `api/`.
- **Base de datos:** MySQL/MariaDB de XAMPP con **PDO** y consultas preparadas (`PDO::ATTR_EMULATE_PREPARES = false`).
- **Pruebas:** PHPUnit 11 (`tests/phpunit.phar`) y Playwright E2E (Chromium).

## Requisitos e instalación

### Paso a paso

1. Instalar **XAMPP** con **PHP 8.1+** y **MySQL/MariaDB**.
2. Ubicar el proyecto en `C:\xampp\htdocs\cinefi`.
3. Iniciar **Apache** y **MySQL** desde el panel de control de XAMPP.
4. Crear/usar la base `cinefilos` e importar `cinefilos.sql`. Verifica que la base quede limpia antes de arrancar (el `SOURCE` hace `DROP TABLE IF EXISTS` y recrea todo).

   **Opción A — Línea de comandos (recomendada):**

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE C:/xampp/htdocs/cinefi/cinefilos.sql"
   ```

   **Opción B — phpMyAdmin:**

   1. Abrir `http://localhost/phpmyadmin`.
   2. Entrar con usuario `root` sin contraseña (valores por defecto de XAMPP).
   3. Seleccionar o crear la base de datos **`cinefilos`**.
   4. Ir a la pestaña **Importar**, elegir `C:\xampp\htdocs\cinefi\cinefilos.sql` y pulsar **Continuar**.
   5. Confirmar que no haya errores; las tablas y datos de demostración se recrean desde cero.

5. Abrir `http://localhost/cinefi/index.php`.

### Conexión

La conexión está en `php/conexion.php`: base **`cinefilos`**, usuario **`root`** sin contraseña, host **`127.0.0.1`** (valores por defecto de XAMPP), con zona horaria `-05:00` (`America/Panama`).

## Estructura real

```text
cinefi/
├── api/                          # Endpoints JSON para fetch()
│   ├── auth.php                  # registro / login / logout / avatar
│   ├── cinepoints.php            # saldo e historial de CinePoints
│   ├── compra.php                # confirmar compra, cupón y liberar asientos
│   ├── horarios.php              # horarios por película, sucursal, fecha y formato
│   ├── orden.php                 # valida boletos + asientos y crea la orden
│   └── sesion.php                # estado de la sesión
├── assets/
│   ├── docs/                     # PDFs legales (solo enlaces; archivos no incluidos todavía)
│   └── img/                      # Banners, pósters, avatares y videos del Cinefilito
│       ├── bannerhungergame.jpg  # banner 1 del carrusel
│       ├── bannerdoomsday.jpg    # banner 2 del carrusel
│       ├── cocardoelregreso.jpg  # banner 3 del carrusel
│       ├── donchepoelregreso.jpg # banner 4 del carrusel
│       ├── avengerendgame.jpg    # banner 5 del carrusel
│       ├── cinefiloblanco.png    # logo blanco del header
│       ├── cinefiloblack.png     # logo oscuro en impresión
│       ├── cinefilitocorriendo.webm  # mascota en movimiento
│       └── cinefilitocaido.webm  # (opcional) caída; si no existe, se usa el SVG
├── css/
│   ├── main.css                  # base y layout
│   ├── global.css                # sistema de diseño, header/footer y blindaje de botones
│   ├── cartelera.css             # cartelera, carrusel anti pantalla negra y pestañas
│   ├── detalle.css               # ficha de película
│   ├── reserva.css               # modal, boletos y mapa de butacas
│   ├── pago.css                  # pasarela de pago
│   ├── confirmar.css             # confirmación, spinners, boleto e impresión
│   ├── formulario.css            # registro / login
│   └── perfil.css                # perfil y CinePoints
├── js/                           # Interacción de cliente (JavaScript Vanilla)
│   ├── cartelera.js              # carrusel anti pantalla negra (5 s, porcentajes, visibilitychange) + pestañas
│   ├── detalle.js                # filtros, fechas y reserva
│   ├── reserva.js                # boletos, mapa de asientos y orden
│   ├── pago.js                   # validación previa y cronómetro heredado
│   ├── confirmar.js              # spinners secuenciales, caída y boleto
│   ├── registro.js               # login / registro
│   └── perfil.js                 # perfil, avatar y CinePoints
├── php/                          # Núcleo del servidor
│   ├── bloqueos.php              # bloqueo temporal de asientos (7 minutos)
│   ├── conexion.php              # conexión PDO
│   ├── consultas.php             # consultas preparadas y acceso a datos
│   ├── enlaces.php               # navegación interna; conserva PDF con target="_blank"
│   ├── footer.php                # pie con enlaces legales a PDF
│   ├── header.php                # header de la cartelera
│   ├── header-pasos.php          # header del flujo de compra (logo + pasos)
│   ├── logica.php                # totales, validaciones, pagos, fechas, sala y códigos
│   └── sesion.php                # sesiones y respuestas JSON
├── tests/
│   ├── CinefiloUnitTest.php      # unitarias (scenario/datos/resultado en cada caso)
│   ├── CinefiloIntegracionTest.php # integración contra MySQL
│   ├── e2e/cinefilo.spec.js      # Playwright E2E
│   └── phpunit.phar              # PHPUnit 11.5.58 (no hay vendor/ ni Composer)
├── cinefilos.sql                 # esquema + datos de demostración limpios
├── index.php                     # cartelera + carrusel (5 banners)
├── detalle.php                   # ficha, filtros y horarios
├── reserva.php                   # boletos y mapa de asientos + botón REGRESAR
├── pago.php                      # pasarela de pago
├── confirmar.php                 # confirmación + boleto digital (portada vertical)
├── perfil.php                    # CinePoints, premios y avatar
├── registro.php                  # ingreso / registro
├── legal.php                     # página legal
├── README.md
├── PAGOS.md
└── PRUEBAS.md
```

## Datos de demostración (tras `SOURCE cinefilos.sql`)

- **5 películas:** 4 en cartelera + 1 preventa (**Dune: Parte Tres**).
- **5 banners** activos en el carrusel (`banner_carrusel`).
- **27 salas** (9 por sucursal × 3 sucursales) con **132 asientos** por sala.
- **1,215 exhibiciones** en total, rango `2026-12-07..2026-12-23`.
  - **Cartelera:** `2026-12-07` hasta `2026-12-14`.
  - **Preventa Dune: Parte Tres:** `2026-12-17` hasta `2026-12-23`.
- **0 usuarios** al importar; las cuentas se crean desde `registro.php`.
- **Cupón:** `CINE2026` con descuento de **$0.65**.
- **CinePoints:** +15 por boleto con tarjeta y +20 por boleto con Yappy.
- **Boleto digital:** código `CF-2026-XXXX` con QR, portada vertical `110 × 165 px`, recibo e impresión.

## Flujo de compra

1. `index.php` muestra la cartelera, el carrusel y la preventa; `detalle.php` carga horarios reales desde `api/horarios.php`.
2. `reserva.php` pide los boletos (`adulto`, `niño`, `tercera`, `discapacidad`) y los asientos. El botón inferior izquierdo dice **`REGRESAR`**. Se puede comprar como **invitado** (`COMPRA COMO INVITADO`) o con cuenta (`INICIAR SESIÓN` / `REGISTRARTE`).
   - Las butacas **disponibles son azules**, las **seleccionadas naranjas** y las **ocupadas/reservadas grises**.
3. Al continuar, `api/orden.php` valida cantidades, precios, sala y ocupación, **bloquea los asientos 7 minutos** y guarda la orden en `$_SESSION['orden']`.
4. `pago.php` muestra montos calculados en el servidor (`calcularTotales()`): boletos + **cargo $0.40 por boleto** − cupón `CINE2026`, subtotal, **ITBMS 7 %**. El pago se simula (Spreedly + Yappy); ver `PAGOS.md`.
5. `confirmar.php` hereda el **cronómetro global de 7 minutos** y confirma el pago contra `api/compra.php?accion=confirmar` dentro de una **transacción PDO**.
   - **Pago aprobado:** spinners secuenciales `Verificando tu pago` 2.5 s → `Reservando tus butacas` 1.8 s → `Generando tus entradas` 1.5 s (+0.5 s) con ganchos verdes, y se muestra el **boleto digital con QR** y **portada vertical `$pelicula['poster']`** (impresión con `cinefiloblack.png`).
   - **Pago rechazado o tiempo agotado:** `Verificando tu pago` gira 6 s (o hasta `00:00`), cambia a **X roja**, la mascota se **desacelera 1.2 s** y cae (`cinefilitocaido.webm` o SVG con sábana blanca + ojos `X` + fantasma), muestra **`¡UPS! Parece que el tiempo se ha agotado.`** y **`Regresando a reservar tus asientos...`**, **libera los asientos en MySQL** y regresa a `reserva.php` tras **7 segundos** con asientos deseleccionados.
6. El cronómetro es autoritativo del servidor: `$_SESSION['orden']['creado_en']` + `segundosRestantesOrden()`. Los bloqueos vencidos se eliminan con `liberarBloqueosExpirados()`; sin orden válida no se accede a pago/confirmación; bloqueo y compra usan **transacciones atómicas** PDO.

## Documentos legales

El pie (`php/footer.php`), `pago.php` y `registro.php` enlazan a:

```text
assets/docs/quienes-somos.pdf
assets/docs/terminos-condiciones.pdf
assets/docs/aviso-privacidad.pdf
assets/docs/politica-devoluciones.pdf
```

Los enlaces abren en **pestaña nueva** (`target="_blank"` + `rel="noopener noreferrer"`). **No se crea ningún `.pdf` físico todavía**: la carpeta `assets/docs/` contiene solo `.gitkeep`; colocar los PDF ahí los activa sin cambiar código.

## Calidad y pruebas automatizadas

Ver `PRUEBAS.md` para escenarios, datos, resultados y comandos. Ver `PAGOS.md` para el simulador de pagos.

Con Apache y MySQL activos y la base importada:

```bat
:: Validación de sintaxis
php -l ...
node --check ...

:: PHPUnit 11 (no hay Composer ni vendor/bin/phpunit; se usa el PHAR incluido)
php tests\phpunit.phar tests\CinefiloUnitTest.php
php tests\phpunit.phar tests\CinefiloIntegracionTest.php

:: E2E Playwright
npx playwright test tests/e2e/cinefilo.spec.js
```

**Limpieza final de la base:**

```bat
C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE C:/xampp/htdocs/cinefi/cinefilos.sql"
```

## Reglas de desarrollo

- 100 % Vanilla; **cero frameworks**; componentes repetitivos con `include`; no se altera el diseño CSS sagrado.
- **JS:** interacción de cliente, `fetch`, validación previa y peticiones asíncronas.
- **PHP + MySQL:** sesiones, validaciones de negocio, endpoints JSON y **PDO con consultas preparadas**.
- Comentarios `//` claros arriba de cada función modificada.
- SQL estándar (`PRIMARY KEY`, `FOREIGN KEY`, `NOT NULL`, `UNIQUE`, `DEFAULT`, `CHECK`); sin procedimientos almacenados.
