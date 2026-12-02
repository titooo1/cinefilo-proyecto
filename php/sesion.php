<?php
/**
 * Control de sesiones y utilidades de respuesta JSON para los endpoints /api.
 */
require_once __DIR__ . '/logica.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Devuelve el usuario autenticado o null; sin parámetros; retorna array con id/nombre/correo.
function usuarioSesion(): ?array
{
    $usuario = $_SESSION['usuario'] ?? null;

    // Blindaje de integridad: datos heredados que no sean array se descartan.
    if (!is_array($usuario)) {
        unset($_SESSION['usuario']);
        return null;
    }

    return $usuario;
}

// Inicia la sesión del usuario; recibe fila de cliente; no retorna valor.
function iniciarSesionUsuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id_cliente'],
        'nombre' => $usuario['nombre'],
        'correo' => $usuario['correo'],
    ];
}

// Cierra y destruye la sesión actual; sin parámetros; no retorna valor.
function cerrarSesionUsuario(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

// Responde JSON y finaliza la petición; recibe datos y código HTTP; no retorna valor.
function responderJson(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Lee el cuerpo JSON de la petición; sin parámetros; retorna array (vacío si no hay JSON válido).
function cuerpoJson(): array
{
    $crudo = file_get_contents('php://input');
    if ($crudo === false || $crudo === '') {
        return [];
    }

    $datos = json_decode($crudo, true);
    return is_array($datos) ? $datos : [];
}

// Exige usuario autenticado en un endpoint; sin parámetros; retorna el usuario o responde 401.
function exigirUsuarioApi(): array
{
    $usuario = usuarioSesion();
    if ($usuario === null) {
        responderJson(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], 401);
    }
    return $usuario;
}

// Exige sesión en una vista HTML; recibe destino; redirige al login si no hay sesión.
function exigirSesionVista(string $destino = 'perfil.php'): void
{
    if (usuarioSesion() === null) {
        header('Location: registro.php?mode=login&redirigir=' . urlencode($destino));
        exit;
    }
}
