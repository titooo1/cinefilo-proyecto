<?php
/**
 * Pruebas de integración de CINEFILO contra la base de datos MySQL real (XAMPP).
 * No usan pasarela de pago: cubren datos, horarios, asientos, bloqueos y cupones.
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

    // Verifica la conexión PDO activa y la zona horaria America/Panamá; no retorna valor.
    public function testConexionYZonaHoraria(): void
    {
        $pdo = conexion();
        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame('-05:00', (string) $pdo->query('SELECT @@time_zone')->fetchColumn());
        $this->assertSame('America/Panama', date_default_timezone_get());
    }

    // Verifica que la cartelera tenga suficientes películas y que exista una en preventa; no retorna valor.
    public function testCarteleraYPreventa(): void
    {
        $cartelera = listarCartelera();
        $this->assertCountGreaterThanOrEqual(3, count($cartelera));

        $preventa = null;
        foreach ($cartelera as $pelicula) {
            if ($pelicula['nombre_pelicula'] === 'Tempestad') {
                $preventa = $pelicula;
            }
        }
        $this->assertNotNull($preventa);
        $this->assertSame('preventa', $preventa['categoria']);
    }

    // Verifica los horarios disponibles en proyección 2D y en sala IMAX; no retorna valor.
    public function testHorariosDisponibles2DYMIAM(): void
    {
        $horarios2D = horariosDisponibles(1, 1, date('Y-m-d'), '2D', '');
        $this->assertNotEmpty($horarios2D);

        $horariosImax = horariosDisponibles(4, 3, date('Y-m-d', strtotime('+1 day')), 'IMAX', '');
        $this->assertNotEmpty($horariosImax);
    }

    // Verifica la cantidad de asientos de una sala y los acompañantes de la fila A; no retorna valor.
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

    // Verifica el bloqueo temporal de 7 minutos, la ocupación y la liberación; no retorna valor.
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

    // Verifica el cupón activo CINE2026 y la respuesta ante un código inexistente; no retorna valor.
    public function testCuponCine2026(): void
    {
        $cupon = obtenerCupon('CINE2026');
        $this->assertNotNull($cupon);
        $this->assertSame(0.65, (float) $cupon['descuento']);

        $this->assertNull(obtenerCupon('NOEXISTE'));
    }

    // Verifica el registro de usuario, el rechazo de duplicado, el avatar y el historial; no retorna valor.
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
