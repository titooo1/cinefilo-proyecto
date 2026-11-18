<?php
/**
 * Lógica de negocio pura: sin base de datos, sin sesión, sin HTML.
 * Totalmente apta para pruebas unitarias (tests/unitarias.php).
 */

/** Etiquetas de cada tipo de entrada (texto del ticket). */
function etiquetasBoletos(): array
{
    return [
        'adulto' => 'General Adulto',
        'nino'   => 'Niño',
        'tercera' => 'Tercera Edad',
        'discap' => 'Discapacidad',
    ];
}

/** Suma total de boletos de una selección. */
function contarBoletos(array $cantidades): int
{
    $total = 0;
    foreach ($cantidades as $cantidad) {
        $total += max(0, (int) $cantidad);
    }
    return $total;
}

/**
 * Valida las cantidades de boletos: solo claves válidas,
 * enteros no negativos y al menos un boleto.
 */
function validarCantidades(array $cantidades): bool
{
    $permitidos = ['adulto', 'nino', 'tercera', 'discap'];
    $suma = 0;

    foreach ($cantidades as $tipo => $cantidad) {
        if (!in_array($tipo, $permitidos, true)) {
            return false;
        }
        if (!is_numeric($cantidad)) {
            return false;
        }
        $entero = (int) $cantidad;
        if ($entero < 0 || (string) $entero !== (string) $cantidad) {
            return false;
        }
        $suma += $entero;
    }

    return $suma >= 1;
}

/**
 * Cálculo único y autoritativo de montos (el servidor es la única fuente).
 *
 * @return array{boletos:int,boletos_monto:float,cargo:float,descuento:float,subtotal:float,itbms:float,total:float}
 */
function calcularTotales(array $cantidades, array $precios, float $cargoServicio, float $descuento = 0.0, float $itbms = 0.07): array
{
    $montoBoletos = 0.0;
    foreach ($cantidades as $tipo => $cantidad) {
        $cantidad = max(0, (int) $cantidad);
        $precio = (float) ($precios[$tipo] ?? 0.0);
        $montoBoletos += $cantidad * $precio;
    }

    $totalBoletos = contarBoletos($cantidades);
    $cargo = $totalBoletos * $cargoServicio;

    // El descuento no puede superar lo cobrado.
    $descuento = min(max(0.0, (float) $descuento), $montoBoletos + $cargo);

    $base = $montoBoletos + $cargo - $descuento;
    $impuesto = round($base * $itbms, 2);

    return [
        'boletos'       => $totalBoletos,
        'boletos_monto' => round($montoBoletos, 2),
        'cargo'         => round($cargo, 2),
        'descuento'     => round($descuento, 2),
        'subtotal'      => round($base, 2),
        'itbms'         => $impuesto,
        'total'         => round($base + $impuesto, 2),
    ];
}

/** Código de reserva con el formato del diseño: CF-2026-9841. */
function generarCodigoReserva(?DateTimeInterface $fecha = null): string
{
    $fecha = $fecha ?? new DateTimeImmutable();
    return sprintf('CF-%s-%04d', $fecha->format('Y'), random_int(1, 9999));
}

/** CinePoints ganados: +15 por boleto con tarjeta, +20 con Yappy. */
function puntosGanados(int $boletos, string $metodo): int
{
    $porBoleto = $metodo === 'yappy' ? 20 : 15;
    return max(0, $boletos) * $porBoleto;
}

/** Etiqueta legible del formato de proyección de la función (2D / 3D). */
function etiquetaFormato(string $formato): string
{
    $formato = strtoupper(trim($formato));
    return in_array($formato, ['2D', '3D'], true) ? $formato : '2D';
}

/** Etiqueta legible de la pista de audio/idioma de la función. */
function etiquetaAudio(string $audio): string
{
    $etiquetas = [
        'DOBLADA'     => 'Doblada',
        'SUBTITULADA' => 'Subtitulada',
        'ORIGINAL'    => 'Idioma Original',
    ];

    return $etiquetas[strtoupper(trim($audio))] ?? 'Subtitulada';
}

/** Etiqueta completa de la función (proyección + audio) para tickets y confirmaciones. */
function etiquetaFuncion(string $formato, string $audio): string
{
    return etiquetaFormato($formato) . ' · ' . etiquetaAudio($audio);
}

/**
 * Normaliza valores históricos/alias de audio a los valores de la BD
 * ('DOB' y 'SUBTITLE' fueron los nombres antiguos). Vacío si no es audio.
 */
function normalizarAudio(string $audio): string
{
    $alias = [
        'DOB'         => 'DOBLADA',
        'DOBLADA'     => 'DOBLADA',
        'SUBTITLE'    => 'SUBTITULADA',
        'SUBTITULADA' => 'SUBTITULADA',
        'ORIGINAL'    => 'ORIGINAL',
    ];

    return $alias[strtoupper(trim($audio))] ?? '';
}

/** '15:50:00' -> '03:50 p. m.' (o '3:50 p. m.' sin relleno). */
function horaEn12Horas(string $horario, bool $rellenar = true): string
{
    $partes = explode(':', substr($horario, 0, 5));
    $hora = (int) $partes[0];
    $minuto = (int) ($partes[1] ?? 0);

    $sufijo = $hora >= 12 ? 'p. m.' : 'a. m.';
    $hora12 = $hora % 12;
    if ($hora12 === 0) {
        $hora12 = 12;
    }

    return sprintf($rellenar ? '%02d:%02d %s' : '%d:%02d %s', $hora12, $minuto, $sufijo);
}

/** Abreviatura de día en minúsculas: 'jue'. */
function diaAbreviatura(string $fecha): string
{
    $abrev = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    return $abrev[(int) date('w', strtotime($fecha))];
}

/** Nombre completo del día en minúsculas: 'sábado'. */
function diaLargo(string $fecha): string
{
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    return $dias[(int) date('w', strtotime($fecha))];
}

/** '2026-11-14' -> '14/11/2026'. */
function fechaSlash(string $fecha): string
{
    return date('d/m/Y', strtotime($fecha));
}

/** '2026-10-03' -> 'Sáb 3 Oct 2026'. */
function fechaCortaEspanol(string $fecha): string
{
    $abrev = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $ts = strtotime($fecha);

    return sprintf(
        '%s %d %s %s',
        $abrev[(int) date('w', $ts)],
        (int) date('j', $ts),
        $meses[(int) date('n', $ts) - 1],
        date('Y', $ts)
    );
}

/** Etiqueta del banner de reserva: 'sábado, 14/11/2026 03:50 p. m.'. */
function fechaEtiquetaBanner(string $fecha, string $horario): string
{
    return diaLargo($fecha) . ', ' . fechaSlash($fecha) . ' ' . horaEn12Horas($horario, true);
}

/** 95 minutos -> '1:35'. */
function duracionEnHoras(int $minutos): string
{
    $minutos = max(0, $minutos);
    return sprintf('%d:%02d', intdiv($minutos, 60), $minutos % 60);
}

/**
 * Destino de redirección seguro (evita open redirect):
 * solo se permiten las páginas locales del proyecto.
 */
function destinoSeguro(?string $destino, string $porDefecto = 'index.php'): string
{
    if ($destino === null || $destino === '') {
        return $porDefecto;
    }

    $permitidos = ['index.php', 'detalle.php', 'reserva.php', 'registro.php', 'pago.php', 'confirmar.php', 'perfil.php'];
    $partes = parse_url($destino);
    $ruta = is_array($partes) ? basename((string) ($partes['path'] ?? '')) : '';

    if (!in_array($ruta, $permitidos, true)) {
        return $porDefecto;
    }

    // Se conserva la ruta normalizada y su query (p. ej. exhibicion_id).
    $consulta = isset($partes['query']) && $partes['query'] !== '' ? '?' . $partes['query'] : '';
    return $ruta . $consulta;
}
