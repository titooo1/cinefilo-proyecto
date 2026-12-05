<?php
/**
 * VISTA: Acceso y registro (login + creación de cuenta).
 * El envío lo gestiona js/registro.js con fetch() hacia /api/auth.php.
 */
require_once __DIR__ . '/php/sesion.php';
require_once __DIR__ . '/php/logica.php';

// Si ya hay sesión, no tiene sentido mostrar el formulario de acceso.
if (usuarioSesion() !== null) {
    header('Location: ' . destinoSeguro($_GET['redirigir'] ?? null, 'perfil.php'));
    exit;
}

$mostrarIconoUsuario = false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CINEFILO - Acceso y Registro</title>
  <link rel="icon" type="image/png" href="assets/img/cinefilologo.png?v=6">
  <!-- Hojas de estilo sincronizadas -->
  <link rel="stylesheet" href="css/main.css?v=<?= filemtime(__DIR__ . '/css/main.css') ?>">
  <link rel="stylesheet" href="css/formulario.css?v=<?= filemtime(__DIR__ . '/css/formulario.css') ?>">
  <link rel="stylesheet" href="css/global.css?v=<?= filemtime(__DIR__ . '/css/global.css') ?>">
</head>
<body class="cuerpo-auth">

  <!-- Solo el logo regresa a la cartelera; sin botones flotantes en el header -->
  <?php require __DIR__ . '/php/header.php'; ?>

  <main class="contenedor-autenticacion">

    <!-- Vista: Iniciar sesión -->
    <section id="vista-ingreso" class="vista-auth activo form-login">
      <h1 class="titulo-club"><img src="assets/img/cinefiloblack.png" alt="CLUB CINEFILO" class="logo-auth"></h1>
      <p class="subtitulo-auth">Inicia sesión o crea una cuenta</p>

      <!-- El envío se gestiona en Frontend desde js/registro.js -->
      <form id="formulario-ingreso" class="formulario-auth" method="POST" autocomplete="off">
        <div class="campo-con-icono">
          <span class="icono-campo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="2" y="4" width="20" height="16" rx="2"></rect>
              <path d="m22 7-10 6L2 7"></path>
            </svg>
          </span>
          <input type="email" id="correo-ingreso" name="correo" required class="campo-texto" placeholder="Correo electrónico" autocomplete="email">
        </div>

        <div class="campo-con-icono">
          <span class="icono-campo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="3" y="11" width="18" height="11" rx="2"></rect>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
          </span>
          <input type="password" id="clave-ingreso" name="clave" required class="campo-texto" placeholder="Contraseña" autocomplete="new-password">
        </div>

        <button type="submit" class="boton-auth primario">Iniciar sesión</button>

        <!-- Error de acceso dentro del formulario, justo bajo el botón (texto rojo, sin caja) -->
        <p class="error-formulario" id="error-ingreso" role="alert" aria-live="assertive"></p>
      </form>

      <!-- Acceso secundario dentro de la tarjeta -->
      <a href="index.php" class="boton-auth invitado">Continuar como invitado</a>

      <!-- Conmutación a la creación de cuenta mediante enlace estilizado al pie -->
      <button type="button" class="enlace-auth" id="btn-mostrar-registro">¿No tienes cuenta? Crear una cuenta</button>
    </section>

    <!-- Vista: Crear cuenta -->
    <section id="vista-registro" class="vista-auth oculto form-registro">
      <img src="assets/img/cinefiloblack.png" alt="CINEFILO" class="logo-auth">
      <h2 class="titulo-vista">Crear una cuenta</h2>

      <!-- El envío se gestiona en Frontend desde js/registro.js -->
      <form id="formulario-registro" class="formulario-auth" method="POST" autocomplete="off">
        <div class="grupo-campo">
          <label for="nombre-registro">Nombre completo <span class="asterisco">*</span></label>
          <input type="text" id="nombre-registro" name="nombre" required class="campo-texto" placeholder="Juan Pérez" autocomplete="name">
        </div>

        <div class="grupo-campo">
          <label for="correo-registro">Correo electrónico <span class="asterisco">*</span></label>
          <input type="email" id="correo-registro" name="correo" required class="campo-texto" placeholder="correo@ejemplo.com" autocomplete="email">
        </div>

        <div class="grupo-campo">
          <label for="clave-registro">Contraseña <span class="asterisco">*</span></label>
          <input type="password" id="clave-registro" name="clave" required minlength="8" class="campo-texto" placeholder="Mínimo 8 caracteres" autocomplete="new-password">
        </div>

        <div class="grupo-campo">
          <label for="confirmar-clave-registro">Confirmar contraseña <span class="asterisco">*</span></label>
          <input type="password" id="confirmar-clave-registro" name="confirmar_clave" required minlength="8" class="campo-texto" placeholder="Repite tu contraseña" autocomplete="new-password">
        </div>

        <div class="grupo-check">
          <input type="checkbox" id="acepta-terminos" name="acepta_terminos" required class="casilla-terminos">
          <label for="acepta-terminos">Acepto los <a class="texto-enlace" href="assets/docs/terminos-condiciones.pdf" target="_blank" rel="noopener noreferrer">Términos y Condiciones</a> <span class="asterisco">*</span></label>
        </div>

        <button type="submit" class="boton-auth primario">Crear cuenta</button>
        <p class="error-formulario" id="error-registro" role="alert"></p>
      </form>

      <!-- Conmutación al inicio de sesión mediante enlace estilizado al pie -->
      <button type="button" class="enlace-auth" id="btn-volver-ingreso">¿Ya tienes cuenta? Inicia sesión</button>
    </section>

  </main>

  <script src="js/registro.js?v=<?= filemtime(__DIR__ . '/js/registro.js') ?>"></script>
</body>
</html>
