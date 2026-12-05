<?php
/**
 * CINEFILO - Pasarela de Pago
 * Vista principal acoplada a la arquitectura PHP y la BD.
 * La orden vive en $_SESSION (la crea api/orden.php); los montos se
 * calculan SOLO en el servidor con calcularTotales().
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/logica.php';
require_once __DIR__ . '/php/consultas.php';
require_once __DIR__ . '/php/bloqueos.php';

// Sin orden en la sesión no hay pasarela: se vuelve a la selección.
$orden = $_SESSION['orden'] ?? null;
if ($orden === null) {
    header('Location: reserva.php');
    exit;
}

// Segundos exactos que quedan del bloqueo global de 7 minutos (origen: api/orden.php).
$segundosRestantes = segundosRestantesOrden($orden);

// Exhibición de la orden en curso (respaldo: la destacada por defecto).
$idExhibicion = (int) ($orden['exhibicion_id'] ?? 0);
$exhibicion = $idExhibicion > 0 ? obtenerExhibicion($idExhibicion) : obtenerExhibicionDestacada();

// Respaldo de seguridad si la BD no retorna registros
if (!$exhibicion) {
    $exhibicion = [
        'nombre_pelicula'  => 'Avengers: Doomsday',
        'nombre_sucursal'  => 'CINEFILO DON BOSCO',
        'nombre_sala'      => 'Sala 1',
        'fecha'            => '2026-10-10',
        'horario'          => '15:50:00',
        'formato'          => '2D',
        'audio'            => 'DOBLADA',
        'tipo_sala'        => 'Estandar',
        'clasificacion'    => 'B15',
        'poster'           => 'assets/img/bannerdoomsday.jpg',
        'importe_adultos'  => 4.00
    ];
}

$usuarioActual = usuarioSesion();

// Nombre y apellido por separado: el registro guarda el nombre completo en un
// solo campo, aquí se parte para rellenar #nombre (solo el primer nombre) y
// #apellido (el resto), tal como exige el diseño.
$nombreCompleto = is_array($usuarioActual) ? trim((string) ($usuarioActual['nombre'] ?? '')) : '';
$partesNombre   = $nombreCompleto !== '' ? explode(' ', $nombreCompleto, 2) : [];
$nombreForm     = $partesNombre[0] ?? '';
$apellidoForm   = $partesNombre[1] ?? '';

// Imagen del banner: usa el banner de la pelicula de la exhibicion o el poster de respaldo.
$imagenBanner = $exhibicion['banner']
    ?? $exhibicion['poster']
    ?? 'assets/img/bannerdoomsday.jpg';

// Montos de la orden: recalculados en el servidor (nunca desde el cliente).
$totales     = $orden['totales'] ?? null;
$totalesBase = calcularTotales($orden['cantidades'] ?? [], $orden['precios'] ?? [], CINEFILO_CARGO_SERVICIO, 0.0);
if (!is_array($totales)) {
    $totales = $totalesBase;
}

// Líneas de boletos: x1 Boleto General Adulto, etc. (etiquetas del diseño).
$etiquetas    = etiquetasBoletos();
$lineasBoletos = [];
foreach (($orden['cantidades'] ?? []) as $tipo => $cantidad) {
    $cantidad = (int) $cantidad;
    if ($cantidad <= 0) {
        continue;
    }
    $precio = (float) ($orden['precios'][$tipo] ?? 0);
    $lineasBoletos[] = [
        'etiqueta' => 'x' . $cantidad . ' Boleto ' . ($etiquetas[$tipo] ?? $tipo),
        'monto'    => $cantidad * $precio,
    ];
}

$numeroAsientos = count($orden['asientos'] ?? []);
$datosOrden = [
    'exhibicion_id'     => $idExhibicion,
    'totales'           => $totales,
    'totalesBase'       => $totalesBase,
    'cupon'             => $orden['cupon']['codigo'] ?? null,
    'segundos_restantes' => $segundosRestantes,
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINEFILO - Pasarela de Pago</title>
    <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
    <!-- Hojas de estilo fundamentales -->
    <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
    <link rel="stylesheet" href="css/pago.css?v=<?= filemtime(__DIR__ . '/css/pago.css') ?>">
    <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body class="body-pago">

    <?php
    // Header de pasos con la franja panorámica de la película de la orden.
    $pasoActual = 3;
    $pelicula = [
        'poster' => $exhibicion['poster'] ?? $imagenBanner,
        'banner' => $imagenBanner,
        'titulo' => $exhibicion['nombre_pelicula'],
        'meta'   => $exhibicion['nombre_sucursal'] . ', '
                    . etiquetaSala($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')
                    . ' · ' . fechaEtiquetaBanner($exhibicion['fecha'], $exhibicion['horario'])
                    . ' · ' . etiquetaFuncion($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')
                    . ' · Clasificación: ' . $exhibicion['clasificacion'],
    ];
    require __DIR__ . '/php/header-pasos.php';
    ?>

    <!-- CUERPO PRINCIPAL -->
    <main class="contenedor-pago-principal">
        
        <!-- Banner Temporizador -->
        <div class="banner-timer-azul" id="banner-timer">
            <p id="timer-mensaje">El/los asiento/s que ha seleccionado se reservarán sólo durante 7 minutos. 
               <strong>Tiempo restante: <span id="timer"><?= sprintf('%02d:%02d', intdiv($segundosRestantes, 60), $segundosRestantes % 60) ?></span></strong>
            </p>
        </div>

        <form id="form-pago" class="grid-pago-proporcional" action="confirmar.php" method="POST" novalidate>
            <!-- Segundos heredados del bloqueo global; el servidor los recalcula igualmente. -->
            <input type="hidden" name="segundos_restantes" value="<?= (int) $segundosRestantes ?>">
            
            <!-- ============ COLUMNA IZQUIERDA: FORMULARIO ============ -->
            <div class="columna-formulario">
                
                <div class="contenedor-ancho-estricto">
                    
                    <!-- Sección 1: Datos Personales -->
                    <section class="bloque-pago">
                        <h2 class="titulo-seccion">Datos personales</h2>
                        
                        <div class="fila-doble-inputs">
                            <div class="grupo-campo">
                                <label for="nombre">Nombre</label>
                                <input type="text" id="nombre" name="nombre" placeholder="ej. Juan" value="<?= htmlspecialchars($nombreForm) ?>" required>
                            </div>
                            <div class="grupo-campo">
                                <label for="apellido">Apellido</label>
                                <input type="text" id="apellido" name="apellido" placeholder="ej. Pérez" value="<?= htmlspecialchars($apellidoForm) ?>" required>
                            </div>
                        </div>

                        <div class="grupo-campo">
                            <label for="email">Correo electrónico</label>
                            <div class="input-con-icono">
                                <input type="email" id="email" name="email" placeholder="ej. correo@ejemplo.com" value="<?= htmlspecialchars($usuarioActual['correo'] ?? '') ?>" required>
                                <span class="icono-svg">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Sección 2: Forma de Pago -->
                    <section class="bloque-pago">
                        <h2 class="titulo-seccion" style="margin-bottom: 0.8rem;">Forma de pago</h2>
                        
                        <div class="fila-acciones-rapidas">
                            <button type="button" class="btn-subtle-outline" id="btn-cupon">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                                Aplicar cupón
                            </button>
                            <button type="button" class="btn-subtle-outline" id="btn-facturacion">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                Datos de facturación
                            </button>
                        </div>

                        <div id="contenedor-paneles-extra">
                            <div id="panel-cupon" class="caja-desplegable-pago pos-extra flecha-cupon oculto">
                                <div class="grupo-campo">
                                    <label for="codigo-cupon">Ingrese el código de su cupón o promoción de Cinefilo</label>
                                    <div class="input-con-boton">
                                        <div class="input-con-icono contenedor-cupon-flex">
                                            <input type="text" id="codigo-cupon" placeholder="Ej. CINE2026">
                                        </div>
                                        <button type="button" id="btn-aplicar-cupon" class="btn-aplicar-interno">Aplicar</button>
                                    </div>
                                    <p id="msg-feedback-cupon" class="msg-feedback oculto"></p>
                                </div>
                            </div>

                            <div id="panel-facturacion" class="caja-desplegable-pago pos-extra flecha-facturacion oculto">
                                <div class="grupo-campo">
                                    <label for="razon-social">Razón Social o Nombre Completo</label>
                                    <input type="text" id="razon-social" name="razon_social" placeholder="Nombre para la factura">
                                </div>
                                <div class="fila-doble-inputs">
                                    <div class="grupo-campo">
                                        <label for="ruc">RUC / Cédula</label>
                                        <input type="text" id="ruc" name="ruc" placeholder="Ej. 8-000-000">
                                    </div>
                                    <div class="grupo-campo">
                                        <label for="dv">DV (Dígito Verificador)</label>
                                        <input type="text" id="dv" name="dv" placeholder="Ej. 12" maxlength="2">
                                    </div>
                                </div>
                                <div class="grupo-campo">
                                    <label for="direccion-fact">Dirección</label>
                                    <input type="text" id="direccion-fact" name="direccion_fact" placeholder="Dirección física">
                                </div>
                            </div>
                        </div>

                        <!-- Selector de Métodos de Pago -->
                        <div class="metodos-pago-grid">
                            <label class="opcion-pago-card activa" id="opcion-tarjeta">
                                <input type="radio" name="metodo_pago" id="radio-tarjeta" value="tarjeta" checked class="radio-oculto">
                                <img src="assets/img/spreedly.png" alt="Spreedly / Tarjeta de Crédito" class="img-metodo-pago">
                            </label>
                            <label class="opcion-pago-card" id="opcion-yappy">
                                <input type="radio" name="metodo_pago" id="radio-yappy" value="yappy" class="radio-oculto">
                                <img src="assets/img/yappy.png" alt="Yappy Panamá" class="img-metodo-pago">
                            </label>
                        </div>

                        <!-- Paneles de Tarjeta / Yappy -->
                        <div class="contenedor-superpuesto-pago">
                            <div id="panel-tarjeta" class="caja-desplegable-pago pos-tarjeta">
                                <div class="grupo-campo">
                                    <label for="numero-tarjeta">Número de tarjeta</label>
                                    <div class="input-con-icono">
                                        <input type="text" id="numero-tarjeta" name="numero_tarjeta" maxlength="19" placeholder="XXXX XXXX XXXX XXXX">
                                        <span class="icono-svg">
                                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                        </span>
                                    </div>
                                </div>

                                <div class="fila-doble-inputs">
                                    <div class="grupo-campo">
                                        <label for="vencimiento">Vencimiento (MM/YY)</label>
                                        <input type="text" id="vencimiento" name="vencimiento" maxlength="5" placeholder="MM/YY">
                                    </div>
                                    <div class="grupo-campo">
                                        <label for="cvv">CVV</label>
                                        <div class="input-con-icono">
                                            <input type="password" id="cvv" name="cvv" maxlength="4" placeholder="CVV">
                                            <span class="icono-svg helper">
                                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="panel-yappy" class="caja-desplegable-pago pos-yappy oculto">
                                <div class="grupo-campo">
                                    <label for="numero-yappy">Número de celular Yappy</label>
                                    <div class="input-con-icono">
                                        <input type="text" id="numero-yappy" name="numero_yappy" maxlength="8" placeholder="Ej. 60000000">
                                        <span class="icono-svg">
                                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                                        </span>
                                    </div>
                                </div>
                                <p class="instruccion-yappy">Recibirás una notificación instantánea en tu aplicación Yappy para confirmar el pago.</p>
                            </div>
                        </div>

                        <!-- Validación estricta de tarjeta/Yappy (Algoritmo de Luhn): aviso en línea -->
                        <p class="msg-feedback error oculto" id="error-pago" role="alert"></p>

                        <label class="checkbox-legal-fuera">
                            <input type="checkbox" id="acepta-terminos-pago" required>
                            <span>He leído y acepto los <a href="assets/docs/terminos-condiciones.pdf" target="_blank" rel="noopener noreferrer">Términos y Condiciones</a> y el <a href="assets/docs/aviso-privacidad.pdf" target="_blank" rel="noopener noreferrer">Aviso de Privacidad</a></span>
                        </label>
                    </section>
                </div>
            </div>

            <!-- ============ COLUMNA DERECHA: TICKET DE RESUMEN ============ -->
            <aside class="columna-resumen">
                <div class="card-ticket-negro">
                    
                    <div class="ticket-seccion-peli">
                        <h3 class="peli-titulo-ticket"><?= htmlspecialchars($exhibicion['nombre_pelicula']) ?></h3>
                        <p class="ubicacion-ticket"><?= htmlspecialchars($exhibicion['nombre_sucursal']) ?> · <?= htmlspecialchars(etiquetaSala($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')) ?></p>
                    </div>

                    <dl class="ticket-meta">
                        <div><dt>Fecha</dt><dd><?= htmlspecialchars(fechaCortaEspanol($exhibicion['fecha'])) ?></dd></div>
                        <div><dt>Hora</dt><dd><?= htmlspecialchars(horaEn12Horas($exhibicion['horario'], false)) ?></dd></div>
                        <div><dt>Sala</dt><dd><?= htmlspecialchars(etiquetaSala($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')) ?></dd></div>
                        <div><dt>Función</dt><dd><?= htmlspecialchars(etiquetaFuncion($exhibicion['formato'] ?? '2D', $exhibicion['audio'] ?? 'SUBTITULADA')) ?></dd></div>
                        <div><dt>Clasificación</dt><dd><?= htmlspecialchars($exhibicion['clasificacion']) ?></dd></div>
                    </dl>

                    <div class="resumen-asientos-header">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M4 18v3h3v-3h10v3h3v-6H4v3zm15-8h-3V6a2 2 0 0 1-2-2H10a2 2 0 0 1-2 2v4H5a2 2 0 0 1-2 2v4h18v-4a2 2 0 0 1-2-2zM10 6h4v4h-4V6z"/></svg>
                        <span id="cantidad-asientos-txt">x<?= $numeroAsientos ?> <?= $numeroAsientos === 1 ? 'ASIENTO RESERVADO' : 'ASIENTOS RESERVADOS' ?></span>
                    </div>

                    <div class="linea-corte-simple"></div>

                    <!-- Contenedor dinámico: montos calculados por el servidor -->
                    <div class="desglose-ticket" id="desglose-boletos-contenedor">
                        <?php foreach ($lineasBoletos as $indice => $linea): ?>
                        <div class="linea-desglose">
                            <span<?= $indice === 0 ? ' id="label-boletos"' : '' ?>><?= htmlspecialchars($linea['etiqueta']) ?></span>
                            <span<?= $indice === 0 ? ' id="tk-boleto"' : '' ?>>$<?= number_format($linea['monto'], 2) ?></span>
                        </div>
                        <?php endforeach; ?>
                        <div class="linea-desglose">
                            <span>Cargo por servicio online</span>
                            <span id="tk-cargo">$<?= number_format((float) $totales['cargo'], 2) ?></span>
                        </div>
                        <div class="linea-desglose<?= ((float) ($totales['descuento'] ?? 0) > 0) ? '' : ' fila-cupon-oculta' ?>" id="tr-cupon">
                            <span id="tk-descuento-label">Descuento aplicado</span>
                            <span id="tk-descuento" class="text-verde">-$<?= number_format((float) ($totales['descuento'] ?? 0), 2) ?></span>
                        </div>
                        <div class="linea-desglose">
                            <span>Subtotal</span>
                            <span id="tk-subtotal">$<?= number_format((float) $totales['subtotal'], 2) ?></span>
                        </div>
                        <div class="linea-desglose">
                            <span>ITBMS 7%</span>
                            <span id="tk-itbms">$<?= number_format((float) $totales['itbms'], 2) ?></span>
                        </div>
                    </div>

                    <div class="linea-corte-simple"></div>

                    <div class="footer-ticket-total">
                        <div class="etiqueta-total-grupo">
                            <span class="label-total">Monto total</span>
                            <span class="subtext-impuestos">ITBMS incluido</span>
                        </div>
                        <span class="monto-total-grande" id="tk-total">$<?= number_format((float) $totales['total'], 2) ?></span>
                    </div>
                </div>
            </aside>
        </form>
    </main>

    <!-- BARRA STICKY INFERIOR -->
    <div class="barra-sticky-resumen">
        <div class="contenedor-sticky-interior">
            <div class="fila-info-resumen">
                <span class="resumen-tickets-info">TOTAL A PAGAR</span>
                <span class="monto-total-resumen" id="total-sticky">$<?= number_format((float) $totales['total'], 2) ?></span>
            </div>
            <div class="fila-botones-resumen">
                <button type="button" class="btn-accion-regresar" onclick="window.location.href='reserva.php'">
                    REGRESAR
                </button>
                <button type="submit" form="form-pago" class="btn-accion-continuar" id="btn-continuar-pago">
                    CONTINUAR
                </button>
            </div>
        </div>
    </div>

    <!-- Datos de la orden para js/pago.js (totales del servidor) -->
    <script type="application/json" id="datos-orden"><?= json_encode($datosOrden, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script src="js/pago.js?v=<?= filemtime(__DIR__ . '/js/pago.js') ?>"></script>
    <?php require __DIR__ . '/php/enlaces.php'; ?>
</body>
</html>