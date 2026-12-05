<?php
/**
 * Pruebas unitarias de la lógica pura de CINEFILO (PHPUnit 11).
 * Ejecutar: php tests\phpunit.phar tests\CinefiloUnitTest.php
 *
 * Escenario: funciones puras sin base de datos ni red.
 * Datos: arreglos de cantidades/precios, tarjetas, Yappy y textos de registro.
 * Resultado: montos, validaciones y autorizaciones deterministas.
 */
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../php/logica.php';

final class CinefiloUnitTest extends TestCase
{
    // Escenario: una entrada IMAX de $10.00 con cargo de $0.40 y sin descuento.
    // Datos: adulto=1, precios IMAX, descuento=0. Resultado: subtotal 10.40, ITBMS 0.73, total 11.13.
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

    // Escenario: dos adultos y un niño con cupón de $0.65 antes del ITBMS.
    // Datos: precios 6.50/5.25, cargo unitario 0.40. Resultado: subtotal 18.80, ITBMS 1.32, total 20.12.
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

    // Escenario: descuento de $99.00 mayor que el cobro de $4.40.
    // Datos: adulto=1 a $4.00, cargo 0.40. Resultado: descuento topado a 4.40 y total 0.00.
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

    // Escenario: conteo y validación con ceros, negativos, tipo inexistente y mezcla válida.
    // Datos: adulto/nino y claves como vip. Resultado: solo la mezcla válida suma 3 y se acepta.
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

    // Escenario: correos válidos, sin arroba, sin dominio y con 95 caracteres locales.
    // Datos: cadenas de prueba. Resultado: solo los dos correos bien formados son aceptados.
    public function testValidacionDeCorreoElectronico(): void
    {
        $this->assertTrue(esCorreoValido('cliente@cinefilo.test'));
        $this->assertTrue(esCorreoValido('nombre.apellido+etiqueta@dominio.com'));

        $this->assertFalse(esCorreoValido('sin-arroba.test'));
        $this->assertFalse(esCorreoValido('cliente@'));
        $this->assertFalse(esCorreoValido(str_repeat('a', 95) . '@test.com'));
    }

    // Escenario: contraseñas de 8 caracteres, 7 caracteres y vacía.
    // Datos: 'clave-123', '12345678', '1234567', ''. Resultado: las dos primeras son válidas.
    public function testValidacionDeContrasena(): void
    {
        $this->assertTrue(contrasenaValida('clave-123'));
        $this->assertTrue(contrasenaValida('12345678'));
        $this->assertFalse(contrasenaValida('1234567'));
        $this->assertFalse(contrasenaValida(''));
    }

    // Escenario: tarjetas con dígito verificador correcto, incorrecto y con guiones.
    // Datos: 4242..., 4111..., 4242...43, 1234...16, texto vacío. Resultado: solo las dos primeras pasan Luhn.
    public function testAlgoritmoDeLuhn(): void
    {
        $this->assertTrue(algoritmoLuhn('4242424242424242'));
        $this->assertTrue(algoritmoLuhn('4111111111111111'));

        $this->assertFalse(algoritmoLuhn('4242424242424243'));
        $this->assertFalse(algoritmoLuhn('1234567890123456'));
        $this->assertFalse(algoritmoLuhn('4242-4242-4242-4242'));
        $this->assertFalse(algoritmoLuhn(''));
    }

    // Escenario: celulares Yappy de 8 dígitos, longitudes erróneas y prefijo distinto de 6.
    // Datos: 60000000, 61234567, 6000000, 600000000, 50000000, 6000-0000. Resultado: solo los dos primeros son válidos.
    public function testValidacionDeYappy(): void
    {
        $this->assertTrue(esYappyValido('60000000'));
        $this->assertTrue(esYappyValido('61234567'));

        $this->assertFalse(esYappyValido('6000000'));
        $this->assertFalse(esYappyValido('600000000'));
        $this->assertFalse(esYappyValido('50000000'));
        $this->assertFalse(esYappyValido('6000-0000'));
    }

    // Escenario: tarjetas aprobadas, con Luhn inválido, vencidas y con CVV corto.
    // Datos: 4242...42 con 12/30, 4242...43, 01/20 y CVV 12. Resultado: null en la válida y mensajes exactos en el resto.
    public function testValidacionDeTarjetaCompleta(): void
    {
        $this->assertNull(validarFormaPago('tarjeta', '4242424242424242', '12/30', '123'));
        $this->assertNull(validarFormaPago('tarjeta', '4242424242424242', '01/99', '1234'));

        $this->assertSame('Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.', validarFormaPago('tarjeta', '4242424242424243', '12/30', '123'));
        $this->assertSame('Número de tarjeta inválido. Verifica los datos e inténtalo de nuevo.', validarFormaPago('tarjeta', '42424242', '12/30', '123'));
        $this->assertSame('Fecha de vencimiento inválida o tarjeta vencida.', validarFormaPago('tarjeta', '4242424242424242', '01/20', '123'));
        $this->assertSame('Código de seguridad (CVV) inválido.', validarFormaPago('tarjeta', '4242424242424242', '12/30', '12'));
    }

    // Escenario: celular Yappy de 8 dígitos válido y otro de 7 dígitos.
    // Datos: 60000000 y 6000000. Resultado: null para el válido y mensaje de celular inválido para el corto.
    public function testValidacionDeYappyCompleta(): void
    {
        $this->assertNull(validarFormaPago('yappy', '60000000', '', ''));
        $this->assertSame('Número de celular inválido. Ingresa un número válido.', validarFormaPago('yappy', '6000000', '', ''));
    }

    // Escenario: registro correcto y registro con nombre, correo, clave y confirmación inválidos.
    // Datos: 'Ana Pérez' válida frente a 'A', correo mal formado, 'corta' y 'distinta'. Resultado: 4 errores exactos.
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

    // Escenario: fila de exhibición con precios como texto.
    // Datos: adultos 6.50, niños 5.25, tercera edad y discapacidad 3.25. Resultado: mapa float con las cuatro tarifas.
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

    // Escenario: etiquetas de sala/función con proyección IMAX y audio subtitulado.
    // Datos: ('IMAX','SUBTITULADA') y ('3D','DOBLADA'). Resultado: 'Sala IMAX · Subtitulada' y '3D · Doblada'.
    public function testEtiquetasDeSalaYFuncion(): void
    {
        $this->assertSame('IMAX', etiquetaFormato('IMAX'));
        $this->assertSame('Sala IMAX · Subtitulada', etiquetaSala('IMAX', 'SUBTITULADA'));
        $this->assertSame('3D · Doblada', etiquetaFuncion('3D', 'DOBLADA'));
    }

    // Escenario: código de reserva para 2026 y puntos por tarjeta/Yappy.
    // Datos: fecha 2026-11-27, 1 y 3 boletos. Resultado: formato CF-2026-XXXX y 15/20 puntos por boleto.
    public function testCodigoReservaYPuntos(): void
    {
        $codigo = generarCodigoReserva(new DateTimeImmutable('2026-11-27'));
        $this->assertMatchesRegularExpression('/^CF-2026-\d{4}$/', $codigo);

        $this->assertSame(15, puntosGanados(1, 'tarjeta'));
        $this->assertSame(20, puntosGanados(1, 'yappy'));
        $this->assertSame(45, puntosGanados(3, 'tarjeta'));
    }

    // Escenario: tarjetas de prueba que el banco simulado rechaza.
    // Datos: 4000000000000002 (fondos) y 4000000000009995 (rechazo). Resultado: ok=false con mensajes exactos.
    public function testAutorizacionTarjetaFondosInsuficientesYRechazo(): void
    {
        $this->assertSame(['ok' => false, 'mensaje' => 'Fondos insuficientes. Intenta con otra tarjeta.'], simularAutorizacionPago('tarjeta', '4000000000000002'));
        $this->assertSame(['ok' => false, 'mensaje' => 'Pago rechazado por el banco emisor. Usa otra tarjeta o método.'], simularAutorizacionPago('tarjeta', '4000000000009995'));
    }

    // Escenario: tarjeta aprobada y Yappy confirmado.
    // Datos: 4242424242424242 y 61234567. Resultado: ok=true con 'Pago aprobado.' y 'Pago confirmado en Yappy.'.
    public function testAutorizacionTarjetaYappyAprobados(): void
    {
        $this->assertSame(['ok' => true, 'mensaje' => 'Pago aprobado.'], simularAutorizacionPago('tarjeta', '4242424242424242'));
        $this->assertSame(['ok' => true, 'mensaje' => 'Pago confirmado en Yappy.'], simularAutorizacionPago('yappy', '61234567'));
    }

    // Escenario: Yappy sin saldo y Yappy que no confirma a tiempo.
    // Datos: 60000002 y 60000000. Resultado: ok=false con mensajes de saldo insuficiente y tiempo agotado.
    public function testAutorizacionYappySaldoInsuficienteYTiempoAgotado(): void
    {
        $this->assertSame(['ok' => false, 'mensaje' => 'Saldo insuficiente en tu cuenta Yappy.'], simularAutorizacionPago('yappy', '60000002'));
        $this->assertSame(['ok' => false, 'mensaje' => 'No se confirmó el pago en Yappy a tiempo. Inténtalo de nuevo.'], simularAutorizacionPago('yappy', '60000000'));
    }
}
