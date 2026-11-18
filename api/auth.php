<?php
/**
 * Endpoints de autenticación (JSON para fetch()):
 *   POST accion=registro  -> crea la cuenta e inicia sesión
 *   POST accion=login     -> inicia sesión
 *   GET  accion=logout    -> cierra sesión y redirige a registro.php?mode=login
 *   POST accion=avatar    -> guarda el personaje del avatar
 */
require_once __DIR__ . '/../php/sesion.php';
require_once __DIR__ . '/../php/consultas.php';

// Acepta tanto ?accion=... (endpoints) como ?action=... (enlaces de vistas).
$accion = (string) ($_REQUEST['accion'] ?? $_REQUEST['action'] ?? '');

switch ($accion) {

    case 'registro': {
        $datos = cuerpoJson();
        if (!$datos) {
            $datos = $_POST;
        }

        $nombre    = trim((string) ($datos['nombre'] ?? ''));
        $correo    = strtolower(trim((string) ($datos['correo'] ?? '')));
        $clave     = (string) ($datos['clave'] ?? '');
        $confirmar = (string) ($datos['confirmar_clave'] ?? '');
        $redirigir = $datos['redirigir'] ?? null;

        $errores = [];
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
            $errores[] = 'Ingresa tu nombre completo.';
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) {
            $errores[] = 'Ingresa un correo electrónico válido.';
        }
        if (mb_strlen($clave) < 8) {
            $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($clave !== $confirmar) {
            $errores[] = 'Las contraseñas no coinciden. Verifica ambos campos.';
        }
        if ($errores) {
            responderJson(['ok' => false, 'mensaje' => implode(' ', $errores)], 400);
        }

        $creado = crearUsuario($nombre, $correo, $clave);
        if (!$creado['ok']) {
            responderJson(['ok' => false, 'mensaje' => $creado['mensaje']], 409);
        }

        $cliente = usuarioPorCorreo($correo);
        iniciarSesionUsuario($cliente);

        responderJson([
            'ok'        => true,
            'mensaje'   => 'Cuenta creada correctamente.',
            'redirigir' => destinoSeguro(is_string($redirigir) ? $redirigir : null, 'perfil.php'),
        ]);
    }

    case 'login': {
        $datos = cuerpoJson();
        if (!$datos) {
            $datos = $_POST;
        }

        $correo    = strtolower(trim((string) ($datos['correo'] ?? '')));
        $clave     = (string) ($datos['clave'] ?? '');
        $redirigir = $datos['redirigir'] ?? null;

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '') {
            responderJson(['ok' => false, 'mensaje' => 'Correo o contraseña incorrectos.'], 401);
        }

        $cliente = usuarioPorCorreo($correo);
        if ($cliente === null || !password_verify($clave, $cliente['password_hash'])) {
            responderJson(['ok' => false, 'mensaje' => 'Correo o contraseña incorrectos.'], 401);
        }

        iniciarSesionUsuario($cliente);

        responderJson([
            'ok'        => true,
            'mensaje'   => 'Sesión iniciada correctamente.',
            'redirigir' => destinoSeguro(is_string($redirigir) ? $redirigir : null, 'index.php'),
        ]);
    }

    case 'logout': {
        cerrarSesionUsuario();

        // Navegación directa desde un botón: redirige; vía fetch: JSON.
        // IMPORTANTE: la petición llega a /api/auth.php, por eso la ruta es
        // relativa al proyecto (../registro.php) y nunca "index.php" (que el
        // navegador resolvería como /api/index.php -> 404).
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            header('Location: ../registro.php?mode=login');
            exit;
        }

        responderJson(['ok' => true, 'mensaje' => 'Sesión cerrada.', 'redirigir' => 'registro.php?mode=login']);
    }

    case 'avatar': {
        exigirUsuarioApi();

        $datos = cuerpoJson();
        if (!$datos) {
            $datos = $_POST;
        }

        $id = (string) ($datos['id'] ?? '');
        if (!preg_match('/^av[1-6]$/', $id)) {
            responderJson(['ok' => false, 'mensaje' => 'Personaje no válido.'], 400);
        }

        $usuario = usuarioSesion();
        actualizarAvatar((int) $usuario['id'], $id);

        responderJson(['ok' => true, 'mensaje' => 'Avatar actualizado.', 'avatar' => $id]);
    }

    default:
        responderJson(['ok' => false, 'mensaje' => 'Acción no válida.'], 400);
}
