<?php
/**
 * Cierra sesión de verdad: vacía los datos, borra la cookie del
 * navegador (no solo la marca como caducada en el servidor) y destruye
 * el fichero/registro de sesión.
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: ../../index.html');
exit;
