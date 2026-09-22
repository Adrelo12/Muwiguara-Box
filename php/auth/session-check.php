<?php
/**
 * Funciones de sesión/autorización que usa el resto del sistema:
 *   - current_user(): quién ha iniciado sesión (o null)
 *   - require_login(): exige estar logueado, si no, redirige a login
 *   - require_role(): exige uno o varios roles concretos, si no, 403
 *
 * Cualquier página protegida (php/admin/*, php/cliente/*) empieza con:
 *   require_once __DIR__ . '/../auth/session-check.php';
 *   $usuario = require_role('admin'); // o require_role(['cliente','admin'])
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';

function current_user(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['usuario_id'],
        'nombre' => $_SESSION['usuario_nombre'],
        'email' => $_SESSION['usuario_email'],
        'rol' => $_SESSION['usuario_rol'],
    ];
}

function require_login(): array
{
    $usuario = current_user();
    if ($usuario === null) {
        // Ruta relativa, no absoluta desde la raíz del dominio: el sitio
        // puede acabar sirviéndose desde una subcarpeta (así lo probamos
        // con ngrok, ej. /MugiwaraBox/), y una ruta tipo "/php/..." se
        // rompería en ese caso. Esto asume que quien llama a
        // require_login() vive en php/admin/*.php o php/cliente/*.php
        // (un nivel bajo de php/), que es la estructura actual.
        header('Location: ../auth/login.php');
        exit;
    }
    return $usuario;
}

/**
 * @param string|string[] $rolesPermitidos Un rol ('admin') o varios (['cliente','admin'])
 */
function require_role($rolesPermitidos): array
{
    $usuario = require_login();
    $rolesPermitidos = (array) $rolesPermitidos;

    if (!in_array($usuario['rol'], $rolesPermitidos, true)) {
        http_response_code(403);
        exit('No tienes permiso para acceder a esta página.');
    }

    return $usuario;
}
