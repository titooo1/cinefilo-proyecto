<?php
/**
 * VISTA: Selección de entradas (paso 1) y asientos (paso 2).
 * Sin parámetro usa la función destacada del diseño; con ?exhibicion_id=N
 * usa la función elegida en detalle.php. El mapa de asientos se construye
 * desde los datos reales embebidos en JSON (lo pinta js/reserva.js).
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/consultas.php';
require_once __DIR__ . '/php/logica.php';

$exhibicionId = (int) ($_GET['exhibicion_id'] ?? 0);
$exhibicion = $exhibicionId > 0 ? obtenerExhibicion($exhibicionId) : null;
if ($exhibicion === null) {
    $exhibicion = obtenerExhibicionDestacada();
    if ($exhibicion === null) {
        header('Location: index.php');
        exit;
    }
    $exhibicionId = (int) $exhibicion['id_exhibicion'];
}

// Precios reales del tipo de sala de la función.
$precios = [
    'adulto'  => (float) $exhibicion['importe_adultos'],
    'nino'    => (float) $exhibicion['importe_ninos'],
    'tercera' => (float) $exhibicion['importe_terceraedad'],
    'discap'  => (float) $exhibicion['importe_discapacidad'],
];

// Asientos de la sala con su estado de ocupación.
$ocupados = asientosOcupados($exhibicionId);
$listaAsientos = [];
foreach (asientosDeSala((int) $exhibicion['id_sala']) as $asiento) {
    $codigo = $asiento['fila'] . $asiento['columna'];
    $listaAsientos[] = [
        'fila'         => $asiento['fila'],
        'columna'      => (int) $asiento['columna'],
        'ocupado'      => isset($ocupados[$codigo]),
        'acompanante'  => (bool) $asiento['es_acompanante'],
    ];
}

// true = hay sesión activa (no se pregunta por invitado en ningún punto).
$conSesion      = usuarioSesion() !== null;
$redirigirLogin = 'reserva.php?exhibicion_id=' . $exhibicionId;

$datosReserva = [
    'exhibicion'    => [
        'id'          => $exhibicionId,
        'pelicula_id' => (int) $exhibicion['id_pelicula'],
        'sala'        => $exhibicion['nombre_sala'],
    ],
    'autenticado'   => $conSesion,
    'precios'       => $precios,
    'cargoServicio' => CINEFILO_CARGO_SERVICIO,
    'asientos'      => $listaAsientos,
];

$moneda = function ($valor) {
    return '$' . number_format((float) $valor, 2, '.', '');
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CINEFILO - Seleccionar Entradas</title>
  <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
  <link rel="stylesheet" href="css/reserva.css?v=<?= filemtime(__DIR__ . '/css/reserva.css') ?>">
</head>
<body class="body-reserva">

  <?php if (!$conSesion): ?>
  <!-- MODAL BIFURCACIÓN SESIÓN / INVITADO (solo para quien NO tiene sesión) -->
  <div id="modal-cinefilitos" class="capa-overlay-modal">
    <div class="tarjeta-modal-login">
      <h2>¿Ya eres parte de los Cinefilitos?</h2>
      <div class="grupo-botones-modal">
        <a href="registro.php?mode=login&redirigir=<?= urlencode($redirigirLogin) ?>" class="btn-modal-naranja">INICIAR SESIÓN</a>
        <a href="registro.php?mode=registro&redirigir=<?= urlencode($redirigirLogin) ?>" class="btn-modal-naranja">REGISTRARTE</a>
      </div>
      <button type="button" class="btn-invitado-link" onclick="cerrarModalInvitado()">COMPRA COMO INVITADO</button>
    </div>
  </div>
  <?php endif; ?>

  <!-- Header Superior Estático -->
  <header class="header-reserva">
    <div class="contenedor-nav-reserva">
      <a href="index.php" class="logo">CINE<span>FILO</span></a>

      <nav class="pasos-compra-header">
        <span class="paso-item activo" id="paso-hdr-1">ENTRADAS</span>
        <span class="flecha">&gt;</span>
        <span class="paso-item" id="paso-hdr-2">ASIENTOS</span>
        <span class="flecha">&gt;</span>
        <span class="paso-item" id="paso-hdr-3">PAGO</span>
        <span class="flecha">&gt;</span>
        <span class="paso-item" id="paso-hdr-4">CONFIRMACIÓN</span>
      </nav>
    </div>
  </header>

  <!-- Banner de Película -->
  <section class="banner-reserva-pelicula">
    <div class="contenedor-reserva-info">
      <div class="mini-poster-cuadrado">
        <img src="<?= htmlspecialchars($exhibicion['poster']) ?>" alt="Poster <?= htmlspecialchars($exhibicion['nombre_pelicula']) ?>" onerror="this.src='https://picsum.photos/id/1015/120/170'">
      </div>
      <div class="detalles-reserva-pelicula">
        <h1 id="reserva-titulo-pelicula"><?= htmlspecialchars($exhibicion['nombre_pelicula']) ?></h1>
        <p class="cine-sala" id="reserva-cine-sala"><?= htmlspecialchars(strtoupper($exhibicion['nombre_sucursal'] . ', ' . $exhibicion['nombre_sala'])) ?></p>
        <p class="fecha-hora" id="reserva-fecha-hora"><?= htmlspecialchars(fechaEtiquetaBanner($exhibicion['fecha'], $exhibicion['horario'])) ?> · <?= htmlspecialchars(etiquetaFuncion($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')) ?></p>
        <p class="clasificacion" id="reserva-clasificacion">Clasificación: <?= htmlspecialchars($exhibicion['clasificacion']) ?></p>
      </div>
    </div>
  </section>

  <!-- Área Principal de Pasos de Reserva (SPA) -->
  <main class="contenedor-pasos-reserva">

    <!-- PASO 1: SELECCIONAR ENTRADAS -->
    <section id="paso-1" class="seccion-paso-reserva activo">
      <h2 class="titulo-paso">Seleccione sus entradas</h2>

      <div class="caja-notificacion-servicio">
        Se cobra un costo por servicio por cada entrada comprada
      </div>

      <div class="lista-boletos">
        <div class="tarjeta-boleto-item">
          <div class="info-boleto-det">
            <h3>ADULTO</h3>
            <p class="precio-boleto"><?= $moneda($precios['adulto']) ?></p>
            <p class="cargo-servicio">Cargo por Servicio: <strong><?= $moneda(CINEFILO_CARGO_SERVICIO) ?></strong></p>
          </div>
          <div class="controles-boletos-cantidad">
            <button type="button" class="btn-circulo-restar" onclick="cambiarCantidadBoleto('adulto', -1)">—</button>
            <span class="valor-cantidad" id="cant-adulto">0</span>
            <button type="button" class="btn-circulo-sumar" onclick="cambiarCantidadBoleto('adulto', 1)">+</button>
          </div>
        </div>

        <div class="tarjeta-boleto-item">
          <div class="info-boleto-det">
            <h3>NIÑOS (1-12 AÑOS)</h3>
            <p class="precio-boleto"><?= $moneda($precios['nino']) ?></p>
            <p class="cargo-servicio">Cargo por Servicio: <strong><?= $moneda(CINEFILO_CARGO_SERVICIO) ?></strong></p>
          </div>
          <div class="controles-boletos-cantidad">
            <button type="button" class="btn-circulo-restar" onclick="cambiarCantidadBoleto('nino', -1)">—</button>
            <span class="valor-cantidad" id="cant-nino">0</span>
            <button type="button" class="btn-circulo-sumar" onclick="cambiarCantidadBoleto('nino', 1)">+</button>
          </div>
        </div>

        <div class="tarjeta-boleto-item">
          <div class="info-boleto-det">
            <h3>3 ERA EDAD</h3>
            <p class="precio-boleto"><?= $moneda($precios['tercera']) ?></p>
            <p class="cargo-servicio">Cargo por Servicio: <strong><?= $moneda(CINEFILO_CARGO_SERVICIO) ?></strong></p>
          </div>
          <div class="controles-boletos-cantidad">
            <button type="button" class="btn-circulo-restar" onclick="cambiarCantidadBoleto('tercera', -1)">—</button>
            <span class="valor-cantidad" id="cant-tercera">0</span>
            <button type="button" class="btn-circulo-sumar" onclick="cambiarCantidadBoleto('tercera', 1)">+</button>
          </div>
        </div>

        <div class="tarjeta-boleto-item">
          <div class="info-boleto-det">
            <h3>DISCAPACITADO</h3>
            <p class="precio-boleto"><?= $moneda($precios['discap']) ?></p>
            <p class="cargo-servicio">Cargo por Servicio: <strong><?= $moneda(CINEFILO_CARGO_SERVICIO) ?></strong></p>
          </div>
          <div class="controles-boletos-cantidad">
            <button type="button" class="btn-circulo-restar" onclick="cambiarCantidadBoleto('discap', -1)">—</button>
            <span class="valor-cantidad" id="cant-discap">0</span>
            <button type="button" class="btn-circulo-sumar" onclick="cambiarCantidadBoleto('discap', 1)">+</button>
          </div>
        </div>
      </div>
    </section>

    <!-- PASO 2: SELECCIÓN DE ASIENTOS DE CINE -->
    <section id="paso-2" class="seccion-paso-reserva oculto">
      <div class="cabecera-sala">
        <h2 class="titulo-sala"><?= htmlspecialchars(strtoupper($exhibicion['nombre_sala'])) ?></h2>
        <div class="pantalla-cine">pantalla</div>
      </div>

      <div class="contenedor-mapa-sala" id="mapa-asientos-container"></div>

      <div class="zona-leyenda">
        <div class="leyenda-asientos">
          <div class="item-leyenda" tabindex="0" data-tooltip="Asiento libre listo para ser seleccionado por el cliente.">
            <span class="icono-asiento disponible">
              <svg viewBox="0 0 32 26" aria-hidden="true">
                <rect class="parte-butaca" x="1.5" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="26" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="7" y="1.5" width="18" height="14.5" rx="4"></rect>
                <rect class="parte-butaca" x="5" y="13.5" width="22" height="7.5" rx="2.5"></rect>
              </svg>
            </span>
            <span>Disponible</span>
          </div>

          <div class="item-leyenda" tabindex="0" data-tooltip="Este asiento ya ha sido comprado o reservado por otro cliente.">
            <span class="icono-asiento reservado">
              <svg viewBox="0 0 32 26" aria-hidden="true">
                <rect class="parte-butaca" x="1.5" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="26" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="7" y="1.5" width="18" height="14.5" rx="4"></rect>
                <rect class="parte-butaca" x="5" y="13.5" width="22" height="7.5" rx="2.5"></rect>
              </svg>
            </span>
            <span>Reservado</span>
          </div>

          <div class="item-leyenda" tabindex="0" data-tooltip="Asiento(s) actualmente elegidos para tu compra.">
            <span class="icono-asiento seleccion">
              <svg viewBox="0 0 32 26" aria-hidden="true">
                <rect class="parte-butaca" x="1.5" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="26" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
                <rect class="parte-butaca" x="7" y="1.5" width="18" height="14.5" rx="4"></rect>
                <rect class="parte-butaca" x="5" y="13.5" width="22" height="7.5" rx="2.5"></rect>
              </svg>
            </span>
            <span>Su selección</span>
          </div>

          <div class="item-leyenda" tabindex="0" data-tooltip="Este asiento es de uso exclusivo para el acompañante de una persona en silla de ruedas que ocupe el espacio ubicado a su lado.">
            <span class="icono-asiento discapacidad">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="4" r="2"></circle>
                <path d="M11 7v5h5"></path>
                <path d="M16 12l2.5 6H21"></path>
                <circle cx="12.5" cy="15.5" r="5.5"></circle>
              </svg>
            </span>
            <span>Asiento de acompañante</span>
          </div>
        </div>
      </div>

      <div class="caja-notificacion-servicio">
        Si cuentas con un cupón, podrás canjearlo en la siguiente pantalla.
      </div>
    </section>

  </main>

  <!-- BARRA STICKY INFERIOR CON ANCHO COMPACTO CENTRADO Y SIMÉTRICO -->
  <div class="barra-sticky-resumen">
    <div class="contenedor-sticky-interior">

      <!-- Fila superior: texto alineado sobre la izquierda del botón 'REGRESAR' y monto sobre la derecha del botón 'CONTINUAR' -->
      <div class="fila-info-resumen">
        <span class="resumen-tickets-info" id="txt-tickets-contador" role="status" aria-live="polite">0 Tickets seleccionados</span>
        <span class="monto-total-resumen" id="txt-monto-total">$0.00</span>
      </div>

      <!-- Fila inferior: botones ocupando el 100% del contenedor compacto -->
      <div class="fila-botones-resumen">
        <button type="button" class="btn-accion-regresar" id="btn-regresar-cancelar" onclick="ejecutarAccionRegresar()">
          <span id="texto-regresar">REGRESAR</span>
        </button>

        <button type="button" class="btn-accion-continuar deshabilitado" id="btn-continuar-asientos" onclick="avanzarAAsientos()">
          CONTINUAR
        </button>
      </div>

    </div>
  </div>

  <script type="application/json" id="datos-reserva"><?= json_encode($datosReserva, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="js/reserva.js?v=<?= filemtime(__DIR__ . '/js/reserva.js') ?>"></script>
  <?php require __DIR__ . '/php/enlaces.php'; ?>
</body>
</html>
