<?php
/**
 * GET /api/cinepoints.php
 * Saldo de CinePoints y actividad reciente del usuario (JSON para fetch()).
 */
require_once __DIR__ . '/../php/sesion.php';
require_once __DIR__ . '/../php/consultas.php';

$usuario = exigirUsuarioApi();

$cliente = obtenerCliente((int) $usuario['id']);
if ($cliente === null) {
    cerrarSesionUsuario();
    responderJson(['ok' => false, 'mensaje' => 'La sesión ya no es válida.', 'redirigir' => 'registro.php'], 401);
}

responderJson([
    'ok'        => true,
    'puntos'    => (int) $cliente['puntos_saldo'],
    'desde'     => date('M Y', strtotime($cliente['fecha_registro'])),
    'historial' => historialDelCliente((int) $usuario['id']),
]);
