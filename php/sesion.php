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

/** Usuario autenticado en la sesión actual (o null). */
function usuarioSesion(): ?array
{
    $usuario = $_SESSION['usuario'] ?? null;

    // Blindaje de integridad: si la sesión guardó un string u otro tipo
    // (datos heredados de una versión anterior), no se puede devolver como
    // ?array y PHP lanzaría un TypeError fatal. Se descarta y se trata como
    // invitado.
    if (!is_array($usuario)) {
        unset($_SESSION['usuario']);
        return null;
    }

    return $usuario;
}

/** Regenera el ID de sesión e inicia la sesión del usuario. */
function iniciarSesionUsuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id_cliente'],
        'nombre' => $usuario['nombre'],
        'correo' => $usuario['correo'],
    ];
}

/** Cierra y destruye la sesión actual. */
function cerrarSesionUsuario(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

/** Responde un JSON limpio y finaliza la petición. */
function responderJson(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Lee el cuerpo JSON de la petición (con respaldo en $_POST). */
function cuerpoJson(): array
{
    $crudo = file_get_contents('php://input');
    if ($crudo === false || $crudo === '') {
        return [];
    }

    $datos = json_decode($crudo, true);
    return is_array($datos) ? $datos : [];
}

/** Exige usuario autenticado en un endpoint JSON (401 si no hay sesión). */
function exigirUsuarioApi(): array
{
    $usuario = usuarioSesion();
    if ($usuario === null) {
        responderJson(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], 401);
    }
    return $usuario;
}

/** Exige sesión en una vista HTML (redirige al inicio de sesión). */
function exigirSesionVista(string $destino = 'perfil.php'): void
{
    if (usuarioSesion() === null) {
        header('Location: registro.php?mode=login&redirigir=' . urlencode($destino));
        exit;
    }
}
