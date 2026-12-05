// Pasarela de pago: el ticket ya lo renderizó pago.php con los montos del
// servidor. Aquí se mantienen temporizador, paneles y máscaras del diseño,
// y se integran los llamados reales: cupón y confirmación vía fetch().

document.addEventListener("DOMContentLoaded", () => {

    /* =====================================================
       0. DATOS DE LA ORDEN (inyectados por pago.php)
       ===================================================== */
    let ORDEN = { exhibicion_id: 0, totales: null, totalesBase: null, cupon: null };
    try {
        const nodo = document.getElementById("datos-orden");
        if (nodo) ORDEN = JSON.parse(nodo.textContent);
    } catch (e) {
        console.warn("No se pudieron leer los datos de la orden.");
    }

    // Formatea dólares con dos decimales; recibe el monto; retorna '$0.00'.
    const formatoMoneda = (dolares) => `$${Number(dolares || 0).toFixed(2)}`;
    // Escribe texto en un elemento por id; recibe id y texto; no retorna valor.
    const setTexto = (id, texto) => { const el = document.getElementById(id); if (el) el.textContent = texto; };
    let cuponAplicado = Boolean(ORDEN.cupon);

    // Muestra/oculta la línea verde del cupón dentro del ticket negro.
    function alternarFilaCupon(visible) {
        const filaCupon = document.getElementById("tr-cupon");
        if (filaCupon) filaCupon.classList.toggle("fila-cupon-oculta", !visible);
    }

    // Aplica los montos calculados por el servidor (validar/quitar cupón).
    function aplicarTotales(totales) {
        if (!totales) return;
        setTexto("tk-cargo", formatoMoneda(totales.cargo));
        setTexto("tk-descuento", "-" + formatoMoneda(totales.descuento));
        setTexto("tk-subtotal", formatoMoneda(totales.subtotal));
        setTexto("tk-itbms", formatoMoneda(totales.itbms));
        setTexto("tk-total", formatoMoneda(totales.total));
        setTexto("total-sticky", formatoMoneda(totales.total));

        // La línea "Descuento aplicado" se ve solo mientras haya descuento.
        alternarFilaCupon(Number(totales.descuento) > 0);
    }

    // Si la sesión ya traía un cupón aplicado, el ticket se refleja igual.
    if (cuponAplicado) {
        const btnAplicar = document.getElementById("btn-aplicar-cupon");
        const inputCupon = document.getElementById("codigo-cupon");
        if (btnAplicar) { btnAplicar.classList.add("btn-aplicado"); btnAplicar.textContent = "Quitar"; }
        if (inputCupon) { inputCupon.value = ORDEN.cupon; inputCupon.readOnly = true; }
        setTexto("tk-descuento-label", "Descuento aplicado");
        alternarFilaCupon(true);
    }

    /* =====================================================
       1. TEMPORIZADOR GLOBAL (7 min heredados del servidor)
       ===================================================== */
    let tiempoRestante = Number(ORDEN.segundos_restantes);
    if (!Number.isFinite(tiempoRestante) || tiempoRestante < 0) tiempoRestante = 420;

    const displayTimer = document.getElementById("timer");
    const bannerTimer = document.getElementById("banner-timer");
    const mensajeTimer = document.getElementById("timer-mensaje");
    const btnPagar = document.getElementById("btn-continuar-pago");
    let intervaloPago = null;

    // Pinta el cronómetro en formato MM:SS; sin parámetros; no retorna valor.
    function pintarTiempoPago() {
        if (!displayTimer) return;
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        displayTimer.textContent = `${String(minutos).padStart(2, "0")}:${String(segundos).padStart(2, "0")}`;
    }

    // Libera de inmediato los asientos bloqueados en MySQL; sin parámetros; no retorna valor (async).
    async function liberarAsientosPago() {
        try {
            await fetch("api/compra.php?accion=liberar", { method: "POST", keepalive: true });
        } catch (error) {
            /* Si falla la red, el bloqueo vence solo a los 7 minutos. */
        }
    }

    // Detiene el cronómetro, libera asientos y vuelve a la selección; sin parámetros; no retorna valor.
    function expirarPago() {
        if (intervaloPago) {
            clearInterval(intervaloPago);
            intervaloPago = null;
        }
        if (bannerTimer) bannerTimer.classList.add("expirado");
        if (mensajeTimer) mensajeTimer.innerHTML = "Tu tiempo de reserva ha expirado. <strong>Redirigiendo a asientos...</strong>";
        if (btnPagar) btnPagar.disabled = true;

        liberarAsientosPago();

        setTimeout(() => {
            window.location.href = "reserva.php?exhibicion_id=" + (ORDEN.exhibicion_id || "");
        }, 2500);
    }

    // Arranca el cronómetro desde los segundos exactos heredados; sin parámetros; no retorna valor.
    function iniciarTemporizadorPago() {
        pintarTiempoPago();
        if (!displayTimer) return;
        if (tiempoRestante <= 0) {
            expirarPago();
            return;
        }

        intervaloPago = setInterval(() => {
            if (tiempoRestante > 0) tiempoRestante--;
            pintarTiempoPago();
            if (tiempoRestante === 0) expirarPago();
        }, 1000);
    }

    iniciarTemporizadorPago();

    /* =====================================================
       2. CONMUTADOR TARJETA / YAPPY
       ===================================================== */
    const opcionTarjeta = document.getElementById("opcion-tarjeta");
    const opcionYappy = document.getElementById("opcion-yappy");
    const panelTarjeta = document.getElementById("panel-tarjeta");
    const panelYappy = document.getElementById("panel-yappy");
    const radioTarjeta = document.getElementById("radio-tarjeta");
    const radioYappy = document.getElementById("radio-yappy");

    // Muestra el panel del método de pago elegido; sin parámetros; no retorna valor.
    function alternarMetodo() {
        const esTarjeta = radioTarjeta.checked;
        opcionTarjeta.classList.toggle("activa", esTarjeta);
        opcionYappy.classList.toggle("activa", !esTarjeta);

        panelTarjeta.classList.toggle("oculto", !esTarjeta);
        panelYappy.classList.toggle("oculto", esTarjeta);

        panelTarjeta.querySelectorAll("input").forEach(i => i.required = esTarjeta);
        panelYappy.querySelectorAll("input").forEach(i => i.required = !esTarjeta);
    }

    if (opcionTarjeta && opcionYappy) {
        opcionTarjeta.addEventListener("click", () => { radioTarjeta.checked = true; alternarMetodo(); });
        opcionYappy.addEventListener("click", () => { radioYappy.checked = true; alternarMetodo(); });
        alternarMetodo();
    }

    /* =====================================================
       3. PANELES EN FLUJO (Cupón y Facturación)
       ===================================================== */
    const btnCupon = document.getElementById("btn-cupon");
    const btnFacturacion = document.getElementById("btn-facturacion");
    const panelCupon = document.getElementById("panel-cupon");
    const panelFacturacion = document.getElementById("panel-facturacion");

    // Abre/cierra un panel y cierra el contrario; recibe botones y paneles; no retorna valor.
    function togglePanelNormal(btnActivo, panelActivo, btnInactivo, panelInactivo) {
        if (panelInactivo) {
            panelInactivo.classList.add("oculto");
            if (btnInactivo) btnInactivo.classList.remove("activa");
        }

        if (panelActivo && btnActivo) {
            const estaOculto = panelActivo.classList.contains("oculto");
            if (estaOculto) {
                panelActivo.classList.remove("oculto");
                btnActivo.classList.add("activa");
            } else {
                panelActivo.classList.add("oculto");
                btnActivo.classList.remove("activa");
            }
        }
    }

    if (btnCupon && panelCupon) {
        btnCupon.addEventListener("click", () => togglePanelNormal(btnCupon, panelCupon, btnFacturacion, panelFacturacion));
    }
    if (btnFacturacion && panelFacturacion) {
        btnFacturacion.addEventListener("click", () => togglePanelNormal(btnFacturacion, panelFacturacion, btnCupon, panelCupon));
    }

    /* =====================================================
       4. VALIDACIÓN DE CUPÓN (real, contra /api/compra.php)
       ===================================================== */
    const btnAplicarCupon = document.getElementById("btn-aplicar-cupon");
    const inputCupon = document.getElementById("codigo-cupon");
    const msgFeedbackCupon = document.getElementById("msg-feedback-cupon");

    // Muestra el aviso del cupón con su tipo; recibe texto y clase; no retorna valor.
    function mostrarMensajeCupon(texto, tipo) {
        msgFeedbackCupon.textContent = texto;
        msgFeedbackCupon.classList.remove("oculto", "exito", "error");
        msgFeedbackCupon.classList.add(tipo);
    }

    // Limpia el cupón y restaura los totales base; sin parámetros; no retorna valor.
    function reiniciarCupon() {
        inputCupon.value = "";
        inputCupon.readOnly = false;
        msgFeedbackCupon.classList.add("oculto");
        btnAplicarCupon.classList.remove("btn-rojo-equis", "btn-aplicado");
        btnAplicarCupon.textContent = "Aplicar";
        cuponAplicado = false;
        setTexto("tk-descuento-label", "Descuento aplicado");
        aplicarTotales(ORDEN.totalesBase);
    }

    // Retira el cupón en el servidor; sin parámetros; no retorna valor (async).
    async function quitarCupon() {
        try {
            const respuesta = await fetch("api/compra.php?accion=quitar-cupon", { method: "POST" });
            const datos = await respuesta.json();

            if (datos.ok) {
                reiniciarCupon();
                aplicarTotales(datos.totales);
                return;
            }
            if (datos.redirigir) { window.location.href = datos.redirigir; return; }
            mostrarMensajeCupon(datos.mensaje || "No se pudo quitar el cupón.", "error");
        } catch (error) {
            mostrarMensajeCupon("No se pudo conectar en este momento. Inténtalo de nuevo.", "error");
        }
    }

    // Valida un cupón en el servidor; recibe el código; no retorna valor (async).
    async function aplicarCupon(codigo) {
        try {
            const respuesta = await fetch("api/compra.php?accion=validar-cupon&codigo=" + encodeURIComponent(codigo));
            const datos = await respuesta.json();

            if (datos.ok) {
                cuponAplicado = true;
                inputCupon.readOnly = true;
                btnAplicarCupon.classList.remove("btn-rojo-equis");
                btnAplicarCupon.classList.add("btn-aplicado");
                btnAplicarCupon.textContent = "Quitar";
                mostrarMensajeCupon(datos.mensaje || "¡Cupón aplicado con éxito!", "exito");
                setTexto("tk-descuento-label", "Descuento aplicado");
                aplicarTotales(datos.totales);
                return;
            }

            if (datos.redirigir) { window.location.href = datos.redirigir; return; }
            btnAplicarCupon.classList.remove("btn-aplicado");
            btnAplicarCupon.classList.add("btn-rojo-equis");
            btnAplicarCupon.textContent = "✕";
            mostrarMensajeCupon(datos.mensaje || "El código de cupón no es válido o ha expirado.", "error");
        } catch (error) {
            mostrarMensajeCupon("No se pudo conectar en este momento. Inténtalo de nuevo.", "error");
        }
    }

    if (btnAplicarCupon && inputCupon) {
        btnAplicarCupon.addEventListener("click", () => {
            if (cuponAplicado || btnAplicarCupon.classList.contains("btn-rojo-equis")) {
                if (cuponAplicado) quitarCupon();
                else {
                    btnAplicarCupon.classList.remove("btn-rojo-equis");
                    btnAplicarCupon.textContent = "Aplicar";
                    msgFeedbackCupon.classList.add("oculto");
                }
                return;
            }

            const codigo = inputCupon.value.trim().toUpperCase();
            if (codigo === "") {
                mostrarMensajeCupon("Por favor, ingrese un código de cupón.", "error");
                return;
            }

            aplicarCupon(codigo);
        });

        inputCupon.addEventListener("keydown", (e) => {
            if (e.key === "Enter") { e.preventDefault(); btnAplicarCupon.click(); }
        });

        inputCupon.addEventListener("input", () => {
            if (!cuponAplicado && btnAplicarCupon.classList.contains("btn-rojo-equis")) {
                btnAplicarCupon.classList.remove("btn-rojo-equis");
                btnAplicarCupon.textContent = "Aplicar";
                msgFeedbackCupon.classList.add("oculto");
            }
        });
    }

    /* =====================================================
       5. MÁSCARAS DE ENTRADA
       ===================================================== */
    // Quita todo lo que no sea dígito; recibe el valor; retorna solo números.
    const soloDigitos = (valor) => valor.replace(/\D/g, "");

    const inputTarjeta = document.getElementById("numero-tarjeta");
    if (inputTarjeta) {
        inputTarjeta.addEventListener("input", () => {
            inputTarjeta.value = soloDigitos(inputTarjeta.value).slice(0, 16).replace(/(.{4})/g, "$1 ").trim();
            limpiarErrorPago();
        });
    }

    const inputVencimiento = document.getElementById("vencimiento");
    if (inputVencimiento) {
        inputVencimiento.addEventListener("input", () => {
            const d = soloDigitos(inputVencimiento.value).slice(0, 4);
            inputVencimiento.value = d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d;
            limpiarErrorPago();
        });
    }

    ["cvv", "numero-yappy", "dv"].forEach((id) => {
        const input = document.getElementById(id);
        if (input) input.addEventListener("input", () => {
            input.value = soloDigitos(input.value);
            limpiarErrorPago();
        });
    });

    /* =====================================================
       5b. VALIDACIÓN ESTRICTA (espejo de api/compra.php)
       ===================================================== */
    const cajaErrorPago = document.getElementById("error-pago");

    // Muestra el error de pago en línea; recibe el mensaje; no retorna valor.
    function mostrarErrorPago(mensaje) {
        if (!cajaErrorPago) { alert(mensaje); return; }
        cajaErrorPago.textContent = mensaje;
        cajaErrorPago.classList.remove("oculto");
    }

    // Oculta el error de pago; sin parámetros; no retorna valor.
    function limpiarErrorPago() {
        if (cajaErrorPago) {
            cajaErrorPago.textContent = "";
            cajaErrorPago.classList.add("oculto");
        }
    }

    // Algoritmo de Luhn: comprueba el dígito de control de la tarjeta.
    function algoritmoLuhn(numero) {
        let suma = 0;
        let doble = false;
        for (let i = numero.length - 1; i >= 0; i--) {
            let digito = Number(numero.charAt(i));
            if (doble) {
                digito *= 2;
                if (digito > 9) digito -= 9;
            }
            suma += digito;
            doble = !doble;
        }
        return suma % 10 === 0;
    }

    // Vencimiento MM/AA: mes 01-12 y tarjeta aún no vencida.
    function vencimientoValido(valor) {
        const partes = /^(\d{2})\/(\d{2})$/.exec(String(valor).trim());
        if (!partes) return false;
        const mes = Number(partes[1]);
        if (mes < 1 || mes > 12) return false;
        const vencida = new Date(2000 + Number(partes[2]), mes, 1); // primer día del mes siguiente
        return vencida.getTime() > Date.now();
    }

    // Devuelve el mensaje de error o null cuando la forma de pago es válida.
    function errorFormaPago(esYappy) {
        if (esYappy) {
            const celular = soloDigitos(document.getElementById("numero-yappy")?.value || "");
            return /^6\d{7}$/.test(celular)
                ? null
                : "Número de celular inválido. Ingresa un número válido.";
        }

        const numero = soloDigitos(document.getElementById("numero-tarjeta")?.value || "");
        if (numero.length < 15 || numero.length > 16) {
            return "Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.";
        }
        if (!algoritmoLuhn(numero)) {
            return "Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.";
        }
        if (!vencimientoValido(document.getElementById("vencimiento")?.value || "")) {
            return "Fecha de vencimiento inválida o tarjeta vencida.";
        }
        const cvv = soloDigitos(document.getElementById("cvv")?.value || "");
        if (cvv.length < 3 || cvv.length > 4) {
            return "Código de seguridad (CVV) inválido.";
        }
        return null;
    }

    /* =====================================================
       6. VALIDACIÓN Y ENVÍO (CONTINUAR -> confirmar.php)
       ===================================================== */
    // Valida datos personales, forma de pago y términos; retorna el error o null.
    function validarFormularioPago(esYappy) {
        const nombre = (document.getElementById("nombre")?.value || "").trim();
        if (nombre === "") return "Ingresa tu nombre.";

        const apellido = (document.getElementById("apellido")?.value || "").trim();
        if (apellido === "") return "Ingresa tu apellido.";

        const email = (document.getElementById("email")?.value || "").trim();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return "Ingresa un correo electrónico válido.";
        }

        const errorPago = errorFormaPago(esYappy);
        if (errorPago) return errorPago;

        const terminos = document.getElementById("acepta-terminos-pago");
        if (terminos && !terminos.checked) {
            return "Debes aceptar los Términos y Condiciones y el Aviso de Privacidad.";
        }

        return null;
    }

    const formPago = document.getElementById("form-pago");
    if (formPago) {
        let enviando = false;

        formPago.addEventListener("submit", (e) => {
            if (enviando) {
                e.preventDefault();
                return;
            }

            const esYappy = document.getElementById("radio-yappy")?.checked;
            const errorValidacion = validarFormularioPago(esYappy);
            if (errorValidacion) {
                e.preventDefault();
                mostrarErrorPago(errorValidacion);
                return;
            }

            limpiarErrorPago();
            enviando = true;

            // Sin preventDefault: los campos viajan por POST a confirmar.php y el
            // botón conserva siempre el texto CONTINUAR.
        });
    }
});
