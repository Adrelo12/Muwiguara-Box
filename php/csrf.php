<?php
/**
 * Protección CSRF (patrón "synchronizer token"): cada sesión tiene un
 * token secreto guardado en el servidor; todo formulario que modifica
 * datos lo incluye como campo oculto, y al procesar el POST comprobamos
 * que coincide. Un sitio externo que intente enviar un formulario falso
 * contra nuestro dominio no conoce ese token, así que la petición se
 * rechaza aunque el navegador de la víctima esté autenticado.
 *
 * Requiere que php/session.php ya haya arrancado la sesión antes.
 */

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    $esperado = $_SESSION['csrf_token'] ?? '';
    // hash_equals compara en tiempo constante: evita que alguien pueda
    // adivinar el token carácter a carácter midiendo cuánto tarda la
    // comparación (timing attack). Con === normal sería, en teoría, posible.
    return is_string($enviado) && $esperado !== '' && hash_equals($esperado, $enviado);
}
