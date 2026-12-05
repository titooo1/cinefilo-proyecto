<?php
/**
 * Barra de navegación principal (header del diseño).
 * Uso en la vista:  $mostrarIconoUsuario = true|false;  include 'php/header.php';
 * El icono cambia según la sesión: perfil si está autenticado, si no, acceso.
 */
require_once __DIR__ . '/sesion.php';

$mostrarIconoUsuario = $mostrarIconoUsuario ?? true;
$usuarioActual = usuarioSesion();
?>
<header class="barra-navegacion">
  <div class="contenedor-nav">
    <a href="index.php" class="logo"><img src="assets/img/cinefiloblanco.png" alt="CINEFILO" class="logo-header-img"></a>

    <?php if ($mostrarIconoUsuario): ?>
    <div class="acciones-usuario">
      <?php if ($usuarioActual !== null): ?>
      <a href="perfil.php" class="icono-usuario" title="Mi perfil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </a>
      <?php else: ?>
      <!-- Acceso desde el header: tras iniciar sesión se vuelve al perfil (data.redirigir). -->
      <a href="registro.php?mode=login&amp;redirigir=perfil.php" class="icono-usuario" title="Iniciar Sesión">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</header>

<?php require __DIR__ . '/enlaces.php'; ?>
