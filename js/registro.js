// Vistas de acceso y registro: conmutación y validación básica en Frontend.
// El envío real lo realiza /api/auth.php (PHP + MySQL) vía fetch().

document.addEventListener('DOMContentLoaded', () => {
  const vistaIngreso = document.getElementById('vista-ingreso');
  const vistaRegistro = document.getElementById('vista-registro');
  const btnMostrarRegistro = document.getElementById('btn-mostrar-registro');
  const btnVolverIngreso = document.getElementById('btn-volver-ingreso');
  const formularioIngreso = document.getElementById('formulario-ingreso');
  const formularioRegistro = document.getElementById('formulario-registro');
  const errorIngreso = document.getElementById('error-ingreso');
  const errorRegistro = document.getElementById('error-registro');

  // Error de acceso: texto rojo dentro del formulario, justo bajo el botón.
  function mostrarErrorIngreso(texto) {
    if (!errorIngreso) return;
    errorIngreso.textContent = texto;
  }

  // Muestra el error del formulario de registro en línea; recibe texto; no retorna valor.
  function mostrarErrorRegistro(texto) {
    if (errorRegistro) errorRegistro.textContent = texto;
  }

  // Limpia el error del formulario de ingreso; sin parámetros; no retorna valor.
  function limpiarErrorIngreso() {
    if (!errorIngreso) return;
    errorIngreso.textContent = '';
  }

  // Limpia el error del formulario de registro; sin parámetros; no retorna valor.
  function limpiarErrorRegistro() {
    if (!errorRegistro) return;
    errorRegistro.textContent = '';
  }

  // Conmuta entre la vista de inicio de sesión y la de creación de cuenta.
  function cambiarFormulario(destino) {
    const esIngreso = destino === 'ingreso';

    if (vistaIngreso) {
      vistaIngreso.classList.toggle('activo', esIngreso);
      vistaIngreso.classList.toggle('oculto', !esIngreso);
    }
    if (vistaRegistro) {
      vistaRegistro.classList.toggle('activo', !esIngreso);
      vistaRegistro.classList.toggle('oculto', esIngreso);
    }

    limpiarErrorIngreso();

    // El foco pasa al primer campo de la vista mostrada.
    const vistaDestino = esIngreso ? vistaIngreso : vistaRegistro;
    vistaDestino?.querySelector('input')?.focus();
  }

  // Detectar el parámetro ?mode= enviado en la URL (ejemplo: registro.php?mode=registro)
  const urlParams = new URLSearchParams(window.location.search);
  const modoURL = urlParams.get('mode');

  if (modoURL === 'registro') {
    cambiarFormulario('registro');
  } else {
    cambiarFormulario('ingreso');
  }

  // Cada conmutador aplica preventDefault: el clic no debe disparar envíos,
  // recargas ni redirecciones.
  btnMostrarRegistro?.addEventListener('click', evento => {
    evento.preventDefault();
    cambiarFormulario('registro');
  });

  btnVolverIngreso?.addEventListener('click', evento => {
    evento.preventDefault();
    cambiarFormulario('ingreso');
  });

  // Envía el formulario a la API; recibe evento y acción (login/registro); no retorna valor (async).
  async function manejarEnvio(evento, accion) {
    evento.preventDefault();
    const formulario = evento.target;

    if (!formulario.checkValidity()) {
      formulario.reportValidity();
      return;
    }

    const datos = Object.fromEntries(new FormData(formulario).entries());
    delete datos.acepta_terminos;

    // En el registro se verifica la coincidencia de las contraseñas.
    const clave = document.getElementById('clave-registro');
    const confirmarClave = document.getElementById('confirmar-clave-registro');
    if (accion === 'registro' && clave && confirmarClave && clave.value !== confirmarClave.value) {
      mostrarErrorRegistro('Las contraseñas no coinciden. Verifica ambos campos.');
      return;
    }

    // Destino posterior al acceso (flujo de reserva invitado -> login).
    const redirigir = urlParams.get('redirigir');
    if (redirigir) datos.redirigir = redirigir;

    const botones = formulario.querySelectorAll('button[type="submit"]');
    botones.forEach(boton => { boton.disabled = true; });
    limpiarErrorIngreso();

    try {
      const respuesta = await fetch('api/auth.php?accion=' + accion, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
      });
      const resultado = await respuesta.json();

      if (resultado.ok) {
        // Redirige directo al destino que el servidor indica.
        window.location.href = resultado.redirigir || 'perfil.php';
        return;
      }

      const texto = resultado.mensaje || 'No se pudo completar la operación.';
      if (accion === 'registro') {
        mostrarErrorRegistro(texto);
      } else {
        mostrarErrorIngreso(texto);
      }
    } catch (error) {
      const texto = 'No se pudo conectar en este momento. Inténtalo de nuevo.';
      if (accion === 'registro') {
        mostrarErrorRegistro(texto);
      } else {
        mostrarErrorIngreso(texto);
      }
    } finally {
      botones.forEach(boton => { boton.disabled = false; });
    }
  }

  // El error de acceso desaparece en cuanto el usuario vuelve a escribir.
  formularioIngreso?.addEventListener('input', limpiarErrorIngreso);
  formularioRegistro?.addEventListener('input', limpiarErrorRegistro);

  formularioIngreso?.addEventListener('submit', evento => {
    manejarEnvio(evento, 'login');
  });

  formularioRegistro?.addEventListener('submit', evento => {
    manejarEnvio(evento, 'registro');
  });
});
