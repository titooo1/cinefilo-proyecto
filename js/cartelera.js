document.addEventListener('DOMContentLoaded', () => {

  // ==========================================
  // 1. MOTOR DEL CARRUSEL (ARRASTRE + AUTOPLAY INFINITO)
  // ==========================================
  const contenedor = document.getElementById('contenedor-carrusel');
  const pista = document.getElementById('pista-carrusel');
  const diapositivas = Array.from(document.querySelectorAll('.diapositiva'));
  const totalDiapositivas = diapositivas.length;

  if (contenedor && pista && totalDiapositivas > 0) {
    let indiceActual = 1; // La pista incluye un clon al inicio: la primera diapositiva real ocupa la posición 1
    let isDragging = false;
    let startPos = 0;
    let currentTranslate = 0;
    let prevTranslate = 0;
    let animationID;
    let autoPlayTimer;

    // Configuración
    const threshold = 100; // Píxeles necesarios para cambiar de diapositiva
    const slideInterval = 4000; // 4 segundos
    const duracionTransicion = 'transform 0.5s ease-in-out';

    // Clones de la última diapositiva (al inicio) y de la primera (al final)
    // permiten un bucle infinito sin efecto de rebase ni rebote.
    const clonInicio = diapositivas[totalDiapositivas - 1].cloneNode(true);
    const clonFinal = diapositivas[0].cloneNode(true);
    clonInicio.setAttribute('aria-hidden', 'true');
    clonFinal.setAttribute('aria-hidden', 'true');
    pista.insertBefore(clonInicio, pista.firstElementChild);
    pista.appendChild(clonFinal);

    // Mide el ancho visible del carrusel; sin parámetros; retorna píxeles.
    function obtenerAnchoContenedor() {
      return contenedor.getBoundingClientRect().width;
    }

    // Funciones de Posicionamiento
    // Aplica la traslación actual a la pista; sin parámetros; no retorna valor.
    function setSliderPosition() {
      pista.style.transform = `translateX(${currentTranslate}px)`;
    }

    // Posiciona la pista según el índice actual; sin parámetros; no retorna valor.
    function setPositionByIndex() {
      const ancho = obtenerAnchoContenedor();
      currentTranslate = indiceActual * -ancho;
      prevTranslate = currentTranslate;
      setSliderPosition();
    }

    // Al terminar la transición hacia un clon, se salta a la diapositiva
    // real equivalente sin animación, cerrando el ciclo de forma continua.
    // Salta de un clon a la diapositiva real equivalente; sin parámetros; no retorna valor.
    function normalizarPosicion() {
      let indiceReal = indiceActual;

      if (indiceActual === 0) {
        indiceReal = totalDiapositivas;
      } else if (indiceActual === totalDiapositivas + 1) {
        indiceReal = 1;
      }

      if (indiceReal !== indiceActual) {
        indiceActual = indiceReal;
        pista.style.transition = 'none';
        setPositionByIndex();
      }
    }

    pista.addEventListener('transitionend', normalizarPosicion);

    // Navegación
    // Navega a una diapositiva; recibe el índice; no retorna valor.
    function irA(indice) {
      indiceActual = indice;
      pista.style.transition = duracionTransicion;
      setPositionByIndex();
      reiniciarAutoPlay();
    }

    // Avanza una diapositiva; sin parámetros; no retorna valor.
    function avanzar() {
      irA(indiceActual + 1);
    }

    // AutoPlay
    // Inicia el avance automático; sin parámetros; no retorna valor.
    function iniciarAutoPlay() {
      autoPlayTimer = setInterval(avanzar, slideInterval);
    }

    // Reinicia el temporizador de autoPlay; sin parámetros; no retorna valor.
    function reiniciarAutoPlay() {
      clearInterval(autoPlayTimer);
      iniciarAutoPlay();
    }

    // Animación fluida durante el arrastre
    // Anima el arrastre mientras se mantiene presionado; sin parámetros; no retorna valor.
    function animation() {
      if (isDragging) {
        setSliderPosition();
        requestAnimationFrame(animation);
      }
    }

    // Manejo de Eventos Pointer (Mouse y Touch unificados)
    // Inicia el arrastre; recibe el evento pointer; no retorna valor.
    function touchStart(e) {
      isDragging = true;
      startPos = e.clientX;
      pista.style.transition = 'none';
      clearInterval(autoPlayTimer);
      animationID = requestAnimationFrame(animation);
      
      // Evita selección de texto o comportamientos extraños
      contenedor.setPointerCapture(e.pointerId);
    }

    // Actualiza la traslación durante el arrastre; recibe el evento pointer; no retorna valor.
    function touchMove(e) {
      if (isDragging) {
        const currentPosition = e.clientX;
        const movido = currentPosition - startPos;
        currentTranslate = prevTranslate + movido;
      }
    }

    // Decide la diapositiva destino al soltar; sin parámetros; no retorna valor.
    function touchEnd() {
      if (!isDragging) return;
      isDragging = false;
      cancelAnimationFrame(animationID);
      
      const movedBy = currentTranslate - prevTranslate;

      if (movedBy < -threshold) {
        irA(indiceActual + 1); // Deslizó hacia la izquierda (siguiente)
      } else if (movedBy > threshold) {
        irA(indiceActual - 1); // Deslizó hacia la derecha (anterior)
      } else {
        irA(indiceActual);     // No superó el umbral, regresa a la actual
      }
    }

    // Asignar listeners (pointer-events soportan touch y mouse nativamente)
    contenedor.addEventListener('pointerdown', touchStart);
    contenedor.addEventListener('pointermove', touchMove);
    contenedor.addEventListener('pointerup', touchEnd);
    contenedor.addEventListener('pointercancel', touchEnd);
    
    // Evitar menú contextual o arrastre por defecto de imágenes
    contenedor.addEventListener('contextmenu', e => e.preventDefault());
    contenedor.addEventListener('dragstart', e => e.preventDefault());

    // Reajustar en resize (normalizando si quedó sobre un clon)
    window.addEventListener('resize', () => {
      normalizarPosicion();
      pista.style.transition = 'none';
      setPositionByIndex();
    });

    // Inicializar (posición 1: primera diapositiva real, después del clon inicial)
    pista.style.transition = 'none';
    setPositionByIndex();
    iniciarAutoPlay();
  }

  // ==========================================
  // 2. LÓGICA DE LAS PESTAÑAS
  // ==========================================
  const botonesPestana = document.querySelectorAll('.boton-pestana');
  const tarjetasPelicula = document.querySelectorAll('.tarjeta-pelicula');

  botonesPestana.forEach(boton => {
    boton.addEventListener('click', () => {
      botonesPestana.forEach(b => b.classList.remove('activo'));
      boton.classList.add('activo');

      const categoriaSeleccionada = boton.getAttribute('data-pestana');

      tarjetasPelicula.forEach(tarjeta => {
        const categoriaPelicula = tarjeta.getAttribute('data-categoria');
        if (categoriaSeleccionada === categoriaPelicula) {
          tarjeta.classList.remove('oculto');
        } else {
          tarjeta.classList.add('oculto');
        }
      });
    });
  });

});
