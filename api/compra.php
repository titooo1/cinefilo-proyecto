<?php
/**
 * Endpoints de pago (JSON para fetch()):
 *   GET  ?accion=validar-cupon&codigo=CINE2026 -> valida el cupón y recalcula
 *   POST ?accion=confirmar                     -> confirma la compra en una
 *         transacción MySQL y genera la confirmación
 *   POST ?accion=liberar                       -> libera los asientos bloqueados
 *         cuando el pago se rechaza o el tiempo expira
 */
require_once __DIR__ . '/../php/sesion.php';
require_once __DIR__ . '/../php/consultas.php';
require_once __DIR__ . '/../php/logica.php';
require_once __DIR__ . '/../php/bloqueos.php';

$accion = (string) ($_REQUEST['accion'] ?? '');

// ---------------------------------------------------------------------
// Liberación inmediata de asientos bloqueados (pago rechazado o expirado).
// ---------------------------------------------------------------------
if ($accion === 'liberar') {
    $idExhibicion = (int) ($_SESSION['orden']['exhibicion_id'] ?? 0);
    liberarOrdenEnCurso();

    responderJson([
        'ok'        => true,
        'mensaje'   => 'Asientos liberados.',
        'redirigir' => 'reserva.php' . ($idExhibicion > 0 ? '?exhibicion_id=' . $idExhibicion : ''),
    ]);
}

// ---------------------------------------------------------------------
// Validación de cupón (el descuento lo calcula el servidor).
// ---------------------------------------------------------------------
if ($accion === 'validar-cupon') {
    $orden = $_SESSION['orden'] ?? null;
    if ($orden === null) {
        responderJson(['ok' => false, 'mensaje' => 'Tu sesión de compra expiró. Vuelve a seleccionar tus asientos.', 'redirigir' => 'reserva.php'], 409);
    }

    $codigo = strtoupper(trim((string) ($_REQUEST['codigo'] ?? '')));
    if ($codigo === '') {
        responderJson(['ok' => false, 'mensaje' => 'Por favor, ingrese un código de cupón.'], 400);
    }

    $cupon = obtenerCupon($codigo);
    if ($cupon === null) {
        responderJson(['ok' => false, 'mensaje' => 'El código de cupón no es válido o ha expirado.']);
    }

    $descuento = (float) $cupon['descuento'];
    $totales = calcularTotales($orden['cantidades'], $orden['precios'], CINEFILO_CARGO_SERVICIO, $descuento);

    $_SESSION['orden']['cupon'] = ['codigo' => $cupon['codigo'], 'descuento' => $descuento];
    $_SESSION['orden']['totales'] = $totales;

    responderJson([
        'ok'        => true,
        'mensaje'   => '¡Cupón aplicado con éxito!',
        'cupon'     => $cupon['codigo'],
        'descuento' => $descuento,
        'totales'   => $totales,
    ]);
}

// ---------------------------------------------------------------------
// Retiro del cupón: limpia el descuento de la sesión y recalcula.
// ---------------------------------------------------------------------
if ($accion === 'quitar-cupon') {
    $orden = $_SESSION['orden'] ?? null;
    if ($orden === null) {
        responderJson(['ok' => false, 'mensaje' => 'Tu sesión de compra expiró. Vuelve a seleccionar tus asientos.', 'redirigir' => 'reserva.php'], 409);
    }

    $_SESSION['orden']['cupon'] = null;
    $totales = calcularTotales($orden['cantidades'], $orden['precios'], CINEFILO_CARGO_SERVICIO, 0.0);
    $_SESSION['orden']['totales'] = $totales;

    responderJson([
        'ok'      => true,
        'mensaje' => 'Cupón retirado.',
        'totales' => $totales,
    ]);
}

// ---------------------------------------------------------------------
// Confirmación de la compra (transacción: boleto + asientos + puntos).
// ---------------------------------------------------------------------
if ($accion === 'confirmar') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderJson(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    }

    $orden = $_SESSION['orden'] ?? null;
    if ($orden === null) {
        responderJson(['ok' => false, 'mensaje' => 'Tu sesión de compra expiró. Vuelve a seleccionar tus asientos.', 'redirigir' => 'reserva.php'], 409);
    }

    $datos = cuerpoJson();
    $metodo = (string) ($datos['metodo'] ?? '');
    if (!in_array($metodo, ['tarjeta', 'yappy'], true)) {
        responderJson(['ok' => false, 'mensaje' => 'Selecciona una forma de pago válida.'], 400);
    }

    // Validación estricta antes de tocar la base de datos.
    $numeroPago = preg_replace('/\D/', '', (string) ($datos['numero'] ?? ''));
    $errorPago = validarFormaPago(
        $metodo,
        $numeroPago,
        trim((string) ($datos['vencimiento'] ?? '')),
        (string) ($datos['cvv'] ?? '')
    );
    if ($errorPago !== null) {
        responderJson(['ok' => false, 'mensaje' => $errorPago], 400);
    }

    // Simulación realista de la pasarela: espera de procesamiento antes de autorizar.
    usleep(900000);
    $autorizacion = simularAutorizacionPago($metodo, $numeroPago);
    if (!$autorizacion['ok']) {
        // Sin aprobación no se liberan los asientos bloqueados: el usuario puede reintentar.
        responderJson(['ok' => false, 'mensaje' => $autorizacion['mensaje']], 402);
    }

    $descuento = (float) ($orden['cupon']['descuento'] ?? 0.0);
    $totales = calcularTotales($orden['cantidades'], $orden['precios'], CINEFILO_CARGO_SERVICIO, $descuento);

    // Titular y correo (con respaldo en la sesión del usuario).
    $usuario  = usuarioSesion();
    $nombre   = trim((string) ($datos['nombre'] ?? ''));
    $apellido = trim((string) ($datos['apellido'] ?? ''));
    $email    = trim((string) ($datos['email'] ?? ''));

    if ($nombre === '' && $usuario !== null) {
        $nombre = $usuario['nombre'];
    }
    if ($email === '' && $usuario !== null) {
        $email = $usuario['correo'];
    }

    $titular = trim($nombre . ' ' . $apellido);
    if ($titular === '') {
        $titular = 'Cliente CINEFILO';
    }
    if ($email !== '' && !esCorreoValido($email)) {
        responderJson(['ok' => false, 'mensaje' => 'El correo electrónico no es válido.'], 400);
    }

    // Máscara del método de pago: solo se conservan los últimos 4 dígitos.
    $ultimos4 = substr($numeroPago, -4);
    $metodoTexto = $metodo === 'tarjeta' ? 'Visa **** ' . $ultimos4 : 'Yappy **** ' . $ultimos4;

    // Los asientos deben seguir libres (se excluyen los bloqueos de esta sesión).
    $ocupados = asientosOcupados((int) $orden['exhibicion_id'], tokenBloqueo());
    foreach ($orden['asientos'] as $codigo) {
        if (isset($ocupados[$codigo])) {
            responderJson([
                'ok'        => false,
                'mensaje'   => "El asiento {$codigo} ya fue reservado por otro usuario. Elige otros asientos.",
                'redirigir' => 'reserva.php?exhibicion_id=' . (int) $orden['exhibicion_id'],
            ], 409);
        }
    }

    // El bloqueo de 7 minutos debe seguir vigente antes de cobrar.
    if (!bloqueoOrdenVigente($orden)) {
        responderJson([
            'ok'        => false,
            'mensaje'   => 'El tiempo para completar la compra expiró. Vuelve a seleccionar tus asientos.',
            'redirigir' => 'reserva.php?exhibicion_id=' . (int) $orden['exhibicion_id'],
        ], 409);
    }

    $exhibicion = obtenerExhibicion((int) $orden['exhibicion_id']);
    if ($exhibicion === null) {
        responderJson(['ok' => false, 'mensaje' => 'La función ya no está disponible.', 'redirigir' => 'reserva.php'], 409);
    }

    $db = conexion();
    $puntos = puntosGanados((int) $totales['boletos'], $metodo);
    $codigoReserva = generarCodigoReserva();
    $cantidades = $orden['cantidades'];

    try {
        $db->beginTransaction();

        $stmtBoleto = $db->prepare(
            'INSERT INTO boleto (id_exhibicion, id_cliente, codigo_reserva, cantidad_adultos, cantidad_ninos,
                                 cantidad_terceraedad, cantidad_discapacidad, subtotal, descuento, cargo_servicio,
                                 itbms, total, metodo_pago, puntos_ganados)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtBoleto->execute([
            (int) $orden['exhibicion_id'],
            $usuario['id'] ?? null,
            $codigoReserva,
            (int) ($cantidades['adulto'] ?? 0),
            (int) ($cantidades['nino'] ?? 0),
            (int) ($cantidades['tercera'] ?? 0),
            (int) ($cantidades['discap'] ?? 0),
            $totales['subtotal'],
            $totales['descuento'],
            $totales['cargo'],
            $totales['itbms'],
            $totales['total'],
            $metodo,
            $puntos,
        ]);
        $idBoleto = (int) $db->lastInsertId();

        // Convierte los bloqueos PENDIENTES de esta sesión en asientos CONFIRMADOS.
        $asientosSala = [];
        foreach (asientosDeSala((int) $exhibicion['id_sala']) as $asiento) {
            $asientosSala[$asiento['fila'] . $asiento['columna']] = (int) $asiento['id_asiento'];
        }

        $idsAsientos = [];
        foreach ($orden['asientos'] as $codigo) {
            $idAsiento = $asientosSala[$codigo] ?? 0;
            if ($idAsiento === 0) {
                throw new RuntimeException('Asiento inválido.');
            }
            $idsAsientos[] = $idAsiento;
        }

        if (!confirmarBloqueos($idBoleto, (int) $orden['exhibicion_id'], $idsAsientos)) {
            throw new RuntimeException('El bloqueo de asientos expiró.');
        }

        // Acreditación de CinePoints solo para usuarios con sesión.
        if ($usuario !== null && $puntos > 0) {
            $stmtPuntos = $db->prepare('UPDATE cliente SET puntos_saldo = puntos_saldo + ? WHERE id_cliente = ?');
            $stmtPuntos->execute([$puntos, $usuario['id']]);
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            responderJson([
                'ok'        => false,
                'mensaje'   => 'Algunos de los asientos ya fueron reservados. Elige otros asientos.',
                'redirigir' => 'reserva.php?exhibicion_id=' . (int) $orden['exhibicion_id'],
            ], 409);
        }
        if ($e instanceof RuntimeException) {
            responderJson([
                'ok'        => false,
                'mensaje'   => 'El tiempo para completar la compra expiró. Vuelve a seleccionar tus asientos.',
                'redirigir' => 'reserva.php?exhibicion_id=' . (int) $orden['exhibicion_id'],
            ], 409);
        }
        responderJson(['ok' => false, 'mensaje' => 'No se pudo procesar la compra. Intenta nuevamente.'], 500);
    }

    // Datos de la vista de confirmación.
    $etiquetas = etiquetasBoletos();
    $lineas = [];
    foreach ($orden['cantidades'] as $tipo => $cantidad) {
        $cantidad = (int) $cantidad;
        if ($cantidad <= 0) {
            continue;
        }
        $lineas[] = [
            'etiqueta' => $cantidad . 'x Boleto ' . mb_strtolower($etiquetas[$tipo] ?? (string) $tipo),
            'monto'    => round($cantidad * (float) ($orden['precios'][$tipo] ?? 0), 2),
        ];
    }

    $asientosEtiqueta = [];
    foreach ($orden['asientos'] as $codigo) {
        $asientosEtiqueta[] = 'Fila ' . $codigo[0] . ' · Asiento ' . (int) substr($codigo, 1);
    }

    $_SESSION['confirmacion'] = [
        'codigo'         => $codigoReserva,
        'pelicula'       => $orden['pelicula'],
        'poster'         => $orden['poster'],
        'banner'         => $orden['banner'] ?? $orden['poster'],
        'categoria'      => $orden['categoria'],
        'sede'           => $orden['sucursal'],
        'clasificacion'  => $orden['clasificacion'],
        'formato'        => etiquetaFuncion($orden['formato'] ?? '2D', $orden['audio'] ?? 'SUBTITULADA'),
        'fecha'          => fechaCortaEspanol($orden['fecha']),
        'fecha_pago'     => diaAbreviatura($orden['fecha']) . ' ' . fechaSlash($orden['fecha']),
        'hora'           => horaEn12Horas($orden['horario'], false),
        'sala'           => $orden['sala'],
        'sala_etiqueta'  => etiquetaSala($orden['formato'] ?? '2D', $orden['audio'] ?? 'SUBTITULADA'),
        'asientos'       => $asientosEtiqueta,
        'email'          => $email,
        'titular'        => $titular,
        'metodo'         => $metodoTexto,
        'lineas'         => $lineas,
        'cupon'          => $orden['cupon']['codigo'] ?? null,
        'cargo'          => $totales['cargo'],
        'descuento'      => $totales['descuento'],
        'subtotal'       => $totales['subtotal'],
        'itbms'          => $totales['itbms'],
        'total'          => $totales['total'],
    ];

    unset($_SESSION['orden']);

    responderJson(['ok' => true, 'mensaje' => 'Compra confirmada.', 'redirigir' => 'confirmar.php']);
}

responderJson(['ok' => false, 'mensaje' => 'Acción no válida.'], 400);
