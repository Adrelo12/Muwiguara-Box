<?php
/**
 * Arranque de sesión seguro. Lo incluyen todas las páginas de auth y
 * todas las páginas protegidas (admin/cliente) — nunca se llama a
 * session_start() a pelo en ningún otro sitio del proyecto.
 *
 * Por qué esta configuración concreta:
 * - httponly: el cookie de sesión no es accesible desde JavaScript
 *   (document.cookie), así que un XSS no podría robarlo directamente.
 * - samesite=Lax: el navegador no envía el cookie en peticiones cruzadas
 *   iniciadas desde otros sitios (mitiga CSRF de rebote), pero sí al
 *   navegar normalmente dentro del propio sitio.
 * - secure solo si la petición es HTTPS: si lo pusiéramos siempre a
 *   true, el navegador jamás enviaría el cookie en local por HTTP
 *   (localhost) y el login parecería "no guardar sesión". En producción
 *   con HTTPS real, esto se activa solo.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0, // expira al cerrar el navegador
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);

    session_start();
}
