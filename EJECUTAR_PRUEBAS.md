# CINEFILO — Pruebas (PHPUnit 11 y Playwright)

Este documento explica de forma ordenada qué archivos de prueba existen, qué cubren y cómo ejecutarlos.

## Resumen de los tres archivos de prueba

### 1. `tests/CinefiloUnitTest.php` — Pruebas unitarias (lógica pura)

- **Responsabilidad:** validar únicamente la lógica de negocio sin base de datos, sesión ni HTML.
- **Alcance:** `php/logica.php` (cálculos, validaciones y utilidades).
- **Cobertura:**
  - Cálculo de totales: boletos, cargo por servicio (`0.40`), ITBMS (7%), descuento con tope.
  - Conteo y validación de cantidades de boletos (cero, negativos, varios tipos).
  - Mapa de precios de una exhibición (`preciosDeExhibicion`).
  - Generación de código de reserva (`CF-YYYY-NNNN`) y puntos CinePoints (`puntosGanados`).
  - Validación de correo (`esCorreoValido`) y contraseña (`contrasenaValida`).
  - Algoritmo de Luhn (`algoritmoLuhn`) y validación de tarjeta (`validarFormaPago`).
  - Validación de celular Yappy (`esYappyValido` y `validarFormaPago`).
  - Validación de registro (`validarRegistro`) y sus mensajes de error.
- **Base:** ninguna (solo funciones puras).

### 2. `tests/CinefiloIntegracionTest.php` — Pruebas de integración (MySQL real)

- **Responsabilidad:** verificar contra la base de datos MySQL real (`cinefilos`) el comportamiento de los datos.
- **Alcance:** conexión PDO, zona horaria, catálogo, horarios, asientos, bloqueos, cupones y registro.
- **Cobertura:**
  - Conexión PDO activa y zona horaria `-05:00` / `America/Panama`.
  - Cartelera con al menos 3 películas y preventa con `Tempestad`.
  - Horarios disponibles en proyección 2D y en sala IMAX.
  - Cantidad de asientos por sala (132) y acompañantes de la fila A (2).
  - Bloqueo temporal de asientos (7 minutos), detección de ocupado y liberación al expirar.
  - Cupón activo `CINE2026` (descuento `0.65`) y código inexistente.
  - Registro de usuario, rechazo de correo duplicado, avatar y historial.
- **Base:** MySQL real (XAMPP), sin pasarela de pago.

### 3. `tests/e2e/cinefilo.spec.js` — Pruebas end-to-end (navegador Playwright)

- **Responsabilidad:** cubrir los casos de uso completos desde la interfaz de usuario.
- **Cobertura (CU = Caso de Uso):**
  - **CU-01:** cartelera con tres películas y cambio a la pestaña de preventa (`Tempestad`).
  - **CU-02:** consulta de horarios en `detalle.php` (incluido formato IMAX) y navegación a `reserva.php`.
  - **CU-03:** registro exitoso (redirección directa a `perfil.php`, sin mensajes intermedios), correo duplicado y login/contraseña incorrecta.
  - **CU-04:** selección de boletos y asientos en `reserva.php`, respetando límites, hasta avanzar a `pago.php`.
  - **CU-05:** aplicación de cupón `CINE2026` en la UI, validación de tarjeta inválida y compra completa hasta `confirmar.php`.
- **Base:** servidor PHP local (`http://localhost/cinefi`) + MySQL real.

## Separación por responsabilidad

| Archivo | Tipo | Base de datos | Navegador |
|---|---|---|---|
| `tests/CinefiloUnitTest.php` | Unitaria | No | No |
| `tests/CinefiloIntegracionTest.php` | Integración | Sí (MySQL) | No |
| `tests/e2e/cinefilo.spec.js` | E2E | Sí (MySQL) | Sí (Chromium) |

- Las **unitarias** prueban reglas de negocio puras (totales, validaciones, algoritmos).
- Las **de integración** prueban el cruce entre lógica y base de datos (consultas, bloqueos, cupones).
- Las **E2E** prueban el flujo completo del usuario en el navegador (UI + API + base).

## Cómo ejecutar

### PHPUnit 11 (pruebas unitarias y de integración)

Desde la raíz del proyecto:

```bash
php tests/phpunit.phar tests/CinefiloUnitTest.php
php tests/phpunit.phar tests/CinefiloIntegracionTest.php
```

Ejecutar una sola prueba puntual (sintaxis `--filter`):

```bash
php tests/phpunit.phar tests/CinefiloUnitTest.php --filter testAlgoritmoDeLuhn
php tests/phpunit.phar tests/CinefiloIntegracionTest.php --filter testCuponCine2026
```

> Requisito para las de integración: MySQL/MariaDB en XAMPP con la base `cinefilos` importada (`cinefilos.sql`).

### Playwright (pruebas E2E)

```bash
npx playwright test tests/e2e/cinefilo.spec.js
```

Ejecutar un solo caso de uso (con `-g`):

```bash
npx playwright test tests/e2e/cinefilo.spec.js -g "cartelera"
```

> Requisito: servidor PHP activo en `http://localhost/cinefi` y MySQL/MariaDB en XAMPP.

## Nota

- No se ejecutaron las pruebas en este proceso de reparación; solo se verificó la sintaxis de los archivos PHP y JavaScript con `php -l` y `node --check`.
