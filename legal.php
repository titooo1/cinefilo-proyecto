<?php
/**
 * VISTA: Legal y corporativa (privacidad, terminos, politica y nosotros).
 * El contenido se selecciona con el parametro ?doc=.
 */
require_once __DIR__ . '/php/sesion.php';

$documento = $_GET['doc'] ?? 'nosotros';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINEFILO - Legal</title>
    <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
    <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
    <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body class="cuerpo-legal">

    <?php require __DIR__ . '/php/header.php'; ?>

    <main class="contenedor-legal">
        <?php if ($documento === 'privacidad'): ?>
        <h1 class="titulo-legal">Aviso de privacidad</h1>
        <section class="seccion-legal">
            <p>CINEFILO recopila los datos de nombre, correo y metodo de pago para gestionar la reserva de entradas, los CinePoints y la seguridad del boleto. La informacion se usa unicamente para operar el cine y no se comparte con terceros.</p>
        </section>
        <?php elseif ($documento === 'terminos'): ?>
        <h1 class="titulo-legal">Terminos y condiciones</h1>
        <section class="seccion-legal">
            <p>Las reservas de entradas se generan con un codigo de confirmacion. El pago no es reembolsable cuando el boleto fue emitido o el bloqueo fue liberado por expiracion.</p>
        </section>
        <?php elseif ($documento === 'politica'): ?>
        <h1 class="titulo-legal">Politica Cinefilo</h1>
        <section class="seccion-legal">
            <p>CINEFILO opera con peliculas de cartelera y preventa, salas con formatos 2D, 3D e IMAX, y puntos CinePoints canjeables por entradas.</p>
        </section>
        <?php else: ?>
        <h1 class="titulo-legal">Somos Cinefilo</h1>
        <section class="seccion-legal">
            <p>CINEFILO es un cine de barrio que proyecta estrenos, previas y funciones especiales con una experiencia de sala pensada para el publico panamabe.</p>
        </section>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/php/footer.php'; ?>
</body>
</html>
