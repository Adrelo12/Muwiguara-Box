<?php
/**
 * Cancela una reserva propia confirmada, liberando la plaza. Acepta
 * reserva_id (desde "Mis reservas") o clase_id (desde el calendario) —
 * en los dos casos comprobamos que la reserva pertenece al usuario que
 * ha iniciado sesión, nunca se cancela la de otro por ID adivinado.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    cliente_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: index.php');
    exit;
}

$pdo = get_pdo();
$reservaId = isset($_POST['reserva_id']) ? (int) $_POST['reserva_id'] : null;
$claseId = isset($_POST['clase_id']) ? (int) $_POST['clase_id'] : null;

if ($reservaId !== null) {
    $stmt = $pdo->prepare(
        "SELECT r.id, c.fecha FROM reservas r JOIN clases c ON c.id = r.clase_id
         WHERE r.id = ? AND r.usuario_id = ? AND r.estado != 'cancelada'"
    );
    $stmt->execute([$reservaId, $usuario['id']]);
} else {
    $stmt = $pdo->prepare(
        "SELECT r.id, c.fecha FROM reservas r JOIN clases c ON c.id = r.clase_id
         WHERE r.clase_id = ? AND r.usuario_id = ? AND r.estado != 'cancelada'"
    );
    $stmt->execute([$claseId, $usuario['id']]);
}
$reserva = $stmt->fetch();

if ($reserva === false) {
    cliente_flash_set('error', 'Esa reserva no existe o ya estaba cancelada.');
    header('Location: ' . ($claseId !== null ? 'calendario.php' : 'index.php'));
    exit;
}

$pdo->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ?")->execute([$reserva['id']]);
cliente_flash_set('ok', 'Reserva cancelada.');

if ($claseId !== null) {
    header('Location: calendario.php?fecha=' . urlencode($reserva['fecha']));
} else {
    header('Location: index.php');
}
exit;
