<?php
/**
 * Capa de acceso a datos: consultas preparadas con PDO.
 * Todas las funciones son reutilizadas por las vistas y por los endpoints /api.
 */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/logica.php';

// SELECT común de una exhibición con película, sala, sucursal y precios.
const EXHIBICION_COMPLETA_SQL = "SELECT e.id_exhibicion, e.id_pelicula, e.id_sala, e.fecha, e.horario, e.formato, e.audio,
       p.nombre_pelicula, p.clasificacion, p.poster, p.poster_respaldo, p.banner, p.categoria,
       s.nombre_sala,
       su.nombre_sucursal, su.direccion,
       t.descripcion AS tipo_sala,
       t.importe_adultos, t.importe_ninos, t.importe_terceraedad, t.importe_discapacidad
FROM exhibicion e
INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula
INNER JOIN sala s ON s.id_sala = e.id_sala
INNER JOIN sucursal su ON su.id_sucursal = s.id_sucursal
INNER JOIN tipo_sala t ON t.id_tipo_sala = s.id_tipo_sala";

// Lista las películas de cartelera y preventa; sin parámetros; retorna array de filas.
function listarCartelera(): array
{
    $sql = "SELECT id_pelicula, nombre_pelicula, clasificacion, duracion_min, poster, poster_respaldo, banner, categoria
            FROM pelicula
            WHERE categoria IN ('cartelera', 'preventa')
            ORDER BY id_pelicula";
    return conexion()->query($sql)->fetchAll();
}

// Obtiene la película marcada como destacada; sin parámetros; retorna fila o null.
function peliculaDestacada(): ?array
{
    $sql = "SELECT * FROM pelicula WHERE categoria = 'destacada' ORDER BY id_pelicula LIMIT 1";
    $fila = conexion()->query($sql)->fetch();
    return $fila === false ? null : $fila;
}

// Busca una película por id; recibe id; retorna fila o null.
function obtenerPelicula(int $idPelicula): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM pelicula WHERE id_pelicula = ?');
    $stmt->execute([$idPelicula]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

// Lista las sucursales para el selector; sin parámetros; retorna array de filas.
function listarSucursales(): array
{
    $sql = 'SELECT id_sucursal, nombre_sucursal, direccion FROM sucursal ORDER BY id_sucursal';
    return conexion()->query($sql)->fetchAll();
}

// Busca horarios por película, sucursal, fecha, formato/IMAX y audio; retorna array de funciones.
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

    // Si la fecha es hoy, solo se muestran funciones que aún no han comenzado.
    $filtros = [
        'e.id_pelicula = ?',
        's.id_sucursal = ?',
        'e.fecha = ?',
        '(e.fecha > CURDATE() OR e.horario >= CURRENT_TIME)',
    ];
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

// Obtiene proyecciones y audios disponibles de una película; recibe id; retorna array con 'proyeccion' y 'audio'.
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

// Lista las fechas con funciones de una película desde hoy; recibe id; retorna array de 'Y-m-d'.
function fechasDePelicula(int $peliculaId): array
{
    $stmt = conexion()->prepare(
        'SELECT DISTINCT fecha
         FROM exhibicion
         WHERE id_pelicula = ? AND fecha >= CURDATE()
         ORDER BY fecha ASC'
    );
    $stmt->execute([$peliculaId]);

    return array_map(
        static fn (array $fila): string => (string) $fila['fecha'],
        $stmt->fetchAll()
    );
}

// Obtiene una exhibición completa por id; recibe id; retorna fila o null.
function obtenerExhibicion(int $idExhibicion): ?array
{
    $stmt = conexion()->prepare(EXHIBICION_COMPLETA_SQL . ' WHERE e.id_exhibicion = ?');
    $stmt->execute([$idExhibicion]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

// Obtiene la próxima función futura de la película destacada; sin parámetros; retorna fila o null.
function obtenerExhibicionDestacada(): ?array
{
    $sql = EXHIBICION_COMPLETA_SQL . " WHERE p.categoria = 'destacada'
        AND (e.fecha > CURDATE() OR (e.fecha = CURDATE() AND e.horario > CURRENT_TIME))
        ORDER BY e.fecha ASC, e.horario ASC
        LIMIT 1";
    $fila = conexion()->query($sql)->fetch();
    return $fila === false ? null : $fila;
}

// Lista los asientos de una sala; recibe id de sala; retorna array ordenado por fila y columna.
function asientosDeSala(int $idSala): array
{
    $stmt = conexion()->prepare('SELECT id_asiento, fila, columna, es_acompanante FROM asiento WHERE id_sala = ? ORDER BY fila, columna');
    $stmt->execute([$idSala]);
    return $stmt->fetchAll();
}

// Borra bloqueos temporales vencidos; recibe id de exhibición opcional; no retorna valor.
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

// Devuelve asientos ocupados o bloqueados; recibe exhibición y token a excluir; retorna mapa 'D15'=>true.
function asientosOcupados(int $idExhibicion, ?string $excluirSesion = null): array
{
    liberarBloqueosExpirados($idExhibicion);

    $sql = "SELECT a.fila, a.columna FROM reserva r
            INNER JOIN asiento a ON a.id_asiento = r.id_asiento
            WHERE r.id_exhibicion = ?
              AND (r.estado = 'CONFIRMADA' OR (r.estado = 'PENDIENTE' AND r.expira_en > NOW()))";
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

// Busca un usuario por correo; recibe correo; retorna fila o null.
function usuarioPorCorreo(string $correo): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM cliente WHERE correo = ?');
    $stmt->execute([$correo]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

// Busca un cliente por id; recibe id; retorna fila o null.
function obtenerCliente(int $idCliente): ?array
{
    $stmt = conexion()->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
    $stmt->execute([$idCliente]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

// Crea un cliente con contraseña hasheada; recibe nombre, correo y clave; retorna ['ok'=>bool,...].
function crearUsuario(string $nombre, string $correo, string $clave): array
{
    if (usuarioPorCorreo($correo) !== null) {
        return ['ok' => false, 'mensaje' => 'El correo ya está registrado.'];
    }

    $stmt = conexion()->prepare('INSERT INTO cliente (nombre, correo, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);

    return ['ok' => true, 'id' => (int) conexion()->lastInsertId()];
}

// Guarda el avatar de un cliente; recibe id y avatar; no retorna valor.
function actualizarAvatar(int $idCliente, string $avatar): void
{
    $stmt = conexion()->prepare('UPDATE cliente SET avatar = ? WHERE id_cliente = ?');
    $stmt->execute([$avatar, $idCliente]);
}

// Obtiene compras recientes del cliente; recibe id y límite; retorna array para el perfil.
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

// Busca un cupón activo por código; recibe código; retorna fila o null.
function obtenerCupon(string $codigo): ?array
{
    $stmt = conexion()->prepare('SELECT codigo, descuento FROM cupon WHERE codigo = ? AND activo = 1');
    $stmt->execute([$codigo]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

// Lista los banners activos del carrusel principal; sin parámetros; retorna array de banners con su película.
function listarBannersCarrusel(): array
{
    $sql = 'SELECT b.id_banner, b.titulo, b.imagen, b.id_pelicula, p.nombre_pelicula
            FROM banner_carrusel b
            LEFT JOIN pelicula p ON p.id_pelicula = b.id_pelicula
            WHERE b.activo = 1
            ORDER BY b.orden ASC';
    $stmt = conexion()->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}
