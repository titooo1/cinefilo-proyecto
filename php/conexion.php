<?php
// Configura la zona horaria oficial de Panamá para PHP y MySQL.
date_default_timezone_set('America/Panama');

// Parámetros globales de la aplicación.
const CINEFILO_HOST    = '127.0.0.1';
const CINEFILO_BASE    = 'cinefilos';
const CINEFILO_USUARIO = 'root';
const CINEFILO_CLAVE   = '';

/** Parámetros del cargo por boleto en el pago online. */
const CINEFILO_CARGO_SERVICIO = 0.40; // cargo por boleto

/** Porcentaje de ITBMS aplicado al subtotal. */
const CINEFILO_ITBMS          = 0.07; // 7 %

// Crea y retorna una conexión PDO reutilizable a la base de datos cinefilos; recibe void; retorna PDO.
function conexion(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn  = 'mysql:host=' . CINEFILO_HOST . ';dbname=' . CINEFILO_BASE . ';charset=utf8mb4';

        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, CINEFILO_USUARIO, CINEFILO_CLAVE, $opciones);
        $pdo->exec("SET time_zone = '-05:00'");
    }

    return $pdo;
}

// Alias de compatibilidad que delega en conexion(); recibe void; retorna PDO.
function obtenerConexion(): PDO
{
    return conexion();
}
