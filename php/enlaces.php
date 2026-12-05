<?php
/**
 * Script global ligero: elimina la previsualización de URLs (.php) que el
 * navegador dibuja en la esquina inferior izquierda al pasar el cursor.
 *
 * Se incluye desde php/header.php (index, detalle y registro) y al final de
 * las vistas que no usan ese partial (reserva, pago, confirmar y perfil).
 *
 * Cómo funciona: al terminar de cargar el DOM, cada <a> interno guarda su
 * destino en data-href, se le quita el atributo href (por eso el navegador ya
 * no muestra nada) y la navegación se hace con window.location.href. Se
 * conservan el cursor de enlace, el foco de teclado y la navegación con
 * Ctrl/Cmd + clic. La ejecución es idempotente: el guardas `window.__CINEFILO_SIN_URL`
 * evita registrar dos veces el mismo manejador.
 */
?>
<script>
// Módulo autoejecutable que oculta la URL de los enlaces internos; no recibe
// parámetros ni devuelve valor.
(function () {
  'use strict';

  if (window.__CINEFILO_SIN_URL) return;
  window.__CINEFILO_SIN_URL = true;

  // Externos (http:, https:, mailto:, tel:, javascript:, data:, //host): se
  // quedan con su href tal cual. Todo lo demás es interno y se convierte.
  var EXTERNO = /^(?:[a-z][a-z0-9+.\-]*:|\/\/)/i;

  // Navega a un destino interno: recibe la URL y si debe abrirse en otra
  // pestaña; no devuelve valor.
  function abrir(destino, nuevaVentana) {
    if (!destino) return;
    if (nuevaVentana) window.open(destino, '_blank', 'noopener');
    else window.location.href = destino;
  }

  // Convierte un <a> interno en un enlace sin href visible: recibe el elemento
  // y no devuelve valor. Los enlaces con target (PDFs legales) conservan su
  // href real para que abran correctamente en una pestaña nueva.
  function prepararEnlace(enlace) {
    var destino = enlace.getAttribute('href');
    if (destino === null || EXTERNO.test(destino)) return;
    if (enlace.hasAttribute('target')) return;

    enlace.setAttribute('data-href', destino);
    enlace.removeAttribute('href');
    // Sin href el navegador deja de pintar el cursor de enlace.
    enlace.style.cursor = 'pointer';
    // Accesibilidad: sigue siendo enfocable y anuncia que es un enlace.
    if (!enlace.hasAttribute('tabindex')) enlace.setAttribute('tabindex', '0');
    if (!enlace.hasAttribute('role')) enlace.setAttribute('role', 'link');

    // Maneja el clic en un enlace interno; recibe el evento y no devuelve valor.
    enlace.addEventListener('click', function (evento) {
      if (evento.defaultPrevented || evento.button !== 0) return;
      var nuevaVentana = evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey;
      evento.preventDefault();
      abrir(enlace.getAttribute('data-href'), nuevaVentana);
    });

    // Permite activar el enlace con Enter; recibe el evento y no devuelve valor.
    enlace.addEventListener('keydown', function (evento) {
      if (evento.key !== 'Enter' || evento.defaultPrevented) return;
      evento.preventDefault();
      abrir(enlace.getAttribute('data-href'), evento.ctrlKey || evento.metaKey);
    });
  }

  // Aplica prepararEnlace a todos los enlaces del documento; sin parámetros
  // ni valor de retorno.
  function ocultarUrlDeEnlaces() {
    document.querySelectorAll('a[href]').forEach(prepararEnlace);
  }

  // Expuesto por si alguna vista vuelve a insertar enlaces después del load.
  window.cinefiloOcultarUrlDeEnlaces = ocultarUrlDeEnlaces;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ocultarUrlDeEnlaces);
  } else {
    ocultarUrlDeEnlaces();
  }
})();
</script>
