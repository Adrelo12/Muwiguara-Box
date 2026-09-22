<?php
/**
 * Conexión PDO a MySQL/MariaDB, compartida por todo el sistema de
 * usuarios/reservas. Usamos una función con caché estática en vez de una
 * variable global para no ensuciar el ámbito global y para que cada
 * script solo pague el coste de conectar si realmente llama a get_pdo().
 */

declare(strict_types=1);

function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $config = require __DIR__ . '/../config/config.php';

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'] ?? 'localhost',
        $config['db_name'] ?? 'mugiwara_box'
    );

    $pdo = new PDO($dsn, $config['db_user'] ?? 'root', $config['db_pass'] ?? '', [
        // Que los errores de SQL lancen excepciones en vez de fallar en
        // silencio o solo devolver false — así nunca se nos escapa un
        // error de base de datos sin darnos cuenta.
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Desactiva la emulación de prepared statements: las consultas
        // preparadas las resuelve el propio motor de MySQL/MariaDB, no
        // PHP, que es más seguro (menos superficie para inyección SQL)
        // y más correcto con tipos (ej. no convierte números a texto).
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
