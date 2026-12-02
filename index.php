<?php
/**
 * VISTA: Cartelera principal (página de inicio).
 * El diseño es idéntico a index.html; los datos provienen de MySQL.
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/consultas.php';

$peliculas = listarCartelera();
$mostrarIconoUsuario = true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CINEFILO - Cartelera</title>
  <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
  <link rel="stylesheet" href="css/cartelera.css?v=<?= filemtime(__DIR__ . '/css/cartelera.css') ?>">
</head>
<body>

<?php require __DIR__ . '/php/header.php'; ?>

  <main>
    <!-- Carrusel de Banners Automáticos y Deslizables (Sin flechas) -->
    <section class="contenedor-carrusel" id="contenedor-carrusel">
      <div class="diapositivas-carrusel" id="pista-carrusel">
        <div class="diapositiva">
          <img src="assets/img/bannerRE_peli.jpg" alt="BANNER PROMOCIONAL RESIDENT EVIL" onerror="this.style.display='none'">
        </div>
        <div class="diapositiva">
          <img src="assets/img/cocardoelregreso.jpg" alt="COCARDO EL REGRESO" onerror="this.style.display='none'">
        </div>
        <div class="diapositiva">
          <img src="assets/img/avengerendgame.jpg" alt="AVENGERS ENDGAME" onerror="this.style.display='none'">
        </div>
        <div class="diapositiva">
          <img src="assets/img/avengerendgame_cartelera.png" alt="BANNER PROMOCIONAL AVENGERS: DOOMSDAY" onerror="this.style.display='none'">
        </div>
        <div class="diapositiva">
          <img src="assets/img/donchepoelregreso.jpg" alt="DON CHEPO EL REGRESO" onerror="this.style.display='none'">
        </div>
      </div>
    </section>

    <!-- Contenedor del Cuerpo con Fondo Diferenciado -->
    <div class="seccion-contenido-cartelera">
      <div class="contenedor-principal">

        <!-- Pestañas Centradas -->
        <section class="seccion-filtros">
          <div class="contenedor-pestanas">
            <button class="boton-pestana activo" data-pestana="cartelera">Elegir película</button>
            <button class="boton-pestana" data-pestana="preventa">Preventa</button>
          </div>
        </section>

        <!-- Cuadrícula de Películas (datos desde la base de datos) -->
        <section class="seccion-peliculas">
          <div id="cuadricula-peliculas" class="cuadricula-peliculas">

            <?php foreach ($peliculas as $pelicula): ?>
              <?php $esPreventa = $pelicula['categoria'] === 'preventa'; ?>
              <article class="tarjeta-pelicula<?= $esPreventa ? ' oculto' : '' ?>" data-categoria="<?= htmlspecialchars($pelicula['categoria']) ?>">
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
</body>
</html>