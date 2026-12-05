<?php
/**
 * VISTA: Confirmación de compra (paso 4).
 *
 * Dos modos:
 *  - Pendiente: recibe por POST los datos de pago de pago.php, muestra la
 *    animación con el cronómetro heredado y js/confirmar.js llama al backend.
 *  - Confirmado: pinta el boleto digital desde $_SESSION['confirmacion'].
 * Si el pago falla o el tiempo llega a 00:00, js/confirmar.js muestra la caída,
 * libera los asientos con /api/compra.php?accion=liberar y vuelve a reserva.php.
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/logica.php';
require_once __DIR__ . '/php/bloqueos.php';

$confirmacion = $_SESSION['confirmacion'] ?? null;
$orden        = $_SESSION['orden'] ?? null;

// Sin confirmación ni orden en curso no hay nada que mostrar.
if ($confirmacion === null && $orden === null) {
    header('Location: index.php');
    exit;
}

$pagoPendiente     = null;
$segundosRestantes = 0;

if ($confirmacion === null) {
    // La pasarela envía el formulario de pago por POST desde pago.php.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: pago.php');
        exit;
    }

    $metodo = ($_POST['metodo_pago'] ?? '') === 'yappy' ? 'yappy' : 'tarjeta';
    $pagoPendiente = [
        'metodo'      => $metodo,
        'numero'      => preg_replace('/\D/', '', (string) ($metodo === 'yappy'
                            ? ($_POST['numero_yappy'] ?? '')
                            : ($_POST['numero_tarjeta'] ?? ''))),
        'vencimiento' => trim((string) ($_POST['vencimiento'] ?? '')),
        'cvv'         => preg_replace('/\D/', '', (string) ($_POST['cvv'] ?? '')),
        'nombre'      => trim((string) ($_POST['nombre'] ?? '')),
        'apellido'    => trim((string) ($_POST['apellido'] ?? '')),
        'email'       => trim((string) ($_POST['email'] ?? '')),
    ];

    // El tiempo se recalcula desde el bloqueo global creado por api/orden.php.
    $segundosRestantes = segundosRestantesOrden($orden);
}

$pasoActual = 4;

// Portada vertical oficial del boleto (pantalla e impresión); nunca el banner recortado.
$imagenPoster = (string) ($confirmacion['poster'] ?? $orden['poster'] ?? 'assets/img/hungergame.jpg');

// Etiqueta dinámica de sala y audio reales: "Sala IMAX · Subtitulada", "Sala 3D · Doblada".
$salaMostrada = (string) ($confirmacion['sala_etiqueta'] ?? $orden['sala_etiqueta']
    ?? etiquetaSala((string) ($orden['formato'] ?? '2D'), (string) ($orden['audio'] ?? 'SUBTITULADA')));

// Sede en el formato del diseño: "Cinefilo Metromall".
$sedeTitulo = $confirmacion !== null
    ? mb_convert_case(strtolower($confirmacion['sede']), MB_CASE_TITLE)
    : '';

// Formatea un monto como precio en dólares; recibe el valor numérico y
// devuelve el string con dos decimales.
$moneda = function ($valor) {
    return '$' . number_format((float) $valor, 2, '.', '');
};

$qr = $confirmacion !== null
    ? 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=0&data=' . urlencode($confirmacion['codigo'])
    : '';

// Cronómetro inicial heredado del bloqueo global de 7 minutos.
$tiempoInicial = sprintf('%02d:%02d', intdiv($segundosRestantes, 60), $segundosRestantes % 60);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINEFILO - Confirmación de Reserva</title>
    <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
    <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
    <link rel="stylesheet" href="css/confirmar.css?v=<?= filemtime(__DIR__ . '/css/confirmar.css') ?>">
    <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
    <script>document.documentElement.classList.add("js");</script>
</head>
<body class="body-confirmacion" data-confirmado="<?= $confirmacion !== null ? '1' : '0' ?>">

    <!-- HEADER LIMPIO: logo blanco y pasos, sin franja panorámica. -->
    <?php
    $mostrarFranja = false;
    require __DIR__ . '/php/header-pasos.php';
    ?>

    <main class="contenedor-confirmacion-principal">

        <!-- PANTALLA DE CARGA / CONFIRMACIÓN EN CURSO -->
        <section class="zona-carga<?= $confirmacion !== null ? ' terminada' : '' ?>"
                 id="zona-carga"
                 aria-live="polite"
                 data-segundos="<?= (int) $segundosRestantes ?>">
            <div class="contenedor-mascota-carga" id="contenedor-mascota">
                <video id="video-corriendo" class="video-mascota video-corriendo" autoplay loop muted playsinline preload="auto">
                    <!-- 1. WebM transparente de alta calidad -->
                    <source src="assets/img/cinefilitocorriendo.webm" type="video/webm">
                </video>

                <!-- Escena de caída: video si existe; si no, SVG limpio minimalista. -->
                <div class="escena-caida" id="escena-caida" aria-hidden="true">
                    <video id="video-caido" class="video-mascota video-caido" muted playsinline preload="auto" hidden>
                        <source src="assets/img/cinefilitocaido.webm" type="video/webm">
                    </video>

                    <div class="caida-svg" id="caida-svg">
                        <svg viewBox="0 0 360 230" role="img" aria-label="Cinefilito caído bajo una sábana blanca">
                            <defs>
                                <filter id="sombraCaida" x="-20%" y="-20%" width="140%" height="140%">
                                    <feDropShadow dx="0" dy="6" stdDeviation="6" flood-color="#0f172a" flood-opacity="0.12"/>
                                </filter>
                            </defs>
                            <ellipse cx="180" cy="196" rx="126" ry="13" fill="#e2e8f0"/>
                            <path d="M62 154c0-19 15-32 34-32h168c19 0 34 13 34 32v30c0 7-6 12-13 12H75c-7 0-13-5-13-12z"
                                  fill="#ffffff" stroke="#cbd5e1" stroke-width="2.5" filter="url(#sombraCaida)"/>
                            <path d="M96 138c8 18 6 36 0 58 M146 134c6 20 4 40 0 62 M214 134c-6 20-4 40 0 62 M264 138c-8 18-6 36 0 58"
                                  fill="none" stroke="#e2e8f0" stroke-width="2.5" stroke-linecap="round"/>
                            <g transform="translate(150 120)">
                                <circle cx="30" cy="24" r="26" fill="#ffffff" stroke="#cbd5e1" stroke-width="2.5"/>
                                <g stroke="#0f172a" stroke-width="4" stroke-linecap="round">
                                    <path d="M17 17l12 12 M29 17l-12 12"/>
                                    <path d="M39 17l12 12 M51 17l-12 12"/>
                                </g>
                            </g>
                            <g transform="translate(252 30)">
                                <g class="fantasma-caida">
                                    <path d="M0 44a24 24 0 0 1 48 0v34c-4-4-8-4-12 0-4 4-8 4-12 0-4-4-8-4-12 0-4 4-8 4-12 0z"
                                          fill="#ffffff" stroke="#cbd5e1" stroke-width="2.5"/>
                                    <circle cx="17" cy="34" r="2.6" fill="#0f172a"/>
                                    <circle cx="31" cy="34" r="2.6" fill="#0f172a"/>
                                </g>
                            </g>
                        </svg>
                    </div>
                </div>
            </div>

            <h2 class="carga-titulo">Confirmando tu reserva...</h2>
            <p class="carga-sub">Esto toma solo unos segundos. No cierres la ventana.</p>
            <p class="carga-timer" id="carga-timer">Tiempo restante: <span id="tiempo-restante"><?= $tiempoInicial ?></span></p>
            <p class="carga-fallo-msg oculto" id="carga-fallo-msg">Regresando a reservar tus asientos<span class="puntos-suspensivos">...</span></p>

            <ol class="carga-pasos" id="carga-pasos">
                <li class="<?= $confirmacion !== null ? 'hecho' : '' ?>">Verificando tu pago</li>
                <li class="<?= $confirmacion !== null ? 'hecho' : '' ?>">Reservando tus butacas</li>
                <li class="<?= $confirmacion !== null ? 'hecho' : '' ?>">Generando tus entradas</li>
            </ol>
        </section>

        <?php if ($confirmacion !== null): ?>
        <!-- RESUMEN PLANO DE LA RESERVA -->
        <div class="zona-resumen listo" id="zona-resumen">

            <!-- Solo se ve al imprimir / guardar PDF -->
            <div class="solo-impresion encabezado-impresion">
                <img src="assets/img/cinefiloblack.png" alt="CINEFILO" class="logo-impresion">
                <span>Boleto de entrada · Reserva confirmada</span>
            </div>

            <!-- BOLETO HORIZONTAL -->
            <article class="ticket-plano-horizontal" aria-label="Boleto de entrada">

                <!-- COLUMNA IZQUIERDA -->
                <div class="ticket-izq">

                    <div class="ticket-superior-grid">
                        <div class="ticket-poster-recto">
                            <img src="<?= htmlspecialchars($imagenPoster) ?>" alt="Póster <?= htmlspecialchars($confirmacion['pelicula']) ?>" class="img-poster" onerror="this.src='assets/img/hungergame.jpg'">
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
                                    <span class="valor-dato"><?= htmlspecialchars($salaMostrada) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ASIENTOS RESERVADOS -->
                    <div class="bloque-asientos-plano">
                        <span class="label-dato">ASIENTOS RESERVADOS</span>
                        <ul class="lista-asientos-limpia" id="cf-lista-asientos">
                            <?php foreach ($confirmacion['asientos'] as $asiento): ?>
                            <li><?= htmlspecialchars($asiento) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- MENSAJE DE CONFIRMACIÓN -->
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
                        <a href="index.php" class="btn-accion-regresar">REGRESAR</a>
                        <button type="button" class="btn-accion-imprimir" id="btn-imprimir">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            IMPRIMIR BOLETO
                        </button>
                    </div>
                </div>
            </div>

        </div>
        <?php endif; ?>
    </main>

    <?php if ($confirmacion === null): ?>
    <!-- Datos de pago para js/confirmar.js (nunca se guardan en la sesión). -->
    <script type="application/json" id="datos-pago"><?= json_encode([
        'pago'         => $pagoPendiente,
        'exhibicion_id' => (int) ($orden['exhibicion_id'] ?? 0),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; ?>

    <script src="js/confirmar.js?v=<?= filemtime(__DIR__ . '/js/confirmar.js') ?>"></script>
    <?php require __DIR__ . '/php/enlaces.php'; ?>
</body>
</html>
