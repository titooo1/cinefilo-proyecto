# mejora.md — Auditoría técnica y de UI/UX de CINEFILO

**Alcance:** inspección del código fuente completo (`index.php`, `detalle.php`, `reserva.php`,
`pago.php`, `confirmar.php`, `perfil.php`, `registro.php`, `php/`, `api/`, `css/`, `js/`,
`cinefilos.sql`, `tests/`) y de la aplicación renderizada en `http://localhost/cinefi/index.php`.
**Reglas aplicadas:** `AGENTS.md` (PHP procedural puro, sin frameworks, consultas preparadas PDO,
el diseño CSS es sagrado salvo instrucción explícita, simplicidad absoluta).
**Fecha:** 2026-11-17 · **Base:** antes de aplicar las correcciones (ver `correccion.md`).

---

## 1. Lo que está bien (fortalezas técnicas y visuales)

### 1.1 Arquitectura y código

| Acierto | Evidencia |
|---|---|
| PHP procedural nativo, cero frameworks/dependencias | No hay `composer.json`, ni `vendor/`; todo es código propio en la raíz y en `php/`. |
| Separación de responsabilidades real y simple | Vistas `*.php` en la raíz (solo markup + datos mínimos), `php/` (sesión, conexión, lógica pura, consultas, includes de UI), `api/` (endpoints JSON), `js/` (solo cliente), `css/` (solo presentación). Ninguna vista mezcla capas. |
| Lógica de negocio pura y testeable | `php/logica.php` no toca BD, sesión ni HTML: `calcularTotales()`, `validarCantidades()`, `destinoSeguro()`, etc. Es la base de las 45 pruebas unitarias. |
| **Una sola** conexión PDO, centralizada y endurecida | `php/conexion.php:21-35`: singleton con `static $pdo`, `ATTR_ERRMODE => EXCEPTION`, `ATTR_EMULATE_PREPARES => false` (preparados reales, no simulados), `FETCH_ASSOC`. No existe ninguna otra conexión ni `new PDO` en el proyecto. |
| Todas las consultas usan marcadores posicionales | `php/consultas.php`: `prepare()` + `execute([...])` en todas las funciones; los `query()` existentes solo usan cadenas constantes (`EXHIBICION_COMPLETA_SQL`) sin interpolación de entrada de usuario. Nada de concatenar `$_GET` en SQL. |
| Salidas escapadas | Cada dato renderizado pasa por `htmlspecialchars()` (auditado con grep en las 7 vistas). |
| Sesión endurecida | `php/sesion.php:8-15` cookie `httponly` + `samesite=Lax`; `session_regenerate_id(true)` al autenticar; escritura única de `$_SESSION['usuario']` en `iniciarSesionUsuario()`; blindaje `is_array` en `usuarioSesion()`; `destinoSeguro()` evita *open redirect*. |
| API JSON coherente | `{ok, mensaje, redirigir}` con códigos correctos: 400 (entrada), 401 (sesión), 404 (recurso), 405 (método), 409 (asiento ocupado / sesión de compra expirada). |
| El cliente nunca es la fuente de verdad | Precios desde `tipo_sala` (`api/orden.php:59-66`), montos con `calcularTotales()` en el servidor, descuento del cupón leído de MySQL (`cupon.descuento`), asientos validados contra la sala y contra `reserva`. |
| Pruebas reales | `tests/unitarias.php` (45 comprobaciones, sin BD), `tests/integracion.php` (BD) y `tests/e2e.ps1` (46 comprobaciones fin a fin con servidor embebido de PHP + MySQL). |
| Fallos previos ya sanados | `css/pago.css` restaurado al diseño original; cupón con fila visible y estados de botón limpios; logout sin 404 (`Location: ../registro.php?mode=login`); modal de invitado solo sin sesión. |

### 1.2 Interfaz: aciertos de estabilidad y de diseño

1. **Sin CLS por imágenes:** todos los contenedores de imagen reservan espacio con `aspect-ratio`
   (`cartelera.css:8` 1920/368, `cartelera.css:137` 326/468, `detalle.css:142` 300/420,
   `perfil.css:263` 4/3) y todos los `<img>` tienen `object-fit: cover`.
2. **`box-sizing: border-box` global** (`main.css:15`): los cambios de borde/padding no alteran
   el tamaño de caja de los elementos.
3. **Scrollbar estable ya aplicado en 3 páginas:** `pago.css:5-6`, `perfil.css:5-6` y
   `confirmar.css:5-6` usan `overflow-y: scroll` + `scrollbar-gutter: stable` → patrón correcto
   (falta extenderlo, ver §2.1-A).
4. **Botones ya dimensionados:** `.btn-fecha { min-width: 65px }` (`detalle.css:220`),
   `.ganar-valor { min-width: 3.4rem }` + `font-variant-numeric: tabular-nums` (`perfil.css:245`)
   y `#saldo-puntos` con `tabular-nums` (`perfil.css:178`) → **los contadores de CinePoints no
   saltan al cambiar de dígito**: ejemplo de cómo sí debe hacerse.
5. **Hover sin cambio de tamaño:** `.btn-opcion`, `.btn-fecha`, `.btn-hora`, `.boton-pestana` y
   `.btn-circulo-*` solo cambian `border-color`/`background-color` en hover/selección, nunca
   `border-width`, `padding` o `font-size` → no hay salto de caja.
6. **Transiciones nombradas donde importa:** `pago.css:169` y `pago.css:202` usan
   `transition: border-color …, background-color …, color …, box-shadow …` (no `all`) → buenas
   prácticas ya presentes en el repo.
7. **Accesibilidad razonable:** `aria-live="polite"` en el feedback del cupón, `aria-labelledby`
   en los modales, `aria-label` en botones de icono, `:focus-visible` en perfil (`perfil.css:131`).
8. **Jerarquía visual coherente:** un único sistema de títulos, tipografía del diseño, ticket negro
   con `position: sticky`, barra de total fija y botones de acción con `flex: 1` (`reserva.css:327`)
   → los dos botones de pie nunca cambian de ancho entre sí.

---

## 2. Crítica de UI/UX y problemas detectados (lo que está mal o debe mejorar)

### 2.1 Estabilidad visual (layout shift / micro-movimientos)

**A. El `scrollbar-gutter` solo existe en 3 de las 7 páginas → salto horizontal de ~15-17 px.**

| ¿Tiene `overflow-y: scroll` + `scrollbar-gutter: stable` en `html`? | Archivo |
|---|---|
| ✅ Sí | `pago.css:5-6`, `perfil.css:5-6`, `confirmar.css:5-6` |
| ❌ **No** | `main.css` (base de **todas** las páginas), `cartelera.css` (index), `detalle.css`, `reserva.css`, `formulario.css` (registro) |

Efectos concretos (todos en el instante exacto de la interacción):

* `detalle.php`: `#horarios-disponibles` arranca con `display:none` (`.oculto`) y se revela al
  elegir cine+formato+fecha (`js/detalle.js:95`) → la página crece → **aparece el scrollbar →
  todo el contenido se desplaza horizontalmente justo al completar el último filtro**.
* `index.php`: las pestañas alternan `.tarjeta-pelicula.oculto` (`js/cartelera.js`) → el
  scrollbar aparece/desaparece y la cuadrícula salta.
* `reserva.php` (paso 1 → paso 2) y `registro.php` (mostrar/ocultar vistas de login/registro)
  repiten el mismo patrón.
* `pago.php`, `perfil.php` y `confirmar.php` ya están corregidos → **la corrección es unificar
  el patrón en `main.css`, no inventar nada nuevo**.

**B. Botón de cupón sin ancho fijo → el input salta a cada cambio de estado** (`pago.css:265-277`).

`.btn-aplicar-interno` tiene `padding: 0 1.2rem`, `height: 40px` y `flex-shrink: 0`, pero **no
`min-width`**, mientras su etiqueta cambia programáticamente (`js/pago.js`):

| Estado | Etiqueta | Ancho aproximado |
|---|---|---|
| reposo | `Aplicar` (0.85rem/600) | ~88-92 px |
| error | `✕` (`font-size: 1.1rem`, `letter-spacing: 2px`) | ~51 px |
| éxito | `Quitar` | ~83 px |

Al estar en flex con `.contenedor-cupon-flex { flex: 1 }` dentro de `.input-con-boton`
(`pago.css:262`), **el input se redimensiona ~35-40 px en cada clic** y el borde entre input y
botón se desplaza visiblemente. Es exactamente el caso "botones sin ancho/alto fijo".

**C. `transition: all 0.2s ease` en 6 reglas → animación latente de propiedades de tamaño.**

`cartelera.css:92` (`.boton-pestana`), `detalle.css:205` (`.btn-opcion`), `detalle.css:305`
(`.btn-hora`), `reserva.css:249` (`.btn-circulo-restar/sumar`), `reserva.css:336`
(`.btn-accion-regresar/continuar`), `perfil.css:156` (`.btn-subtle-outline`).

Hoy solo cambian colores, así que "funciona", pero `all` incluye `width`, `height`, `padding`,
`border-width` y `font-size`: cualquier cambio futuro de estado dispara un micro-salto animado
y la transición se vuelve impredecible. Debe acotarse a las propiedades que realmente cambian.

**D. `.grupo-horas` no envuelve** (`detalle.css:294`: `display: flex; gap: 1rem`, sin
`flex-wrap`) → con 6 o más horarios del día los botones se desbordan el contenedor y empujan
scroll horizontal; el bloque también cambia de altura entre fechas sin previsión de espacio.

**E. El feedback del cupón empuja el contenido al aparecer** (`pago.css:284-287`).
`.msg-feedback.oculto { display: none }` → al mostrarlo se desplaza hacia abajo
`.checkbox-legal-fuera` (`pago.css:289`) unos 18-20 px en pleno clic (micro-salto vertical).

**F. `:focus` sin indicador en el desplegable** (`detalle.css:186`: `outline: none` y sin
`:focus-visible`) → teclado sin anillo de foco visible. No provoca desplazamiento (el `outline`
no afecta al layout), por lo que se documenta como deuda de accesibilidad y no se mezcla con
esta ronda de estabilidad.

> **Veredicto de fase:** los micro-movimientos reales son **A** (afecta a 4 páginas),
> **B** (visible en la pasarela) y **C/D** (higiene de transiciones/desborde). Todos tienen
> arreglo que **no altera el diseño en reposo**.

### 2.2 Modelado lógico del dominio en `detalle.php` y en la base de datos

**Problema: existe un único concepto `formato` que mezcla tres ejes distintos.**

| Eje | Valores reales | ¿Dónde vive hoy? |
|---|---|---|
| **Formato de visualización / proyección** | `2D`, `3D` | Mezclado en `exhibicion.formato` |
| **Audio / idioma** (pista) | `Doblada`, `Subtitulada`, `Idioma Original` | Mezclado en `exhibicion.formato` (`DOB`, `SUBTITLE`) |
| **Experiencia / sala física** | `Estandar`, `Premium`, `IMAX` (y `VIP` si existiera) | ✅ Correcto: tabla `tipo_sala` (`cinefilos.sql:224-227`) |

Evidencia concreta (líneas de la auditoría):

1. **Esquema:** `cinefilos.sql:123` `formato VARCHAR(20)` y `cinefilos.sql:129`
   `CHECK (formato IN ('2D', '3D', 'DOB', 'SUBTITLE'))` → el *check* legaliza la mezcla
   proyección+audio en la misma columna.
2. **Semilla:** `cinefilos.sql:388+` alterna `'2D'` y `'SUBTITLE'` en esa columna: 420 filas en
   las que "formato" significa indistintamente proyección o subtitulado.
3. **Metadatos de la cinta:** `cinefilos.sql:90` + semilla (`:244` `DOB | 2D | SUBTITLE`) → la
   columna `pelicula.formatos` también mezcla los dos ejes.
4. **`detalle.php:126-133`:** el bloque rotulado **"SELECCIONE OPCIONES ESPECIALES DE
   VISUALIZACIÓN"** contiene los botones `2D` y `SUBTITLE` → el subtitulado se presenta al
   usuario como si fuera una tecnología de proyección.
5. **`detalle.php:166-175`:** fila de etiquetas *hardcodeada*
   `3D | 2D | DOB | 4DX | IMAX | Infinity Vision | SUBTITLE`:
   * `4DX` e `Infinity Vision` **no existen en ninguna tabla** (datos inventados en la vista);
   * `IMAX` **no es formato de proyección**: es un `tipo_sala` (`cinefilos.sql:227`) y aparece
     como sala en `sala 3/6/9` (`:232`, `:238`);
   * `DOB` y `SUBTITLE` son audio, no proyección.
6. **`detalle.php:178`:** `<h4 id="formato-resultado">2D SUBTITLE</h4>` fijado en HTML.
7. **`js/detalle.js:93`:** `` tituloFormato.textContent = `2D ${seleccion.formato}` `` → si el
   usuario elige `2D` el resultado es **"2D 2D"** (bug visible), y si elige `SUBTITLE` produce
   "2D SUBTITLE" → el texto confirma la confusión de ejes.
8. **`php/logica.php:102-106`:** `etiquetaFormato('SUBTITLE') = '2D Subtitulada'` y
   `etiquetaFormato('2D') = '2D Doblada'` → la función traduce un **formato de proyección** a
   un **audio**. El error está además fijado como contrato en `tests/unitarias.php:95-96`.
9. **`api/horarios.php:23`:** `in_array($formato, ['2D', 'SUBTITLE'])` → la API ni siquiera
   admite `3D` (aunque el *check* de la tabla lo permite) y su parámetro `formato` significa
   dos cosas distintas según el valor.
10. **`pago.php:296`:** `Sala 8 · 2D Digital` → etiqueta **hardcodeada**, no sale de la BD, y
    `pago.php:297` / `api/compra.php:230` muestran "Función" con la etiqueta confusa
    (`2D Doblada` para una sesión que en BD es `2D`).
11. **`reserva.php:113-116`:** el banner de la reserva muestra título, cine/sala, fecha/hora y
    clasificación, pero **no muestra ni el formato de proyección ni el audio** → el usuario
    confirma una compra sin saber en qué versión corre la película.
12. **VIP:** grep global de `VIP|4DX|Infinity|IMAX` → **`VIP` no aparece en ningún archivo**.
    No hay que eliminarlo de los filtros porque nunca se modeló; sí hay que **dejar constancia
    de la regla**: si se incorpora una sala VIP, su sitio es `tipo_sala` (como `IMAX`), nunca
    `exhibicion.formato` ni los botones de proyección. Lo que sí sobra hoy es `IMAX` en las
    etiquetas de `detalle.php:172`.

**Consecuencia funcional (por qué importa):** con la estructura actual un usuario no puede
distinguir una sesión doblada de una subtitulada *desde los resultados*, no puede filtrar por
audio con rigor, `api/horarios.php` no puede responder "¿hay funciones en 3D?", y el dato que
llega a `pago.php` y `confirmar.php` es una etiqueta inventada por PHP en lugar del dato real.

### 2.3 Paleta de colores y contraste

**Situación actual** (`main.css:1-13`): fondo marino `--bg-header: #030712`, cuerpo `#0f172a`,
tarjetas `#1e293b`; acento naranja `--color-naranja-cinefilo: #ea580c`; acento primario
`--color-primario: #e11d48` (rojo/carmín) con hover `#be123c`.

Contrastes calculados (WCAG 2.1, ratio de luminancia relativa sobre los fondos del proyecto):

| Color | Sobre `#03122e` (marino header) | Sobre `#0f172a` (cuerpo) | Veredicto |
|---|---|---|---|
| Naranja `#ea580c` | **5,22 : 1** | **5,01 : 1** | ✅ AA para texto normal (≥4,5) |
| Carmín `#e11d48` | **3,96 : 1** | **3,80 : 1** | ⚠️ Solo AA para texto grande (≥3,0); falla en texto pequeño |
| Cian/azul eléctrico `#38bdf8` | **8,68 : 1** | **8,33 : 1** | ✅ AAA |
| Azul plano `#2563eb` | **3,60 : 1** | **3,45 : 1** | ❌ Falla AA en texto normal |
| Blanco `#ffffff` | 18,6 : 1 | 17,5 : 1 | ✅ AAA |

**Lectura crítica de la paleta actual:**

1. **Dos acentos de "acción" compitiendo.** El naranja `#ea580c` es el color de marca y de la
   selección (`.btn-opcion.seleccionado`, `.boton-pestana.activo`, `.btn-accion-continuar`), pero
   el hover de los botones de hora usa `--color-primario: #e11d48` (`detalle.css:308-311`) y el
   logo/títulos usan también el carmín. Sobre el marino conviven **naranja + rojo** con ratios
   distintos (5,2 vs 3,9) → jerarquía ambigua: el usuario no sabe si "rojo" significa
   *selección* o *peligro/error* (y en `pago`/`perfil` sí significa error: `.btn-rojo-equis`,
   `#dc2626`, "Cerrar sesión").
2. **Por qué un azul plano chocaría con el marino.** Un `#2563eb` sobre `#03122e` no solo cae a
   **3,6 : 1** (insuficiente para texto pequeño), sino que cromáticamente pertenece a la misma
   familia que el fondo: misma tonalidad fría y luminancia baja → el acento se "aplasta" contra
   el marino, pierde la función de señal y obliga a subir el peso tipográfico o el tamaño para
   recuperar legibilidad. Sobre fondos blancos/claros `#2563eb` sí funciona (5,17 : 1), por eso
   está bien usado en `.checkbox-legal-fuera a` (`pago.css:290`).
3. **Propuesta cromática armónica (recomendación, no aplicada):**
   * **Conservar `#ea580c` como acento primario/CTA** (complementario del marino → máxima
     separación hue, 5,2:1 AA) y unificar sobre él los estados de selección, **retirando el
     `#e11d48` de los hover de navegación** (`detalle.css:309`) para dejarlo exclusivamente en
     errores/destructivos (`#dc2626` en cupón y sesión), lo que además alinea la semántica de
     color de todo el proyecto.
   * **Si se desea un segundo acento frío**, usar **azul eléctrico/cian `#38bdf8`** (8,7:1 AAA
     sobre marino): mantiene la familia fría del fondo pero con luminancia alta suficiente para
     contrastar de verdad. Es la alternativa correcta a un "azul plano".
   * **Evitar `#2563eb` como color de texto o icono sobre el marino** (3,6:1); reservarlo para
     superficies claras o, en su defecto, usar `#38bdf8` con `#2563eb` como fondo relleno.
   * No se aplica en esta ronda: `AGENTS.md` §1 prohíbe alterar la apariencia visual sin
     instrucción explícita; queda registrado para decisión de diseño (y su impacto sería solo
     cambiar 3-4 valores de variables/selectores, no rehacer componentes).

### 2.4 Auditoría de limpieza del código PHP

**Veredicto: la capa PHP está bien resuelta.** Recorrido por archivo:

| Archivo | Encabezado | Separadores de sección | Código muerto | Observación |
|---|---|---|---|---|
| `php/conexion.php` | ✅ docblock + constantes agrupadas | ✅ (`// Parámetros globales`) | no | Único punto de conexión PDO; sin credenciales duplicadas. |
| `php/logica.php` | ✅ | ✅ (una línea por función) | no | Comentarios sobrios; ninguna función sin uso (grep de llamadas). |
| `php/consultas.php` | ✅ | ✅ | no | Una línea de docblock por función; SQL con marcadores siempre. |
| `php/sesion.php` | ✅ | ✅ (`// 1. …` implícito por bloques) | no | Helpers JSON (`responderJson`, `cuerpoJson`) bien ubicados. |
| `php/header.php` | ✅ | — | no | Incluido por 5 vistas. |
| `api/auth.php` | ✅ | ✅ cabecera de casos | no | Comentario `// Acepta ?accion=… y ?action=…` útil. |
| `api/compra.php` | ✅ | ✅ `// --- Validación de cupón ---` | no | Transacción con `beginTransaction/commit/rollBack` correcta. |
| `api/orden.php` | ✅ | ✅ (`// Mapa de asientos…`, `// Precios reales…`) | no | — |
| `api/horarios.php` | ✅ | mínima | no | **Docblock desactualizado** (`:3` documenta `formato=SUBTITLE`) y validación de dominio incorrecta (§2.2). |
| `api/cinepoints.php`, `api/sesion.php` | ✅ | — | no | 14-22 líneas cada uno: exactamente el tamaño correcto. |
| Vistas (`*.php`) | ✅ docblock de vista | ✅ comentarios de bloque HTML | no | Sin lógica de negocio embebida; solo `require`, consultas y render. |

**A pulir (se corrige en la Fase 2):**

1. Comentarios que dejan de ser ciertos tras separar audio/proyección:
   `api/horarios.php:3` (`formato=SUBTITLE`), `php/consultas.php:57` ("horarios … formato"),
   `js/detalle.js:1-3`.
2. `php/logica.php:102` ("Etiqueta legible del formato de la función") describe una función que
   en realidad devolvía un audio.
3. `cinefilos.sql:387` ("Inserción de las 420 exhibiciones") → quedará desactualizado al
   separar columnas.
4. No se detectaron: `echo`/`print` de depuración, `@` de supresión de errores, `var_dump`,
   funciones duplicadas, conexión PDO repetida, `SELECT *` innecesarios en puntos críticos
   (los hay en `usuarioPorCorreo()`/`obtenerCliente()`, aceptables porque son lecturas
   completas de la propia fila del usuario).

---

## 3. Resumen priorizado

| # | Hallazgo | Severidad | Fase 2 |
|---|---|---|---|
| 1 | `scrollbar-gutter` ausente en `main.css`/`cartelera`/`detalle`/`reserva`/`formulario` → salto horizontal en index, detalle, reserva y registro | **Alta** | ✅ |
| 2 | Dominio `formato` mezcla proyección + audio (+ `IMAX` en etiquetas, datos inventados `4DX`/`Infinity Vision`) | **Alta** | ✅ |
| 3 | `pago.php` y `reserva.php` no muestran audio/formato reales de la BD; `2D Digital` hardcodeado | **Alta** | ✅ |
| 4 | Botón de cupón sin ancho fijo → input salta ~35-40 px | **Media** | ✅ |
| 5 | `transition: all` en 6 reglas | **Media** | ✅ |
| 6 | `.grupo-horas` sin `flex-wrap` | **Media** | ✅ |
| 7 | Comentarios PHP desactualizados / docblocks con ejemplos viejos | **Baja** | ✅ |
| 8 | `.msg-feedback` empuja el checkbox al aparecer | **Baja** | Documentado |
| 9 | `:focus` sin anillo en `.input-desplegable` (accesibilidad) | **Baja** | Documentado |
| 10 | Paleta: carmín `#e11d48` vs naranja `#ea580c` compitiendo; azul plano inservible sobre marino | **Media (diseño)** | Propuesta §2.3, requiere aprobación |
