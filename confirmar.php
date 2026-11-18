<?php
/**
 * VISTA: Confirmación de compra (paso 4).
 * Muestra la confirmación generada por /api/compra.php?accion=confirmar
 * desde la sesión del servidor; sin confirmación regresa a la cartelera.
 * El markup es idéntico a confirmar.html (el JS solo controla la animación
 * de carga, el video y la impresión).
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/logica.php';

$confirmacion = $_SESSION['confirmacion'] ?? null;
if ($confirmacion === null) {
    header('Location: index.php');
    exit;
}

$pasoActual = 4;

// Imagen del ticket: el diseño usa el banner de la película destacada.
$imagenPoster = $confirmacion['categoria'] === 'destacada'
    ? 'assets/img/bannerRE_peli.jpg'
    : $confirmacion['poster'];

// Sede en el formato del diseño: "Cinefilo Metromall".
$sedeTitulo = mb_convert_case(strtolower($confirmacion['sede']), MB_CASE_TITLE);

$moneda = function ($valor) {
    return '$' . number_format((float) $valor, 2, '.', '');
};

$qr = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=0&data='
    . urlencode($confirmacion['codigo']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINEFILO - ¡Reserva Confirmada!</title>
    <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
    <link rel="stylesheet" href="css/confirmar.css?v=<?= filemtime(__DIR__ . '/css/confirmar.css') ?>">
    <script>document.documentElement.classList.add("js");</script>
</head>
<body class="body-confirmacion">

    <!-- HEADER DEL PROYECTO -->
    <?php require __DIR__ . '/php/header-pasos.php'; ?>

    <main class="contenedor-confirmacion-principal">

        <!-- PANTALLA DE CARGA (CINEFILITO EN WEBM TRANSPARENTE) -->
        <section class="zona-carga" id="zona-carga" aria-live="polite">
            <div class="contenedor-mascota-carga">
                <video id="video-corriendo" class="video-mascota" autoplay loop muted playsinline preload="auto">
                    <!-- 1. WebM transparente de alta calidad -->
                    <source src="assets/img/cinefilitocorriendo.webm" type="video/webm">
                    <!-- 2. Respaldo MP4 por si acaso -->
                    <source src="assets/img/cinefilitocorriendo.mp4" type="video/mp4">
                </video>
            </div>

            <h2 class="carga-titulo">Confirmando tu reserva...</h2>
            <p class="carga-sub">Esto toma solo unos segundos. No cierres la ventana.</p>

            <ol class="carga-pasos" id="carga-pasos">
                <li>Verificando tu pago</li>
                <li>Reservando tus butacas</li>
                <li>Generando tus entradas</li>
            </ol>
        </section>

        <!-- RESUMEN PLANO DE LA RESERVA -->
        <div class="zona-resumen" id="zona-resumen">

            <!-- Solo se ve al imprimir / guardar PDF -->
            <div class="solo-impresion encabezado-impresion">
                <span class="marca-impresion">CINE<span>FILO</span></span>
                <span>Boleto de entrada · Reserva confirmada</span>
            </div>

            <!-- BOLETO HORIZONTAL -->
            <article class="ticket-plano-horizontal" aria-label="Boleto de entrada">

                <!-- COLUMNA IZQUIERDA -->
                <div class="ticket-izq">

                    <div class="ticket-superior-grid">
                        <div class="ticket-poster-recto">
                            <img src="<?= htmlspecialchars($imagenPoster) ?>" alt="Póster <?= htmlspecialchars($confirmacion['pelicula']) ?>" class="img-poster" onerror="this.src='https://picsum.photos/id/1015/300/420'">
                        </div>

                        <div class="ticket-info-peli">
                            <div>
                                <h1 class="ticket-titulo" id="titulo-confirmacion" tabindex="-1"><?= htmlspecialchars($confirmacion['pelicula']) ?></h1>
                                <p class="ticket-sede"><?= htmlspecialchars($sedeTitulo) ?></p>
                                <p class="ticket-meta-plana">
                                    <span>Clasificación <?= htmlspecialchars($confirmacion['clasificacion']) ?></span>
                                    <span class="separador-pipe">|</span>
                                    <span><?= htmlspecialchars($confirmacion['formato']) ?></span>
                                </p>
                            </div>

                            <div class="grid-datos-funcion">
                                <div class="item-dato">
                                    <span class="label-dato">FECHA</span>
                                    <span class="valor-dato"><?= htmlspecialchars($confirmacion['fecha']) ?></span>
                                </div>
                                <div class="item-dato">
                                    <span class="label-dato">HORA</span>
                                    <span class="valor-dato"><?= htmlspecialchars($confirmacion['hora']) ?></span>
                                </div>
                                <div class="item-dato">
                                    <span class="label-dato">SALA</span>
                                    <span class="valor-dato"><?= htmlspecialchars($confirmacion['sala']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ASIENTOS RESERVADOS (Van saliendo verticalmente hacia abajo) -->
                    <div class="bloque-asientos-plano">
                        <span class="label-dato">ASIENTOS RESERVADOS</span>
                        <ul class="lista-asientos-limpia" id="cf-lista-asientos">
                            <?php foreach ($confirmacion['asientos'] as $asiento): ?>
                            <li><?= htmlspecialchars($asiento) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- MENSAJE DE CONFIRMACIÓN (En 2 líneas limpias, empujado suavemente si hay más asientos) -->
                    <div class="nota-confirmacion-inferior">
                        <p class="titulo-reserva-exito">¡Reserva confirmada!</p>
                        <p class="sub-reserva-exito">Enviamos tus entradas a <strong id="cf-email" class="email-usuario-seguro"><?= htmlspecialchars($confirmacion['email']) ?></strong>.</p>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: QR + Resumen de Pago -->
                <div class="ticket-der">
                    <div class="ticket-acceso">
                        <img id="cf-qr" class="qr-img" width="85" height="85"
                             src="<?= htmlspecialchars($qr) ?>"
                             alt="Código QR de acceso a sala">
                        <div class="acceso-texto">
                            <span class="label-dato">CÓDIGO DE RESERVA</span>
                            <strong class="acceso-codigo" id="cf-codigo"><?= htmlspecialchars($confirmacion['codigo']) ?></strong>
                            <span class="acceso-ayuda">Muestra este código en el acceso a sala.</span>
                        </div>
                    </div>

                    <div class="recibo-separador-qr"></div>

                    <h2 class="recibo-titulo">Resumen del pago</h2>
                    <dl class="recibo-lista">
                        <div class="recibo-fila"><dt>Titular</dt><dd id="cf-titular"><?= htmlspecialchars($confirmacion['titular']) ?></dd></div>
                        <div class="recibo-fila"><dt>Método</dt><dd id="cf-metodo"><?= htmlspecialchars($confirmacion['metodo']) ?></dd></div>
                        <div class="recibo-sep"></div>
                        <?php foreach ($confirmacion['lineas'] as $indice => $linea): ?>
                        <div class="recibo-fila"><dt><?= htmlspecialchars($linea['etiqueta']) ?></dt><dd<?= $indice === 0 ? ' id="cf-boleto"' : '' ?>><?= $moneda($linea['monto']) ?></dd></div>
                        <?php endforeach; ?>
                        <div class="recibo-fila"><dt>Cargo por servicio online</dt><dd id="cf-cargo"><?= $moneda($confirmacion['cargo'] ?? 0.0) ?></dd></div>
                        <div class="recibo-fila"><dt id="cf-descuento-label"><?= $confirmacion['cupon'] ? htmlspecialchars('Cupón ' . $confirmacion['cupon']) : 'Cupón o promoción' ?></dt><dd id="cf-descuento"><?= $confirmacion['descuento'] > 0 ? '-' . $moneda($confirmacion['descuento']) : '—' ?></dd></div>
                        <div class="recibo-fila suave"><dt>Subtotal (sin ITBMS)</dt><dd id="cf-subtotal"><?= $moneda($confirmacion['subtotal']) ?></dd></div>
                        <div class="recibo-fila suave"><dt>ITBMS 7%</dt><dd id="cf-itbms"><?= $moneda($confirmacion['itbms']) ?></dd></div>
                    </dl>
                    <div class="recibo-total">
                        <span>Total pagado</span>
                        <strong id="cf-total"><?= $moneda($confirmacion['total']) ?></strong>
                    </div>
                </div>
            </article>

            <!-- Solo se ve al imprimir / guardar PDF -->
            <p class="solo-impresion nota-impresion">Presenta este boleto impreso o el código QR desde tu teléfono en el acceso a sala.</p>

            <!-- BARRA STICKY INFERIOR -->
            <div class="barra-sticky-resumen">
                <div class="contenedor-sticky-interior">
                    <div class="fila-info-resumen">
                        <span class="resumen-tickets-info">TOTAL PAGADO</span>
                        <span class="monto-total-resumen" id="cf-total-sticky"><?= $moneda($confirmacion['total']) ?></span>
                    </div>
                    <div class="fila-botones-resumen">
                        <a href="index.php" class="btn-accion-regresar">REGRESAR A LA CARTELERA</a>
                        <button type="button" class="btn-accion-imprimir" id="btn-imprimir">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            IMPRIMIR BOLETO
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script src="js/confirmar.js?v=<?= filemtime(__DIR__ . '/js/confirmar.js') ?>"></script>
    <?php require __DIR__ . '/php/enlaces.php'; ?>
</body>
</html>
