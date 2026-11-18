<?php
/**
 * Capa de acceso a datos: consultas preparadas con PDO.
 * Todas las funciones son reutilizadas por las vistas y por los endpoints /api.
 */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/logica.php';

/** SELECT común para una exhibición con toda su información. */
const EXHIBICION_COMPLETA_SQL = "SELECT e.id_exhibicion, e.id_pelicula, e.id_sala, e.fecha, e.horario, e.formato, e.audio,
       p.nombre_pelicula, p.clasificacion, p.poster, p.categoria,
       s.nombre_sala,
       su.nombre_sucursal, su.direccion,
       t.descripcion AS tipo_sala,
       t.importe_adultos, t.importe_ninos, t.importe_terceraedad, t.importe_discapacidad
FROM exhibicion e
INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula
INNER JOIN sala s ON s.id_sala = e.id_sala
INNER JOIN sucursal su ON su.id_sucursal = s.id_sucursal
INNER JOIN tipo_sala t ON t.id_tipo_sala = s.id_tipo_sala";

/** Películas que se muestran en la cartelera (pestañas activas). */
function listarCartelera(): array
{
    $sql = "SELECT id_pelicula, nombre_pelicula, clasificacion, duracion_min, poster, poster_respaldo, categoria
            FROM pelicula
            WHERE categoria IN ('cartelera', 'preventa')
            ORDER BY id_pelicula";
    return conexion()->query($sql)->fetchAll();
}

/** Película destacada (la del diseño: Resident Evil). */
function peliculaDestacada(): ?array
{
    $sql = "SELECT * FROM pelicula WHERE categoria = 'destacada' ORDER BY id_pelicula LIMIT 1";
    $fila = conexion()->query($sql)->fetch();
    return $fila === false ? null : $fila;
}

/** Película por id (null si no existe). */
function obtenerPelicula(int $idPelicula): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM pelicula WHERE id_pelicula = ?');
    $stmt->execute([$idPelicula]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

/** Cines disponibles (opciones del selector del diseño). */
function listarSucursales(): array
{
    $sql = 'SELECT id_sucursal, nombre_sucursal, direccion FROM sucursal ORDER BY id_sucursal';
    return conexion()->query($sql)->fetchAll();
}

/**
 * Horarios de una película en un cine, fecha, formato de visualización y audio.
 *
 * El parámetro $formato admite:
 *   - '2D' / '3D' : filtran la proyección (exhibicion.formato).
 *   - 'IMAX'      : filtra las salas IMAX (tipo_sala.descripcion = 'IMAX'),
 *                   porque IMAX es un atributo de la sala, no una proyección.
 *   - valores históricos de audio (SUBTITLE / DOB): se filtra por pista de
 *     audio, sin romper las llamadas antiguas.
 *
 * @return array<int, array{id_exhibicion:int,horario:string,nombre_sala:string}>
 */
function horariosDisponibles(int $peliculaId, int $sucursalId, string $fecha, string $formato, string $audio = ''): array
{
    $formato = strtoupper(trim($formato));
    $audio   = normalizarAudio($audio);

    if ($audio === '' && normalizarAudio($formato) !== '') {
        $audio   = normalizarAudio($formato);
        $formato = '';
    }

    // Opción de visualización no válida (VIP, etc.): no hay funciones que mostrar.
    if ($formato !== '' && !in_array($formato, ['2D', '3D', 'IMAX'], true)) {
        return [];
    }

    $filtros = ['e.id_pelicula = ?', 's.id_sucursal = ?', 'e.fecha = ?'];
    $params  = [$peliculaId, $sucursalId, $fecha];

    if ($formato === 'IMAX') {
        $filtros[] = 't.descripcion = ?';
        $params[]  = 'IMAX';
    } elseif ($formato !== '') {
        $filtros[] = 'e.formato = ?';
        $params[]  = $formato;
    }
    if ($audio !== '') {
        $filtros[] = 'e.audio = ?';
        $params[]  = $audio;
    }

    $sql = 'SELECT e.id_exhibicion, e.horario, s.nombre_sala
            FROM exhibicion e
            INNER JOIN sala s ON s.id_sala = e.id_sala
            INNER JOIN tipo_sala t ON t.id_tipo_sala = s.id_tipo_sala
            WHERE ' . implode(' AND ', $filtros) . '
            ORDER BY e.horario';
    $stmt = conexion()->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    foreach ($filas as &$fila) {
        $fila['id_exhibicion'] = (int) $fila['id_exhibicion'];
    }
    return $filas;
}

/**
 * Opciones de visualización y pistas de audio que ofrece una película (desde la BD).
 *
 * 'proyeccion' lista 2D/3D (exhibicion.formato) y añade IMAX cuando la cinta
 * tiene funciones en una sala IMAX; 'audio' lista las pistas reales.
 *
 * @return array{proyeccion: string[], audio: string[]}
 */
function formatosDePelicula(int $peliculaId): array
{
    $sql = 'SELECT DISTINCT e.formato, e.audio, t.descripcion AS tipo_sala
            FROM exhibicion e
            INNER JOIN sala s ON s.id_sala = e.id_sala
            INNER JOIN tipo_sala t ON t.id_tipo_sala = s.id_tipo_sala
            WHERE e.id_pelicula = ?';
    $stmt = conexion()->prepare($sql);
    $stmt->execute([$peliculaId]);

    $proyeccion = [];
    $audio = [];
    $tieneImax = false;
    foreach ($stmt->fetchAll() as $fila) {
        $proyeccion[$fila['formato']] = true;
        $audio[$fila['audio']] = true;
        if ($fila['tipo_sala'] === 'IMAX') {
            $tieneImax = true;
        }
    }

    $formatos = array_values(array_intersect(['2D', '3D'], array_keys($proyeccion)));
    if ($tieneImax) {
        $formatos[] = 'IMAX';
    }

    return [
        'proyeccion' => $formatos,
        'audio'      => array_values(array_intersect(['DOBLADA', 'SUBTITULADA', 'ORIGINAL'], array_keys($audio))),
    ];
}

/** Exhibición completa por id (join de película, sala, sucursal y precios). */
function obtenerExhibicion(int $idExhibicion): ?array
{
    $stmt = conexion()->prepare(EXHIBICION_COMPLETA_SQL . ' WHERE e.id_exhibicion = ?');
    $stmt->execute([$idExhibicion]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

/**
 * Exhibición destacada para el flujo por defecto (misma que muestra el diseño):
 * Resident Evil en Metromall, Sala 8, 15:50, la próxima fecha futura.
 */
function obtenerExhibicionDestacada(): ?array
{
    $sql = EXHIBICION_COMPLETA_SQL . " WHERE p.categoria = 'destacada'
        AND su.nombre_sucursal = 'CINEFILO METROMALL'
        AND s.nombre_sala = 'Sala 8'
        AND e.horario = '15:50:00'
        AND (e.fecha > CURDATE() OR (e.fecha = CURDATE() AND e.horario > CURRENT_TIME))
        ORDER BY e.fecha ASC LIMIT 1";
    $fila = conexion()->query($sql)->fetch();
    if ($fila !== false) {
        return $fila;
    }

    // Respaldo: cualquier función futura de la película destacada.
    $sql = EXHIBICION_COMPLETA_SQL . " WHERE p.categoria = 'destacada'
        AND (e.fecha > CURDATE() OR (e.fecha = CURDATE() AND e.horario > CURRENT_TIME))
        ORDER BY e.fecha ASC, e.horario ASC LIMIT 1";
    $fila = conexion()->query($sql)->fetch();
    return $fila === false ? null : $fila;
}

/** Asientos de una sala (fila, columna, acompañante). */
function asientosDeSala(int $idSala): array
{
    $stmt = conexion()->prepare('SELECT id_asiento, fila, columna, es_acompanante FROM asiento WHERE id_sala = ? ORDER BY fila, columna');
    $stmt->execute([$idSala]);
    return $stmt->fetchAll();
}

/**
 * Borra los bloqueos temporales ya vencidos de una función (o de todas).
 * Es la liberación automática: al vencer los 7 minutos el asiento queda
 * libre para el resto en cuanto alguien consulta la sala o intenta bloquearlo.
 */
function liberarBloqueosExpirados(?int $idExhibicion = null): void
{
    $sql    = "DELETE FROM reserva WHERE estado = 'PENDIENTE' AND expira_en <= NOW()";
    $params = [];
    if ($idExhibicion !== null) {
        $sql .= ' AND id_exhibicion = ?';
        $params[] = $idExhibicion;
    }

    $stmt = conexion()->prepare($sql);
    $stmt->execute($params);
}

/**
 * Asientos ocupados de una exhibición: los boletos confirmados más los
 * bloqueos temporales aún vigentes. Los vencidos se borran al consultar y
 * los de la propia sesión se excluyen para poder rehacer la selección.
 *
 * @param string|null $excluirSesion token de bloqueo que no debe contarse
 * @return array<string, true> mapa con códigos 'D15' => true
 */
function asientosOcupados(int $idExhibicion, ?string $excluirSesion = null): array
{
    liberarBloqueosExpirados($idExhibicion);

    $sql = 'SELECT a.fila, a.columna FROM reserva r
            INNER JOIN asiento a ON a.id_asiento = r.id_asiento
            WHERE r.id_exhibicion = ?
              AND (r.estado = \'CONFIRMADA\' OR (r.estado = \'PENDIENTE\' AND r.expira_en > NOW()))';
    $params = [$idExhibicion];

    if ($excluirSesion !== null && $excluirSesion !== '') {
        $sql .= ' AND (r.sesion_bloqueo IS NULL OR r.sesion_bloqueo <> ?)';
        $params[] = $excluirSesion;
    }

    $stmt = conexion()->prepare($sql);
    $stmt->execute($params);

    $ocupados = [];
    foreach ($stmt->fetchAll() as $fila) {
        $ocupados[$fila['fila'] . $fila['columna']] = true;
    }
    return $ocupados;
}

/** Usuario por correo (login). */
function usuarioPorCorreo(string $correo): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM cliente WHERE correo = ?');
    $stmt->execute([$correo]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

/** Datos de la cuenta por id. */
function obtenerCliente(int $idCliente): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
    $stmt->execute([$idCliente]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

/**
 * Crea un usuario con contraseña hasheada.
 *
 * @return array{ok:bool,mensaje?:string,id?:int}
 */
function crearUsuario(string $nombre, string $correo, string $clave): array
{
    if (usuarioPorCorreo($correo) !== null) {
        return ['ok' => false, 'mensaje' => 'El correo ya está registrado.'];
    }

    $stmt = conexion()->prepare('INSERT INTO cliente (nombre, correo, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);

    return ['ok' => true, 'id' => (int) conexion()->lastInsertId()];
}

/** Guarda el personaje del avatar elegido. */
function actualizarAvatar(int $idCliente, string $avatar): void
{
    $stmt = conexion()->prepare('UPDATE cliente SET avatar = ? WHERE id_cliente = ?');
    $stmt->execute([$avatar, $idCliente]);
}

/**
 * Compras recientes del usuario (actividad del perfil).
 *
 * @return array<int, array{fecha:string,metodo:string,boletos:int,pelicula:string,puntos:int}>
 */
function historialDelCliente(int $idCliente, int $limite = 5): array
{
    $sql = 'SELECT b.fecha_compra, b.metodo_pago, b.puntos_ganados,
                   (b.cantidad_adultos + b.cantidad_ninos + b.cantidad_terceraedad + b.cantidad_discapacidad) AS boletos,
                   p.nombre_pelicula
            FROM boleto b
            INNER JOIN exhibicion e ON e.id_exhibicion = b.id_exhibicion
            INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula
            WHERE b.id_cliente = ?
            ORDER BY b.fecha_compra DESC
            LIMIT ' . max(1, $limite);
    $stmt = conexion()->prepare($sql);
    $stmt->execute([$idCliente]);

    $historial = [];
    foreach ($stmt->fetchAll() as $fila) {
        $historial[] = [
            'fecha'    => date('c', strtotime($fila['fecha_compra'])),
            'metodo'   => $fila['metodo_pago'],
            'boletos'  => (int) $fila['boletos'],
            'pelicula' => $fila['nombre_pelicula'],
            'puntos'   => (int) $fila['puntos_ganados'],
        ];
    }
    return $historial;
}

/** Cupón activo por código (null si no existe o está inactivo). */
function obtenerCupon(string $codigo): ?array
{
    $stmt = conexion()->prepare('SELECT codigo, descuento FROM cupon WHERE codigo = ? AND activo = 1');
    $stmt->execute([$codigo]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}
