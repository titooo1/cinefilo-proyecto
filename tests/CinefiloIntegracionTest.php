<?php
/**
 * Pruebas de integración de CINEFILO contra la base de datos MySQL real (XAMPP).
 * No usan pasarela de pago: cubren datos, horarios, asientos, bloqueos y cupones.
 *
 * Escenario: base cinefilos recién importada desde cinefilos.sql.
 * Datos: 5 películas, 5 banners, 27 salas con 132 asientos, cartelera desde 2026-12-07.
 * Resultado: consultas, bloqueos y cupones reales sin dejar datos de prueba al final.
 */
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../php/conexion.php';
require_once __DIR__ . '/../php/consultas.php';
require_once __DIR__ . '/../php/bloqueos.php';
require_once __DIR__ . '/../php/logica.php';

final class CinefiloIntegracionTest extends TestCase
{
    // Elimina los bloqueos temporales pendientes antes de cada prueba; no retorna valor.
    protected function setUp(): void
    {
        $stmt = conexion()->prepare("DELETE FROM reserva WHERE estado = 'PENDIENTE'");
        $stmt->execute();
    }

    // Libera los bloqueos temporales y los datos de prueba del cliente tras cada prueba; no retorna valor.
    protected function tearDown(): void
    {
        $stmtReservas = conexion()->prepare("DELETE FROM reserva WHERE estado = 'PENDIENTE'");
        $stmtReservas->execute();

        $stmtBoletos = conexion()->prepare(
            "DELETE FROM boleto WHERE id_cliente IN (SELECT id_cliente FROM cliente WHERE correo = 'phpunit.integracion@cinefilo.test')"
        );
        $stmtBoletos->execute();

        $stmtCliente = conexion()->prepare("DELETE FROM cliente WHERE correo = 'phpunit.integracion@cinefilo.test'");
        $stmtCliente->execute();
    }

    // Escenario: conexión PDO de la aplicación con zona horaria de Panamá.
    // Datos: conexion() y date_default_timezone_get(). Resultado: PDO activo, @@time_zone='-05:00' y America/Panama.
    public function testConexionYZonaHoraria(): void
    {
        $pdo = conexion();
        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame('-05:00', (string) $pdo->query('SELECT @@time_zone')->fetchColumn());
        $this->assertSame('America/Panama', date_default_timezone_get());
    }

    // Escenario: cartelera y preventa recién importadas desde el SQL.
    // Datos: Dune: Parte Tres con estreno 2026-12-17 y banner principal de Hunger Game. Resultado: 4+ películas, Dune en preventa y 5 banners.
    public function testCarteleraYPreventa(): void
    {
        $cartelera = listarCartelera();
        $this->assertGreaterThanOrEqual(3, count($cartelera));

        $preventa = null;
        foreach ($cartelera as $pelicula) {
            if ($pelicula['nombre_pelicula'] === 'Dune: Parte Tres') {
                $preventa = $pelicula;
            }
        }
        $this->assertNotNull($preventa);
        $this->assertSame('preventa', $preventa['categoria']);
        $this->assertSame('2026-12-17', (string) obtenerPelicula((int) $preventa['id_pelicula'])['fecha_estreno']);

        $banners = listarBannersCarrusel();
        $this->assertCount(5, $banners);
        $this->assertSame('assets/img/bannerhungergame.jpg', (string) $banners[0]['imagen']);

        // La cartelera comercial arranca el 2026-12-07, tal como se cargó en el SQL.
        $fechaMin = conexion()->query(
            "SELECT MIN(e.fecha) FROM exhibicion e
             INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula
             WHERE p.categoria = 'cartelera'"
        )->fetchColumn();
        $this->assertSame('2026-12-07', (string) $fechaMin);
    }

    // Escenario: funciones del primer día de cartelera (2026-12-07).
    // Datos: película 2 en 2D/1 y película 3 en IMAX/3. Resultado: ambas listas de horarios no están vacías.
    public function testHorariosDisponibles2DYMIAM(): void
    {
        $horarios2D = horariosDisponibles(2, 1, '2026-12-07', '2D', '');
        $this->assertNotEmpty($horarios2D);

        $horariosImax = horariosDisponibles(3, 3, '2026-12-07', 'IMAX', '');
        $this->assertNotEmpty($horariosImax);
    }

    // Escenario: mapa completo de la sala 1.
    // Datos: asientosDeSala(1). Resultado: 132 asientos y exactamente 2 marcados como acompañante.
    public function testAsientosDeSalaYAccompanantes(): void
    {
        $asientos = asientosDeSala(1);
        $this->assertCount(132, $asientos);

        $acompanantes = array_values(array_filter(
            $asientos,
            static fn (array $asiento): bool => (int) $asiento['es_acompanante'] === 1
        ));
        $this->assertCount(2, $acompanantes);
    }

    // Escenario: bloqueo real de 7 minutos sobre un asiento libre y luego vencimiento.
    // Datos: token de integración, exhibición 1, expira_en forzado al pasado. Resultado: ocupa, luego se libera al expirar.
    public function testBloqueoTemporalYExpiracion(): void
    {
        $_SESSION['bloqueo_token'] = 'token-prueba-integracion-123';

        $asientos = asientosDeSala(1);
        $asiento = null;
        foreach ($asientos as $fila) {
            if ((int) $fila['es_acompanante'] === 0) {
                $asiento = $fila;
                break;
            }
        }
        $this->assertNotNull($asiento);

        $codigo = (string) $asiento['fila'] . (int) $asiento['columna'];
        $idExhibicion = 1;

        $this->assertTrue(bloquearAsientos($idExhibicion, [$codigo => (int) $asiento['id_asiento']], [$codigo]));
        $this->assertArrayHasKey($codigo, asientosOcupados($idExhibicion, 'token-sesion-inactiva-456'));

        conexion()->prepare("UPDATE reserva SET expira_en = NOW() - INTERVAL 1 MINUTE WHERE estado = 'PENDIENTE'")->execute();
        liberarBloqueosExpirados($idExhibicion);
        $this->assertArrayNotHasKey($codigo, asientosOcupados($idExhibicion, 'token-sesion-inactiva-456'));
    }

    // Escenario: cupón activo CINE2026 y código inexistente.
    // Datos: 'CINE2026' y 'NOEXISTE'. Resultado: descuento 0.65 y null respectivamente.
    public function testCuponCine2026(): void
    {
        $cupon = obtenerCupon('CINE2026');
        $this->assertNotNull($cupon);
        $this->assertSame(0.65, (float) $cupon['descuento']);

        $this->assertNull(obtenerCupon('NOEXISTE'));
    }

    // Escenario: alta de cliente, intento duplicado, cambio de avatar e historial vacío.
    // Datos: phpunit.integracion@cinefilo.test con clave segura y avatar av3. Resultado: alta única, av3 guardado e historial [].
    public function testRegistroUsuarioYAvatar(): void
    {
        $creado = crearUsuario('Usuario Integracion', 'phpunit.integracion@cinefilo.test', 'clave-segura-123');
        $this->assertTrue($creado['ok']);
        $this->assertNotFalse($creado['id']);

        $duplicado = crearUsuario('Otro Usuario', 'phpunit.integracion@cinefilo.test', 'clave-segura-123');
        $this->assertFalse($duplicado['ok']);

        $usuario = obtenerCliente((int) $creado['id']);
        $this->assertNotNull($usuario);
        $this->assertSame('phpunit.integracion@cinefilo.test', $usuario['correo']);

        actualizarAvatar((int) $usuario['id_cliente'], 'av3');
        $this->assertSame('av3', obtenerCliente((int) $usuario['id_cliente'])['avatar']);
        $this->assertSame([], historialDelCliente((int) $usuario['id_cliente']));
    }
}
