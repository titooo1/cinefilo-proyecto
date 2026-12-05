// Selección de entradas y asientos. Precios, sala y asientos reales llegan
// embebidos en #datos-reserva (los genera reserva.php desde MySQL); la orden
// se valida y guarda en el servidor con fetch() a /api/orden.php.

let DATOS = {
  exhibicion: { id: 0, pelicula_id: 0, sala: '' },
  autenticado: false,
  precios: { adulto: 0, nino: 0, tercera: 0, discap: 0 },
  cargoServicio: 0.4,
  asientos: []
};

try {
  const nodoDatos = document.getElementById('datos-reserva');
  if (nodoDatos) DATOS = JSON.parse(nodoDatos.textContent);
} catch (error) {
  console.warn('No se pudieron leer los datos de la reserva.');
}

// Con sesión activa jamás se vuelve a preguntar por el modal de invitado:
// al continuar se va directo a pago.php (la orden la redirige el servidor).
if (DATOS.autenticado) cerrarModalInvitado();

const PRECIOS = DATOS.precios;
const cantidades = { adulto: 0, nino: 0, tercera: 0, discap: 0 };

const ICONO_ACOMPANANTE = `
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <circle cx="11" cy="4" r="2"></circle>
    <path d="M11 7v5h5"></path>
    <path d="M16 12l2.5 6H21"></path>
    <circle cx="12.5" cy="15.5" r="5.5"></circle>
  </svg>`;

// Genera el SVG de una butaca; recibe el contenido interno; retorna la cadena SVG.
function crearButacaSVG(contenidoInterno) {
  return `
    <svg viewBox="0 0 32 26" aria-hidden="true">
      <rect class="parte-butaca" x="1.5" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
      <rect class="parte-butaca" x="26" y="10.5" width="4.5" height="11.5" rx="1.8"></rect>
      <rect class="parte-butaca" x="7" y="1.5" width="18" height="14.5" rx="4"></rect>
      <rect class="parte-butaca" x="5" y="13.5" width="22" height="7.5" rx="2.5"></rect>
      ${contenidoInterno}
    </svg>`;
}

// Genera el texto SVG del número de asiento; recibe el número; retorna la cadena SVG.
function crearNumeroAsiento(numero) {
  return `<text class="numero-asiento" x="16" y="9" text-anchor="middle" dominant-baseline="middle">${numero}</text>`;
}

let pasoActual = 1;
let totalBoletosComprados = 0;
let asientosSeleccionados = [];

// Oculta el modal de sesión/invitado; sin parámetros; no retorna valor.
function cerrarModalInvitado() {
  const modal = document.getElementById('modal-cinefilitos');
  if (modal) {
    modal.style.setProperty('display', 'none', 'important');
  }
}

// Suma o resta boletos de un tipo; recibe tipo y cambio; no retorna valor.
function cambiarCantidadBoleto(tipo, cambio) {
  const cantidadActual = Number(cantidades[tipo]) || 0;
  cantidades[tipo] = Math.max(0, cantidadActual + cambio);
  document.getElementById(`cant-${tipo}`).textContent = cantidades[tipo];
  actualizarResumenTotales();
}

// Actualiza contador, monto y botones según el paso actual; sin parámetros; no retorna valor.
function actualizarResumenTotales() {
  totalBoletosComprados = cantidades.adulto + cantidades.nino + cantidades.tercera + cantidades.discap;
  const montoTotal = (cantidades.adulto * PRECIOS.adulto) +
                     (cantidades.nino * PRECIOS.nino) +
                     (cantidades.tercera * PRECIOS.tercera) +
                     (cantidades.discap * PRECIOS.discap);

  const txtContador = document.getElementById('txt-tickets-contador');
  const txtMonto = document.getElementById('txt-monto-total');
  const btnContinuar = document.getElementById('btn-continuar-asientos');
  const txtRegresar = document.getElementById('texto-regresar');

  if (pasoActual === 1) {
    txtContador.classList.remove('alerta');
    txtContador.textContent = `${totalBoletosComprados} Tickets seleccionados`;
    txtMonto.textContent = `$${montoTotal.toFixed(2)}`;

    if (totalBoletosComprados > 0) {
      btnContinuar.classList.remove('deshabilitado');
      txtRegresar.textContent = 'CANCELAR';
    } else {
      btnContinuar.classList.add('deshabilitado');
      txtRegresar.textContent = 'REGRESAR';
    }
  } else if (pasoActual === 2) {
    const enLimite = asientosSeleccionados.length >= totalBoletosComprados;
    txtContador.classList.toggle('alerta', enLimite);
    txtContador.textContent = enLimite
      ? `Límite alcanzado: ${asientosSeleccionados.length} de ${totalBoletosComprados} asientos.`
      : `${asientosSeleccionados.length} de ${totalBoletosComprados} Asientos seleccionados`;

    btnContinuar.classList.toggle('deshabilitado', !enLimite);
  }
}

// Avanza de entradas a asientos o guarda la orden; sin parámetros; no retorna valor.
function avanzarAAsientos() {
  if (pasoActual === 1) {
    if (totalBoletosComprados === 0) return;

    pasoActual = 2;
    document.getElementById('paso-1').classList.add('oculto');
    document.getElementById('paso-2').classList.remove('oculto');

    document.getElementById('paso-hdr-1').classList.remove('activo');
    document.getElementById('paso-hdr-2').classList.add('activo');
    // El botón inferior izquierdo siempre dice REGRESAR (nunca VOLVER).
    document.getElementById('texto-regresar').textContent = 'REGRESAR';

    construirMapaSala();
    actualizarResumenTotales();

  } else if (pasoActual === 2) {
    if (asientosSeleccionados.length < totalBoletosComprados) return;

    guardarOrdenEnSesion();
  }
}

// Valida boletos + asientos contra la base de datos y guarda la orden
// en la sesión PHP del servidor. En éxito, navega a la pasarela de pago.
async function guardarOrdenEnSesion() {
  try {
    const respuesta = await fetch('api/orden.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        exhibicion_id: DATOS.exhibicion.id,
        cantidades: { ...cantidades },
        asientos: [...asientosSeleccionados]
      })
    });
    const datos = await respuesta.json();

    if (datos.ok) {
      window.location.href = datos.redirigir || 'pago.php';
      return;
    }

    alert(datos.mensaje || 'No se pudo continuar con la compra.');
    // 409 = algún asiento ya fue tomado: se recarga para ver el mapa actualizado.
    if (respuesta.status === 409) window.location.reload();
  } catch (error) {
    alert('No se pudo conectar en este momento. Inténtalo de nuevo.');
  }
}

// Retrocede un paso o cancela la selección; sin parámetros; no retorna valor.
function ejecutarAccionRegresar() {
  if (pasoActual === 1) {
    if (totalBoletosComprados > 0) {
      for (let k in cantidades) cantidades[k] = 0;
      ['adulto', 'nino', 'tercera', 'discap'].forEach(id => {
        const el = document.getElementById(`cant-${id}`);
        if (el) el.textContent = '0';
      });
      actualizarResumenTotales();
    } else {
      window.location.href = 'detalle.php?pelicula_id=' + (DATOS.exhibicion.pelicula_id || '');
    }
  } else if (pasoActual === 2) {
    pasoActual = 1;
    asientosSeleccionados = [];
    document.getElementById('paso-2').classList.add('oculto');
    document.getElementById('paso-1').classList.remove('oculto');

    document.getElementById('paso-hdr-2').classList.remove('activo');
    document.getElementById('paso-hdr-1').classList.add('activo');

    actualizarResumenTotales();
  }
}

// Construye el mapa con los asientos reales de la sala (ocupados y de
// acompañante según la base de datos), conservando el orden del diseño.
function construirMapaSala() {
  const container = document.getElementById('mapa-asientos-container');
  container.innerHTML = '';

  const filas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'];

  const mapaAsientos = {};
  DATOS.asientos.forEach(asiento => {
    mapaAsientos[`${asiento.fila}${asiento.columna}`] = asiento;
  });

  filas.forEach(fila => {
    const divFila = document.createElement('div');
    divFila.classList.add('fila-asientos');

    // Del asiento más alto al más bajo, como en el diseño original.
    const numerosFila = DATOS.asientos
      .filter(asiento => asiento.fila === fila)
      .map(asiento => asiento.columna)
      .sort((a, b) => b - a);

    numerosFila.forEach(num => {
      const codigoAsiento = `${fila}${num}`;
      const datosAsiento = mapaAsientos[codigoAsiento];
      if (!datosAsiento) return;

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.classList.add('asiento-btn');

      if (datosAsiento.acompanante) {
        btn.classList.add('discapacidad');
        btn.innerHTML = ICONO_ACOMPANANTE;
      } else {
        btn.innerHTML = crearButacaSVG(crearNumeroAsiento(num));
      }
      btn.setAttribute('aria-label', `Asiento ${codigoAsiento}`);

      if (datosAsiento.ocupado) {
        btn.classList.add('reservado');
      } else {
        btn.classList.add('disponible');
        btn.addEventListener('click', () => toggleSeleccionAsiento(btn, codigoAsiento));
      }

      divFila.appendChild(btn);

      if (num === 3 || num === 14) {
        const pasillo = document.createElement('div');
        pasillo.classList.add('pasillo-espacio');
        divFila.appendChild(pasillo);
      }
    });

    const spanLetra = document.createElement('span');
    spanLetra.classList.add('etiqueta-fila');
    spanLetra.textContent = fila;
    divFila.appendChild(spanLetra);

    container.appendChild(divFila);
  });
}

// Aplica la animación de rechazo a un asiento; recibe el elemento; no retorna valor.
function aplicarAnimacionShake(elemento) {
  elemento.classList.remove('shake');
  void elemento.offsetWidth;
  elemento.classList.add('shake');
  elemento.addEventListener('animationend', () => elemento.classList.remove('shake'), { once: true });
}

// Alterna la selección de un asiento respetando el límite; recibe botón y código; no retorna valor.
function toggleSeleccionAsiento(btnElement, codigo) {
  if (btnElement.classList.contains('seleccionado')) {
    btnElement.classList.remove('seleccionado');
    asientosSeleccionados = asientosSeleccionados.filter(a => a !== codigo);
  } else {
    if (asientosSeleccionados.length >= totalBoletosComprados) {
      aplicarAnimacionShake(btnElement);
      return;
    }
    btnElement.classList.add('seleccionado');
    asientosSeleccionados.push(codigo);
  }

  actualizarResumenTotales();
}
