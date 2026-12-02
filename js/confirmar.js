// Confirmación de reserva: los datos ya los pintó confirmar.php desde la
// sesión del servidor; aquí solo se controla la animación de carga,
// el video del Cinefilito y la impresión del boleto.

document.addEventListener("DOMContentLoaded", () => {

    const video = document.getElementById("video-corriendo");
    if (video) {
        const reproducir = video.play();
        if (reproducir && typeof reproducir.catch === "function") reproducir.catch(() => {});

        const fuente = video.querySelector("source");
        // Oculta el video si no carga; sin parámetros; no retorna valor.
        const avisarError = () => {
            console.warn("No se pudo cargar el video de carga en: " + (fuente ? fuente.getAttribute("src") : ""));
            const caja = video.closest(".contenedor-mascota-carga");
            if (caja) caja.style.display = "none";
        };

        video.addEventListener("error", avisarError);
        if (fuente) fuente.addEventListener("error", avisarError);
    }

    const zonaCarga = document.getElementById("zona-carga");
    const zonaResumen = document.getElementById("zona-resumen");
    const pasos = Array.from(document.querySelectorAll("#carga-pasos li"));

    const reducirMovimiento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const DURACION_PASO = reducirMovimiento ? 200 : 1200;

    // Muestra el resumen y oculta la carga; sin parámetros; no retorna valor.
    function mostrarResumen() {
        if (zonaCarga) zonaCarga.classList.add("terminada");
        if (zonaResumen) zonaResumen.classList.add("listo");
        window.scrollTo(0, 0);

        const titulo = document.getElementById("titulo-confirmacion");
        if (titulo) titulo.focus({ preventScroll: true });
    }

    // Ejecuta la animación del paso i; recibe el índice; no retorna valor.
    function ejecutarPaso(i) {
        if (i >= pasos.length) {
            setTimeout(mostrarResumen, reducirMovimiento ? 0 : 400);
            return;
        }

        pasos[i].classList.add("activo");

        setTimeout(() => {
            pasos[i].classList.remove("activo");
            pasos[i].classList.add("hecho");
            ejecutarPaso(i + 1);
        }, DURACION_PASO);
    }

    if (pasos.length) {
        ejecutarPaso(0);
    } else {
        mostrarResumen();
    }

    const btnImprimir = document.getElementById("btn-imprimir");
    if (btnImprimir) {
        btnImprimir.addEventListener("click", () => window.print());
    }
});
