<?php
/**
 * Bloqueo temporal de asientos: 7 minutos entre la selección y el pago.
 *
 * Estados de `reserva`:
 *   PENDIENTE  -> bloqueo temporal (id_boleto NULL, con sesion_bloqueo y expira_en)
 *   CONFIRMADA -> boleto pagado (id_boleto con valor, expira_en NULL)
 */
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/consultas.php';

// Minutos que dura el bloqueo (idéntico al temporizador de la pasarela).
const CINEFILO_BLOQUEO_MINUTOS = 7;

// Segundos exactos restantes del bloqueo global; recibe la orden; retorna entero >= 0.
function segundosRestantesOrden(array $orden): int
{
    $inicio = (int) ($orden['creado_en'] ?? 0);
    if ($inicio <= 0) {
        return CINEFILO_BLOQUEO_MINUTOS * 60;
    }

    return max(0, CINEFILO_BLOQUEO_MINUTOS * 60 - (time() - $inicio));
}

// Devuelve el token estable de bloqueo de la sesión; sin parámetros; retorna string de 32 caracteres.
function tokenBloqueo(): string
{
    if (empty($_SESSION['bloqueo_token'])) {
        $_SESSION['bloqueo_token'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['bloqueo_token'];
}

// Borra todos los bloqueos PENDIENTES de esta sesión; sin parámetros; no retorna valor.
function liberarBloqueosSesion(): void
{
    $stmt = conexion()->prepare("DELETE FROM reserva WHERE estado = 'PENDIENTE' AND sesion_bloqueo = ?");
    $stmt->execute([tokenBloqueo()]);
}

// Bloquea asientos durante 7 minutos; recibe exhibición, mapa código=>id y códigos; retorna false si alguno está tomado.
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

// Comprueba que cada asiento de la orden tenga bloqueo propio vigente; recibe orden; retorna bool.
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

// Convierte bloqueos PENDIENTES en CONFIRMADOS; recibe boleto, exhibición e ids de asiento; retorna true si actualizó todos.
function confirmarBloqueos(int $idBoleto, int $idExhibicion, array $idsAsientos): bool
{
    $idsAsientos = array_values(array_unique(array_map('intval', $idsAsientos)));
    if ($idBoleto <= 0 || $idExhibicion <= 0 || count($idsAsientos) === 0) {
        return false;
    }

    liberarBloqueosExpirados($idExhibicion);

    $marcadores = implode(',', array_fill(0, count($idsAsientos), '?'));
    $sql = "UPDATE reserva
               SET id_boleto = ?, estado = 'CONFIRMADA', sesion_bloqueo = NULL, expira_en = NULL
             WHERE id_exhibicion = ?
               AND sesion_bloqueo = ?
               AND estado = 'PENDIENTE'
               AND id_asiento IN ({$marcadores})";

    $params = array_merge([$idBoleto, $idExhibicion, tokenBloqueo()], $idsAsientos);
    $stmt = conexion()->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount() === count($idsAsientos);
}

// Suelta el bloqueo temporal de esta sesión y borra la orden en curso; sin parámetros; no retorna valor.
function liberarOrdenEnCurso(): void
{
    liberarBloqueosSesion();
    unset($_SESSION['orden']);
}
