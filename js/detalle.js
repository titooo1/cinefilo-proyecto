// Detalle de película: selección de cine, formato de proyección, audio e idioma y fecha.
// Los horarios se cargan en tiempo real desde /api/horarios.php con fetch()
// y cada botón de hora enlaza a la reserva con el id real de la exhibición.

document.addEventListener('DOMContentLoaded', () => {

  // Botón "IR A RESERVAR" -> Scroll suave
  const btnIrReservar = document.getElementById('btn-ir-reservar');
  const seccionFiltrosCine = document.getElementById('seccion-filtros-cine');

  if (btnIrReservar && seccionFiltrosCine) {
    btnIrReservar.addEventListener('click', () => {
      seccionFiltrosCine.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  // Lógica de desvelado de horarios al seleccionar cine, formato, audio y fecha
  const selectorCine = document.getElementById('selector-cine');
  const botonesFormato = document.querySelectorAll('#grupo-formato .btn-opcion');
  const botonesAudio = document.querySelectorAll('#grupo-audio .btn-opcion');
  const botonesFecha = document.querySelectorAll('#grupo-fecha .btn-fecha');
  const grupoFecha = document.getElementById('grupo-fecha');
  const seccionHorarios = document.getElementById('horarios-disponibles');

  const tituloCine = document.getElementById('nombre-cine-resultado');
  const direccionCine = document.getElementById('direccion-cine-resultado');
  const tituloFormato = document.getElementById('formato-resultado');
  const grupoHoras = document.getElementById('grupo-horas');
  const etiquetasCine = document.querySelectorAll('.etiquetas-formatos-cine .etiqueta-formato');

  const peliculaId = (window.CINEFILO_DETALLE && window.CINEFILO_DETALLE.peliculaId) || 0;

  // Etiquetas de audio/idioma (espejo de etiquetaAudio() en php/logica.php).
  const ETIQUETAS_AUDIO = {
    DOBLADA: 'Doblada',
    SUBTITULADA: 'Subtitulada',
    ORIGINAL: 'Idioma Original'
  };

  const seleccion = {
    cine: null,
    formato: null,
    audio: null,
    // La fecha inicial la fija el servidor: la primera fecha real de la película
    // (Dune: 17/12) para que los horarios aparezcan sin un clic extra.
    fecha: (grupoFecha && grupoFecha.getAttribute('data-fecha-inicial')) || null
  };

  // Resalta bajo el nombre del cine las etiquetas que coinciden con la proyección
  // y el audio elegidos; el resto queda en gris tenue (css/detalle.css).
  function pintarEtiquetasCine() {
    etiquetasCine.forEach((etiqueta) => {
      const valor = etiqueta.getAttribute('data-valor');
      etiqueta.classList.toggle('activa', valor === seleccion.formato || valor === seleccion.audio);
    });
  }

  // "15:50:00" -> "03:50 PM" (formato de los botones del diseño)
  function formatearHora12(horario) {
    const partes = String(horario).split(':');
    let hora = parseInt(partes[0], 10);
    const minuto = partes[1] || '00';
    const sufijo = hora >= 12 ? 'PM' : 'AM';
    hora = hora % 12;
    if (hora === 0) hora = 12;
    return String(hora).padStart(2, '0') + ':' + minuto + ' ' + sufijo;
  }

  // Pinta los botones de horario; recibe la lista de funciones; no retorna valor.
  function pintarHorarios(horarios) {
    grupoHoras.textContent = '';

    if (!horarios.length) {
      grupoHoras.textContent = 'No hay horarios disponibles para esta selección.';
      return;
    }

    horarios.forEach((horario) => {
      // <button> en lugar de <a>: el navegador no muestra la URL .php en la
      // esquina inferior izquierda al pasar el cursor.
      const boton = document.createElement('button');
      boton.type = 'button';
      boton.className = 'btn-hora';
      boton.textContent = formatearHora12(horario.horario);
      boton.setAttribute('onclick', "window.location.href='reserva.php?exhibicion_id=" + horario.id_exhibicion + "'");
      grupoHoras.appendChild(boton);
    });
  }

  // Pide los horarios a la API según la selección; sin parámetros; no retorna valor (async).
  async function cargarHorarios() {
    const parametros = new URLSearchParams({
      pelicula_id: String(peliculaId),
      sucursal_id: String(seleccion.cine),
      fecha: seleccion.fecha,
      formato: seleccion.formato,
      audio: seleccion.audio
    });

    grupoHoras.textContent = 'Cargando horarios...';

    try {
      const respuesta = await fetch('api/horarios.php?' + parametros.toString());
      const datos = await respuesta.json();

      if (datos.ok) {
        pintarHorarios(Array.isArray(datos.horarios) ? datos.horarios : []);
      } else {
        grupoHoras.textContent = datos.mensaje || 'No se pudieron cargar los horarios.';
      }
    } catch (error) {
      grupoHoras.textContent = 'No se pudo conectar en este momento. Inténtalo de nuevo.';
    }
  }

  // Muestra los horarios cuando cine, formato, audio y fecha están elegidos; sin parámetros; no retorna valor.
  function evaluarDespliegue() {
    if (seleccion.cine && seleccion.formato && seleccion.audio && seleccion.fecha) {
      const opcion = selectorCine.options[selectorCine.selectedIndex];
      tituloCine.textContent = opcion.text;
      direccionCine.textContent = opcion.getAttribute('data-direccion') || '';
      tituloFormato.textContent = `${seleccion.formato} · ${ETIQUETAS_AUDIO[seleccion.audio] || seleccion.audio}`;

      seccionHorarios.classList.remove('oculto');
      seccionHorarios.scrollIntoView({ behavior: 'smooth', block: 'start' });

      cargarHorarios();
    }
  }

  selectorCine.addEventListener('change', (e) => {
    seleccion.cine = e.target.value;
    evaluarDespliegue();
  });

  botonesFormato.forEach(btn => {
    btn.addEventListener('click', () => {
      botonesFormato.forEach(b => b.classList.remove('seleccionado'));
      btn.classList.add('seleccionado');
      seleccion.formato = btn.getAttribute('data-valor');
      pintarEtiquetasCine();
      evaluarDespliegue();
    });
  });

  botonesAudio.forEach(btn => {
    btn.addEventListener('click', () => {
      botonesAudio.forEach(b => b.classList.remove('seleccionado'));
      btn.classList.add('seleccionado');
      seleccion.audio = btn.getAttribute('data-valor');
      pintarEtiquetasCine();
      evaluarDespliegue();
    });
  });

  botonesFecha.forEach(btn => {
    btn.addEventListener('click', () => {
      botonesFecha.forEach(b => b.classList.remove('seleccionado'));
      btn.classList.add('seleccionado');
      seleccion.fecha = btn.getAttribute('data-valor');
      evaluarDespliegue();
    });
  });

  // Estado inicial: hasta que el usuario elija proyección/audio nada se resalta.
  pintarEtiquetasCine();

});
