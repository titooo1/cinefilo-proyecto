<?php
/**
 * VISTA: Perfil del usuario (CinePoints, premios, actividad, avatar).
 * Exige sesión iniciada. El markup es idéntico a perfil.html; los datos
 * dinámicos se pintan con js/perfil.js desde window.CINEFILO_PERFIL
 * y se refrescan con fetch() a /api/cinepoints.php.
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/consultas.php';
require_once __DIR__ . '/php/logica.php';

exigirSesionVista('perfil.php');

$usuario = usuarioSesion();
$cliente = obtenerCliente((int) $usuario['id']);
if ($cliente === null) {
    cerrarSesionUsuario();
    header('Location: registro.php?mode=login');
    exit;
}

$desde = date('M Y', strtotime($cliente['fecha_registro']));

$perfilDatos = [
    'nombre'    => $cliente['nombre'],
    'email'     => $cliente['correo'],
    'desde'     => $desde,
    'avatar'    => $cliente['avatar'],
    'puntos'    => (int) $cliente['puntos_saldo'],
    'historial' => historialDelCliente((int) $usuario['id']),
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINEFILO - Mi perfil</title>
    <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
    <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
    <link rel="stylesheet" href="css/perfil.css?v=<?= filemtime(__DIR__ . '/css/perfil.css') ?>">
    <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body class="body-perfil">

    <!-- HEADER DEL PROYECTO -->
    <header class="header-reserva">
        <div class="contenedor-nav-reserva">
            <a href="index.php" class="logo">CINE<span>FILO</span></a>
            <nav class="nav-perfil" aria-label="Navegación principal">
                <a href="index.php" class="paso-item">CARTELERA</a>
                <a href="perfil.php" class="paso-item activo" aria-current="page">MI PERFIL</a>
            </nav>
        </div>
    </header>

    <main class="contenedor-perfil">

        <!-- =================================================
             1. CABECERA DEL PERFIL
             ================================================= -->
        <section class="perfil-hero" aria-label="Datos de la cuenta">
            <div class="avatar-wrap">
                <div class="avatar-grande" id="avatar-grande"></div>
                <button type="button" class="btn-editar-avatar" id="btn-editar-avatar" aria-label="Cambiar foto de perfil" aria-haspopup="dialog">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                </button>
            </div>

            <div class="perfil-datos">
                <p class="perfil-saludo">Tu cuenta</p>
                <h1 id="perfil-nombre"><?= htmlspecialchars($cliente['nombre']) ?></h1>
                <p class="perfil-email" id="perfil-email"><?= htmlspecialchars($cliente['correo']) ?></p>
                <p class="perfil-meta">Miembro desde <strong id="perfil-desde"><?= htmlspecialchars($desde) ?></strong></p>
            </div>

            <!-- Botón de Cerrar Sesión (<button> evita que el navegador muestre la URL abajo a la izquierda) -->
            <button type="button" class="btn-subtle-outline link-salir" id="btn-cerrar-sesion" aria-label="Cerrar sesión" onclick="window.location.href='api/auth.php?action=logout'">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span>Cerrar sesión</span>
            </button>
        </section>

        <!-- =================================================
             2. MIS CINEPOINTS
             ================================================= -->
        <section class="seccion" aria-labelledby="titulo-puntos">
            <h2 class="titulo-seccion" id="titulo-puntos">MIS CINEPOINTS</h2>

            <div class="puntos-grid">
                <!-- Saldo y progreso -->
                <div class="puntos-saldo">
                    <div class="saldo-numero">
                        <span id="saldo-puntos"><?= (int) $cliente['puntos_saldo'] ?></span><span class="saldo-unidad">pts</span>
                    </div>
                    <p class="saldo-meta" id="saldo-meta"></p>

                    <div class="progreso" id="progreso" role="progressbar" aria-label="Progreso de CinePoints" aria-valuemin="0" aria-valuemax="900" aria-valuenow="<?= min((int) $cliente['puntos_saldo'], 900) ?>">
                        <div class="progreso-pista">
                            <div class="progreso-barra"><div class="progreso-relleno" id="progreso-relleno"></div></div>
                            <ol class="progreso-hitos" id="progreso-hitos"></ol>
                        </div>
                    </div>
                </div>

                <!-- Explicación y reglas -->
                <div class="puntos-info">
                    <h3>¿Qué son los CinePoints?</h3>
                    <p>Son tu recompensa por ir al cine. Cada boleto que compras suma puntos y, al llegar a ciertas metas, desbloqueas cupones de descuento, un 2x1 y hasta una entrada gratis.</p>

                    <ul class="ganar-lista">
                        <li>
                            <span class="ganar-valor">+15</span>
                            <span>por cada boleto pagando con <strong>tarjeta</strong></span>
                        </li>
                        <li>
                            <span class="ganar-valor ganar-yappy">+20</span>
                            <span>por cada boleto pagando con <strong>Yappy</strong></span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- =================================================
             3. PREMIOS
             ================================================= -->
        <section class="seccion" aria-labelledby="titulo-premios">
            <h2 class="titulo-seccion" id="titulo-premios">PREMIOS</h2>
            <ul class="premios-grid" id="premios-grid"></ul>
        </section>

        <!-- =================================================
             4. ACTIVIDAD RECIENTE
             ================================================= -->
        <section class="seccion" aria-labelledby="titulo-actividad">
            <h2 class="titulo-seccion" id="titulo-actividad">ACTIVIDAD RECIENTE</h2>
            <ul class="actividad-lista" id="lista-actividad"></ul>
            <p class="actividad-vacia" id="actividad-vacia" hidden>Aún no tienes compras. Tu primera suma 15 puntos por boleto con tarjeta o 20 con Yappy.</p>
        </section>
    </main>

    <!-- DIÁLOGO FLOTANTE (Elegir personaje) -->
    <dialog class="dialogo-avatar" id="dialogo-avatar" aria-labelledby="titulo-dialogo">
        <div class="dialogo-contenido">
            <div class="dialogo-cabecera">
                <h2 id="titulo-dialogo">Elige tu personaje</h2>
                <button type="button" class="dialogo-cerrar" id="cerrar-dialogo" aria-label="Cerrar">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <p class="dialogo-sub">Será tu foto de perfil en Cinefilo.</p>
            <div class="avatar-opciones" id="avatar-opciones"></div>
        </div>
    </dialog>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <div class="confeti-capa" id="confeti-capa" aria-hidden="true"></div>

    <script>window.CINEFILO_PERFIL = <?= json_encode($perfilDatos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="js/perfil.js?v=<?= filemtime(__DIR__ . '/js/perfil.js') ?>"></script>
    <?php require __DIR__ . '/php/enlaces.php'; ?>
<?php require __DIR__ . '/php/footer.php'; ?>
</body>
</html>
