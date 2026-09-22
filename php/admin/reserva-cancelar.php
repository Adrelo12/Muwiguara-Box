<?php
/**
 * El admin cancela a mano una reserva confirmada (ej. el cliente ha
 * llamado para avisar que no viene). Libera la plaza automáticamente:
 * al pasar a 'cancelada' deja de contar en el aforo, así que el
 * siguiente cliente que consulte el calendario ya la ve libre.
 *
 * Solo POST, solo admin, siempre vuelve a reservas.php con un mensaje.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    admin_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: reservas.php');
    exit;
}

$pdo = get_pdo();
$reservaId = (int) ($_POST['reserva_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id FROM reservas WHERE id = ? AND estado = 'confirmada'");
$stmt->execute([$reservaId]);

if ($stmt->fetch() === false) {
    admin_flash_set('error', 'Esa reserva ya no está confirmada (puede que ya se hubiera cancelado).');
    header('Location: reservas.php');
    exit;
}

$pdo->prepare("UPDATE reservas SET estado = 'cancelada', motivo_cancelacion = 'Cancelada por el box' WHERE id = ?")
    ->execute([$reservaId]);
admin_flash_set('ok', 'Reserva cancelada. La plaza ha quedado libre.');

header('Location: reservas.php');
exit;
