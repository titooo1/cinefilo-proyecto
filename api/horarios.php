<?php
// Endpoint JSON que retorna los horarios disponibles según película, sucursal y fecha.
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../php/conexion.php';

// Lee y sanea los parámetros GET de búsqueda; no recibe argumentos; retorna arreglo asociativo.
function leerParametrosHorarios(): array
{
    $peliculaId = isset($_GET['pelicula']) ? (int) $_GET['pelicula'] : 0;
    $sucursalId = isset($_GET['sucursal']) ? (int) $_GET['sucursal'] : 0;
    $fecha      = isset($_GET['fecha']) ? trim((string) $_GET['fecha']) : date('Y-m-d');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        $fecha = date('Y-m-d');
    }

    return [
        'pelicula' => $peliculaId,
        'sucursal' => $sucursalId,
        'fecha'    => $fecha,
    ];
}

// Consulta las exhibiciones vigentes en MySQL; recibe PDO, IDs y fecha; retorna lista de horarios.
function obtenerHorariosPorFiltro(PDO $pdo, int $peliculaId, int $sucursalId, string $fecha): array
{
    $sql = "SELECT
                e.id AS exhibicion_id,
                TIME_FORMAT(e.hora, '%H:%i') AS hora,
                e.formato,
                e.idioma,
                s.nombre AS sala
            FROM exhibicion e
            INNER JOIN sala s ON s.id = e.sala_id
            WHERE e.pelicula_id = :pelicula
              AND s.sucursal_id = :sucursal
              AND e.fecha = :fecha
              AND s.activa = 1
              AND (e.fecha > CURDATE() OR (e.fecha = CURDATE() AND e.hora >= CURTIME()))
            ORDER BY e.hora ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':pelicula' => $peliculaId,
        ':sucursal' => $sucursalId,
        ':fecha'    => $fecha,
    ]);

    return $stmt->fetchAll();
}

try {
    $filtros = leerParametrosHorarios();

    if ($filtros['pelicula'] <= 0 || $filtros['sucursal'] <= 0) {
        echo json_encode(['ok' => true, 'horarios' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo      = obtenerConexion();
    $horarios = obtenerHorariosPorFiltro(
        $pdo,
        $filtros['pelicula'],
        $filtros['sucursal'],
        $filtros['fecha']
    );

    echo json_encode(['ok' => true, 'horarios' => $horarios], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno al consultar horarios.'], JSON_UNESCAPED_UNICODE);
}