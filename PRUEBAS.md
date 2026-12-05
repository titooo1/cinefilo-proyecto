# CINEFILO — Pruebas

Todas las pruebas se ejecutan con Apache y MySQL de XAMPP activos y la base `cinefilos` importada.

## Comandos

```bat
php tests\phpunit.phar tests\CinefiloUnitTest.php
php tests\phpunit.phar tests\CinefiloIntegracionTest.php
npx playwright test tests/e2e/cinefilo.spec.js
```

> No existe Composer ni `vendor/bin/phpunit` en el proyecto. Por eso se usa el PHAR incluido en `tests/phpunit.phar` (PHPUnit 11.5.58).

## Resultados verificados

| Suite | Comando | Resultado real |
|---|---|---|
| Unitarias | `php tests\phpunit.phar tests\CinefiloUnitTest.php` | **OK (17 tests, 74 assertions)** |
| Integración | `php tests\phpunit.phar tests\CinefiloIntegracionTest.php` | **OK (7 tests, 29 assertions)** |
| E2E | `npx playwright test tests/e2e/cinefilo.spec.js` | **6 passed** |

Entorno: PHP 8.2.12, MySQL de XAMPP, Playwright 1.65.1 y Chromium.

La configuración E2E deja `expect` en 15 s y el caso completo en 75 s para cubrir la secuencia visual de ~6.3 s con spinners antes de mostrar el boleto.

## Escenarios

### Unitarias (`tests/CinefiloUnitTest.php`)

Escenario: funciones puras sin base de datos ni red. Datos: cantidades, precios, cupones, tarjetas, Yappy y textos de registro. Resultado: montos, validaciones y autorizaciones deterministas.

| Caso | Datos | Resultado esperado |
|---|---|---|
| Totales con ITBMS | 1 adulto IMAX a $10.00 + cargo $0.40 | Subtotal $10.40, ITBMS $0.73, total $11.13 |
| Varias entradas y descuento | 2 adultos + 1 niño, cupón $0.65 | Subtotal $18.80, ITBMS $1.32, total $20.12 |
| Descuento mayor al cobro | Descuento $99.00 sobre $4.40 | Descuento topado a $4.40 y total $0.00 |
| Conteo y validación | Ceros, negativos, `vip`, mezcla válida | Solo la mezcla válida suma 3 |
| Correo | Válidos, sin arroba, sin dominio, 95 caracteres | Solo los bien formados pasan |
| Contraseña | 8, 7 y 0 caracteres | Mínimo 8 |
| Luhn | `4242...42`, `4111...11`, inválidas | Solo las válidas pasan |
| Yappy | 8 dígitos con prefijo 6 | Solo los válidos pasan |
| Tarjeta completa | Número, vencimiento y CVV | `null` en válida y mensajes exactos en errores |
| Registro | Nombre, correo, clave y confirmación | 4 errores exactos |
| Precios | Fila de exhibición con precios texto | Mapa float de 4 tarifas |
| Código y puntos | Fecha 2026-11-27 | `CF-2026-XXXX`, 15/20 puntos por boleto |
| Etiquetas | `IMAX` + `SUBTITULADA`, `3D` + `DOBLADA` | `Sala IMAX · Subtitulada`, `3D · Doblada` |
| Autorizaciones | Tarjetas/Yappy aprobados y rechazados | Mensajes exactos del simulador |

### Integración (`tests/CinefiloIntegracionTest.php`)

Escenario: base `cinefilos` recién importada. Datos: 5 películas, 5 banners, 27 salas, 132 asientos por sala, cartelera desde `2026-12-07`. Resultado: consultas, bloqueos y cupones reales sin dejar datos de prueba.

| Caso | Datos | Resultado esperado |
|---|---|---|
| Conexión y zona horaria | PDO y `date_default_timezone_get()` | Activa, `-05:00`, `America/Panama` |
| Cartelera y preventa | Dune: Parte Tres | Estreno `2026-12-17`, 5 banners, cartelera desde `2026-12-07` |
| Horarios 2D e IMAX | Película 2 y película 3 en `2026-12-07` | Listas no vacías |
| Asientos | Sala 1 | 132 asientos y 2 acompañantes |
| Bloqueo y expiración | Asiento libre, exhibición 1 | Ocupa y luego se libera al expirar |
| Cupón | `CINE2026` / `NOEXISTE` | Descuento 0.65 / `null` |
| Registro y avatar | `phpunit.integracion@cinefilo.test` | Alta única, avatar `av3`, historial vacío |

### E2E (`tests/e2e/cinefilo.spec.js`)

Escenario: Apache + MySQL sirviendo `http://localhost/cinefi`. Datos: base importada, cartelera desde `2026-12-07` y cuentas `e2e.*`. Resultado: flujo real en Chromium.

| Caso | Datos | Resultado esperado |
|---|---|---|
| Cartelera | 5 banners activos | 4 películas, cambio a preventa, header 64px, logo 42px y PDF legal con `target="_blank"` |
| Horarios | Película 2, sucursal 1, 2D doblada | La API y `detalle.php` muestran la misma hora |
| Registro | `e2e.registro@cinefilo.test` | Primer alta abre `perfil.php`; duplicado muestra error |
| Login | `e2e.login@cinefilo.test` | Credenciales válidas abren `perfil.php`; inválidas muestran error |
| Reserva | 1 boleto y 1 asiento | No avanza sin tickets y no supera el límite |
| Pago | Asiento G1 y tarjeta `4242...42` | Rechaza Luhn/Yappy/vencida y confirma boleto `CF-2026-XXXX` con póster 110×165 y botones blancos |

## Validación final de la base

Después de reimportar `cinefilos.sql`:

```text
peliculas=5
banners=5
salas=27
asientos_sala1=132
exhibiciones=1215
rango=2026-12-07..2026-12-23
usuarios=0
```

También se validó la sintaxis de los 25 archivos PHP y los 9 archivos JS con `php -l` y `node --check`, sin errores.
