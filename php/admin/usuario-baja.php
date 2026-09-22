<?php
/**
 * Dar de baja a un cliente: confirmación previa (avisando si tiene
 * reservas futuras activas, que se cancelarán) y luego la baja en sí.
 *
 * No borra la fila ni el historial — solo pone activo=0. Sus reservas
 * futuras confirmadas pasan a 'cancelada' para liberar esas plazas (las
 * pasadas se dejan tal cual, son historial).
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, nombre, email FROM usuarios WHERE id = ? AND rol = 'cliente'");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if ($cliente === false) {
    admin_flash_set('error', 'Ese cliente no existe.');
    header('Location: usuarios.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
        header('Location: usuarios.php');
        exit;
    }

    $pdo->beginTransaction();

    $pdo->prepare(
        "UPDATE reservas r
         JOIN clases c ON c.id = r.clase_id
         SET r.estado = 'cancelada'
         WHERE r.usuario_id = ? AND r.estado = 'confirmada' AND c.fecha >= CURDATE()"
    )->execute([$id]);
    $canceladas = $pdo->query('SELECT ROW_COUNT()')->fetchColumn();

    $pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = ?')->execute([$id]);

    $pdo->commit();

    $mensaje = 'Cliente dado de baja.';
    if ($canceladas > 0) {
        $mensaje .= " Se cancelaron $canceladas reserva(s) futura(s) para liberar esas plazas.";
    }
    admin_flash_set('ok', $mensaje);
    header('Location: usuarios.php');
    exit;
}

// GET: mostrar confirmación, avisando si hay reservas futuras activas.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM reservas r
     JOIN clases c ON c.id = r.clase_id
     WHERE r.usuario_id = ? AND r.estado = 'confirmada' AND c.fecha >= CURDATE()"
);
$stmt->execute([$id]);
$reservasFuturas = (int) $stmt->fetchColumn();

admin_header('Dar de baja', $usuario, 'usuarios');
?>

<div class="max-w-xl rounded-2xl bg-white border border-red-200 p-6">
  <h2 class="font-display uppercase text-lg text-ink mb-3">¿Dar de baja a este cliente?</h2>

  <div class="rounded-lg bg-ink/5 p-4 mb-4 text-sm">
    <p class="font-semibold text-ink"><?= htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
    <p class="text-ink/60"><?= htmlspecialchars($cliente['email'], ENT_QUOTES, 'UTF-8') ?></p>
  </div>

  <?php if ($reservasFuturas > 0): ?>
    <p class="text-sm font-semibold text-red-700 mb-4">
      Este cliente tiene <?= $reservasFuturas ?> reserva(s) futura(s) confirmada(s).
      Al darle de baja, <strong>esas reservas se cancelarán automáticamente</strong> para liberar esas plazas.
      No podrá iniciar sesión hasta que lo reactives.
    </p>
  <?php else: ?>
    <p class="text-sm text-ink/60 mb-4">
      No tiene reservas futuras activas. No podrá iniciar sesión hasta que lo reactives.
    </p>
  <?php endif; ?>

  <form method="post" class="flex items-center gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <button type="submit" class="btn btn-primary !bg-red-600 hover:!bg-red-700">Sí, dar de baja</button>
    <a href="usuarios.php" class="text-sm font-bold text-ink/50 hover:text-ink">Cancelar</a>
  </form>
</div>

<?php admin_footer(); ?>
