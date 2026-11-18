<?php
/**
 * Bloqueo temporal de asientos: 7 minutos entre la selección y el pago.
 *
 * Cuando api/orden.php guarda la orden, los asientos pasan a la tabla
 * `reserva` con estado 'PENDIENTE', el token de la sesión y `expira_en` a 7
 * minutos (el mismo tiempo que el temporizador de js/pago.js). El bloqueo se
 * convierte en 'CONFIRMADA' al pagar, y se borra al instante si el cliente
 * pulsa REGRESAR / cancela o si el plazo vence.
 *
 * Estados de `reserva`:
 *   PENDIENTE  -> bloqueo temporal (id_boleto NULL, con sesion_bloqueo y expira_en)
 *   CONFIRMADA -> boleto pagado (id_boleto con valor, expira_en NULL)
 */
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/consultas.php';

/** Minutos que dura el bloqueo (idéntico al temporizador de la pasarela). */
const CINEFILO_BLOQUEO_MINUTOS = 7;

/** Token estable de la sesión: identifica los bloqueos de este navegador. */
function tokenBloqueo(): string
{
    if (empty($_SESSION['bloqueo_token'])) {
        $_SESSION['bloqueo_token'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['bloqueo_token'];
}

/** Borra todos los bloqueos que tenga esta sesión (en cualquier función). */
function liberarBloqueosSesion(): void
{
    $stmt = conexion()->prepare("DELETE FROM reserva WHERE estado = 'PENDIENTE' AND sesion_bloqueo = ?");
    $stmt->execute([tokenBloqueo()]);
}

/**
 * Bloquea los asientos de una función durante CINEFILO_BLOQUEO_MINUTOS.
 *
 * Antes de insertar se sueltan los bloqueos vencidos (los liberan al instante
 * para el resto) y los que ya tuviera esta sesión en otra función.
 *
 * @param array<string, int> $idPorCodigo mapa 'D15' => id_asiento de la sala
 * @param array<string>      $codigos     códigos elegidos ('D15', 'H4', ...)
 * @return bool false si alguno ya estaba tomado (no se bloquea ninguno)
 */
function bloquearAsientos(int $idExhibicion, array $idPorCodigo, array $codigos): bool
{
    foreach ($codigos as $codigo) {
        if (empty($idPorCodigo[$codigo])) {
            return false;
        }
    }

    liberarBloqueosExpirados($idExhibicion);
    liberarBloqueosSesion();

    $db     = conexion();
    $token  = tokenBloqueo();
    $expira = date('Y-m-d H:i:s', time() + CINEFILO_BLOQUEO_MINUTOS * 60);

    try {
        $db->beginTransaction();
        $stmt = $db->prepare(
            "INSERT INTO reserva (id_boleto, id_asiento, id_exhibicion, estado, sesion_bloqueo, expira_en)
             VALUES (NULL, ?, ?, 'PENDIENTE', ?, ?)"
        );
        foreach ($codigos as $codigo) {
            $stmt->execute([(int) $idPorCodigo[$codigo], $idExhibicion, $token, $expira]);
        }
        $db->commit();
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        // 23000 = la restricción UNIQUE detectó que otro cliente tomó un asiento.
        if ($e->getCode() === '23000') {
            return false;
        }
        throw $e;
    }

    return true;
}

/**
 * ¿Sigue vigente el bloqueo temporal de la orden en curso?
 * Se exige que cada asiento de la orden tenga un bloqueo PENDIENTE propio y
 * no vencido; si falta alguno, el plazo de 7 minutos se dio por perdido.
 */
function bloqueoOrdenVigente(array $orden): bool
{
    $idExhibicion = (int) ($orden['exhibicion_id'] ?? 0);
    $codigos      = is_array($orden['asientos'] ?? null) ? array_values($orden['asientos']) : [];

    if ($idExhibicion <= 0 || count($codigos) === 0) {
        return false;
    }

    $stmt = conexion()->prepare(
        "SELECT COUNT(*) FROM reserva r
         INNER JOIN asiento a ON a.id_asiento = r.id_asiento
         WHERE r.id_exhibicion = ?
           AND r.estado = 'PENDIENTE'
           AND r.sesion_bloqueo = ?
           AND r.expira_en > NOW()
           AND a.fila = ?
           AND a.columna = ?"
    );

    $token = tokenBloqueo();
    foreach ($codigos as $codigo) {
        $codigo = strtoupper(trim((string) $codigo));
        if (strlen($codigo) < 2) {
            return false;
        }
        $stmt->execute([$idExhibicion, $token, $codigo[0], (int) substr($codigo, 1)]);
        if ((int) $stmt->fetchColumn() !== 1) {
            return false;
        }
    }

    return true;
}

/** Suelta el bloqueo temporal de esta sesión y borra la orden en curso. */
function liberarOrdenEnCurso(): void
{
    liberarBloqueosSesion();
    unset($_SESSION['orden']);
}
