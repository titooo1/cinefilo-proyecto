<?php
/**
 * Header del flujo de compra con los pasos (ENTRADAS > ASIENTOS > PAGO > CONFIRMACIÓN)
 * y franja panorámica opcional con el póster vertical y el banner de la película.
 * Uso en la vista:
 *   $pasoActual = 3;
 *   $pelicula = ['poster' => ..., 'banner' => ..., 'titulo' => ..., 'meta' => ...];
 *   include 'php/header-pasos.php';
 * Los pasos previos son enlaces; el actual resalta con la clase "activo".
 * En confirmar.php se define $mostrarFranja = false para dejar solo la barra limpia.
 */
$pasoActual = $pasoActual ?? 1;
$pelicula   = is_array($pelicula ?? null) ? $pelicula : [];
$mostrarFranja = $mostrarFranja ?? true;

$pasos = [
    ['etiqueta' => 'ENTRADAS',     'href' => 'index.php'],
    ['etiqueta' => 'ASIENTOS',     'href' => 'reserva.php'],
    ['etiqueta' => 'PAGO',         'href' => 'pago.php'],
    ['etiqueta' => 'CONFIRMACIÓN', 'href' => 'confirmar.php'],
];

// Datos de la franja: póster vertical, banner panorámico, título y metadatos.
$posterFranja = (string) ($pelicula['poster'] ?? 'assets/img/bannerdoomsday.jpg');
$bannerFranja = (string) ($pelicula['banner'] ?? $posterFranja);
$tituloFranja = trim((string) ($pelicula['titulo'] ?? ''));
$metaFranja   = trim((string) ($pelicula['meta'] ?? ''));

// Degradado oficial sobre el banner para garantir el contraste del texto blanco.
$degradadoFranja = 'linear-gradient(90deg, rgba(11,13,18,0.92) 0%, rgba(11,13,18,0.72) 60%, rgba(11,13,18,0.88) 100%)';
?>
<header class="header-reserva">
    <div class="contenedor-nav-reserva">
        <a href="index.php" class="logo"><img src="assets/img/cinefiloblanco.png" alt="CINEFILO" class="logo-header-img"></a>
        <div class="pasos-compra-header">
            <?php foreach ($pasos as $indice => $paso): ?>
                <?php if ($indice > 0): ?>
                <span class="flecha">&gt;</span>
                <?php endif; ?>
                <?php if ($indice + 1 < $pasoActual): ?>
                <a href="<?= $paso['href'] ?>" class="paso-item" id="paso-hdr-<?= $indice + 1 ?>"><?= $paso['etiqueta'] ?></a>
                <?php elseif ($indice + 1 === $pasoActual): ?>
                <span class="paso-item activo" id="paso-hdr-<?= $indice + 1 ?>"><?= $paso['etiqueta'] ?></span>
                <?php else: ?>
                <span class="paso-item" id="paso-hdr-<?= $indice + 1 ?>"><?= $paso['etiqueta'] ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</header>

<?php if ($mostrarFranja && $tituloFranja !== ''): ?>
<section class="franja-pelicula-pasos" style="background-image: <?= htmlspecialchars($degradadoFranja, ENT_QUOTES) ?>, url('<?= htmlspecialchars($bannerFranja, ENT_QUOTES) ?>');">
    <div class="contenedor-franja-pasos">
        <div class="poster-franja-pasos">
            <img src="<?= htmlspecialchars($posterFranja, ENT_QUOTES) ?>"
                 alt="Póster <?= htmlspecialchars($tituloFranja, ENT_QUOTES) ?>"
                 onerror="this.src='assets/img/bannerdoomsday.jpg'">
        </div>
        <div class="detalles-franja-pasos">
            <h1><?= htmlspecialchars($tituloFranja) ?></h1>
            <?php if ($metaFranja !== ''): ?>
            <p><?= htmlspecialchars($metaFranja) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
