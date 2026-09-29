<?php
/**
 * Derecho de supresión (RGPD/LOPDGDD): el cliente solicita eliminar su
 * cuenta. No borra nada aquí mismo — marca la fecha de la solicitud para
 * que el admin la revise y gestione el borrado real desde el panel de
 * Usuarios, sin arriesgarse a borrar por error datos necesarios para
 * obligaciones legales pendientes (ej. una reserva reciente).
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    cliente_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: perfil.php');
    exit;
}

$pdo = get_pdo();
$pdo->prepare('UPDATE usuarios SET solicitud_eliminacion = NOW() WHERE id = ? AND solicitud_eliminacion IS NULL')
    ->execute([$usuario['id']]);

cliente_flash_set('ok', 'Solicitud enviada. El equipo del box revisará tu baja y eliminará tus datos conforme a la normativa.');
header('Location: perfil.php');
exit;
