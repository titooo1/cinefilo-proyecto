<?php
/**
 * PRUEBAS UNITARIAS - Lógica pura de php/logica.php (sin base de datos).
 * Ejecutar:  C:\xampp\php\php.exe tests\unitarias.php
 * Código de salida 0 = todo OK; 1 = hay fallos.
 */

require __DIR__ . '/../php/logica.php';

$comprobaciones = 0;
$fallos = 0;

function comprobar(string $descripcion, $esperado, $obtenido): void
{
    global $comprobaciones, $fallos;
    $comprobaciones++;

    if ($esperado === $obtenido) {
        echo "  [OK] {$descripcion}\n";
        return;
    }

    $fallos++;
    echo "  [FALLO] {$descripcion}\n"
        . "          esperado: " . var_export($esperado, true) . "\n"
        . "          obtenido: " . var_export($obtenido, true) . "\n";
}

echo "== logica.php ==\n";

// --- contarBoletos / validarCantidades ---
comprobar('Suma de boletos', 4, contarBoletos(['adulto' => 2, 'nino' => 1, 'tercera' => 1, 'discap' => 0]));
comprobar('Selección válida', true, validarCantidades(['adulto' => 1]));
comprobar('Sin boletos es inválido', false, validarCantidades([]));
comprobar('Cantidad negativa es inválida', false, validarCantidades(['adulto' => -1]));
comprobar('Clave desconocida es inválida', false, validarCantidades(['vip' => 1]));
comprobar('Cantidad decimal es inválida', false, validarCantidades(['adulto' => 1.5]));
comprobar('Cadena numérica entera es válida', true, validarCantidades(['adulto' => '2', 'nino' => 0]));

// --- calcularTotales: caso exacto del diseño ($6.50 + $0.40 -> $7.38) ---
$totales = calcularTotales(['adulto' => 1], ['adulto' => 6.50], 0.40);
comprobar('Monto de boletos', 6.50, $totales['boletos_monto']);
comprobar('Cargo por servicio', 0.40, $totales['cargo']);
comprobar('Subtotal (sin ITBMS)', 6.90, $totales['subtotal']);
comprobar('ITBMS 7%', 0.48, $totales['itbms']);
comprobar('Total', 7.38, $totales['total']);

// --- Totales con cupón de $0.65 (CINE2026) ---
$conCupon = calcularTotales(['adulto' => 1], ['adulto' => 6.50], 0.40, 0.65);
comprobar('Descuento con cupón', 0.65, $conCupon['descuento']);
comprobar('Subtotal con cupón', 6.25, $conCupon['subtotal']);
comprobar('Total con cupón', 6.69, $conCupon['total']);

// --- El descuento nunca supera lo cobrado ---
$tope = calcularTotales(['adulto' => 1], ['adulto' => 6.50], 0.40, 99.0);
comprobar('Descuento acotado al cobro', 6.90, $tope['descuento']);
comprobar('Total mínimo en cero', 0.0, $tope['total']);

// --- Varios boletos (2 adultos Premium + cargo doble) ---
$varios = calcularTotales(['adulto' => 2], ['adulto' => 6.50], 0.40);
comprobar('2 boletos: monto', 13.00, $varios['boletos_monto']);
comprobar('2 boletos: cargo', 0.80, $varios['cargo']);
comprobar('2 boletos: total', 14.77, $varios['total']); // 13.80 + 7% (0.966 -> 0.97)

// --- CinePoints ---
comprobar('Puntos con tarjeta (4 boletos)', 60, puntosGanados(4, 'tarjeta'));
comprobar('Puntos con Yappy (4 boletos)', 80, puntosGanados(4, 'yappy'));
comprobar('Puntos sin boletos', 0, puntosGanados(0, 'tarjeta'));

// --- Código de reserva ---
$codigo = generarCodigoReserva();
comprobar('Formato de código CF-AAAA-0000', 1, preg_match('/^CF-\d{4}-\d{4}$/', $codigo));

// --- Hora en 12 horas (formato del diseño) ---
comprobar('15:50 con relleno', '03:50 p. m.', horaEn12Horas('15:50:00', true));
comprobar('15:50 sin relleno', '3:50 p. m.', horaEn12Horas('15:50:00', false));
comprobar('09:00 sin relleno', '9:00 a. m.', horaEn12Horas('09:00:00', false));
comprobar('22:30 sin relleno', '10:30 p. m.', horaEn12Horas('22:30:00', false));
comprobar('12:00 mediodía', '12:00 p. m.', horaEn12Horas('12:00:00', false));
comprobar('00:00 medianoche', '12:00 a. m.', horaEn12Horas('00:00:00', false));

// --- Fechas en español ---
comprobar('Día abreviado', 'jue', diaAbreviatura('2026-10-08'));
comprobar('Día largo', 'sábado', diaLargo('2026-10-03'));
comprobar('Fecha con barras', '08/10/2026', fechaSlash('2026-10-08'));
comprobar('Fecha corta (confirmar)', 'Sáb 3 Oct 2026', fechaCortaEspanol('2026-10-03'));
comprobar(
    'Etiqueta del banner (reserva)',
    'sábado, 03/10/2026 03:50 p. m.',
    fechaEtiquetaBanner('2026-10-03', '15:50:00')
);

// --- Formato de proyección y audio (ejes separados) ---
comprobar('95 minutos a horas', '1:35', duracionEnHoras(95));
comprobar('Proyección 2D', '2D', etiquetaFormato('2D'));
comprobar('Proyección 3D', '3D', etiquetaFormato('3D'));
comprobar('Proyección no válida usa 2D', '2D', etiquetaFormato('IMAX'));
comprobar('Audio doblada', 'Doblada', etiquetaAudio('DOBLADA'));
comprobar('Audio subtitulada', 'Subtitulada', etiquetaAudio('SUBTITULADA'));
comprobar('Audio idioma original', 'Idioma Original', etiquetaAudio('ORIGINAL'));
comprobar('Función completa', '2D · Subtitulada', etiquetaFuncion('2D', 'SUBTITULADA'));
comprobar('Alias histórico SUBTITLE', 'SUBTITULADA', normalizarAudio('SUBTITLE'));
comprobar('Alias histórico DOB', 'DOBLADA', normalizarAudio('DOB'));
comprobar('Valor de sala no es audio', '', normalizarAudio('IMAX'));

// --- Redirecciones seguras ---
comprobar('Destino permitido', 'perfil.php', destinoSeguro('perfil.php', 'index.php'));
comprobar('Destino nulo usa el por defecto', 'index.php', destinoSeguro(null, 'index.php'));
comprobar('Destino externo bloqueado', 'index.php', destinoSeguro('https://evil.example/com', 'index.php'));
comprobar('Ruta con directorio se acepta', 'pago.php', destinoSeguro('../pago.php', 'index.php'));
comprobar('Query string conservado', 'reserva.php?exhibicion_id=5', destinoSeguro('reserva.php?exhibicion_id=5', 'index.php'));

// --- Etiquetas de boletos (texto del ticket) ---
$etiquetas = etiquetasBoletos();
comprobar('Etiqueta adulto en ticket', 'General Adulto', $etiquetas['adulto']);
comprobar('Etiqueta en minúsculas (confirmar)', 'general adulto', mb_strtolower($etiquetas['adulto']));

echo "\nResultado: {$comprobaciones} comprobaciones, {$fallos} fallos.\n";
exit($fallos === 0 ? 0 : 1);
