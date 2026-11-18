// Vistas de acceso y registro: conmutación y validación básica en Frontend.
// El envío real lo realiza /api/auth.php (PHP + MySQL) vía fetch().

document.addEventListener('DOMContentLoaded', () => {
  const vistaIngreso = document.getElementById('vista-ingreso');
  const vistaRegistro = document.getElementById('vista-registro');
  const btnMostrarRegistro = document.getElementById('btn-mostrar-registro');
  const btnVolverIngreso = document.getElementById('btn-volver-ingreso');
  const formularioIngreso = document.getElementById('formulario-ingreso');
  const formularioRegistro = document.getElementById('formulario-registro');
  const mensajeEstado = document.getElementById('mensaje-estado-auth');
  const errorIngreso = document.getElementById('error-ingreso');

  function mostrarMensajeAuth(texto) {
    if (!mensajeEstado) return;
    mensajeEstado.textContent = texto;
    mensajeEstado.classList.add('visible');
  }

  function limpiarMensajeAuth() {
    if (!mensajeEstado) return;
    mensajeEstado.textContent = '';
    mensajeEstado.classList.remove('visible');
  }

  // Error de acceso: texto rojo dentro del formulario, justo bajo el botón.
  function mostrarErrorIngreso(texto) {
    if (!errorIngreso) return;
    errorIngreso.textContent = texto;
  }

  function limpiarErrorIngreso() {
    if (!errorIngreso) return;
    errorIngreso.textContent = '';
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

    limpiarMensajeAuth();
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
      mostrarMensajeAuth('Las contraseñas no coinciden. Verifica ambos campos.');
      return;
    }

    // Destino posterior al acceso (flujo de reserva invitado -> login).
    const redirigir = urlParams.get('redirigir');
    if (redirigir) datos.redirigir = redirigir;

    const botones = formulario.querySelectorAll('button[type="submit"]');
    const esAcceso = accion === 'login';
    botones.forEach(boton => { boton.disabled = true; });
    limpiarErrorIngreso();

    // El registro informa del proceso; el acceso no muestra pantalla intermedia
    // y redirige en cuanto el servidor valida.
    if (!esAcceso) {
      mostrarMensajeAuth('Creando tu cuenta...');
    }

    try {
      const respuesta = await fetch('api/auth.php?accion=' + accion, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
      });
      const resultado = await respuesta.json();

      if (resultado.ok) {
        if (!esAcceso) {
          mostrarMensajeAuth(resultado.mensaje + ' Redirigiendo...');
        }
        // Respeta data.redirigir (p. ej. volver a reserva.php?exhibicion_id=...).
        window.location.href = resultado.redirigir || 'index.php';
        return;
      }

      const texto = resultado.mensaje || 'No se pudo completar la operación.';
      if (esAcceso) {
        mostrarErrorIngreso(texto);
      } else {
        mostrarMensajeAuth(texto);
      }
    } catch (error) {
      const texto = 'Sin conexión con el servidor. Verifica que XAMPP esté activo.';
      if (esAcceso) {
        mostrarErrorIngreso(texto);
      } else {
        mostrarMensajeAuth(texto);
      }
    } finally {
      botones.forEach(boton => { boton.disabled = false; });
    }
  }

  // El error de acceso desaparece en cuanto el usuario vuelve a escribir.
  formularioIngreso?.addEventListener('input', limpiarErrorIngreso);

  formularioIngreso?.addEventListener('submit', evento => {
    manejarEnvio(evento, 'login');
  });

  formularioRegistro?.addEventListener('submit', evento => {
    manejarEnvio(evento, 'registro');
  });
});
