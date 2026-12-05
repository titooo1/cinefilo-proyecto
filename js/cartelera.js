document.addEventListener('DOMContentLoaded', () => {

  // ==========================================
  // 1. MOTOR DEL CARRUSEL (ARRASTRE + AUTOPLAY INFINITO)
  // ==========================================
  const contenedor = document.getElementById('contenedor-carrusel');
  const pista = document.getElementById('pista-carrusel');
  const slides = pista ? Array.from(pista.querySelectorAll('.carrusel-slide')) : [];
  const total = slides.length;

  if (contenedor && pista && total > 0) {
    let indice = 0;              // Índice real de la diapositiva visible (sin clones)
    let isDragging = false;
    let startPos = 0;
    let arrastrePx = 0;          // Desplazamiento en píxeles durante el arrastre
    let animationID;
    let autoPlayTimer = null;

    // Configuración
    const threshold = 100;       // Píxeles necesarios para cambiar de diapositiva
    const slideInterval = 5000;  // 5 segundos entre avances

    // Envuelve cualquier índice al rango válido [0, total); recibe el índice
    // solicitado y retorna el índice normalizado (funciona con negativos).
    function normalizarIndice(nuevo) {
      return ((nuevo % total) + total) % total;
    }

    // Coloca la pista en el porcentaje exacto del índice actual; sin parámetros.
    function aplicarPorcentaje() {
      pista.style.transition = 'transform 0.5s ease-in-out';
      pista.style.transform = 'translateX(-' + (indice * 100) + '%)';
    }

    // Arrastra la pista sumando píxeles al porcentaje base; recibe los píxeles.
    function aplicarArrastre(extraPx) {
      pista.style.transition = 'none';
      pista.style.transform = 'translateX(calc(-' + (indice * 100) + '% + ' + extraPx + 'px))';
    }

    // Navega a un índice normalizado; recibe el índice destino y no retorna valor.
    function moverA(nuevo) {
      indice = normalizarIndice(nuevo);
      aplicarPorcentaje();
      reiniciarAutoPlay();
    }

    // Detiene el avance automático; sin parámetros; no retorna valor.
    function detenerAutoPlay() {
      if (autoPlayTimer !== null) {
        clearInterval(autoPlayTimer);
        autoPlayTimer = null;
      }
    }

    // Inicia el avance automático solo si la pestaña está visible; sin parámetros.
    function iniciarAutoPlay() {
      detenerAutoPlay();
      if (document.hidden) return;
      autoPlayTimer = setInterval(() => moverA(indice + 1), slideInterval);
    }

    // Reinicia el temporizador de autoPlay limpiamente; sin parámetros; no retorna valor.
    function reiniciarAutoPlay() {
      detenerAutoPlay();
      iniciarAutoPlay();
    }

    // Pausa el carrusel con la pestaña oculta y lo relanza al volver a estar visible.
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        detenerAutoPlay();
      } else {
        iniciarAutoPlay();
      }
    });

    // Animación fluida durante el arrastre
    // Anima el arrastre mientras se mantiene presionado; sin parámetros; no retorna valor.
    function animation() {
      if (isDragging) {
        aplicarArrastre(arrastrePx);
        requestAnimationFrame(animation);
      }
    }

    // Manejo de Eventos Pointer (Mouse y Touch unificados)
    // Inicia el arrastre; recibe el evento pointer; no retorna valor.
    function touchStart(e) {
      isDragging = true;
      startPos = e.clientX;
      arrastrePx = 0;
      aplicarArrastre(0);
      detenerAutoPlay();
      animationID = requestAnimationFrame(animation);

      // Evita selección de texto o comportamientos extraños
      contenedor.setPointerCapture(e.pointerId);
    }

    // Actualiza la traslación durante el arrastre; recibe el evento pointer; no retorna valor.
    function touchMove(e) {
      if (!isDragging) return;
      arrastrePx = e.clientX - startPos;
    }

    // Decide la diapositiva destino al soltar; sin parámetros; no retorna valor.
    function touchEnd() {
      if (!isDragging) return;
      isDragging = false;
      cancelAnimationFrame(animationID);

      if (arrastrePx < -threshold) {
        moverA(indice + 1); // Deslizó hacia la izquierda (siguiente)
      } else if (arrastrePx > threshold) {
        moverA(indice - 1); // Deslizó hacia la derecha (anterior)
      } else {
        moverA(indice);     // No superó el umbral, regresa a la actual
      }
      arrastrePx = 0;
    }

    // Asignar listeners (pointer-events soportan touch y mouse nativamente)
    contenedor.addEventListener('pointerdown', touchStart);
    contenedor.addEventListener('pointermove', touchMove);
    contenedor.addEventListener('pointerup', touchEnd);
    contenedor.addEventListener('pointercancel', touchEnd);

    // Evitar menú contextual o arrastre por defecto de imágenes
    contenedor.addEventListener('contextmenu', e => e.preventDefault());
    contenedor.addEventListener('dragstart', e => e.preventDefault());

    // Reajustar en resize: el porcentaje se recalcula solo, no hay píxeles fijos.
    window.addEventListener('resize', () => aplicarPorcentaje());

    // Inicializar en la primera diapositiva y arrancar el autoplay
    aplicarPorcentaje();
    iniciarAutoPlay();
  }

  // ==========================================
  // 2. LÓGICA DE LAS PESTAÑAS
  // ==========================================
  const botonesPestana = document.querySelectorAll('.boton-pestana');
  const tarjetasPelicula = document.querySelectorAll('.tarjeta-pelicula');

  // Activa una pestaña y muestra solo sus tarjetas; recibe 'cartelera' o 'preventa'; no retorna valor.
  function activarPestana(categoria) {
    if (categoria !== 'cartelera' && categoria !== 'preventa') return;

    botonesPestana.forEach(boton => {
      boton.classList.toggle('activo', boton.getAttribute('data-pestana') === categoria);
    });

    tarjetasPelicula.forEach(tarjeta => {
      tarjeta.classList.toggle('oculto', tarjeta.getAttribute('data-categoria') !== categoria);
    });
  }

  botonesPestana.forEach(boton => {
    boton.addEventListener('click', () => {
      activarPestana(boton.getAttribute('data-pestana'));
    });
  });

  // ==========================================
  // 3. PESTAÑA INICIAL (?tab=) Y ENLACES DEL PIE
  // ==========================================
  // Lee la pestaña solicitada en la URL; sin parámetros; retorna 'cartelera', 'preventa' o null.
  function pestanaDesdeUrl() {
    const valor = new URLSearchParams(window.location.search).get('tab');
    return valor === 'preventa' ? 'preventa' : (valor === 'cartelera' ? 'cartelera' : null);
  }

  const pestanaUrl = pestanaDesdeUrl();
  if (pestanaUrl) {
    activarPestana(pestanaUrl);
  }

  // Los enlaces Estrenos/Preventas del pie cambian de pestaña en la misma página;
  // desde otras vistas navegan normalmente a index.php?tab=...#catalogo.
  document.querySelectorAll('[data-pestana-enlace]').forEach(enlace => {
    enlace.addEventListener('click', (evento) => {
      if (!document.getElementById('cuadricula-peliculas')) return;

      evento.preventDefault();
      activarPestana(enlace.getAttribute('data-pestana-enlace'));

      const catalogo = document.getElementById('catalogo');
      if (catalogo) {
        catalogo.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });

});
