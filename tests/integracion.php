<?php
/**
 * PRUEBAS DE INTEGRACIÓN - Consultas reales contra MySQL (XAMPP).
 * Requiere la base importada:  mysql -u root < cinefilos.sql
 * Ejecutar:  C:\xampp\php\php.exe tests\integracion.php
 * Código de salida 0 = todo OK; 1 = hay fallos.
 */

require __DIR__ . '/../php/consultas.php';

$comprobaciones = 0;
$fallos = 0;

function comprobar(string $descripcion, $esperado, $obtenido): void
{
    global $comprobaciones, $fallos;
    $comprobaciones++;

    if ($esperado === $obtenido) {
        echo "  [OK] {$descripcion}\n";
        return;
    }

    $fallos++;
    echo "  [FALLO] {$descripcion}\n"
        . "          esperado: " . var_export($esperado, true) . "\n"
        . "          obtenido: " . var_export($obtenido, true) . "\n";
}

echo "== conexión ==\n";
try {
    $db = conexion();
    comprobar('Conexión PDO activa', true, $db instanceof PDO);
    comprobar('Servidor MySQL', true, strpos((string) $db->query('SELECT VERSION()')->fetchColumn(), '5.7') !== false
        || strpos((string) $db->query('SELECT VERSION()')->fetchColumn(), '8.') !== false
        || strpos((string) $db->query('SELECT VERSION()')->fetchColumn(), '10.') !== false);
} catch (Throwable $e) {
    comprobar('Conexión PDO activa (excepción: ' . $e->getMessage() . ')', true, false);
    echo "\nResultado: sin conexión a MySQL; abortando.\n";
    exit(1);
}

echo "== catálogo ==\n";
$cartelera = listarCartelera();
comprobar('Cartelera con 9 películas (sin destacada)', 9, count($cartelera));
comprobar('Todas de categoría cartelera o preventa', 0, count(array_filter($cartelera, fn ($p) => !in_array($p['categoria'], ['cartelera', 'preventa'], true))));

$destacada = peliculaDestacada();
comprobar('Película destacada existe', true, $destacada !== null);
comprobar('Destacada = Resident Evil', true, strpos($destacada['nombre_pelicula'], 'Resident Evil') === 0);

$pelicula = obtenerPelicula((int) $destacada['id_pelicula']);
comprobar('obtenerPelicula devuelve sinopsis', true, strlen($pelicula['sinopsis']) > 100);
comprobar('obtenerPelicula inexistente = null', null, obtenerPelicula(99999));

$sucursales = listarSucursales();
comprobar('3 sucursales', 3, count($sucursales));
comprobar('Primera sucursal = DON BOSCO', 'CINEFILO DON BOSCO', $sucursales[0]['nombre_sucursal']);

echo "== exhibiciones ==\n";
$destacadaExh = obtenerExhibicionDestacada();
comprobar('Exhibición destacada futura existe', true, $destacadaExh !== null);
comprobar('Destacada en Metromall', 'CINEFILO METROMALL', $destacadaExh['nombre_sucursal'] ?? null);
comprobar('Destacada en Sala 8', 'Sala 8', $destacadaExh['nombre_sala'] ?? null);
comprobar('Destacada a las 15:50', '15:50:00', $destacadaExh['horario'] ?? null);
comprobar('Destacada trae importe Premium', 6.50, (float) ($destacadaExh['importe_adultos'] ?? 0));
comprobar('Destacada futura', true, ($destacadaExh['fecha'] ?? '1970-01-01') >= date('Y-m-d'));

$manana = date('Y-m-d', strtotime('+1 day'));
$horarios = horariosDisponibles((int) $destacada['id_pelicula'], 3, $manana, 'SUBTITLE');
comprobar('Horarios RE/Metromall/SUBTITLE', true, count($horarios) >= 1);
comprobar('Horario con id entero', true, is_int($horarios[0]['id_exhibicion']));
comprobar('Sin horarios en formato inexistente', 0, count(horariosDisponibles((int) $destacada['id_pelicula'], 3, $manana, 'IMAX')));

$demo = obtenerExhibicion((int) $destacadaExh['id_exhibicion']);
comprobar('JOIN exhibición completo', true, $demo['nombre_pelicula'] !== '' && $demo['nombre_sucursal'] !== '' && $demo['tipo_sala'] !== '');

echo "== asientos ==\n";
$asientos = asientosDeSala(8);
comprobar('Sala 8 con 180 asientos', 180, count($asientos));
$acompanantes = array_filter($asientos, fn ($a) => (int) $a['es_acompanante'] === 1);
comprobar('2 asientos de acompañante (A9, A10)', 2, count($acompanantes));

$ocupados = asientosOcupados((int) $destacadaExh['id_exhibicion']);
comprobar('Asientos demo ocupados (D15/H4/H5/H6)', 4, count($ocupados));
comprobar('D15 ocupado', true, isset($ocupados['D15']));
comprobar('H6 ocupado', true, isset($ocupados['H6']));
comprobar('G1 libre', false, isset($ocupados['G1']));

echo "== cupón ==\n";
$cupon = obtenerCupon('CINE2026');
comprobar('Cupón CINE2026 existe', true, $cupon !== null);
comprobar('Descuento 0.65', 0.65, (float) $cupon['descuento']);
comprobar('Cupón inexistente = null', null, obtenerCupon('NOEXISTE'));

echo "== usuarios y CinePoints ==\n";
$correo = 'prueba.integracion@cinefilo.test';

// Limpieza previa por si una ejecución anterior quedó a medias.
db_limpiar_prueba($db, $correo);

$creado = crearUsuario('Usuario Prueba', $correo, 'clave-segura-123');
comprobar('Usuario creado', true, $creado['ok']);

$repetido = crearUsuario('Otro Usuario', $correo, 'clave-segura-123');
comprobar('Correo duplicado rechazado', false, $repetido['ok']);

$usuario = usuarioPorCorreo($correo);
comprobar('Contraseña hasheada (password_verify)', true, password_verify('clave-segura-123', $usuario['password_hash']));
comprobar('Saldo inicial de CinePoints', 0, (int) $usuario['puntos_saldo']);

// Acreditación igual que api/compra.php (tarjeta: +15 por boleto)
$db->prepare('UPDATE cliente SET puntos_saldo = puntos_saldo + ? WHERE id_cliente = ?')->execute([45, $usuario['id_cliente']]);
comprobar('Acreditación de 45 puntos', 45, (int) obtenerCliente((int) $usuario['id_cliente'])['puntos_saldo']);

actualizarAvatar((int) $usuario['id_cliente'], 'av3');
comprobar('Avatar guardado', 'av3', obtenerCliente((int) $usuario['id_cliente'])['avatar']);

comprobar('Historial vacío recién creado', 0, count(historialDelCliente((int) $usuario['id_cliente'])));

db_limpiar_prueba($db, $correo);

echo "== restricciones de integridad ==\n";
try {
    $db->exec("INSERT INTO sucursal (nombre_sucursal, direccion, telefono) VALUES ('CINEFILO DON BOSCO', 'x', 'x')");
    comprobar('Sucursal duplicada bloqueada por UNIQUE', true, false);
} catch (PDOException $e) {
    comprobar('Sucursal duplicada bloqueada por UNIQUE', '23000', $e->getCode());
}

try {
    $db->exec("INSERT INTO tipo_sala (descripcion, importe_adultos, importe_ninos, importe_terceraedad, importe_discapacidad) VALUES ('Precio Inválido', -1, 1, 1, 1)");
    comprobar('Precio negativo bloqueado por CHECK', true, false);
} catch (PDOException $e) {
    // SQLSTATE de integridad (23000) o error específico de CHECK (45000).
    comprobar('Precio negativo bloqueado por CHECK', true, in_array($e->getCode(), ['23000', '45000'], true));
}

// Un asiento no puede estar reservado dos veces para la misma función.
$idExhibicion = (int) $destacadaExh['id_exhibicion'];
$idAsientoDemo = (int) $db->query("SELECT a.id_asiento FROM asiento a WHERE a.id_sala = 8 AND a.fila = 'G' AND a.columna = 1")->fetchColumn();
$idBoletoDemo = (int) $db->query('SELECT id_boleto FROM boleto ORDER BY id_boleto LIMIT 1')->fetchColumn();
try {
    $db->prepare('INSERT INTO reserva (id_boleto, id_asiento, id_exhibicion) VALUES (?, ?, ?)')
        ->execute([$idBoletoDemo, $idAsientoDemo, $idExhibicion]);
    $db->exec('DELETE FROM reserva WHERE id_asiento = ' . $idAsientoDemo);
    // Segunda inserción repetida en la misma exhibición:
    $db->prepare('INSERT INTO reserva (id_boleto, id_asiento, id_exhibicion) VALUES (?, ?, ?)')
        ->execute([$idBoletoDemo, $idAsientoDemo, $idExhibicion]);
    $db->prepare('INSERT INTO reserva (id_boleto, id_asiento, id_exhibicion) VALUES (?, ?, ?)')
        ->execute([$idBoletoDemo, $idAsientoDemo, $idExhibicion]);
    comprobar('Doble reserva del mismo asiento bloqueada', true, false);
} catch (PDOException $e) {
    comprobar('Doble reserva del mismo asiento bloqueada', '23000', $e->getCode());
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    // Limpieza por si acaso.
    $db->exec('DELETE FROM reserva WHERE id_asiento = ' . $idAsientoDemo);
}

/** Elimina al usuario de prueba (y sus datos) para dejar la BD limpia. */
function db_limpiar_prueba(PDO $db, string $correo): void
{
    $stmt = $db->prepare('SELECT id_cliente FROM cliente WHERE correo = ?');
    $stmt->execute([$correo]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        $db->prepare('DELETE FROM boleto WHERE id_cliente = ?')->execute([(int) $id]);
        $db->prepare('DELETE FROM cliente WHERE id_cliente = ?')->execute([(int) $id]);
    }
}

echo "\nResultado: {$comprobaciones} comprobaciones, {$fallos} fallos.\n";
exit($fallos === 0 ? 0 : 1);
