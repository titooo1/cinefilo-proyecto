<?php
/**
 * Pruebas unitarias de la lógica pura de CINEFILO (PHPUnit 11).
 * Ejecutar: php tests\phpunit.phar tests\CinefiloUnitTest.php
 */
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../php/logica.php';

final class CinefiloUnitTest extends TestCase
{
    // Comprueba subtotal, cargo, ITBMS del 7% y total con una entrada IMAX; sin parámetros; no retorna valor.
    public function testTotalesConItbmsDelSietePorCiento(): void
    {
        $totales = calcularTotales(
            ['adulto' => 1],
            ['adulto' => 10.00, 'nino' => 6.00, 'tercera' => 8.00, 'discap' => 8.00],
            0.40
        );

        $this->assertSame(1, $totales['boletos']);
        $this->assertSame(10.00, $totales['boletos_monto']);
        $this->assertSame(0.40, $totales['cargo']);
        $this->assertSame(10.40, $totales['subtotal']);
        $this->assertSame(0.73, $totales['itbms']);
        $this->assertSame(11.13, $totales['total']);
    }

    // Verifica varias entradas y que el descuento se reste antes del ITBMS; sin parámetros; no retorna valor.
    public function testTotalesConVariasEntradasYDescuento(): void
    {
        $totales = calcularTotales(
            ['adulto' => 2, 'nino' => 1],
            ['adulto' => 6.50, 'nino' => 5.25, 'tercera' => 3.25, 'discap' => 3.25],
            0.40,
            0.65
        );

        $this->assertSame(3, $totales['boletos']);
        $this->assertSame(18.25, $totales['boletos_monto']);
        $this->assertSame(1.20, $totales['cargo']);
        $this->assertSame(0.65, $totales['descuento']);
        $this->assertSame(18.80, $totales['subtotal']);
        $this->assertSame(1.32, $totales['itbms']);
        $this->assertSame(20.12, $totales['total']);
    }

    // Comprueba que un descuento mayor al cobro se limita al monto cobrable; sin parámetros; no retorna valor.
    public function testDescuentoNoSuperaLoCobrado(): void
    {
        $totales = calcularTotales(
            ['adulto' => 1],
            ['adulto' => 4.00],
            0.40,
            99.00
        );

        $this->assertSame(4.40, $totales['descuento']);
        $this->assertSame(0.00, $totales['subtotal']);
        $this->assertSame(0.00, $totales['itbms']);
        $this->assertSame(0.00, $totales['total']);
    }

    // Comprueba el conteo de boletos con cero entradas, negativos y varios tipos; sin parámetros; no retorna valor.
    public function testConteoYValidacionDeBoletos(): void
    {
        $this->assertSame(0, contarBoletos([]));
        $this->assertSame(0, contarBoletos(['adulto' => 0, 'nino' => 0]));
        $this->assertSame(0, contarBoletos(['adulto' => -2]));
        $this->assertSame(3, contarBoletos(['adulto' => 2, 'nino' => 1]));

        $this->assertTrue(validarCantidades(['adulto' => 1]));
        $this->assertFalse(validarCantidades(['adulto' => -1]));
        $this->assertFalse(validarCantidades(['vip' => 1]));
        $this->assertFalse(validarCantidades(['adulto' => 0]));
    }

    // Valida correos correctos, incorrectos y demasiado largos; sin parámetros; no retorna valor.
    public function testValidacionDeCorreoElectronico(): void
    {
        $this->assertTrue(esCorreoValido('cliente@cinefilo.test'));
        $this->assertTrue(esCorreoValido('nombre.apellido+etiqueta@dominio.com'));

        $this->assertFalse(esCorreoValido('sin-arroba.test'));
        $this->assertFalse(esCorreoValido('cliente@'));
        $this->assertFalse(esCorreoValido(str_repeat('a', 95) . '@test.com'));
    }

    // Valida la longitud mínima de la contraseña; sin parámetros; no retorna valor.
    public function testValidacionDeContrasena(): void
    {
        $this->assertTrue(contrasenaValida('clave-123'));
        $this->assertTrue(contrasenaValida('12345678'));
        $this->assertFalse(contrasenaValida('1234567'));
        $this->assertFalse(contrasenaValida(''));
    }

    // Comprueba el algoritmo de Luhn con tarjetas válidas e inválidas; sin parámetros; no retorna valor.
    public function testAlgoritmoDeLuhn(): void
    {
        $this->assertTrue(algoritmoLuhn('4242424242424242'));
        $this->assertTrue(algoritmoLuhn('4111111111111111'));

        $this->assertFalse(algoritmoLuhn('4242424242424243'));
        $this->assertFalse(algoritmoLuhn('1234567890123456'));
        $this->assertFalse(algoritmoLuhn('4242-4242-4242-4242'));
        $this->assertFalse(algoritmoLuhn(''));
    }

    // Valida celulares Yappy de 8 dígitos que empiezan con 6; sin parámetros; no retorna valor.
    public function testValidacionDeYappy(): void
    {
        $this->assertTrue(esYappyValido('60000000'));
        $this->assertTrue(esYappyValido('61234567'));

        $this->assertFalse(esYappyValido('6000000'));
        $this->assertFalse(esYappyValido('600000000'));
        $this->assertFalse(esYappyValido('50000000'));
        $this->assertFalse(esYappyValido('6000-0000'));
    }

    // Comprueba la validación completa de tarjeta: número, Luhn, vencimiento y CVV; sin parámetros; no retorna valor.
    public function testValidacionDeTarjetaCompleta(): void
    {
        $this->assertNull(validarFormaPago('tarjeta', '4242424242424242', '12/30', '123'));
        $this->assertNull(validarFormaPago('tarjeta', '4242424242424242', '01/99', '1234'));

        $this->assertSame('Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.', validarFormaPago('tarjeta', '4242424242424243', '12/30', '123'));
        $this->assertSame('Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.', validarFormaPago('tarjeta', '42424242', '12/30', '123'));
        $this->assertSame('Fecha de vencimiento inválida o tarjeta vencida.', validarFormaPago('tarjeta', '4242424242424242', '01/20', '123'));
        $this->assertSame('Código de seguridad (CVV) inválido.', validarFormaPago('tarjeta', '4242424242424242', '12/30', '12'));
    }

    // Comprueba la validación completa de Yappy; sin parámetros; no retorna valor.
    public function testValidacionDeYappyCompleta(): void
    {
        $this->assertNull(validarFormaPago('yappy', '60000000', '', ''));
        $this->assertSame('Número de celular inválido. Ingresa un número válido.', validarFormaPago('yappy', '6000000', '', ''));
    }

    // Comprueba los mensajes del registro (nombre, correo, clave y confirmación); sin parámetros; no retorna valor.
    public function testValidacionDeRegistro(): void
    {
        $this->assertSame([], validarRegistro('Ana Pérez', 'ana@cinefilo.test', 'clave-123', 'clave-123'));

        $errores = validarRegistro('A', 'correo-invalido', 'corta', 'distinta');
        $this->assertCount(4, $errores);
        $this->assertContains('Ingresa tu nombre completo.', $errores);
        $this->assertContains('Ingresa un correo electrónico válido.', $errores);
        $this->assertContains('La contraseña debe tener al menos 8 caracteres.', $errores);
        $this->assertContains('Las contraseñas no coinciden. Verifica ambos campos.', $errores);
    }

    // Comprueba el mapa de precios a partir de una fila de exhibición; sin parámetros; no retorna valor.
    public function testPreciosDeExhibicion(): void
    {
        $precios = preciosDeExhibicion([
            'importe_adultos' => '6.50',
            'importe_ninos' => '5.25',
            'importe_terceraedad' => '3.25',
            'importe_discapacidad' => '3.25',
        ]);

        $this->assertSame(
            ['adulto' => 6.50, 'nino' => 5.25, 'tercera' => 3.25, 'discap' => 3.25],
            $precios
        );
    }

    // Comprueba el formato del código de reserva y los puntos por método; sin parámetros; no retorna valor.
    public function testCodigoReservaYPuntos(): void
    {
        $codigo = generarCodigoReserva(new DateTimeImmutable('2026-11-27'));
        $this->assertMatchesRegularExpression('/^CF-2026-\d{4}$/', $codigo);

        $this->assertSame(15, puntosGanados(1, 'tarjeta'));
        $this->assertSame(20, puntosGanados(1, 'yappy'));
        $this->assertSame(45, puntosGanados(3, 'tarjeta'));
    }
}
