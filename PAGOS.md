# CINEFILO — Simulador de pagos

## Flujo

1. El usuario completa el pago en `pago.php` y pulsa **CONTINUAR**.
2. `js/pago.js` valida datos personales, método (`tarjeta` / `yappy`), número (Luhn para tarjetas), vencimiento, CVV y términos, sin marcar bordes rojos.
3. Si todo es válido, el formulario viaja por **POST** a `confirmar.php`.
4. `confirmar.php` hereda el cronómetro global de 7 minutos y `js/confirmar.js` envía el pago a `api/compra.php?accion=confirmar`.
5. `api/compra.php` ejecuta `usleep(900000)` (espera de pasarela) y llama a `simularAutorizacionPago($metodo, $numero)` en `php/logica.php`.
6. Si la autorización falla, la API responde **HTTP 402** con `{ ok: false, mensaje }`.
7. Si la orden o el bloqueo expiraron, responde **HTTP 409** y envía de vuelta a `reserva.php`.
8. Si el pago se aprueba, se confirma la compra en una transacción PDO: boleto, asientos y CinePoints.

## Secuencia visual de los pasos

El spinner circular (`@keyframes girarPaso`, 0.75 s) se muestra en el paso que está procesando y el texto pasa a negrita oscura (`#0B0D12`). La respuesta de `fetch` nunca salta los tiempos:

| Paso | Spinner visible | Luego |
|---|---|---|
| Verificando tu pago | 2.5 s desde la aprobación | Gancho verde |
| Reservando tus butacas | 1.8 s | Gancho verde |
| Generando tus entradas | 1.5 s | Gancho verde |
| Boleto final | 0.5 s con los tres ganchos | Se muestra el boleto |

Si el pago se rechaza, el spinner de **Verificando tu pago** gira **6 s** (o hasta que el cronómetro llegue a `00:00` si queda menos tiempo) antes de convertirse en la **X roja** y comenzar la caída.

## Fallo o tiempo agotado

Cuando la pasarela rechaza el pago o el cronómetro llega a `00:00`:

- El título queda exactamente en **`¡UPS! Parece que el tiempo se ha agotado.`**
- El subtítulo queda exactamente en **`Regresando a reservar tus asientos...`** con puntos suspensivos animados.
- Se ocultan el subtítulo de espera y el cronómetro.
- El paso **Verificando tu pago** se marca con una **X roja**.
- Los asientos se liberan de inmediato con `api/compra.php?accion=liberar`.
- Después de **7 segundos** se vuelve a `reserva.php` con los asientos deseleccionados.

La caída reproduce `assets/img/cinefilitocaido.webm` al terminar la desaceleración de `cinefilitocorriendo.webm` (1.2 s). Si el WebM de caída no existe, se usa el SVG limpio con sábana blanca, mascota de lado, ojos en X y fantasma pequeño.

## Números de prueba

### Tarjeta

| Escenario | Número | Resultado esperado |
|---|---|---|
| Tarjeta aprobada | `4242 4242 4242 4242` | `Pago aprobado.` |
| Tarjeta aprobada (Spreedly) | `5555 5555 5555 4444` | `Pago aprobado.` |
| Tarjeta sin fondos | `4000 0000 0000 0002` | `Fondos insuficientes. Intenta con otra tarjeta.` |
| Tarjeta rechazada por banco | `4000 0000 0000 9995` | `Pago rechazado por el banco emisor. Usa otra tarjeta o método.` |
| Tarjeta con Luhn inválido | `1234 5678 9012 3456` | Rechazada en la validación |

### Yappy

| Escenario | Número | Resultado esperado |
|---|---|---|
| Yappy confirmado | `6123-4567` / `61234567` | `Pago confirmado en Yappy.` |
| Yappy con saldo insuficiente | `6000-0002` / `60000002` | `Saldo insuficiente en tu cuenta Yappy.` |
| Yappy sin confirmación a tiempo | `6000-0000` / `60000000` | `No se confirmó el pago en Yappy a tiempo. Inténtalo de nuevo.` |

## Archivos involucrados

- `js/pago.js`: validación previa, cronómetro heredado y errores en `#error-pago`.
- `js/confirmar.js`: confirmación asíncrona, desaceleración, caída, liberación y redirección.
- `api/compra.php`: endpoint de compra, respuesta 402/409 y `accion=liberar`.
- `php/logica.php`: `simularAutorizacionPago`, totales y validaciones.
- `php/bloqueos.php`: bloqueo de 7 minutos y liberación de asientos.
- `tests/CinefiloUnitTest.php`: escenarios del simulador.
- `tests/e2e/cinefilo.spec.js`: compra real con números de prueba.
