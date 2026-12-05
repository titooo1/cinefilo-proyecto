<?php
// Endpoint JSON que retorna los horarios disponibles según película, sucursal,
// fecha, formato de proyección y pista de audio.
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../php/consultas.php';

// Lee y sanea los parámetros GET de búsqueda; no recibe argumentos; retorna arreglo asociativo.
function leerParametrosHorarios(): array
{
    // Se aceptan los nombres nuevos (pelicula_id/sucursal_id) y los históricos.
    $peliculaId = (int) ($_GET['pelicula_id'] ?? $_GET['pelicula'] ?? 0);
    $sucursalId = (int) ($_GET['sucursal_id'] ?? $_GET['sucursal'] ?? 0);
    $fecha      = trim((string) ($_GET['fecha'] ?? date('Y-m-d')));
    $formato    = strtoupper(trim((string) ($_GET['formato'] ?? '')));
    $audio      = strtoupper(trim((string) ($_GET['audio'] ?? '')));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        $fecha = date('Y-m-d');
    }

    return [
        'pelicula' => $peliculaId,
        'sucursal' => $sucursalId,
        'fecha'    => $fecha,
        'formato'  => $formato,
        'audio'    => $audio,
    ];
}

try {
    $filtros = leerParametrosHorarios();

    if ($filtros['pelicula'] <= 0 || $filtros['sucursal'] <= 0) {
        echo json_encode(['ok' => true, 'horarios' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $horarios = horariosDisponibles(
        $filtros['pelicula'],
        $filtros['sucursal'],
        $filtros['fecha'],
        $filtros['formato'],
        $filtros['audio']
    );

    echo json_encode(['ok' => true, 'horarios' => $horarios], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno al consultar horarios.'], JSON_UNESCAPED_UNICODE);
}
