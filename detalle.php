<?php
/**
 * VISTA: Detalle de película + selección de cine, formato de proyección,
 * audio/idioma y fecha.
 * Sin parámetro muestra la película destacada (igual que el diseño original).
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/consultas.php';
require_once __DIR__ . '/php/logica.php';

$idPelicula = (int) ($_GET['pelicula_id'] ?? 0);
$pelicula = $idPelicula > 0 ? obtenerPelicula($idPelicula) : null;
if ($pelicula === null) {
    $pelicula = peliculaDestacada();
}
if ($pelicula === null) {
    header('Location: index.php');
    exit;
}

$sucursales = listarSucursales();

// Fechas reales con funciones de esta película (Dune arranca el 17/12 por su preventa).
$fechas = fechasDePelicula((int) $pelicula['id_pelicula']);
if ($fechas === []) {
    $fechas = [date('Y-m-d')];
}
$fechaInicial = $fechas[0];

// Opciones de visualización: la fila fija que ofrece la interfaz (2D / 3D proyección
// e IMAX como sala especial); nunca VIP, que no existe en este proyecto.
$opcionesVisualizacion = ['2D', '3D', 'IMAX'];

// Opciones reales de la cinta desde la BD: visualización y pistas de audio.
$disponibles = formatosDePelicula((int) $pelicula['id_pelicula']);
$etiquetaInicial = etiquetaFormato($disponibles['proyeccion'][0] ?? '2D')
    . ' · ' . etiquetaAudio($disponibles['audio'][0] ?? 'SUBTITULADA');

// Línea de metadatos: Clasificación | Duración | Formato de proyección.
$partesMeta = [
    'Clasificación ' . $pelicula['clasificacion'],
    duracionEnHoras((int) $pelicula['duracion_min']) . ' Horas',
];
$partesMeta = array_merge($partesMeta, $disponibles['proyeccion']);

$tablaTecnica = [
    'Fecha de estreno'        => $pelicula['fecha_estreno'],
    'Título original'         => $pelicula['titulo_original'],
    'Género'                  => $pelicula['genero'],
    'Reparto'                 => $pelicula['reparto'],
    'Director'                => $pelicula['director'],
    'Producción'              => $pelicula['produccion'],
    'Restricciones de edad'   => $pelicula['clasificacion'],
    'En exhibición en'        => implode(' | ', array_merge($disponibles['proyeccion'], array_map('etiquetaAudio', $disponibles['audio']))),
];

$mostrarIconoUsuario = true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CINEFILO - Detalles de Película</title>
  <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
  <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
  <link rel="stylesheet" href="css/detalle.css?v=<?= filemtime(__DIR__ . '/css/detalle.css') ?>">
  <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body>

<?php require __DIR__ . '/php/header.php'; ?>

<main class="contenedor-principal seccion-detalle">

    <!-- Migas de pan (Breadcrumb) -->
    <nav class="migas-pan">
      <a href="index.php">Inicio</a> &gt; <span><?= htmlspecialchars($pelicula['nombre_pelicula']) ?></span>
    </nav>

    <!-- Fila Superior: Presentación de Película -->
    <section class="pelicula-presentacion">

      <!-- Columna Izquierda: Información de la película -->
      <div class="pelicula-info">
        <h1 class="titulo-pelicula"><?= htmlspecialchars($pelicula['nombre_pelicula']) ?></h1>

        <p class="etiquetas-meta">
          <?php foreach ($partesMeta as $indice => $parte): ?>
            <?php if ($indice > 0): ?><span class="separador-naranja">|</span><?php endif; ?>
            <?= htmlspecialchars($parte) ?>
          <?php endforeach; ?>
        </p>

        <hr class="divisor-fino">

        <p class="sinopsis">
          <?= htmlspecialchars($pelicula['sinopsis']) ?>
        </p>

        <div class="tabla-tecnica">
          <?php foreach ($tablaTecnica as $etiqueta => $valor): ?>
          <div class="fila-tecnica"><span class="label-tecnica"><?= htmlspecialchars($etiqueta) ?>:</span> <span><?= htmlspecialchars($valor) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Columna Derecha: Botón superior + Imagen Cuadrada de Poster -->
      <div class="pelicula-columna-derecha">
        <!-- Botón que desplaza suavemente hacia los filtros de cine -->
        <button type="button" class="btn-ir-reservar" id="btn-ir-reservar">IR A RESERVAR</button>

        <div class="contenedor-poster-cuadrado">
          <img src="<?= htmlspecialchars($pelicula['poster']) ?>" alt="Poster <?= htmlspecialchars($pelicula['nombre_pelicula']) ?>" onerror="this.src='<?= htmlspecialchars($pelicula['poster_respaldo']) ?>'">
        </div>
      </div>

    </section>

    <!-- Fila Inferior: Selectores para desplegar horarios -->
    <section class="filtros-horario" id="seccion-filtros-cine">

      <!-- 1. Seleccionar Cine -->
      <div class="bloque-filtro">
        <h3>SELECCIONAR CINE</h3>
        <select id="selector-cine" class="input-desplegable">
          <option value="" disabled selected>Elegir un cine</option>
          <?php foreach ($sucursales as $sucursal): ?>
          <option value="<?= (int) $sucursal['id_sucursal'] ?>" data-direccion="<?= htmlspecialchars($sucursal['direccion']) ?>"><?= htmlspecialchars($sucursal['nombre_sucursal']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- 2. Opciones de visualización: proyección (2D/3D) e IMAX (sala especial) -->
      <div class="bloque-filtro">
        <h3>SELECCIONE OPCIONES ESPECIALES DE VISUALIZACIÓN</h3>
        <div class="grupo-botones" id="grupo-formato">
          <?php foreach ($opcionesVisualizacion as $formato): ?>
          <button type="button" class="btn-opcion" data-valor="<?= htmlspecialchars($formato) ?>"><?= htmlspecialchars($formato) ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 2b. Audio / idioma: pista de la función, no un formato de proyección -->
      <div class="bloque-filtro">
        <h3>SELECCIONE EL AUDIO</h3>
        <div class="grupo-botones" id="grupo-audio">
          <?php foreach ($disponibles['audio'] as $pista): ?>
          <button type="button" class="btn-opcion" data-valor="<?= htmlspecialchars($pista) ?>"><?= htmlspecialchars(etiquetaAudio($pista)) ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 3. Seleccionar Fecha -->
      <div class="bloque-filtro">
        <h3>SELECCIONE LA FECHA</h3>
        <div class="grupo-botones" id="grupo-fecha" data-fecha-inicial="<?= htmlspecialchars($fechaInicial) ?>">
          <button type="button" class="btn-icono-calendario" title="Calendario">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </button>
          <?php foreach ($fechas as $indiceFecha => $fecha): ?>
          <button type="button" class="btn-opcion btn-fecha<?= $indiceFecha === 0 ? ' seleccionado' : '' ?>" data-valor="<?= $fecha ?>"><strong><?= diaAbreviatura($fecha) ?></strong><span><?= date('d/m', strtotime($fecha)) ?></span></button>
          <?php endforeach; ?>
        </div>
      </div>

    </section>

    <!-- Bloque Dinámico: Horarios Disponibles (los completa js/detalle.js vía /api/horarios.php) -->
    <section id="horarios-disponibles" class="horarios-disponibles oculto">
      <div class="cabecera-horarios">
        <h2>HORARIO DISPONIBLE</h2>
        <p>Seleccione y continúe con el pago</p>
      </div>

      <div class="cine-resultado">
        <h3 id="nombre-cine-resultado">CINEFILO DON BOSCO</h3>
        <p class="direccion-cine" id="direccion-cine-resultado">Plaza Don Bosco, Local 4, Panamá</p>

        <!-- Etiquetas reales: proyección y audio que ofrece la cinta en la BD.
             Cada etiqueta guarda su valor crudo en data-valor para que
             js/detalle.js resalte la que coincide con la selección actual. -->
        <div class="etiquetas-formatos-cine">
          <svg class="icono-camara" viewBox="0 0 24 24"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
          <?php
          $etiquetasCine = [];
          foreach ($disponibles['proyeccion'] as $proyeccion) {
              $etiquetasCine[] = ['valor' => $proyeccion, 'texto' => $proyeccion];
          }
          foreach ($disponibles['audio'] as $pista) {
              $etiquetasCine[] = ['valor' => $pista, 'texto' => etiquetaAudio($pista)];
          }
          ?>
          <?php foreach ($etiquetasCine as $posicion => $etiqueta): ?>
          <?= $posicion > 0 ? '<span class="separador-naranja">|</span>' : '' ?>
          <span class="etiqueta-formato" data-valor="<?= htmlspecialchars($etiqueta['valor']) ?>"><?= htmlspecialchars($etiqueta['texto']) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="bloque-formato-hora">
          <h4 id="formato-resultado"><?= htmlspecialchars($etiquetaInicial) ?></h4>
          <div class="grupo-horas" id="grupo-horas"></div>
        </div>
      </div>
    </section>

  </main>

  <script>window.CINEFILO_DETALLE = { peliculaId: <?= (int) $pelicula['id_pelicula'] ?> };</script>
  <script src="js/detalle.js?v=<?= filemtime(__DIR__ . '/js/detalle.js') ?>"></script>
<?php require __DIR__ . '/php/footer.php'; ?>
</body>
</html>
