# correccion.md — Informe de correcciones aplicadas (Fase 2, Fase 3, Ronda 2 y Ronda 3)

**Fecha:** 2026-11-17 → 2026-11-18 · **Proyecto:** CINEFILO (`http://localhost/cinefi/index.php`)
**Base de comparación:** hallazgos documentados en `mejoras.md` (auditoría previa a los cambios).
**Reglas respetadas:** `AGENTS.md` (PHP procedural nativo, consultas preparadas PDO, cero frameworks,
el diseño visual es sagrado salvo las correcciones de estabilidad expresamente autorizadas).

---

## Resumen

| # | Corrección | Archivos | Estado |
|---|---|---|---|
| 1 | Separación real de **Audio/Idioma** vs **Formato de visualización** (BD + PHP + vistas + JS) | `cinefilos.sql`, `php/logica.php`, `php/consultas.php`, `api/horarios.php`, `api/orden.php`, `api/compra.php`, `detalle.php`, `reserva.php`, `pago.php`, `js/detalle.js` | ✅ |
| 2 | **IMAX / VIP fuera de la columna `formato`**: en la BD solo proyección (2D/3D); **IMAX vuelve como filtro de sala** en la interfaz (Ronda 2, §6.2) | `cinefilos.sql`, `detalle.php`, `api/horarios.php`, `php/consultas.php`, `pago.php` | ✅ |
| 3 | **Estabilidad visual**: scrollbar estable, botón de cupón con ancho fijo, `transition: all` acotadas, horas envueltas | `css/main.css`, `css/pago.css`, `css/cartelera.css`, `css/detalle.css`, `css/reserva.css`, `css/perfil.css` | ✅ |
| 4 | **Limpieza PHP**: docblocks y comentarios reescritos para describir el dominio real; sin código muerto | `api/horarios.php`, `php/consultas.php`, `php/logica.php`, `js/detalle.js`, `cinefilos.sql`, `detalle.php` | ✅ |
| 5 | **Pruebas actualizadas** (2 asertaciones codificaban el error de dominio) | `tests/unitarias.php` | ✅ |

| 6 | **UTF-8 en BD y ficheros** (`Venom: El Último Baile`, `Colón`, `Panamá`) | `php/conexion.php`, `cinefilos.sql`, BD local `cinefilos` | ✅ §6.1 |
| 7 | **Filtros 2D / 3D / IMAX** (+ audio) coherentes en vista, API y datos | `detalle.php`, `php/consultas.php`, `api/horarios.php` | ✅ §6.2 |
| 8 | **Horarios como `<button>`** (sin previsualizar la URL `.php`) | `js/detalle.js`, `css/detalle.css` | ✅ §6.3 |
| 9 | **Login**: redirección contextual, sin pantalla intermedia, error dentro del formulario y `autocomplete` | `registro.php`, `js/registro.js`, `css/formulario.css`, `php/header.php` | ✅ §6.4 |
| 10 | **Colorimetría azul / cian** (sin naranja ni carmín en los acentos de UI) | `css/{main,cartelera,detalle,reserva,pago,perfil,confirmar,formulario}.css` | ✅ §6.5 |

| 11 | **Mapa de asientos con sus colores originales** (seleccionado naranja `#ea580c`) | `css/reserva.css` | ✅ §7.1 |
| 12 | **`IR A RESERVAR` en blanco sobre azul rey** + resaltado de etiquetas activas | `css/detalle.css`, `detalle.php`, `js/detalle.js` | ✅ §7.2 |
| 13 | **Escala de tonos oscuros** `#020919` / `#091122` / `#111c33` con borde cian | `css/{main,pago,perfil,confirmar,reserva}.css` | ✅ §7.3 |
| 14 | **Pago estricto**: Algoritmo de Luhn, vencimiento, CVV y Yappy de 8 dígitos (front + back) | `js/pago.js`, `api/compra.php`, `pago.php`, `tests/e2e.ps1` | ✅ §7.4 |
| 15 | **Cache-busting con `filemtime()`** en las 7 vistas (21 recursos) | `index,detalle,reserva,pago,confirmar,perfil,registro.php` | ✅ §7.5 |

---

## 1. Separación de Audio/Idioma y Formato de Visualización

### 1.1 Base de datos — `cinefilos.sql` (reimportada desde cero)

| Línea(s) | Cambio |
|---|---|
| 89 | **Eliminada** la columna `pelicula.formatos` (mezclaba proyección con audio y quedó sin uso al derivar los datos de las funciones reales). Sin datos muertos en el esquema. |
| 122 | `formato VARCHAR(10) NOT NULL DEFAULT '2D'` — restringido a **proyección** (`2D` / `3D`) con comentario de dominio. |
| 123 | **Nueva columna** `audio VARCHAR(16) NOT NULL DEFAULT 'SUBTITULADA'` — pista de audio/idioma. |
| 129 | `chk_exhibicion_formato CHECK (formato IN ('2D', '3D'))` — ya **no** admite `DOB` ni `SUBTITLE`. |
| 130 | **Nuevo** `chk_exhibicion_audio CHECK (audio IN ('DOBLADA', 'SUBTITULADA', 'ORIGINAL'))`. |
| 241 | `INSERT INTO pelicula (…, produccion) VALUES` — sin la columna `formatos`. |
| 389 | `INSERT INTO exhibicion (…, horario, formato, audio) VALUES`. |
| **390-809** | **420 filas** de semilla reescritas con las dos columnas separadas. |

**Reglas de la semilla (420 funciones):**

| Regla aplicada | Resultado |
|---|---|
| Salas 3, 6 y 9 (`tipo_sala = IMAX`) → `formato = '3D'` | 84 funciones en 3D |
| Resto de salas → `formato = '2D'` | 336 funciones en 2D |
| Valor histórico `'2D'` / `'DOB'` → `audio = 'DOBLADA'` | 210 |
| Valor histórico `'SUBTITLE'` → `audio = 'SUBTITULADA'` | 189 |
| `'SUBTITLE'` de la película 2 (*Oasis*) → `audio = 'ORIGINAL'` | 21 (demuestra el tercer valor del dominio) |

> La regla "sala IMAX = proyección 3D" mantiene **IMAX como atributo de la entidad `sala`**
> (`tipo_sala`, líneas 227/232/238) y jamás como formato de la función. **VIP no existía en el
> proyecto** (verificado con grep global); se deja asentado que, si se incorpora, su sitio es
> `tipo_sala`, nunca `exhibicion.formato` ni los botones de proyección.

**Reimportación desde cero (phpMyAdmin/MySQL):** `DROP DATABASE` + `CREATE` + importación completa
del script → **`exit=0`, cero errores**. Verificado:

```
tablas 10 · peliculas 10 · exhibiciones 420
exh_2D 336 · exh_3D 84
audio_doblada 210 · audio_sub 189 · audio_orig 21
chk_exhibicion_formato: formato in ('2D','3D')
chk_exhibicion_audio:   audio in ('DOBLADA','SUBTITULADA','ORIGINAL')
prueba negativa: INSERT con formato='IMAX' → ERROR 4025 CONSTRAINT chk_exhibicion_formato failed
```

### 1.2 Lógica pura — `php/logica.php`

| Línea(s) | Cambio |
|---|---|
| 102-108 | `etiquetaFormato()` **corregida**: antes `etiquetaFormato('2D')` devolvía `'2D Doblada'` (un formato de proyección traducido como audio); ahora devuelve `2D` / `3D` (y `2D` por defecto si el valor no es válido). |
| 109-119 | **Nueva** `etiquetaAudio()` → `Doblada` / `Subtitulada` / `Idioma Original`. |
| 121-125 | **Nueva** `etiquetaFuncion($formato, $audio)` → `"2D · Subtitulada"` (etiqueta completa de una función). |
| 127-143 | **Nueva** `normalizarAudio()` → admite los alias históricos `DOB`/`SUBTITLE` y devuelve `''` para valores que no son audio (`IMAX`, `VIP`…). |

### 1.3 Datos — `php/consultas.php`

| Línea(s) | Cambio |
|---|---|
| 10 | `EXHIBICION_COMPLETA_SQL` incluye ahora `e.audio` (además de `e.formato`), por lo que toda exhibición traída desde la BD trae **ambos** ejes. |
| 56-110 | `horariosDisponibles(…, $formato, $audio = '')`: construye el `WHERE` con marcadores preparados; filtra por proyección (`e.formato`), por audio (`e.audio`) o por ambos; si `$formato` trae un valor histórico de audio (`SUBTITLE`/`DOB`) lo interpreta como audio (**compatibilidad total con el código y las pruebas antiguas**) y devuelve `[]` para valores no válidos (`IMAX`, `VIP`). |
| 112-129 | **Nueva** `formatosDePelicula($id)` → `['proyeccion' => […], 'audio' => […]]` desde `SELECT DISTINCT … FROM exhibicion` (una sola fuente de verdad, orden `2D→3D` y `DOBLADA→SUBTITULADA→ORIGINAL`). |

### 1.4 Endpoints — `api/`

| Archivo / líneas | Cambio |
|---|---|
| `api/horarios.php` **3-7** | Docblock actualizado con los parámetros reales (`formato=2D&audio=SUBTITULADA`). |
| `api/horarios.php` **15, 26-33, 35** | Nuevo parámetro `audio`; validación que acepta proyección (`2D`/`3D`) o audio (con alias) y **rechaza con 400** salas especiales disfrazadas de formato (`IMAX`, `VIP`); llamada con ambos filtros. |
| `api/orden.php` **80** | La orden en sesión guarda `'audio' => $exhibicion['audio']` junto al `formato`. |
| `api/compra.php` **230** | `'formato' => etiquetaFuncion($orden['formato'], $orden['audio'])` → la confirmación muestra la función real. |

### 1.5 Vistas y cliente

| Archivo / líneas | Cambio |
|---|---|
| `detalle.php` **29-32** | `$disponibles = formatosDePelicula(...)` + `$etiquetaInicial` (etiqueta real de la primera función disponible). |
| `detalle.php` **39, 49** | Línea de metadatos y ficha técnica "En exhibición en" construidas con proyección + audio reales (antes: columna `formatos` con `DOB \| 2D \| SUBTITLE`). |
| `detalle.php` **127-134** | Bloque "VISUALIZACIÓN" ahora **solo proyección**: botones generados desde la BD (`2D` / `3D`). Desaparece el botón `SUBTITLE` presentado como formato. |
| `detalle.php` **136-146** | **Nuevo bloque** "SELECCIONE EL AUDIO" (`#grupo-audio`) con las pistas reales de la cinta: `Doblada`, `Subtitulada`, `Idioma Original`. Mismas clases `.bloque-filtro` / `.grupo-botones` / `.btn-opcion` → misma estética, sin tocar CSS. |
| `detalle.php` **179-186** | Fila de etiquetas ya **no es hardcodeada**: se generan desde la BD. Eliminados `4DX` e `Infinity Vision` (datos inexistentes), `IMAX` (es sala, no formato) y `DOB`/`SUBTITLE` (eran audio). |
| `detalle.php` **189** | `<h4 id="formato-resultado">` con la etiqueta real (antes `2D SUBTITLE` fijado en HTML). |
| `js/detalle.js` **1, 17** | Comentarios actualizados (4 campos de selección, ejes separados). |
| `js/detalle.js` **20, 31-43** | Selección de `#grupo-audio`, mapa `ETIQUETAS_AUDIO` (espejo de `etiquetaAudio()`) y `seleccion.audio`. |
| `js/detalle.js` **74-80, 99, 103** | `cargarHorarios()` envía `audio`; el despliegue exige cine + formato + audio + fecha; el título muestra `2D · Subtitulada` (antes generaba el literal **"2D 2D"** al elegir 2D). |
| `js/detalle.js` **126-133** | Manejador de clic del grupo de audio. |
| `reserva.php` **115** | El banner de la reserva muestra la función real: `…03:50 p. m. · 2D · Subtitulada` (antes no mostraba ni audio ni proyección). |
| `pago.php` **32** | Respaldo de seguridad con `formato='2D'`, `audio='DOBLADA'` y `tipo_sala='Premium'` (antes `'formato' => 'DOB'`). |
| `pago.php` **298-299** | Fila **Sala** → `Sala 8 · Premium` (el `tipo_sala` real: aquí es donde vive IMAX/VIP) y fila **Función** → `2D · Subtitulada`. Eliminado el literal `· 2D Digital`. |

### 1.6 Compatibilidad (ninguna ruta rota, pasarela intacta)

* `api/horarios.php?...&formato=SUBTITLE` y `&formato=DOB` **siguen funcionando** (alias históricos):
  lo exigen `tests/integracion.php:70` y cualquier llamada antigua.
* `&formato=IMAX` sigue devolviendo **400** en la API y **0 funciones** en `horariosDisponibles()`
  (`tests/integracion.php:73`) — ahora por el motivo correcto: no es un formato de proyección.
* No se renombró ni eliminó **ninguna** ruta, archivo ni endpoint.
* `pago.php` solo cambió **dos etiquetas de render** (líneas 298-299): la lógica de la pasarela
  (totales `$7.38`/`$6.69`, cupón, método de pago, redirecciones, asientos) **no se tocó** y está
  cubierta por las 46 pruebas E2E.

---

## 2. Estabilidad visual (micro-movimientos CSS)

| Archivo / líneas | Corrección | Efecto |
|---|---|---|
| `css/main.css` **17-19** | `html { overflow-y: scroll; scrollbar-gutter: stable; }` (mismo patrón que ya usaban `pago.css`, `perfil.css` y `confirmar.css`). | Desaparece el salto horizontal de ~15-17 px en **index, detalle, reserva y registro** al crecer el contenido (p. ej. al revelar `#horarios-disponibles` o alternar pestañas). |
| `css/pago.css` **271-278** | `min-width: 5.5rem; text-align: center;` en `.btn-aplicar-interno`. | El botón de cupón mantiene el mismo ancho en los estados `Aplicar` / `✕` / `Quitar`: deja de redimensionar el input ~35-40 px en cada clic. |
| `css/cartelera.css` **92** | `transition: all` → `color, border-color` | Transición acotada a lo que realmente cambia. |
| `css/detalle.css` **205** | `transition: all` → `border-color, background-color` (`.btn-opcion`) | Ídem. |
| `css/detalle.css` **306** | `transition: all` → `background-color, border-color` (`.btn-hora`) | Ídem. |
| `css/detalle.css` **294-295** | `.grupo-horas` con `flex-wrap: wrap`. | Con 6+ horarios los botones envuelven en vez de desbordar y disparar scroll horizontal. |
| `css/reserva.css` **249** | `transition: all` → `background-color, color` (`.btn-circulo-*`) | Ídem. |
| `css/reserva.css` **336** | `transition: all` → `background-color` (`.btn-accion-*`) | Ídem. |
| `css/perfil.css` **156** | `transition: all` → `background-color, border-color, color` (`.btn-subtle-outline`) | Ídem. |

**Resultado:** `grep "transition: all"` en `/css` → **0 coincidencias** (antes 6).
Ninguna de estas reglas altera el diseño en reposo: solo se acotó qué propiedades se animan y se
reservó el espacio que ya debería estar reservado.

**No aplicado (documentado en `mejoras.md`, requiere decisión):** el empuje vertical de
`.msg-feedback` al aparecer en `pago.css`, el anillo `:focus-visible` de `.input-desplegable`
(accesibilidad, sin efecto en el layout) y la propuesta de paleta (§2.3 de `mejoras.md`).

---

## 3. Limpieza y documentación del código PHP

| Archivo / líneas | Cambio |
|---|---|
| `api/horarios.php` **3-7, 26** | Docblock y comentario de validación describen los ejes reales (antes documentaba `formato=SUBTITLE` como si fuera formato). |
| `php/consultas.php` **56-64** | Docblock de `horariosDisponibles()` explica proyección + audio y la compatibilidad con valores históricos. |
| `php/logica.php` **102, 109, 121, 127** | Cuatro docblocks de una línea, sin ruido. |
| `js/detalle.js` **1, 17, 31** | Comentarios actualizados (antes decían "formato y fecha" / "los 3 campos"). |
| `cinefilos.sql` **122-123, 388** | Comentarios de columna y de bloque de semilla actualizados. |
| `detalle.php` **3, 29, 127, 136, 179** | Docblock de vista y comentarios de bloque HTML ajustados al nuevo modelo. |

**Verificación de la capa de datos (PDO):**
* `php -l` limpio en **todos** los `.php` del proyecto (18 archivos principales + `tests/`): 0 errores.
* Todas las funciones nuevas/modificadas usan `conexion()->prepare()` + `execute([...])` con
  marcadores posicionales (`horariosDisponibles`, `formatosDePelicula`); ninguna concatenación de
  entrada de usuario en SQL; `ATTR_EMULATE_PREPARES => false` sigue activo.
* Sin código muerto: `etiquetaFormato()` conserva su nombre y ahora se usa correctamente en
  `pago.php`, `api/compra.php` y las vistas; las funciones nuevas tienen llamadas reales.
* Sin `echo` de depuración, `var_dump`, `@` ni credenciales duplicadas.

---

## 4. Resultados de las pruebas (re-ejecutadas tras los cambios)

| Suite | Antes | Después | Resultado |
|---|---|---|---|
| `tests/unitarias.php` | 45 comprobaciones | **53** | **53/53 — 0 fallos** |
| `tests/e2e.ps1` | 46 comprobaciones | 46 | **46/46 — 0 fallos** (ejecutado **tres veces**) |
| `tests/integracion.php` (BD) | 39 comprobaciones | 39 | **39/39 — 0 fallos** |
| Verificación HTTP dirigida (Apache, 43 comprobaciones) | — | 43 | **43/43 — 0 fallos** |
| `php -l` sobre todos los `.php` | limpio | limpio | **0 errores** |

### 4.1 Cambios en `tests/unitarias.php` (líneas 93-104)

Dos asertaciones antiguas **codificaban el error de dominio** y fueron corregidas:

| Antes (incorrecto) | Después |
|---|---|
| `comprobar('Etiqueta SUBTITLE', '2D Subtitulada', etiquetaFormato('SUBTITLE'))` | eliminada |
| `comprobar('Etiqueta 2D', '2D Doblada', etiquetaFormato('2D'))` | eliminada |

Añadidas 11 comprobaciones para los ejes separados y los helpers nuevos:

```
Proyección 2D · Proyección 3D · Proyección no válida usa 2D
Audio doblada · Audio subtitulada · Audio idioma original
Función completa ('2D · Subtitulada')
Alias histórico SUBTITLE · Alias histórico DOB · Valor de sala no es audio
```

### 4.2 Verificación HTTP dirigida (43/43) — resumen

* **detalle.php**: grupo `#grupo-audio` presente, botones `DOBLADA`/`SUBTITULADA`, sin `SUBTITLE`,
  sin `4DX`, sin `Infinity Vision`, sin `IMAX`/`DOB` como formato, etiquetas reales `Doblada` y
  `Subtitulada`, sin errores PHP.
* **detalle.php?pelicula_id=9** (salas IMAX): ofrece `3D` y no `2D` · **?pelicula_id=2**: ofrece
  `Doblada` e `Idioma Original` y no `Subtitulada` (los filtros reflejan funciones reales).
* **api/horarios.php**: `2D+DOBLADA→10:00`, `2D+SUBTITULADA→15:50`, `2D` solo → 2 funciones,
  alias `SUBTITLE` → OK, `3D` válido sin funciones para RE, `IMAX` → 400, `audio=IMAX` → 400,
  `3D+SUBTITULADA` en Don Bosco → función disponible.
* **reserva.php**: banner con `2D · Subtitulada`.
* **pago.php**: `Sala 8 · Premium` + `2D · Subtitulada`, sin `2D Digital` hardcodeado.
* **confirmar.php**: código `CF-2026-XXXX` y `2D · Subtitulada` en la confirmación.
* **Limpieza**: el cliente de prueba se eliminó; la BD queda sin filas de test.

### 4.3 Estado final de la BD (`cinefilos`)

```
clientes 0 · reservas 8 (semilla) · boletos 2 (semilla) · exhibiciones 420
columna pelicula.formatos: no existe
```

---

## 5. Límites respetados (lo que NO se tocó)

1. **Diseño visual**: no se modificó ningún selector, proporción, color ni componente existente;
   lo único añadido es un bloque de filtro con las mismas clases que sus hermanos (requisito
   explícito de separar audio de proyección) y las correcciones de estabilidad autorizadas (§2).
2. **Pasarela de pago**: cero cambios en montos, cupón, validación, sesiones o redirecciones;
   verificado con las 46 pruebas E2E (totales `$7.38` / `$6.69` intactos).
3. **Rutas**: ninguna eliminada ni renombrada; todos los endpoints siguen respondiendo igual.
4. **Paleta de colores**: en la Fase 2/3 no se repintó nada. En la **Ronda 2** la paleta **sí se
   cambió por encargo** (§6.5): azul marino `#03122e` / azul rey `#1d4ed8` sobre fondo blanco y
   cian `#38bdf8` sobre fondo oscuro, eliminando naranja `#ea580c` y carmín `#e11d48` de los
   acentos de UI. Con ello la propuesta de `mejoras.md` §2.3 queda **supersedida**.
5. **SQL importable desde cero**: el script completo se reimportó con `DROP DATABASE` previo y
   terminó sin errores, con CHECKs activos y datos semilla correctos.

---

## 6. Ronda 2 — Codificación UTF-8, filtros, login y colorimetría

Encargo posterior a las Fases 2/3. Mismas reglas de `AGENTS.md`: PHP procedural nativo, sin
frameworks y con el diseño visual intacto salvo los cambios de color expresamente pedidos.

### 6.1 Codificación UTF-8 (Tarea 1)

| Archivo : línea | Cambio |
|---|---|
| `php/conexion.php:26` | DSN PDO con `charset=utf8mb4` (verificado: ya estaba; se confirma como obligatorio). |
| `cinefilos.sql:6` | `SET NAMES utf8mb4;` antes de cualquier DML. |
| `cinefilos.sql:10-12` | `CREATE DATABASE ... DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`. |
| `cinefilos.sql:38` (y el resto de tablas) | `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`. |

**Diagnóstico importante:** el archivo `cinefilos.sql` **no estaba corrupto** (0 apariciones de
`?`, sin BOM: primeros bytes `45 45 32` = `-- `, acentos intactos). Los `?` vivían solo en la
**base de datos local**, producidos por una importación anterior con el charset del cliente en
`latin1` (así aparecían `Venom: El ?ltimo Baile`, `C.C. Col?n 2000`, `Panam?`, `enga?o`).

Por eso no se reescribió el guion (no tenía nada que corregir) y se corrigió la **importación**:

```
cmd /c "C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 < cinefilos.sql"
```

Resultado: recarga completa desde cero con `exit 0` y verificación posterior:

| Comprobación | Resultado |
|---|---|
| Valores de texto revisados en `pelicula`, `sucursal`, `tipo_sala`, `cliente` | 79 |
| Valores con `?`, caracteres de reemplazo o bytes inválidos | **0** |
| `detalle.php?pelicula_id=4` por HTTP | `Venom: El Último Baile` (bytes `C3 9A`) y `Panamá` (`C3 A1`), sin `El ?ltimo` |
| Estado de la BD | 420 exhibiciones · 0 clientes · 8 reservas y 2 boletos de semilla |

### 6.2 Filtros de visualización y audio (Tarea 2)

| Archivo : línea | Cambio |
|---|---|
| `detalle.php:29-31` | `$opcionesVisualizacion = ['2D', '3D', 'IMAX']` — fila fija de filtros, **sin VIP**. |
| `detalle.php:131-139` | El bucle de `#grupo-formato` recorre la fila fija (ya no la BD). |
| `detalle.php:141-149` | `#grupo-audio` (Doblada / Subtitulada / Idioma Original) intacto. |
| `detalle.php:182-189` | Etiquetas y metadatos siguen saliendo de `formatosDePelicula()`: IMAX solo se **anuncia** si hay sesión real. |
| `php/consultas.php:56-67` | Docblock: `2D`/`3D` = proyección, `IMAX` = `tipo_sala.descripcion = 'IMAX'`, alias históricos de audio. |
| `php/consultas.php:78-81` | `['2D', '3D', 'IMAX']` como opciones válidas (VIP sigue devolviendo `[]`). |
| `php/consultas.php:86-92` | `IMAX` → filtro `t.descripcion = ?`; el resto → `e.formato = ?`. |
| `php/consultas.php:98-103` | `INNER JOIN tipo_sala t` en el SELECT de horarios. |
| `php/consultas.php:114-152` | `formatosDePelicula()` une `sala` + `tipo_sala` y añade `IMAX` a las etiquetas cuando la cinta tiene funciones IMAX. |
| `api/horarios.php:3-7` | Docblock actualizado. |
| `api/horarios.php:28` | Acepta `['2D', '3D', 'IMAX']`; cualquier otra opción sigue en **400**. |
| `js/detalle.js:106` | Título `#formato-resultado` = `` `${seleccion.formato} · ${ETIQUETAS_AUDIO[audio]}` `` → `2D · Doblada`, `3D · Subtitulada`, `IMAX · Idioma Original`; nunca `2D 2D`. |
| `js/detalle.js:129-137` | Click en `#grupo-audio`: limpia el grupo, marca `.seleccionado`, fija `seleccion.audio` y vuelve a pedir horarios. |

**Compatibilidad (ninguna prueba rota):**

- `tests/integracion.php:73` (`formato=IMAX` → 0 horarios para la destacada) sigue en verde porque
  Resident Evil no tiene funciones en sala IMAX.
- Alias históricos `SUBTITLE`/`DOB` intactos (`tests/integracion.php:70`).
- `etiquetaFormato('IMAX')` sigue devolviendo `'2D'` (`tests/unitarias.php:97`): en la BD
  `exhibicion.formato` solo contiene `2D`/`3D`, IMAX vive en `tipo_sala`.

Verificación por HTTP: `formato=IMAX` devuelve las 2 funciones IMAX de la Sala 6 de mañana;
`IMAX + audio=SUBTITULADA` devuelve 1; `formato=2D` sigue respondiendo; `formato=VIP` → **400**.

### 6.3 Horarios sin previsualización de URL (Tarea 3)

| Archivo : línea | Cambio |
|---|---|
| `js/detalle.js:64-74` | Cada horario se pinta con `document.createElement('button')` (`type="button"`, clase `btn-hora`, línea 67). |
| `js/detalle.js:71` | Navegación por `onclick="window.location.href='reserva.php?exhibicion_id=…'"`. |
| `css/detalle.css:297-309` | `.btn-hora` conserva `text-decoration: none` y añade `cursor: pointer` (línea 307; el `<a>` lo traía el navegador, sin esto el cursor quedaría en flecha). Único añadido de CSS: no altera ningún valor visual. |

### 6.4 Login: redirección, error y autocompletado (Tarea 4)

| Archivo : línea | Cambio |
|---|---|
| `registro.php:40`, `registro.php:79` | `autocomplete="off"` en ambos formularios. |
| `registro.php:58` | Clave de acceso: `autocomplete="current-password"` → `new-password` (las de registro ya lo eran, `:92` y `:97`). |
| `registro.php:61-64` | `<p class="error-formulario" id="error-ingreso" role="alert">` **dentro** del formulario, justo bajo el botón “Iniciar sesión”. |
| `js/registro.js:12`, `:27-36` | Nuevos helpers `mostrarErrorIngreso()` / `limpiarErrorIngreso()`. |
| `js/registro.js:105-114` | Desaparece “Iniciando sesión...”: el acceso no muestra pantalla intermedia (el registro sí informa de “Creando tu cuenta...”). |
| `js/registro.js:123-129` | Con `ok: true` se redirige **inmediatamente** respetando `resultado.redirigir` (línea 128). |
| `js/registro.js:133-143` | Los errores de login van al párrafo inline; los del registro siguen en `#mensaje-estado-auth`. |
| `js/registro.js:151` | El error desaparece al volver a escribir en el formulario. |
| `css/formulario.css:184-194` | `.error-formulario`: texto `#dc2626` (línea 192), sin caja ni borde, `min-height` para que el formulario **no se mueva** al aparecer. |
| `php/header.php:27` | El icono del header entra con `registro.php?mode=login&redirigir=perfil.php`. |

`api/auth.php` ya respetaba `redirigir` (líneas 57 y 85) y su destino por defecto de login sigue
siendo `index.php`; **no se tocó** la API.

Comprobado por HTTP: registro → `perfil.php`; login con `redirigir=reserva.php?exhibicion_id=101`
→ devuelve ese destino; login con `redirigir=perfil.php` → `perfil.php`; login sin `redirigir` →
`index.php`.

### 6.5 Colorimetría azul / cian (Tarea 5)

**Regla aplicada por superficie** (decisión tomada en esta ronda, porque `reserva.php` tiene el
cuerpo en blanco y el cian como texto sobre blanco da solo 2.14:1):

| Superficie | Botón relleno | Hover | Texto/borde de estado activo, selección y hover |
|---|---|---|---|
| Fondo blanco (pago, perfil, registro, confirmar, cuerpo de reserva) | `#03122e` con texto `#ffffff` | `#1d4ed8` | `#1d4ed8` (≈6.6:1) |
| Fondo oscuro / marino (header, index, detalle, banner) | `#38bdf8` con texto `#03122e` | `#0ea5e9` | `#38bdf8` (8.68:1 sobre marino) |

| Archivo : línea(s) | Cambio |
|---|---|
| `css/main.css:8-14` | `--color-primario: #e11d48 → #38bdf8`, `--color-primario-hover: #be123c → #0ea5e9` y `--color-naranja-cinefilo → --color-acento: #38bdf8`. |
| `css/main.css:58` | `.boton-primario` con texto `#03122e` sobre el cian. |
| `css/cartelera.css:97`, `:197` | Subrayado de pestaña activa y hover de tarjeta → cian vía `var(--color-acento)`. |
| `css/detalle.css:115-135` | `IR A RESERVAR`: fondo cian, texto `#03122e`, hover `#0ea5e9`. |
| `css/detalle.css:210-211` | Opción seleccionada: borde cian y tinte `rgba(56, 189, 248, 0.12)`. |
| `css/detalle.css:229` | Icono de calendario → cian. |
| `css/detalle.css:312-313` | Hover de `.btn-hora` → cian (antes carmín vía `--color-primario`). |
| `css/reserva.css:53-66` | Modal de acceso (tarjeta blanca): marino, hover azul rey. |
| `css/reserva.css:114` | Paso activo del header marino → cian. |
| `css/reserva.css:221-224` | Precio del boleto sobre blanco → `#1d4ed8`. |
| `css/reserva.css:256-257`, `:350-356` | `+` y CONTINUAR: marino, hover azul rey. |
| `css/reserva.css:307-309` | Alerta del resumen → `#1d4ed8`. |
| `css/reserva.css:473`, `:486`, `:505`, `:575` | Hover, asiento seleccionado y leyenda → `#1d4ed8` (sombra `rgba(29, 78, 216, 0.45)`). |
| `css/pago.css:40` | Paso activo sobre header marino → cian. |
| `css/pago.css:401-402` | CONTINUAR: marino, hover azul rey. |
| `css/pago.css:144-145`, `:175-178`, `:208`, `:294` | Estados activos, foco y enlaces `#2563eb → #1d4ed8` (azul rey único). |
| `css/perfil.css:17-23` | `--naranja → --acento: #1d4ed8`, nuevos `--acento-boton: #03122e` / `--acento-boton-hover: #1d4ed8`, `--azul: #2563eb → #1d4ed8`. |
| `css/perfil.css:64` | Paso activo del header marino → cian. |
| `css/perfil.css:128`, `:135`, `:329`, `:337` | Botones (editar avatar, reclamar): marino, hover azul rey. |
| `css/perfil.css:81`, `:187`, `:197`, `:251` | Título de sección, texto destacado, barra de progreso y valor Yappy → `#1d4ed8`. |
| `css/confirmar.css:16-19` | `--naranja → --acento: #1d4ed8`, `--azul-cinefilo: #2563eb → #1d4ed8`. |
| `css/confirmar.css:63`, `:477` | Paso activo (header marino) → cian; marca de impresión → `#1d4ed8`. |
| `css/formulario.css:6-10` | Tokens locales de la página blanca (`--acento`, `--acento-boton`, `--acento-boton-hover`). |
| `css/formulario.css:176-181` | Botones “Iniciar sesión” / “Crear cuenta”: marino, hover azul rey. |
| `css/formulario.css:113`, `:131`, `:152`, `:156`, `:215`, `:232` | Asterisco, foco, casilla, enlaces y borde del mensaje de estado → `#1d4ed8`. |

**Decisiones y salvedades documentadas:**

1. **`.paso-item.activo` en cian** en las cuatro páginas con header marino (pago, reserva, perfil,
   confirmar): el `#1d4ed8` sobre `#03122e` da 2.80:1 (insuficiente para texto de 0.85rem en
   negrita) frente a 8.68:1 del cian. La regla se aplica **por superficie**, no por página.
2. **`reserva.php` es blanco por debajo** (`.body-reserva: #f8fafc`): precio, alerta, asiento
   seleccionado y leyenda usan `#1d4ed8`; el cian queda reservado para el header/banner. Decisión
   confirmada antes de aplicarla.
3. **Muestras de avatar conservadas**: `.tono-naranja`/`.tono-rojo` (`css/perfil.css:303-304`) y la
   paleta de `js/perfil.js:101` son *contenido* (colores elegibles por el usuario), no acentos de
   interfaz.
4. **Nombres de clase legados intactos** (`.btn-modal-naranja`, `.separador-naranja`,
   `.btn-rojo-equis`): no se renombraron para no tocar marcado ni diseño; cambia solo el color.
5. **`#dc2626` sin uso decorativo**: queda en `css/formulario.css:192` (error de login) y
   `css/pago.css:289` (error de cupón) más los estados de error/destructivos ya existentes:
   `css/pago.css:97` (temporizador expirado), `css/pago.css:283-284` (✕ quitar cupón) y
   `css/perfil.css:165-167` (hover de “Cerrar sesión”). En ningún otro sitio.
6. **Supersede**: esta paleta sustituye la propuesta de `mejoras.md` §2.3 (naranja `#ea580c` como
   acento único), que queda como antecedente histórico.

### 6.6 Resultados de las pruebas (re-ejecutadas tras la Ronda 2)

| Suite | Resultado |
|---|---|
| `php tests/unitarias.php` | **53/53**, 0 fallos |
| `php tests/integracion.php` | **39/39**, 0 fallos |
| `powershell -File tests/e2e.ps1` | **46/46**, 0 fallos (totales `$7.38` y `$6.69` intactos) |
| Verificación HTTP de dominio (audio / IMAX / pago) | **43/43**, 0 fallos |
| Verificación HTTP de esta ronda (UTF-8, filtros, login, color) | **56/56**, 0 fallos |
| `php -l` en todos los `.php` | 0 errores de sintaxis |
| `node --check js/detalle.js js/registro.js` | 0 errores de sintaxis |
| BD tras la recarga | 420 exhibiciones · 0 clientes · CHECKs activos |

Nota: las dos aserciones de la verificación de dominio que codificaban el comportamiento antiguo
(“IMAX rechazado con 400” y “no ofrece 2D”) se actualizaron al nuevo contrato; los ficheros de
`tests/` del repositorio **no se tocaron** en esta ronda.

### 6.7 Límites respetados en la Ronda 2

1. **Pasarela de pago**: ningún cambio en `js/pago.js`, `api/compra.php` ni en montos, cupón o
   sesiones; E2E verde con los mismos totales.
2. **Diseño visual**: solo valores de color y un `cursor: pointer`; ningún selector, medida,
   margen, fuente ni estructura añadida o eliminada.
3. **Rutas y endpoints**: ninguna eliminada ni renombrada; el parámetro nuevo (`audio`, `IMAX`) es
   opcional y retrocompatible.
4. **Pruebas del repositorio**: sin modificaciones (53 / 39 / 46, igual que al cerrar la Fase 3).

---

## 7. Ronda 3 — Asientos, botón/etiquetas, tonos oscuros, pago estricto y cache-busting

**Fecha:** 2026-11-18 · Seis tareas exactas pedidas por el cliente, ejecutadas sobre el mismo
código que cerró la Ronda 2.

### 7.1 Colores originales del mapa de asientos (Tarea 1)

| Archivo : línea(s) | Cambio |
|---|---|
| `css/reserva.css:436-438` | Comentario de cabecera del bloque: paleta original del mapa (disponible `#3b82f6`, ocupado `#64748b`, seleccionado `#ea580c`). |
| `css/reserva.css:475` | `.asiento-btn.disponible:hover`: `#1d4ed8 → #2563eb` (valor original). |
| `css/reserva.css:488` | `.asiento-btn.seleccionado` y su `:hover`: `#1d4ed8 → #ea580c`. |
| `css/reserva.css:493` | Sombra del asiento elegido: `rgba(29,78,216,0.45) → rgba(234,88,12,0.45)`. |
| `css/reserva.css:507` | `.asiento-btn.discapacidad.seleccionado`: `#1d4ed8 → #ea580c`. |
| `css/reserva.css:577` | Leyenda `.icono-asiento.seleccion`: `#1d4ed8 → #ea580c`. |

**Sin cambios** (la diferenciación visual original se conserva): reposo `.asiento-btn` `#3b82f6`,
`.asiento-btn.reservado` `#64748b` con `opacity: .85`, y leyenda `.icono-asiento.disponible`
`#3b82f6` / `.icono-asiento.reservado` `#64748b`. El azul/cian del mapa desaparece: dentro de
`reserva.css` las reglas `.asiento-btn*` / `.icono-asiento*` ya **no contienen ningún `#1d4ed8`**
(comprobado con regex sobre esos bloques).

**Decisión confirmada con el cliente** (pregunta hecha antes de tocar nada): la frase “azul/cian
únicamente en el header y botones de acción” se aplica **al mapa de asientos**; por tanto
`.precio-boleto` (`css/reserva.css:224`) y `.resumen-tickets-info.alerta` (`css/reserva.css:308`)
**siguen en `#1d4ed8`**, igual que los botones `+`, CONTINUAR y el modal. Este punto **sustituye a
la fila `css/reserva.css:473,486,505,575` de §6.5**, que pintaba el mapa de azul rey.

### 7.2 `IR A RESERVAR` y etiquetas activas (Tarea 2)

| Archivo : línea(s) | Cambio |
|---|---|
| `css/detalle.css:116-130` | `.btn-ir-reservar`: fondo `var(--color-acento) → #1d4ed8`, texto `#03122e → #ffffff` (**6.70:1**). |
| `css/detalle.css:132-134` | Hover: `#0ea5e9 → #1e40af` (**8.73:1** con texto blanco). |
| `css/detalle.css:275-283` | `.etiquetas-formatos-cine` intacta; debajo se añaden dos reglas nuevas. |
| `css/detalle.css:284-287` | `.etiqueta-formato` (reposo): `color: var(--color-mutado)` → gris tenue `#94a3b8` (**7.3:1** sobre `#091122`). |
| `css/detalle.css:289-294` | `.etiqueta-formato.activa`: `#ffffff` + `font-weight: 700` + `border-bottom: 2px solid var(--color-acento)` (subrayado cian `#38bdf8`) con `padding-bottom: 2px` para no desplazar la fila. |
| `detalle.php:183-200` | Cada etiqueta lleva `class="etiqueta-formato" data-valor="<valor crudo>"`: proyección (`2D`/`3D`/`IMAX`) usa el valor como texto y como clave; audio usa el token (`DOBLADA`/`SUBTITULADA`/`ORIGINAL`) como clave y `etiquetaAudio()` como texto. |
| `js/detalle.js:28` | Captura de `.etiquetas-formatos-cine .etiqueta-formato`. |
| `js/detalle.js:48-53` | **Nueva** `pintarEtiquetasCine()`: marca `.activa` cuando `data-valor` coincide con `seleccion.formato` o `seleccion.audio`. |
| `js/detalle.js:135`, `:145` | Se repinta al elegir proyección y al elegir audio. |
| `js/detalle.js:160` | Pintado inicial (sin selección: ninguna etiqueta resaltada). |

Sustituye a la fila `css/detalle.css:115-135` de §6.5 (fondo cian con texto marino). La fila de
separadores `|` (`.separador-naranja`, en cian) y el icono de cámara no cambian: el resaltado recae
solo en el texto de cada etiqueta.

### 7.3 Escala de tonos oscuros (Tarea 3)

Escala aplicada (de más profundo a más claro): **header `#020919` < cuerpo `#091122` <
superficies y controles en reposo `#111c33`**. Sin negro puro y con la misma identidad azul marino.

| Archivo : línea(s) | Cambio |
|---|---|
| `css/main.css:3-6`, `:12` | `--bg-header #030712 → #020919` · `--bg-cuerpo #0f172a → #091122` · `--bg-tarjeta #1e293b → #111c33` · `--bg-campo #111827 → #111c33` · `--color-secundario #1e293b → #111c33`. |
| `css/main.css:38` | `.barra-navegacion`: borde inferior `rgba(255,255,255,0.05) → rgba(56,189,248,0.14)`. |
| `css/pago.css:12-15` | `.header-reserva`: `#03122e → #020919` y borde `rgba(255,255,255,0.08) → rgba(56,189,248,0.14)`. |
| `css/perfil.css:35-38` | Ídem (mismo cambio que el header de pago). |
| `css/confirmar.css:35-38` | Ídem. |
| `css/reserva.css:86-89` | Ídem. |
| `css/reserva.css:131`, `css/pago.css:51` | Borde inferior del banner de película → `#111c33`. |
| `css/reserva.css:592`, `:613` | Tooltip de la leyenda de asientos (fondo y flecha) → `#111c33`. |

- `.btn-opcion`, `.btn-fecha`, `.btn-hora` e `.input-desplegable` resuelven a través de
  `--bg-campo`, así que quedan **exactamente en `#111c33`**, el tono pedido. Tarjetas oscuras
  (`--bg-tarjeta`) usan el mismo valor: la jerarquía la marcan borde, sombra y separación.
- **`#1e293b` que queda a propósito** (ni superficie oscura ni control en reposo): textos sobre
  fondo blanco (`css/reserva.css:6`, `css/formulario.css:13`, `:122`) y *hover* de botones de
  acción en páginas blancas (`css/reserva.css:347`, `css/pago.css:282`, `:400`,
  `css/confirmar.css:404`). No son “controles en reposo” del fondo oscuro.
- Contrastes verificados: `#38bdf8` sobre `#020919` = **9.29:1**, sobre `#091122` = **8.71:1**;
  texto `#f8fafc` sobre `#091122` = **18.6:1**; `.btn-hora` en reposo (`#111c33`) con texto blanco
  = **16.9:1**.
- El `--bg-header` también lo usa `.barra-navegacion` de `php/header.php` (index, detalle,
  registro), que pasa de casi negro `#030712` a marino `#020919` con el mismo borde cian.
- **`cartelera.css` no declara tonos oscuros propios**: hereda `body` (`--bg-cuerpo`) y las
  tarjetas (`--bg-tarjeta`) de `main.css`, así que la cartelera queda en `#091122` / `#111c33` con
  el mismo cambio de una sola línea. `formulario.css` es página blanca y no participa en la escala.

### 7.4 Validación estricta de pago: Luhn, vencimiento, CVV y Yappy (Tarea 4)

| Archivo : línea(s) | Cambio |
|---|---|
| `js/pago.js:275-342` | Nueva sección **5b. Validación estricta**: `mostrarErrorPago()` (`:280`), `limpiarErrorPago()` (`:286`), `algoritmoLuhn()` (`:294`), `vencimientoValido()` (`:310`) y `errorFormaPago()` (`:320`). |
| `js/pago.js:254`, `:263`, `:271` | Al editar cualquier campo del formulario se borra el aviso en línea. |
| `js/pago.js:357-363` | Se valida **antes** de poner “PROCESANDO...”: si algo falla se muestra el error en línea y **el botón sigue habilitado** para corregir (antes se recurría a `alert()` y se bloqueaba el botón). |
| `js/pago.js:376-383` | El JSON de `confirmar` envía `numero`, `vencimiento` y `cvv` (antes solo `ultimos4`). |
| `api/compra.php:15-79` | **Nuevas** `algoritmoLuhn()` y `validarFormaPago()`, espejo exacto del front-end. |
| `api/compra.php:145-154` | Validación estricta tras comprobar el método → `400` con el mensaje concreto, **antes de tocar la BD**. |
| `api/compra.php:181` | `$ultimos4 = substr($numeroPago, -4)`: se elimina el respaldo `4242`/`0000` que rellenaba el campo cuando faltaba. |
| `pago.php:278-279` | Nuevo slot de error en línea: `<p class="msg-feedback error oculto" id="error-pago" role="alert">`. |

**Reglas idénticas en ambos lados** (frontend y backend comparten también el texto de Yappy):

| Dato | Regla | Resultado |
|---|---|---|
| Yappy Panamá | `/^6\d{7}$/` (8 dígitos, empieza por 6) | `"Ingresa un número celular Yappy válido de Panamá (8 dígitos empezando con 6)."` — `"6"` y entradas incompletas se rechazan |
| Número de tarjeta | 15 o 16 dígitos | `"Ingresa un número de tarjeta válido (15 o 16 dígitos)."` |
| Dígito de control | Algoritmo de Luhn (`suma % 10 === 0`) | `"El número de tarjeta no es válido: revisa el dígito de control (Algoritmo de Luhn)."` |
| Vencimiento | `MM/AA` con mes `01`-`12` y no vencido | formato inválido, `"La tarjeta está vencida. Ingresa una fecha de vencimiento válida."` |
| CVV | 3 o 4 dígitos | `"Ingresa un código de seguridad (CVV) de 3 o 4 dígitos."` |

**Seguridad y pasarela intactas**: el número completo viaja únicamente para validarse y **no se
almacena** en ningún sitio (la BD y `$_SESSION['confirmacion']` siguen guardando solo los 4
últimos dígitos, que es lo que se pinta como `Visa **** 4242`). No cambian montos, cargo de
servicio, ITBMS, cupón, temporizador ni la transacción (boleto + asientos + puntos).

### 7.5 Cache-busting con `filemtime()` (Tarea 5)

| Vista : línea(s) | Recursos versionados |
|---|---|
| `index.php:18`, `:19`, `:88` | `css/main.css`, `css/cartelera.css`, `js/cartelera.js` |
| `detalle.php:64`, `:65`, `:212` | `css/main.css`, `css/detalle.css`, `js/detalle.js` |
| `reserva.php:70`, `:71`, `:280` | `css/main.css`, `css/reserva.css`, `js/reserva.js` |
| `pago.php:92`, `:93`, `:373` | `css/main.css`, `css/pago.css`, `js/pago.js` |
| `confirmar.php:41`, `:42`, `:196` | `css/main.css`, `css/confirmar.css`, `js/confirmar.js` |
| `perfil.php:39`, `:40`, `:159` | `css/main.css`, `css/perfil.css`, `js/perfil.js` |
| `registro.php:24`, `:25`, `:117` | `css/main.css`, `css/formulario.css`, `js/registro.js` |

- Patrón usado en los 21 recursos: `href="css/x.css?v=<?= filemtime(__DIR__ . '/css/x.css') ?>"`.
- `pago.php:93` pierde el versionado fijo `?v=cinefilo_fixed` y pasa a `filemtime()`.
- **`php/header.php` y `php/header-pasos.php` no declaran `<link>` ni `<script>`** (verificado con
  grep): no hay nada que versionar ahí; el resto de vistas sí.
- Verificación HTTP: `index.php` entrega `css/main.css?v=1794977911` (timestamp real de 10
  dígitos) y ninguna vista emite avisos de PHP (`Warning` / `filemtime`).

### 7.6 Resultados de las pruebas (Tarea 6)

| Suite | Resultado |
|---|---|
| `php tests/unitarias.php` | **53/53**, 0 fallos |
| `php tests/integracion.php` | **39/39**, 0 fallos |
| `powershell -File tests/e2e.ps1` | **50/50**, 0 fallos (los 46 previos + 4 nuevos de validación; totales `$7.38` y `$6.69` intactos) |
| Verificación HTTP de la Ronda 3 (asientos, botón, etiquetas, tonos, pago, cache) | **67/67**, 0 fallos |
| Verificación HTTP de la Ronda 2 (re-ejecutada) | **56/56**, 0 fallos |
| Verificación HTTP de dominio (re-ejecutada) | **43/43**, 0 fallos |
| `php -l` en todos los `.php` (raíz, `php/`, `api/`, `tests/`) | 0 errores de sintaxis |
| `node --check js/detalle.js js/pago.js` | 0 errores de sintaxis |

**Sobre `tests/` (única suite tocada):** `tests/e2e.ps1` cambia solo en datos y en 4 aserciones
nuevas — las líneas **167-192** añaden el bloque `== Validacion estricta de pago ==` (tarjeta sin
Luhn, tarjeta corta, Yappy incompleto, tarjeta vencida → todas `400`) y la línea **194** envía
carta de prueba válida (`4242424242424242`, `12/30`, `123`), porque la compra ya exige datos
válidos; la anterior carga `ultimos4 = '4242'` sería rechazada. Los ficheros `unitarias.php` e
`integracion.php` **no se tocaron** y conservan sus 53 y 39 comprobaciones.

### 7.7 Decisiones y límites de la Ronda 3

1. **El naranja vuelve solo al mapa de asientos** (decisión explícita del cliente, preguntada antes
   de aplicar): precio, alerta y botones de `reserva.php` siguen en azul rey `#1d4ed8`. La
   colorimetría azul/cian de §6.5 sigue vigente para todo lo demás.
2. **`--bg-campo` pasa de `#111827` a `#111c33`** para que `.btn-opcion`, `.btn-fecha` y `.btn-hora`
   queden exactamente en el tono pedido; sigue estando por debajo del brillo de las tarjetas en
   reposo y claramente sobre el cuerpo `#091122`.
3. **`etiquetaFormato()` no se tocó**: `tests/unitarias.php:97` exige que `etiquetaFormato('IMAX')`
   devuelva `'2D'`. Por eso la fila de etiquetas del detalle trabaja con el valor crudo en
   `data-valor` y no con esa función (que sigue reservada a las etiquetas legibles de proyección).
4. **Pasarela**: `pago.php` no altera montos, cupón, temporizador ni transacción; lo único nuevo en
   la vista es el slot `#error-pago`, y en la API la validación previa al `INSERT`.
5. **Diseño**: ningún selector, medida, margen, fuente, estructura ni recurso eliminado; solo
   valores de color, dos reglas nuevas en `detalle.css` (etiquetas) y el aviso en `pago.php`.
6. **Sin rutas ni endpoints nuevos/eliminados**; cero frameworks, PHP procedural y PDO con
   consultas preparadas, según `AGENTS.md`.
