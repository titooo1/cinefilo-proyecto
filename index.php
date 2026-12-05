<?php
/**
 * VISTA: Cartelera principal (página de inicio).
 * El diseño es idéntico a index.html; los datos provienen de MySQL.
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/consultas.php';

$peliculas = listarCartelera();
$banners = listarBannersCarrusel();
$mostrarIconoUsuario = true;

// Pestaña inicial: permite enlaces directos desde el pie (index.php?tab=preventa#catalogo).
$tabInicial = ($_GET['tab'] ?? 'cartelera') === 'preventa' ? 'preventa' : 'cartelera';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CINEFILO - Cartelera</title>
  <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
  <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
  <link rel="stylesheet" href="css/cartelera.css?v=<?= filemtime(__DIR__ . '/css/cartelera.css') ?>">
  <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body>

<?php require __DIR__ . '/php/header.php'; ?>

  <main>
    <!-- Carrusel de Banners Automáticos y Deslizables (Sin flechas) -->
    <section class="contenedor-carrusel carrusel" id="contenedor-carrusel">
      <div class="diapositivas-carrusel carrusel-pista" id="pista-carrusel">
        <?php foreach ($banners as $banner): ?>
        <div class="diapositiva carrusel-slide">
          <img src="<?= htmlspecialchars($banner['imagen']) ?>" alt="<?= htmlspecialchars($banner['titulo']) ?>">
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Contenedor del Cuerpo con Fondo Diferenciado -->
    <div class="seccion-contenido-cartelera">
      <div class="contenedor-principal">

        <!-- Pestañas Centradas -->
        <section class="seccion-filtros">
          <div class="contenedor-pestanas">
            <button class="boton-pestana<?= $tabInicial === 'cartelera' ? ' activo' : '' ?>" data-pestana="cartelera">Elegir película</button>
            <button class="boton-pestana<?= $tabInicial === 'preventa' ? ' activo' : '' ?>" data-pestana="preventa">Preventa</button>
          </div>
        </section>

        <!-- Cuadrícula de Películas (datos desde la base de datos) -->
        <section class="seccion-peliculas" id="catalogo">
          <div id="cuadricula-peliculas" class="cuadricula-peliculas">

            <?php foreach ($peliculas as $pelicula): ?>
              <?php $esPreventa = $pelicula['categoria'] === 'preventa'; ?>
              <article class="tarjeta-pelicula<?= $pelicula['categoria'] === $tabInicial ? '' : ' oculto' ?>" data-categoria="<?= htmlspecialchars($pelicula['categoria']) ?>">
                <a href="detalle.php?pelicula_id=<?= (int) $pelicula['id_pelicula'] ?>" class="enlace-pelicula">
                  <div class="contenedor-poster">
                    <img src="<?= htmlspecialchars($pelicula['poster']) ?>" alt="<?= htmlspecialchars($pelicula['nombre_pelicula']) ?>" onerror="this.src='<?= htmlspecialchars($pelicula['poster_respaldo']) ?>'">
                    <?php if ($esPreventa): ?>
                    <div class="franja-preventa">Preventa</div>
                    <?php endif; ?>
                  </div>
                  <div class="info-pelicula">
                    <h3><?= htmlspecialchars($pelicula['nombre_pelicula']) ?></h3>
                    <p class="datos-meta"><?= htmlspecialchars($pelicula['clasificacion']) ?> | <?= (int) $pelicula['duracion_min'] ?> Minutos</p>
                  </div>
                </a>
              </article>
            <?php endforeach; ?>

          </div>
        </section>

      </div>
    </div>
  </main>

  <script src="js/cartelera.js?v=<?= filemtime(__DIR__ . '/js/cartelera.js') ?>"></script>
<?php require __DIR__ . '/php/footer.php'; ?>
</body>
</html>
