<?php
/**
 * Conexión centralizada a MySQL mediante PDO (sentencias preparadas).
 * Entorno XAMPP por defecto: usuario root sin contraseña.
 */

const CINEFILO_HOST    = 'localhost';
const CINEFILO_BASE    = 'cinefilos';
const CINEFILO_USUARIO = 'root';
const CINEFILO_CLAVE   = '';

/** Parámetros globales de la aplicación. */
const CINEFILO_CARGO_SERVICIO = 0.40; // cargo por boleto
const CINEFILO_ITBMS          = 0.07; // 7 %

/**
 * Devuelve la instancia PDO (patrón singleton).
 *
 * @throws PDOException si no es posible conectar.
 */
function conexion(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . CINEFILO_HOST . ';dbname=' . CINEFILO_BASE . ';charset=utf8mb4';
        $pdo = new PDO($dsn, CINEFILO_USUARIO, CINEFILO_CLAVE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}
