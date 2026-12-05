// Confirmación de reserva: los datos ya los pintó confirmar.php desde la
// sesión del servidor. En modo pendiente este archivo hereda el cronómetro de
// 7 minutos, confirma el pago contra /api/compra.php y, si falla o expira,
// desacelera al Cinefilito, muestra la caída, libera los asientos y vuelve a
// reserva.php después de 7 segundos.

document.addEventListener("DOMContentLoaded", () => {

    const cuerpo = document.body;
    const yaConfirmado = cuerpo.dataset.confirmado === "1";

    const TITULO_FALLO = "¡UPS! Parece que el tiempo se ha agotado.";
    const DURACION_DESACELERACION = 1200;
    const ESPERA_REDIRECCION = 7000;
    const ESPERA_VERIFICACION_OK = 2500;
    const ESPERA_BUTACAS = 1800;
    const ESPERA_ENTRADAS = 1500;
    const ESPERA_GANCHOS = 500;
    const ESPERA_VERIFICACION_FALLO = 6000;

    // Espera asíncrona basada en Promise; recibe milisegundos y no retorna valor útil.
    function esperar(ms) {
        return new Promise((resolve) => window.setTimeout(resolve, ms));
    }

    const zonaCarga = document.getElementById("zona-carga");
    const zonaResumen = document.getElementById("zona-resumen");
    const pasos = Array.from(document.querySelectorAll("#carga-pasos li"));

    const video = document.getElementById("video-corriendo");
    const contenedorMascota = document.getElementById("contenedor-mascota");
    const videoCaido = document.getElementById("video-caido");
    const svgCaida = document.getElementById("caida-svg");

    const titulo = document.querySelector(".carga-titulo");
    const subtitulo = document.querySelector(".carga-sub");
    const cajaTimer = document.getElementById("carga-timer");
    const textoTimer = document.getElementById("tiempo-restante");
    const mensajeFallo = document.getElementById("carga-fallo-msg");
    const btnImprimir = document.getElementById("btn-imprimir");

    let videoCaidaListo = false;
    let escenaCaidaVisible = false;

    // Reproduce el video de carga y oculta solo ese video si el archivo no existe.
    if (video) {
        const reproducir = video.play();
        if (reproducir && typeof reproducir.catch === "function") reproducir.catch(() => {});

        const fuente = video.querySelector("source");
        // Oculta el video de carrera sin afectar la escena de caída.
        const avisarError = () => {
            console.warn("No se pudo cargar el video de carga en: " + (fuente ? fuente.getAttribute("src") : ""));
            video.style.display = "none";
        };

        video.addEventListener("error", avisarError);
        if (fuente) fuente.addEventListener("error", avisarError);
    }

    // Prepara el WebM de caída para reproducirlo automáticamente tras la desaceleración.
    if (videoCaido) {
        const fuenteCaido = videoCaido.querySelector("source");

        // Marca el WebM como disponible y lo reproduce si la caída ya comenzó.
        const recordarVideoCaida = () => {
            videoCaidaListo = true;
            if (escenaCaidaVisible) reproducirVideoCaida();
        };

        // Deja visible el SVG minimalista cuando el WebM no está en disco.
        const recordarSvgCaida = () => {
            videoCaidaListo = false;
            videoCaido.hidden = true;
            if (svgCaida) svgCaida.hidden = false;
        };

        videoCaido.addEventListener("loadeddata", recordarVideoCaida);
        videoCaido.addEventListener("canplay", recordarVideoCaida);
        videoCaido.addEventListener("error", recordarSvgCaida);
        if (fuenteCaido) fuenteCaido.addEventListener("error", recordarSvgCaida);
        videoCaido.load();
    }

    // Conecta el botón de impresión; sin parámetros; no retorna valor.
    function conectarImpresion() {
        if (btnImprimir) {
            btnImprimir.addEventListener("click", () => window.print());
        }
    }

    // Deja el primer paso girando y los demás en gris al entrar a la verificación.
    function prepararPasosPendientes() {
        pasos.forEach((paso, indice) => {
            paso.classList.remove("activo", "hecho", "fallo", "pendiente");
            paso.classList.add(indice === 0 ? "activo" : "pendiente");
        });
    }

    // Activa el spinner de un paso concreto y deja los futuros en gris; recibe el índice.
    function activarPaso(indice) {
        pasos.forEach((paso, posicion) => {
            if (posicion === indice) {
                paso.classList.remove("hecho", "fallo", "pendiente");
                paso.classList.add("activo");
            } else if (posicion > indice) {
                paso.classList.remove("activo", "hecho", "fallo");
                paso.classList.add("pendiente");
            }
        });
    }

    // Marca un paso como completado con gancho verde; recibe el índice y no retorna valor.
    function marcarPasoHecho(indice) {
        const paso = pasos[indice];
        if (!paso) return;
        paso.classList.remove("activo", "fallo", "pendiente");
        paso.classList.add("hecho");
    }

    // Marca los tres pasos en verde; sin parámetros; no retorna valor.
    function marcarPasosHechos() {
        pasos.forEach((paso) => {
            paso.classList.remove("activo", "fallo", "pendiente");
            paso.classList.add("hecho");
        });
    }

    // Reproduce el WebM de caída desde el inicio; sin parámetros; no retorna valor.
    function reproducirVideoCaida() {
        if (!videoCaido || !videoCaidaListo) return;

        if (svgCaida) svgCaida.hidden = true;
        videoCaido.hidden = false;

        try {
            videoCaido.currentTime = 0;
        } catch (error) {
            /* Algunos navegadores no permiten adelantar el tiempo antes del play(). */
        }

        const reproducir = videoCaido.play();
        if (reproducir && typeof reproducir.catch === "function") reproducir.catch(() => {});
    }

    // Revela la escena de caída; sin parámetros; no retorna valor.
    function mostrarEscenaCaida() {
        escenaCaidaVisible = true;

        if (contenedorMascota) contenedorMascota.classList.add("cayendo");

        if (videoCaidaListo) {
            reproducirVideoCaida();
        } else if (svgCaida) {
            svgCaida.hidden = false;
        }
    }

    // Si el servidor ya confirmó la compra, muestra el boleto sin animación.
    if (yaConfirmado) {
        marcarPasosHechos();
        if (zonaCarga) zonaCarga.classList.add("terminada");
        if (zonaResumen) zonaResumen.classList.add("listo");
        conectarImpresion();
        return;
    }

    /* =====================================================
       MODO PENDIENTE: CONFIRMACIÓN + CRONÓMETRO HEREDADO
       ===================================================== */
    let datosPago = { pago: null, exhibicion_id: 0 };
    try {
        const nodoDatos = document.getElementById("datos-pago");
        if (nodoDatos) datosPago = JSON.parse(nodoDatos.textContent) || datosPago;
    } catch (error) {
        console.warn("No se pudieron leer los datos del pago.");
    }

    let segundos = Number(zonaCarga?.dataset.segundos || 0);
    if (!Number.isFinite(segundos) || segundos < 0) segundos = 0;

    let intervalo = null;
    let confirmacionEnviada = false;
    let aprobado = false;
    let falloProgramado = false;
    let falloVisible = false;
    let destinoExito = "confirmar.php";

    // Pinta el cronómetro en formato MM:SS; sin parámetros; no retorna valor.
    function pintarTiempo() {
        if (!textoTimer) return;
        const minutos = Math.floor(segundos / 60);
        const resto = segundos % 60;
        textoTimer.textContent = `${String(minutos).padStart(2, "0")}:${String(resto).padStart(2, "0")}`;
    }

    // Detiene el cronómetro; sin parámetros; no retorna valor.
    function detenerTimer() {
        if (intervalo) {
            clearInterval(intervalo);
            intervalo = null;
        }
    }

    // Libera de inmediato los asientos bloqueados en MySQL; sin parámetros; no retorna valor (async).
    async function liberarAsientos() {
        try {
            await fetch("api/compra.php?accion=liberar", { method: "POST", keepalive: true });
        } catch (error) {
            /* Si falla la red, el bloqueo vence solo a los 7 minutos. */
        }
    }

    // Reduce el ritmo 1.0 -> 0.65 -> 0.35 -> 0.15 en 1.2 s; sin parámetros; no retorna valor.
    function desacelerarVideo() {
        if (!video) return;

        const ritmos = [1.0, 0.65, 0.35, 0.15];
        let indice = 0;

        // Aplica el siguiente ritmo de la secuencia; sin parámetros; no retorna valor.
        const aplicarRitmo = () => {
            if (indice >= ritmos.length) return;
            try {
                video.playbackRate = ritmos[indice];
            } catch (error) {
                /* Algunos navegadores limitan playbackRate en videos. */
            }
            indice++;
            if (indice < ritmos.length) window.setTimeout(aplicarRitmo, 300);
        };

        aplicarRitmo();
    }

    // Mantiene girando "Verificando tu pago" 6 s o hasta que el reloj marque 00:00.
    function esperarVerificacionFallo() {
        return new Promise((resolve) => {
            const limite = Date.now() + ESPERA_VERIFICACION_FALLO;
            const revisar = () => {
                if (segundos <= 0 || Date.now() >= limite) {
                    resolve();
                    return;
                }
                window.setTimeout(revisar, 100);
            };
            revisar();
        });
    }

    // Programa el fallo después de la verificación visible; sin parámetros; no retorna valor.
    function solicitarFallo() {
        if (falloProgramado || aprobado || falloVisible) return;
        falloProgramado = true;

        esperarVerificacionFallo().then(() => {
            mostrarFallo();
        });
    }

    // Recorre los tres pasos con spinner y ganchos verdes antes de abrir el boleto (async).
    async function completarPasosAprobados() {
        detenerTimer();

        // Paso 1: mantiene el spinner 2.5 s y luego muestra el gancho verde.
        await esperar(ESPERA_VERIFICACION_OK);
        if (falloProgramado) return;
        marcarPasoHecho(0);

        // Paso 2: spinner de butacas durante 1.8 s y gancho verde.
        activarPaso(1);
        await esperar(ESPERA_BUTACAS);
        if (falloProgramado) return;
        marcarPasoHecho(1);

        // Paso 3: spinner de entradas durante 1.5 s y gancho verde.
        activarPaso(2);
        await esperar(ESPERA_ENTRADAS);
        if (falloProgramado) return;
        marcarPasoHecho(2);

        // Deja ver los tres ganchos verdes y abre el boleto confirmado.
        await esperar(ESPERA_GANCHOS);
        window.location.href = destinoExito;
    }

    // Muestra el fallo, libera butacas y programa el regreso; sin parámetros; no retorna valor.
    function mostrarFallo() {
        if (falloVisible) return;
        falloVisible = true;
        detenerTimer();

        // Desacelera el video de carrera durante 1.2 s antes de revelar la caída.
        desacelerarVideo();
        window.setTimeout(mostrarEscenaCaida, DURACION_DESACELERACION);

        // Oculta el subtítulo de espera y el cronómetro; muestra el mensaje exacto.
        if (subtitulo) subtitulo.classList.add("oculto");
        if (cajaTimer) cajaTimer.classList.add("oculto");
        if (titulo) titulo.textContent = TITULO_FALLO;
        if (mensajeFallo) mensajeFallo.classList.remove("oculto");

        // Primer paso con X roja; los dos siguientes quedan en gris.
        pasos.forEach((paso, indice) => {
            paso.classList.remove("activo", "hecho");
            paso.classList.add(indice === 0 ? "fallo" : "pendiente");
        });

        // Libera los asientos de inmediato y espera 7 s antes de redirigir.
        liberarAsientos();
        window.setTimeout(() => {
            const destino = "reserva.php" + (datosPago.exhibicion_id ? "?exhibicion_id=" + datosPago.exhibicion_id : "");
            window.location.href = destino;
        }, ESPERA_REDIRECCION);
    }

    // Envía el pago al backend y encadena la secuencia visual; no retorna valor (async).
    async function confirmarPago() {
        if (confirmacionEnviada) return;
        confirmacionEnviada = true;

        if (!datosPago.pago) {
            solicitarFallo();
            return;
        }

        try {
            const respuesta = await fetch("api/compra.php?accion=confirmar", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(datosPago.pago)
            });
            const datos = await respuesta.json();

            if (datos.ok && !falloProgramado) {
                aprobado = true;
                destinoExito = datos.redirigir || "confirmar.php";
                await completarPasosAprobados();
                return;
            }

            solicitarFallo();
        } catch (error) {
            solicitarFallo();
        }
    }

    // Arranca el cronómetro desde los segundos heredados; sin parámetros; no retorna valor.
    function iniciarTimer() {
        pintarTiempo();

        if (segundos <= 0) {
            solicitarFallo();
            return;
        }

        intervalo = setInterval(() => {
            if (segundos > 0) segundos--;
            pintarTiempo();
            if (segundos <= 0) solicitarFallo();
        }, 1000);
    }

    prepararPasosPendientes();
    iniciarTimer();
    confirmarPago();
    conectarImpresion();
});
