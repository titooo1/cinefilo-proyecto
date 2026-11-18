<?php
/**
 * POST /api/orden.php (JSON)
 * Valida la selección de boletos y asientos contra la base de datos
 * y guarda la orden de compra en la sesión del servidor.
 */
require_once __DIR__ . '/../php/sesion.php';
require_once __DIR__ . '/../php/consultas.php';
require_once __DIR__ . '/../php/logica.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}

$datos        = cuerpoJson();
$exhibicionId = (int) ($datos['exhibicion_id'] ?? 0);
$cantidades   = is_array($datos['cantidades'] ?? null) ? $datos['cantidades'] : [];
$codigos      = is_array($datos['asientos'] ?? null) ? $datos['asientos'] : [];

$exhibicion = $exhibicionId > 0 ? obtenerExhibicion($exhibicionId) : null;
if ($exhibicion === null) {
    responderJson(['ok' => false, 'mensaje' => 'La función seleccionada no existe.'], 404);
}

if (!validarCantidades($cantidades)) {
    responderJson(['ok' => false, 'mensaje' => 'Debes seleccionar al menos un boleto.'], 400);
}

$totalBoletos = contarBoletos($cantidades);
$codigos = array_values(array_unique(array_map(function ($codigo) {
    return strtoupper(trim((string) $codigo));
}, $codigos)));

if (count($codigos) !== $totalBoletos) {
    responderJson(['ok' => false, 'mensaje' => "Debes elegir exactamente {$totalBoletos} asientos."], 400);
}

// Mapa de asientos reales de la sala de la función.
$asientosSala = [];
foreach (asientosDeSala((int) $exhibicion['id_sala']) as $asiento) {
    $asientosSala[$asiento['fila'] . $asiento['columna']] = $asiento;
}
$ocupados = asientosOcupados($exhibicionId);

$validos = [];
foreach ($codigos as $codigo) {
    if (!preg_match('/^([A-K])(\d{1,2})$/', $codigo)) {
        responderJson(['ok' => false, 'mensaje' => "Código de asiento inválido: {$codigo}."], 400);
    }
    if (!isset($asientosSala[$codigo])) {
        responderJson(['ok' => false, 'mensaje' => "El asiento {$codigo} no pertenece a esta sala."], 400);
    }
    if (isset($ocupados[$codigo])) {
        responderJson(['ok' => false, 'mensaje' => "El asiento {$codigo} ya no está disponible."], 409);
    }
    $validos[] = $codigo;
}

// Precios reales del tipo de sala (nunca se confía en el cliente).
$precios = [
    'adulto'  => (float) $exhibicion['importe_adultos'],
    'nino'    => (float) $exhibicion['importe_ninos'],
    'tercera' => (float) $exhibicion['importe_terceraedad'],
    'discap'  => (float) $exhibicion['importe_discapacidad'],
];
$totales = calcularTotales($cantidades, $precios, CINEFILO_CARGO_SERVICIO);

$_SESSION['orden'] = [
    'exhibicion_id' => $exhibicionId,
    'pelicula_id'   => (int) $exhibicion['id_pelicula'],
    'pelicula'      => $exhibicion['nombre_pelicula'],
    'clasificacion' => $exhibicion['clasificacion'],
    'poster'        => $exhibicion['poster'],
    'categoria'     => $exhibicion['categoria'],
    'sucursal'      => $exhibicion['nombre_sucursal'],
    'sala'          => $exhibicion['nombre_sala'],
    'fecha'         => $exhibicion['fecha'],
    'horario'       => $exhibicion['horario'],
    'formato'       => $exhibicion['formato'],
    'audio'         => $exhibicion['audio'],
    'cantidades'    => array_map('intval', $cantidades),
    'precios'       => $precios,
    'asientos'      => $validos,
    'totales'       => $totales,
    'cupon'         => null,
    'creado_en'     => time(),
];

responderJson(['ok' => true, 'mensaje' => 'Orden guardada.', 'redirigir' => 'pago.php']);
