<?php
/**
 * Reactiva a un cliente dado de baja (activo=1). Sin confirmación previa
 * a propósito — a diferencia de la baja, reactivar no cancela ni cambia
 * nada más, es una acción de bajo riesgo y totalmente reversible.
 * Solo actúa sobre filas con rol='cliente'.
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

$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'cliente'");
$stmt->execute([$id]);

if ($stmt->fetch() === false) {
    admin_flash_set('error', 'Ese cliente no existe.');
} else {
    $pdo->prepare('UPDATE usuarios SET activo = 1 WHERE id = ?')->execute([$id]);
    admin_flash_set('ok', 'Cliente reactivado.');
}

header('Location: usuarios.php');
exit;
