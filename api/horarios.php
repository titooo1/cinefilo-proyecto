<?php
/**
 * GET /api/horarios.php?pelicula_id=1&sucursal_id=3&fecha=2026-11-14&formato=2D&audio=SUBTITULADA
 * Devuelve los horarios disponibles de una función (JSON para fetch()).
 * `formato` acepta proyección (2D/3D), la sala especial IMAX (filtra por
 * tipo_sala = 'IMAX') o los valores históricos de audio (SUBTITLE/DOB);
 * `audio` es opcional y filtra por pista de audio.
 */
require_once __DIR__ . '/../php/sesion.php';
require_once __DIR__ . '/../php/consultas.php';

$peliculaId = filter_input(INPUT_GET, 'pelicula_id', FILTER_VALIDATE_INT);
$sucursalId = filter_input(INPUT_GET, 'sucursal_id', FILTER_VALIDATE_INT);
$fecha      = (string) ($_GET['fecha'] ?? '');
$formato    = (string) ($_GET['formato'] ?? '');
$audio      = (string) ($_GET['audio'] ?? '');

if (!$peliculaId || !$sucursalId) {
    responderJson(['ok' => false, 'mensaje' => 'Parámetros inválidos.'], 400);
}

$fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
if ($fechaObj === false || $fechaObj->format('Y-m-d') !== $fecha || $fecha < date('Y-m-d')) {
    responderJson(['ok' => false, 'mensaje' => 'Fecha no válida.'], 400);
}

// Opción de visualización: proyección (2D/3D), sala IMAX o audio histórico.
if (!in_array($formato, ['2D', '3D', 'IMAX'], true) && normalizarAudio($formato) === '') {
    responderJson(['ok' => false, 'mensaje' => 'Formato no válido.'], 400);
}

if ($audio !== '' && normalizarAudio($audio) === '') {
    responderJson(['ok' => false, 'mensaje' => 'Audio no válido.'], 400);
}

$horarios = horariosDisponibles((int) $peliculaId, (int) $sucursalId, $fecha, $formato, $audio);

responderJson([
    'ok'       => true,
    'horarios' => $horarios,
]);
