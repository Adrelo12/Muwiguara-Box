<?php
/**
 * Asigna o cambia el paquete/tarifa de un cliente. fecha_asignacion_paquete
 * solo se reescribe cuando el paquete CAMBIA de verdad (no en cada
 * guardado), porque de esa fecha depende la acumulación de sobrante entre
 * semanas — ver cupo_semanal_paquete() en ui-helpers.php. Si se
 * reescribiera siempre, guardar sin cambiar nada resetearía el sobrante
 * acumulado del cliente sin motivo.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    admin_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: usuarios.php');
    exit;
}

$pdo = get_pdo();
$id = (int) ($_POST['id'] ?? 0);
$paqueteIdRaw = (string) ($_POST['paquete_id'] ?? '');
$paqueteId = $paqueteIdRaw !== '' ? (int) $paqueteIdRaw : null;

$stmt = $pdo->prepare("SELECT id, paquete_id FROM usuarios WHERE id = ? AND rol = 'cliente'");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if ($cliente === false) {
    admin_flash_set('error', 'Ese cliente no existe.');
    header('Location: usuarios.php');
    exit;
}

if ($paqueteId !== null) {
    $stmt = $pdo->prepare('SELECT id FROM paquetes WHERE id = ?');
    $stmt->execute([$paqueteId]);
    if ($stmt->fetch() === false) {
        admin_flash_set('error', 'Ese paquete no existe.');
        header('Location: usuario-detalle.php?id=' . $id);
        exit;
    }
}

$paqueteActual = $cliente['paquete_id'] !== null ? (int) $cliente['paquete_id'] : null;

if ($paqueteActual !== $paqueteId) {
    $pdo->prepare('UPDATE usuarios SET paquete_id = ?, fecha_asignacion_paquete = ? WHERE id = ?')
        ->execute([$paqueteId, $paqueteId !== null ? date('Y-m-d H:i:s') : null, $id]);
}

admin_flash_set('ok', 'Paquete actualizado.');
header('Location: usuario-detalle.php?id=' . $id);
exit;
