<?php
/**
 * Pie de página del proyecto (CINEFILO).
 * Cuatro columnas: CARTELERA, LEGALES, POLÍTICAS y ¿QUIÉNES SOMOS?
 * Los enlaces de CARTELERA cambian de pestaña sin recargar cuando ya estamos
 * en index.php (js/cartelera.js) y navegan con ?tab= desde cualquier otra vista.
 * Los documentos legales y corporativos abren su PDF en una pestaña nueva.
 */
?>
<footer class="barra-pie">
  <div class="contenedor-pie">
    <div class="pie-columnas">
      <div class="pie-columna">
        <h4>CARTELERA</h4>
        <ul>
          <li><a href="index.php?tab=cartelera#catalogo" data-pestana-enlace="cartelera">Estrenos</a></li>
          <li><a href="index.php?tab=preventa#catalogo" data-pestana-enlace="preventa">Preventas</a></li>
        </ul>
      </div>
      <div class="pie-columna">
        <h4>LEGALES</h4>
        <ul>
          <li><a href="assets/docs/aviso-privacidad.pdf" target="_blank" rel="noopener noreferrer">Aviso de privacidad</a></li>
          <li><a href="assets/docs/terminos-condiciones.pdf" target="_blank" rel="noopener noreferrer">Términos y condiciones</a></li>
        </ul>
      </div>
      <div class="pie-columna">
        <h4>POLÍTICAS</h4>
        <ul>
          <li><a href="assets/docs/politica-devoluciones.pdf" target="_blank" rel="noopener noreferrer">Política de Devoluciones / Cancelaciones</a></li>
        </ul>
      </div>
      <div class="pie-columna">
        <h4>¿QUIÉNES SOMOS?</h4>
        <ul>
          <li><a href="assets/docs/quienes-somos.pdf" target="_blank" rel="noopener noreferrer">¿Quiénes somos?</a></li>
        </ul>
        <div class="pie-redes">
          <a href="#" aria-label="Facebook">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.99 3.66 9.13 8.44 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.23.2 2.23.2v2.45h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99C18.34 21.13 22 16.99 22 12z"/>
            </svg>
          </a>
          <a href="#" aria-label="X (Twitter)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
            </svg>
          </a>
          <a href="#" aria-label="Instagram">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41-.56-.22-.96-.48-1.38-.9-.42-.42-.68-.82-.9-1.38-.16-.42-.36-1.06-.41-2.23-.06-1.27-.07-1.65-.07-4.85s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41 1.27-.06 1.65-.07 4.85-.07zM12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63c-.79.3-1.46.72-2.13 1.38C1.35 2.68.93 3.35.63 4.14.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.3.79.72 1.46 1.38 2.13.67.66 1.34 1.08 2.13 1.38.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56.79-.3 1.46-.72 2.13-1.38.66-.67 1.08-1.34 1.38-2.13.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91-.3-.79-.72-1.46-1.38-2.13C21.32 1.35 20.65.93 19.86.63 19.1.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0zm0 5.84A6.16 6.16 0 1 0 12 18.16 6.16 6.16 0 0 0 12 5.84zm0 10.16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm7.85-10.4a1.44 1.44 0 1 1-2.88 0 1.44 1.44 0 0 1 2.88 0z"/>
            </svg>
          </a>
        </div>
      </div>
    </div>
  </div>
</footer>
