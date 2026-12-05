<?php
/**
 * Lógica de negocio pura: sin base de datos, sin sesión, sin HTML.
 * Totalmente apta para pruebas unitarias (tests/CinefiloUnitTest.php).
 */

// Devuelve las etiquetas legibles de cada tipo de boleto; sin parámetros; retorna array<string,string>.
function etiquetasBoletos(): array
{
    return [
        'adulto' => 'General Adulto',
        'nino'   => 'Niño',
        'tercera' => 'Tercera Edad',
        'discap' => 'Discapacidad',
    ];
}

// Suma las cantidades de boletos; recibe array de cantidades; retorna el total entero.
function contarBoletos(array $cantidades): int
{
    $total = 0;
    foreach ($cantidades as $cantidad) {
        $total += max(0, (int) $cantidad);
    }
    return $total;
}

// Valida claves permitidas y enteros no negativos con al menos un boleto; recibe cantidades; retorna bool.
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

// Cálculo autoritativo de montos; recibe cantidades, precios, cargo, descuento e ITBMS; retorna array de totales.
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

// Construye el mapa de precios de una exhibición; recibe la fila con importes; retorna array tipo=>precio.
function preciosDeExhibicion(array $exhibicion): array
{
    return [
        'adulto'  => (float) ($exhibicion['importe_adultos'] ?? 0.0),
        'nino'    => (float) ($exhibicion['importe_ninos'] ?? 0.0),
        'tercera' => (float) ($exhibicion['importe_terceraedad'] ?? 0.0),
        'discap'  => (float) ($exhibicion['importe_discapacidad'] ?? 0.0),
    ];
}

// Genera un código de reserva con formato CF-AAAA-9999; recibe fecha opcional; retorna string.
function generarCodigoReserva(?DateTimeInterface $fecha = null): string
{
    $fecha = $fecha ?? new DateTimeImmutable();
    return sprintf('CF-%s-%04d', $fecha->format('Y'), random_int(1, 9999));
}

// Calcula CinePoints ganados; recibe número de boletos y método; retorna puntos enteros.
function puntosGanados(int $boletos, string $metodo): int
{
    $porBoleto = $metodo === 'yappy' ? 20 : 15;
    return max(0, $boletos) * $porBoleto;
}

// Normaliza la proyección a 2D/3D/IMAX; recibe formato; retorna la etiqueta válida.
function etiquetaFormato(string $formato): string
{
    $formato = strtoupper(trim($formato));
    return in_array($formato, ['2D', '3D', 'IMAX'], true) ? $formato : '2D';
}

// Compone la sala con su formato y audio reales; recibe ambos valores; retorna "Sala IMAX · Subtitulada".
function etiquetaSala(string $formato, string $audio): string
{
    return 'Sala ' . etiquetaFormato($formato) . ' · ' . etiquetaAudio($audio);
}

// Traduce la pista de audio a texto legible; recibe audio; retorna etiqueta.
function etiquetaAudio(string $audio): string
{
    $etiquetas = [
        'DOBLADA'     => 'Doblada',
        'SUBTITULADA' => 'Subtitulada',
        'ORIGINAL'    => 'Idioma Original',
    ];

    return $etiquetas[strtoupper(trim($audio))] ?? 'Subtitulada';
}

// Combina proyección y audio en una etiqueta; recibe ambos valores; retorna string.
function etiquetaFuncion(string $formato, string $audio): string
{
    return etiquetaFormato($formato) . ' · ' . etiquetaAudio($audio);
}

// Normaliza alias históricos de audio a los valores de la BD; recibe audio; retorna valor válido o ''.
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

// Convierte una hora 24h a 12h; recibe horario y si rellenar con cero; retorna string.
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

// Abreviatura del día en minúsculas; recibe fecha; retorna 'jue'.
function diaAbreviatura(string $fecha): string
{
    $abrev = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    return $abrev[(int) date('w', strtotime($fecha))];
}

// Nombre completo del día en minúsculas; recibe fecha; retorna 'sábado'.
function diaLargo(string $fecha): string
{
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    return $dias[(int) date('w', strtotime($fecha))];
}

// Formatea una fecha como dd/mm/aaaa; recibe fecha; retorna string.
function fechaSlash(string $fecha): string
{
    return date('d/m/Y', strtotime($fecha));
}

// Formatea una fecha como 'Sáb 3 Oct 2026'; recibe fecha; retorna string.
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

// Etiqueta del banner de reserva; recibe fecha y horario; retorna 'sábado, 14/11/2026 03:50 p. m.'.
function fechaEtiquetaBanner(string $fecha, string $horario): string
{
    return diaLargo($fecha) . ', ' . fechaSlash($fecha) . ' ' . horaEn12Horas($horario, true);
}

// Convierte minutos a horas:minutos; recibe minutos; retorna '1:35'.
function duracionEnHoras(int $minutos): string
{
    $minutos = max(0, $minutos);
    return sprintf('%d:%02d', intdiv($minutos, 60), $minutos % 60);
}

// Valida un correo electrónico y su longitud; recibe correo; retorna bool.
function esCorreoValido(string $correo): bool
{
    return filter_var($correo, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($correo) <= 100;
}

// Valida la contraseña mínima del registro; recibe clave; retorna bool (8 caracteres o más).
function contrasenaValida(string $clave): bool
{
    return mb_strlen($clave) >= 8;
}

// Valida los datos de registro; recibe nombre, correo, clave y confirmación; retorna lista de errores.
function validarRegistro(string $nombre, string $correo, string $clave, string $confirmar): array
{
    $errores = [];

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
        $errores[] = 'Ingresa tu nombre completo.';
    }
    if (!esCorreoValido($correo)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if (!contrasenaValida($clave)) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($clave !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden. Verifica ambos campos.';
    }

    return $errores;
}

// Algoritmo de Luhn; recibe solo dígitos; retorna true si el dígito de control es válido.
function algoritmoLuhn(string $numero): bool
{
    if ($numero === '' || !ctype_digit($numero)) {
        return false;
    }

    $suma = 0;
    $doble = false;
    for ($i = strlen($numero) - 1; $i >= 0; $i--) {
        $digito = (int) $numero[$i];
        if ($doble) {
            $digito *= 2;
            if ($digito > 9) {
                $digito -= 9;
            }
        }
        $suma += $digito;
        $doble = !$doble;
    }

    return $suma % 10 === 0;
}

// Valida un celular Yappy panameño; recibe número; retorna true si son 8 dígitos y empieza con 6.
function esYappyValido(string $numero): bool
{
    return preg_match('/^6\d{7}$/', $numero) === 1;
}

// Valida la forma de pago (tarjeta o Yappy); recibe método, número, vencimiento y CVV; retorna error o null.
function validarFormaPago(string $metodo, string $numero, string $vencimiento, string $cvv): ?string
{
    if ($metodo === 'yappy') {
        return esYappyValido($numero)
            ? null
            : 'Número de celular inválido. Ingresa un número válido.';
    }

    if (strlen($numero) < 15 || strlen($numero) > 16) {
        return 'Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.';
    }
    if (!algoritmoLuhn($numero)) {
        return 'Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.';
    }
    if (preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $vencimiento) !== 1) {
        return 'Fecha de vencimiento inválida o tarjeta vencida.';
    }
    [$mes, $anio] = explode('/', $vencimiento);
    if (time() >= mktime(0, 0, 0, (int) $mes + 1, 1, 2000 + (int) $anio)) {
        return 'Fecha de vencimiento inválida o tarjeta vencida.';
    }
    if (preg_match('/^\d{3,4}$/', $cvv) !== 1) {
        return 'Código de seguridad (CVV) inválido.';
    }

    return null;
}

// Simula la autorización de pago (Spreedly Sandbox para tarjetas / simulador local para Yappy); recibe método y número; retorna array ok/mensaje.
function simularAutorizacionPago(string $metodo, string $numero): array
{
    if ($metodo === 'tarjeta') {
        if ($numero === '4000000000000002') {
            return ['ok' => false, 'mensaje' => 'Fondos insuficientes. Intenta con otra tarjeta.'];
        }
        if ($numero === '4000000000009995') {
            return ['ok' => false, 'mensaje' => 'Pago rechazado por el banco emisor. Usa otra tarjeta o método.'];
        }
        return ['ok' => true, 'mensaje' => 'Pago aprobado.'];
    }

    if ($numero === '60000002') {
        return ['ok' => false, 'mensaje' => 'Saldo insuficiente en tu cuenta Yappy.'];
    }
    if ($numero === '60000000') {
        return ['ok' => false, 'mensaje' => 'No se confirmó el pago en Yappy a tiempo. Inténtalo de nuevo.'];
    }

    return ['ok' => true, 'mensaje' => 'Pago confirmado en Yappy.'];
}

// Destino de redirección seguro; recibe destino y valor por defecto; retorna una ruta local permitida.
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
