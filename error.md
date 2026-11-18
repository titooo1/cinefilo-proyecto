# Informe de errores y restauración de UI — CINEFILO

Auditoría de estabilidad y restauración de interfaz ejecutada sobre el proyecto
PHP/MySQL/CSS/JS. Documenta cada fallo detectado, su causa técnica raíz y los
archivos + líneas exactas modificados para dejarlo resuelto.

Fecha de la auditoría: 2026-11-17
Arquitectura respetada: PHP procedural nativo, sin frameworks, sin alterar
selecciones CSS ni la estructura visual (regla 1 de `AGENTS.md`).

---

## Resumen ejecutivo

| # | Fallo | Gravedad | Archivos tocados |
|---|-------|----------|------------------|
| 1 | `TypeError` fatal en `usuarioSesion()` por `$_SESSION['usuario']` no-array | Crítico | `php/sesion.php` |
| 2 | `css/pago.css` con 11 propiedades alteradas/eliminadas | Alto (UI) | `css/pago.css` |
| 3 | Nombre y apellido concatenados en un solo campo del ticket de pago | Alto | `pago.php` |
| 4 | Línea de descuento del cupón oculta en el Ticket Negro | Alto | `pago.php`, `js/pago.js` |
| 5 | Modal de invitado visible aun con sesión iniciada | Medio | `reserva.php`, `js/reserva.js` |
| 6 | `404 Not Found` al cerrar sesión desde `perfil.php` | Crítico | `api/auth.php` |
| 7 | "Mensaje de sesión" inferior en `pago.php` | No reproducido | sin cambios (verificado) |

---

## 1. `TypeError` fatal: `usuarioSesion(): Return value must be of type ?array, string returned`

### Síntoma
Cualquier petición a una vista autenticada (`perfil.php`, `pago.php` con sesión,
endpoints `/api/*`) terminaba en **`Fatal error: Uncaught TypeError`**.

### Causa técnica raíz
`php/sesion.php` declaraba `function usuarioSesion(): ?array` pero devolvía
`$_SESSION['usuario'] ?? null` **sin validar el tipo real del dato**. El valor
de `$_SESSION` se deserializa desde el archivo de sesión del servidor
(`C:\xampp\tmp\sess_*`), por lo que puede contener un escalar heredado de una
versión anterior del código (p. ej. un correo como `string`) en lugar del
`array` con `id/nombre/correo`. PHP 8 lanza el `TypeError` **antes** de poder
manejarlo, tumbando la página completa.

### Por qué no se corrigió solo en el punto de escritura
La escritura de `$_SESSION['usuario']` ya era única en el proyecto (ver §7),
pero **no controla lo que hay en la sesión ya existente en disco**: el dato
corrupto se reaprovecha en cada request hasta que se destruye la sesión. El
blindaje debe estar en la **lectura**.

### Archivos y líneas modificados
- **`php/sesion.php` — líneas 18-32** (`usuarioSesion()`):
  - `20`: se captura el valor en `$usuario`.
  - `22-25`: comentario de la razón del blindaje.
  - **`26-29`**: `if (!is_array($usuario)) { unset($_SESSION['usuario']); return null; }`
  - `31`: `return $usuario;` solo si es `array`.
- **`php/sesion.php` — línea 38** (`iniciarSesionUsuario()`): única escritura de
  `$_SESSION['usuario']`, conservada intacta (armónica `['id','nombre','correo']`).

### Verificación
Prueba unitaria de integridad con 7 casos (`string`, `int`, `bool`, `null`,
`stdClass`, arreglo válido, y el `unset`): **7/7 OK, sin `TypeError`**.

---

## 2. `css/pago.css`: 11 alteraciones sobre el diseño original

### Causa técnica raíz
Durante la migración HTML → PHP el CSS de la pasarela fue editado "sobre la
marcha" y **se perdió el archivo fuente**: cada edición eliminó o atenuó
propiedades sin dejar rastro, y al no existir control de versiones del original
la regresión pasó desapercibida. Efectos visibles: el Ticket Negro dejó de
pegarse al hacer scroll, el botón "Aplicar" se desalineó verticalmente respecto
al input del cupón y los estados de cupón/error quedaron anulados por reglas de
mayor especificidad definidas en `main.css`.

### Archivo y líneas modificados
**`css/pago.css` — contenido completo reemplazado por el diseño original
exacto (405 líneas)**. Las 11 divergencias corregidas y su línea final:

| Línea | Selector | Propiedad restaurada | Efecto del fallo |
|------:|----------|----------------------|------------------|
| 114 | `.titulo-seccion` | `border: none; padding-left: 0;` | títulos con borde/padding heredados |
| 262 | `.input-con-boton` | `align-items: center;` | botón desalineado respecto al input |
| 275-276 | `.btn-aplicar-interno` | `flex-shrink: 0;` + `transition: background-color 0.2s` | botón encogido y sin transición |
| 279 | `.btn-aplicar-interno.btn-rojo-equis` | `background-color: #dc2626 !important` | el `✕` de error no se pintaba de rojo |
| 280 | `.btn-aplicar-interno.btn-rojo-equis:hover` | `#b91c1c !important` | sin hover rojo |
| 281 | `.btn-aplicar-interno.btn-aplicado` | `#16a34a !important` | el estado "aplicado" no se pintaba de verde |
| 282 | `.btn-aplicar-interno.btn-aplicado:hover` | `#15803d !important` | sin hover verde |
| 285 | `.msg-feedback.error` | `color: #dc2626 !important` | mensaje de error en color heredado |
| 286 | `.msg-feedback.exito` | `color: #16a34a !important` | mensaje de éxito en color heredado |
| 287 | `.msg-feedback.oculto` | `display: none !important` | el feedback no podía ocultarse |
| 311-312 | `.card-ticket-negro` | `position: sticky; top: 2rem;` | **el ticket dejó de seguir el scroll** |

Conservadas íntegras: todas las clases de cupón (`.flecha-cupon`,
`.contenedor-cupon-flex`, `.btn-aplicar-interno`, `.msg-feedback`,
`.fila-cupon-oculta`, `.text-verde`), medidas, radios y el bloque responsive.

---

## 3. Nombre y apellido concatenados en `pago.php`

### Síntoma
El campo `#nombre` recibía el nombre completo ("Juan Perez Gomez") y `#apellido`
quedaba vacío: el formulario pedía `required` en ambos, y la confirmación de la
compra se enviaba con datos incorrectos o bloqueaba el envío.

### Causa técnica raíz
El modelo de datos guarda el nombre en **una sola columna** (`cliente.nombre`,
escrita desde `registro.php` sin apellido separado), pero el diseño de la
pasarela exige **dos inputs**. `pago.php` volcaba `$usuarioActual['nombre']`
entero en `#nombre` y nunca poblabo `#apellido`.

### Archivos y líneas modificados
- **`pago.php` — líneas 40-46**: separación con
  `explode(' ', trim($nombreCompleto), 2)`:
  - `43`: `$nombreCompleto` (con guarda `is_array($usuarioActual)` para invitados).
  - `44`: `$partesNombre = explode(' ', $nombreCompleto, 2)`.
  - `45`: `$nombreForm = $partesNombre[0] ?? '';` → **solo el primer nombre**.
  - `46`: `$apellidoForm = $partesNombre[1] ?? '';` → **el resto (apellido)**.
- **`pago.php` — línea 150**: `#nombre` → `value="<?= htmlspecialchars($nombreForm) ?>"`.
- **`pago.php` — línea 154**: `#apellido` → `value="<?= htmlspecialchars($apellidoForm) ?>"`.

### Verificación
Registro con sesión `"Juan Perez Gomez"` → `#nombre = "Juan"` y
`#apellido = "Perez Gomez"`: **OK**.

---

## 4. Descuento del cupón oculto en el Ticket Negro

### Síntoma
Al aplicar `CINE2026` el servidor devolvía `ok: true` y el monto se recalculaba,
pero **la línea verde `Descuento aplicado` no aparecía nunca** en el ticket; el
total sí cambiaba, generando la sensación de descuento "fantasma".

### Causa técnica raíz
Dos fallas encadenadas:
1. **`pago.php`** renderizaba la fila `#tr-cupon` con la clase
   `fila-cupon-oculta` **fijada de forma incondicional**. En `css/pago.css:343`
   esa clase es `display: none`, así que la fila estaba muerta en todo momento.
2. **`js/pago.js`** actualizaba el texto y el monto (`tk-descuento`,
   `tk-descuento-label`) pero **nunca quitaba la clase**, por lo que el DOM se
   modificaba sobre un elemento invisible. Además, el estado de éxito no limpiaba
   `btn-rojo-equis` y el de error no limpiaba `btn-aplicado`, pudiendo coexistir
   las dos clases en el mismo botón.

### Archivos y líneas modificados
- **`pago.php` — líneas 320-323**: clase condicional en el servidor →
  `<?= ((float) ($totales['descuento'] ?? 0) > 0) ? '' : ' fila-cupon-oculta' ?>`.
  La fila se mantiene **justo antes de `Subtotal`** (posición original intacta).
- **`js/pago.js` — líneas 23-26**: nuevo helper `alternarFilaCupon(visible)`.
- **`js/pago.js` — línea 39**: `aplicarTotales()` alterna la fila según
  `totales.descuento > 0` (aplicar cupón → visible; quitar → oculta).
- **`js/pago.js` — líneas 46-49**: al precargar una sesión con cupón ya
  aplicado se muestra la fila y se fija la etiqueta `Descuento aplicado`
  (antes se renombraba a "Cupón X", desviándose del texto del diseño).
- **`js/pago.js` — línea 192**: en **éxito** se hace
  `classList.remove("btn-rojo-equis")` antes de aplicar `btn-aplicado` (verde).
- **`js/pago.js` — línea 202**: en **error** se hace
  `classList.remove("btn-aplicado")` antes de aplicar `btn-rojo-equis` (`✕` rojo).

El monto lo sigue calculando **solo el servidor** (`api/compra.php` →
`calcularTotales()`); `CINE2026` tiene `descuento = 0.65` en `cinefilos.sql:283`,
lo que produce exactamente **`-$0.65`**.

### Verificación
Con cupón: fila visible sin clase oculta + `-$0.65` en `.text-verde` + posición
antes de `Subtotal` + etiqueta `Descuento aplicado` → **OK**.
Sin cupón / tras "Quitar": fila vuelve a `fila-cupon-oculta` → **OK**.

---

## 5. Modal de invitado redundante con sesión activa

### Síntoma
Con sesión iniciada, al entrar o volver a `reserva.php` (p. ej. después de
autenticarse desde el propio modal con `redirigir=reserva.php?exhibicion_id=N`)
se volcía a mostrar la pregunta **"¿Ya eres parte de los Cinefilitos? —
INICIAR SESIÓN / REGISTRARTE / COMPRA COMO INVITADO"**.

### Causa técnica raíz
El markup del modal `#modal-cinefilitos` estaba **embebido de forma
incondicional** en `reserva.php` (CSS `.capa-overlay-modal` lo pinta visible por
defecto). Solo existía una forma de ocultarlo: pulsar "COMPRA COMO INVITADO"
(`cerrarModalInvitado()`), que agrega un `display:none` **en línea y temporal**,
que se pierde en cualquier recarga. Ni PHP ni JS conocían el estado de sesión.

### Archivos y líneas modificados
- **`reserva.php` — línea 45**: `$conSesion = usuarioSesion() !== null;`
- **`reserva.php` — línea 54**: `'autenticado' => $conSesion` dentro de
  `$datosReserva` (lo consume `js/reserva.js`).
- **`reserva.php` — líneas 75-87**: el modal completo queda dentro de
  `<?php if (!$conSesion): ?> … <?php endif; ?>` → **con sesión el modal no se
  genera siquiera**; sin sesión se conserva idéntico al diseño.
- **`js/reserva.js` — línea 7**: `'autenticado: false'` como valor por defecto.
- **`js/reserva.js` — línea 22**: `if (DATOS.autenticado) cerrarModalInvitado();`
  (red de seguridad ante cualquier reaparición del modal).

El botón CONTINUAR/PAGAR ASIENTOS ya redirigía directo a `pago.php`
(`js/reserva.js:141` con `api/orden.php:88` → `redirigir: 'pago.php'`); no se
requirió tocar esa ruta.

### Verificación
- Invitado sin sesión → modal presente (diseño intacto): **OK**.
- Con sesión → `modal-cinefilitos` ausente y `"autenticado":true` en los datos: **OK**.

---

## 6. `404 Not Found` al cerrar sesión desde `perfil.php`

### Síntoma
Al pulsar "Cerrar sesión" (`perfil.php`) el navegador navegaba a
`http://localhost/cinefi/api/index.php` → **404 Not Found** (la sesión sí se
cerraba).

### Causa técnica raíz
**Confusión entre ruta relativa al documento y relativa al proyecto.**
El endpoint vive en `/cinefi/api/auth.php` y emitía
`header('Location: index.php')`. Según RFC 3986, una `Location` sin `../` ni
`/` inicial se resuelve contra el **directorio del documento solicitado**, no
contra la raíz de la aplicación:

```
/cinefi/api/auth.php  +  Location: index.php  →  /cinefi/api/index.php  →  404
```

(El enlace del botón en `perfil.php:76` sí era correcto: `'api/auth.php?action=logout'`,
relativo y sin `/` inicial; el defecto estaba únicamente en la respuesta de
`Location`.)

### Archivos y líneas modificados
- **`api/auth.php` — líneas 92-95**: comentario que documenta la causa.
- **`api/auth.php` — línea 97**: `header('Location: ../registro.php?mode=login');`
  → `../` sube de `/api/` al proyecto: `/cinefi/registro.php?mode=login`
  (relativa al proyecto, **sin `/` inicial** que apuntaría a
  `http://localhost/registro.php`).
- **`api/auth.php` — línea 101**: rama JSON (fetch) →
  `'redirigir' => 'registro.php?mode=login'` (relativa al documento de la vista).
- **`api/auth.php` — línea 6**: docblock actualizado al nuevo destino.

La llamada a `cerrarSesionUsuario()` (línea 90) ya era correcta y se conserva.

### Verificación
- `GET /api/auth.php?action=logout` → **302** con
  `Location: ../registro.php?mode=login`: **OK**.
- Siguiendo la redirección como lo haría el navegador: **200** en
  `/registro.php?mode=login`, **sin 404**: **OK**.
- `api/sesion.php` responde `autenticado: false` tras el logout: **OK**.

---

## 7. Auditoría complementaria: sobrescrituras de `$_SESSION['usuario']`

Búsqueda global de escrituras (`$_SESSION['usuario'] = …` y `SESSION['usuario']`)
en todo el repositorio:

| Ubicación | Resultado |
|-----------|-----------|
| `php/sesion.php:38` | Única escritura, dentro de `iniciarSesionUsuario()` (armónica completa) |
| `api/auth.php:52` (registro) | ✔ llama `iniciarSesionUsuario($cliente)` con el arreglo completo |
| `api/auth.php:80` (login) | ✔ llama `iniciarSesionUsuario($cliente)` con el arreglo completo |
| `registro.php` / `api/*` / resto | ✔ sin escrituras directas |
| `login.php` | **No existe**: el acceso vive en `registro.php` (`?mode=login`) |
| `$_SESSION = []` | Solo en `php/sesion.php:48` (`cerrarSesionUsuario()`) |

**Conclusión:** ninguna vista ni endpoint escribe un `string` suelto. La única
fuente posible del valor corrupto eran sesiones heredadas en disco, por lo que
el blindaje de lectura (§1) es la solución definitiva.

---

## 8. "Mensaje de sesión inferior" en `pago.php` — verificado, sin cambios

Se buscó en `pago.php` cualquier texto, bloque o enlace inferior que invite a
"Iniciar sesión" (patrones: `sesi`, `Iniciar`, `login`, `registro.php`,
`invitad`, `footer`, `<a href`). Resultado: **no existe en el archivo**.

Únicos enlaces presentes en `pago.php`:
- `:98` logo → `index.php`
- `:100` / `:102` pasos → `index.php` / `reserva.php`
- `:278` legales → `#` (Términos / Aviso de Privacidad)

El pie real es `.footer-ticket-total` (línea 336), que es la **fila de "Monto
total"** del Ticket Negro, no un mensaje de acceso. Tampoco `js/pago.js` inyecta
texto de sesión (solo comentarios). **No se eliminó nada para no romper el
diseño** (regla 1 de `AGENTS.md`).

---

## 9. Pruebas de regresión ejecutadas

| Prueba | Resultado |
|--------|-----------|
| `php -l` sobre `php/sesion.php`, `pago.php`, `reserva.php`, `api/auth.php` | 0 errores de sintaxis |
| `tests/unitarias.php` | **45/45 OK, 0 fallos** |
| `tests/e2e.ps1` (flujo completo con MySQL) | **46/46 OK, 0 fallos** |
| Verificación dirigida de esta auditoría (24 comprobaciones HTTP reales) | **24/24 OK** |
| Blindaje de sesión corrupta (`string`, `int`, `bool`, `null`, `stdClass`) | **7/7 OK, sin `TypeError`** |

Cobertura de la verificación dirigida: modal de invitado con y sin sesión,
separación nombre/apellido, ausencia de invitación de sesión en `pago.php`,
fila de cupón oculta/visible/`-$0.65`/posición respecto a `Subtotal`,
`302` + `Location` del logout y redirección final sin `404`.

---

## 10. Lista de archivos modificados (referencias exactas)

| Archivo | Líneas | Tarea |
|---------|--------|-------|
| `css/pago.css` | 1-405 (restauración completa; 11 divergencias en 114, 262, 275-276, 279-282, 285-287, 311-312) | TAREA 1 |
| `php/sesion.php` | 18-32 (blindaje), 38 (única escritura verificada) | TAREA 2 |
| `pago.php` | 40-46, 150, 154 (nombre/apellido); 320-323 (fila de cupón) | TAREA 3 |
| `js/pago.js` | 23-26, 39, 46-49, 192, 202 (cupón y estados del botón) | TAREA 3 |
| `reserva.php` | 45, 54, 75-87 (modal solo para invitados) | TAREA 4 |
| `js/reserva.js` | 7, 22 (bandera de sesión) | TAREA 4 |
| `api/auth.php` | 6, 92-95, 97, 101 (logout sin 404) | TAREA 4 |
| `perfil.php` | 76 (verificado, ruta ya correcta — sin cambios) | TAREA 4 |
| `error.md` | archivo nuevo (este informe) | TAREA 5 |
