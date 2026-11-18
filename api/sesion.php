<?php
/**
 * GET /api/sesion.php
 * Valida la sesión actual y devuelve el usuario autenticado (JSON).
 */
require_once __DIR__ . '/../php/sesion.php';

$usuario = usuarioSesion();

responderJson([
    'ok'           => true,
    'autenticado'  => $usuario !== null,
    'usuario'      => $usuario,
]);
